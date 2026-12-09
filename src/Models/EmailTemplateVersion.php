<?php

namespace Tapp\FilamentMailBuilder\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * An immutable snapshot of a template's subject and HTML.
 *
 * @property int $id
 * @property int $email_template_id
 * @property int $number
 * @property string $subject
 * @property string $html
 * @property string $content_hash
 * @property string|null $note
 * @property int|null $created_by_id
 * @property Carbon|null $published_at
 * @property Carbon|null $created_at
 * @property-read EmailTemplate $template
 */
class EmailTemplateVersion extends Model
{
    protected $table = 'email_template_versions';

    protected $fillable = [
        'number',
        'subject',
        'html',
        'content_hash',
        'note',
        'created_by_id',
    ];

    protected static function booted(): void
    {
        static::updating(function (self $version): void {
            if ($version->isDirty(['number', 'subject', 'html', 'content_hash'])) {
                throw new LogicException('Email template versions are immutable. Save a new version instead.');
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<EmailTemplate, $this>
     */
    public function template(): BelongsTo
    {
        return $this->belongsTo(EmailTemplate::class, 'email_template_id');
    }

    public function isPublished(): bool
    {
        return $this->template->published_version_id === $this->id;
    }
}
