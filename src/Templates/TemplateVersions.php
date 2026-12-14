<?php

namespace Tapp\FilamentMailBuilder\Templates;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Tapp\FilamentMailBuilder\Linting\HtmlLinter;
use Tapp\FilamentMailBuilder\Linting\LintFailed;
use Tapp\FilamentMailBuilder\Models\EmailTemplate;
use Tapp\FilamentMailBuilder\Models\EmailTemplateVersion;
use Tapp\FilamentMailBuilder\Rendering\ContentHash;

/**
 * Saving only ever adds a draft version. Publishing moves the template's pointer, and only to the exact
 * content the caller approved.
 */
class TemplateVersions
{
    protected const SAVE_ATTEMPTS = 5;

    public function __construct(
        protected TemplateRegistry $registry,
        protected HtmlLinter $linter,
    ) {}

    /**
     * @throws LintFailed
     */
    public function save(string $key, string $subject, string $html, ?string $note = null, ?int $createdById = null): SavedVersion
    {
        $definition = $this->registry->get($key);
        $subject = ContentHash::normalize($subject);
        $html = ContentHash::normalize($html);

        $lint = $this->linter->lint($definition, $subject, $html);

        if (! $lint->passes()) {
            throw new LintFailed($lint);
        }

        $hash = ContentHash::of($subject, $html);

        for ($attempt = 1; $attempt <= self::SAVE_ATTEMPTS; $attempt++) {
            try {
                $saved = DB::transaction(fn (): ?SavedVersion => $this->store($definition, $subject, $html, $hash, $note, $createdById, $lint->warnings));
            } catch (UniqueConstraintViolationException) {
                continue;
            }

            if ($saved !== null) {
                return $saved;
            }
        }

        throw new InvalidArgumentException("Email template [{$key}] is being changed by another request. Save again.");
    }

    /**
     * Runs in its own transaction. A lost race on the version number or template key throws a unique violation, and a
     * delete that removed the template first returns null, so save() reads fresh state and tries again.
     *
     * @param  list<string>  $warnings
     */
    protected function store(TemplateDefinition $definition, string $subject, string $html, string $hash, ?string $note, ?int $createdById, array $warnings): ?SavedVersion
    {
        $created = EmailTemplate::query()->firstOrCreate(['key' => $definition->key], ['name' => $definition->name]);
        $template = EmailTemplate::query()->whereKey($created->id)->lockForUpdate()->first();

        if ($template === null) {
            return null;
        }

        $existing = $this->versionsOf($template)->where('content_hash', $hash)->first();

        if ($existing) {
            return new SavedVersion($existing->setRelation('template', $template), created: false, warnings: $warnings);
        }

        $version = $template->versions()->create([
            'number' => (int) $this->versionsOf($template)->max('number') + 1,
            'subject' => $subject,
            'html' => $html,
            'content_hash' => $hash,
            'note' => $note,
            'created_by_id' => $createdById,
        ]);

        return new SavedVersion($version->setRelation('template', $template), created: true, warnings: $warnings);
    }

    /**
     * Publishing an older version is how a rollback works.
     */
    public function publish(string $key, int $number, string $expectedHash): EmailTemplateVersion
    {
        $version = $this->find($key, $number)
            ?? throw new InvalidArgumentException("Email template [{$key}] has no version {$number}.");

        $actualHash = ContentHash::of($version->subject, $version->html);

        if (! hash_equals($actualHash, strtolower(trim($expectedHash)))) {
            throw new InvalidArgumentException(
                "Version {$number} of [{$key}] has content_hash {$actualHash}, not {$expectedHash}. Preview it again and publish the hash that was approved."
            );
        }

        return DB::transaction(function () use ($key, $number, $expectedHash): EmailTemplateVersion {
            $template = $this->lockedTemplateOrFail($key);
            $version = $this->versionsOf($template)->where('number', $number)->first()
                ?? throw new InvalidArgumentException("Email template [{$key}] has no version {$number}.");

            if (! hash_equals(ContentHash::of($version->subject, $version->html), strtolower(trim($expectedHash)))) {
                throw new InvalidArgumentException("Version {$number} of [{$key}] changed while publishing. Preview it again and publish the hash that was approved.");
            }

            $template->forceFill(['published_version_id' => $version->id])->save();
            $version->forceFill(['published_at' => now()])->save();

            return $version->setRelation('template', $template);
        });
    }

    /**
     * Stops sending the template without losing any version. Returns the version that was live, or null when none was.
     */
    public function unpublish(string $key): ?EmailTemplateVersion
    {
        return DB::transaction(function () use ($key): ?EmailTemplateVersion {
            $template = $this->lockedTemplateOrFail($key);
            $live = $template->publishedVersion;

            if ($live !== null) {
                $template->forceFill(['published_version_id' => null])->save();
            }

            return $live;
        });
    }

    /**
     * Returns how many versions the template has left. The template goes with its last version.
     */
    public function deleteVersion(string $key, int $number): int
    {
        return DB::transaction(function () use ($key, $number): int {
            $template = $this->lockedTemplateOrFail($key);
            $version = $this->versionsOf($template)->where('number', $number)->first()
                ?? throw new InvalidArgumentException("Email template [{$key}] has no version {$number}.");

            if ($template->published_version_id === $version->id) {
                throw new InvalidArgumentException("Version {$number} of [{$key}] is live. Unpublish the template or publish another version first.");
            }

            $version->delete();
            $remaining = $this->versionsOf($template)->count();

            if ($remaining === 0) {
                $template->delete();
            }

            return $remaining;
        });
    }

    public function deleteTemplate(string $key): void
    {
        DB::transaction(function () use ($key): void {
            $template = $this->lockedTemplateOrFail($key);

            if ($template->published_version_id !== null) {
                throw new InvalidArgumentException("Email template [{$key}] is live. Unpublish it first.");
            }

            $this->versionsOf($template)->delete();
            $template->delete();
        });
    }

    /**
     * Holds the template row until the transaction ends, so a publish cannot point at a version that a delete is removing.
     */
    protected function lockedTemplateOrFail(string $key): EmailTemplate
    {
        return EmailTemplate::query()->where('key', $key)->lockForUpdate()->first()
            ?? throw new InvalidArgumentException("Email template [{$key}] has no saved versions.");
    }

    /**
     * The given version number, or the newest version when no number is given.
     */
    public function find(string $key, ?int $number = null): ?EmailTemplateVersion
    {
        $template = EmailTemplate::query()->where('key', $key)->first();

        if (! $template) {
            return null;
        }

        return $this->versionsOf($template)
            ->when($number !== null, fn ($query) => $query->where('number', $number))
            ->orderByDesc('number')
            ->first()
            ?->setRelation('template', $template);
    }

    public function published(string $key): ?EmailTemplateVersion
    {
        $template = EmailTemplate::query()->with('publishedVersion')->where('key', $key)->first();

        return $template?->publishedVersion?->setRelation('template', $template);
    }

    /**
     * @return Builder<EmailTemplateVersion>
     */
    protected function versionsOf(EmailTemplate $template): Builder
    {
        return EmailTemplateVersion::query()->where('email_template_id', $template->id);
    }
}
