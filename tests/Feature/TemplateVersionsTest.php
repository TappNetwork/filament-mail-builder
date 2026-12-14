<?php

use Illuminate\Support\Facades\DB;
use Tapp\FilamentMailBuilder\Facades\MailBuilder;
use Tapp\FilamentMailBuilder\Linting\LintFailed;
use Tapp\FilamentMailBuilder\Models\EmailTemplate;
use Tapp\FilamentMailBuilder\Models\EmailTemplateVersion;
use Tapp\FilamentMailBuilder\Templates\TemplateVersions;

it('saves a draft that recipients do not get', function () {
    $saved = app(TemplateVersions::class)->save('auth.welcome', 'Welcome, {{ first_name }}', welcomeHtml(), 'First try');

    expect($saved->created)->toBeTrue()
        ->and($saved->version->number)->toBe(1)
        ->and($saved->version->content_hash)->toHaveLength(64)
        ->and($saved->version->isPublished())->toBeFalse()
        ->and(EmailTemplate::query()->where('key', 'auth.welcome')->value('name'))->toBe('Welcome email')
        ->and(MailBuilder::isPublished('auth.welcome'))->toBeFalse();
});

it('returns the existing version when the same content is saved again', function () {
    $versions = app(TemplateVersions::class);

    $first = $versions->save('auth.welcome', 'Welcome', welcomeHtml());
    $again = $versions->save('auth.welcome', 'Welcome', str_replace("\n", "\r\n", welcomeHtml()));
    $edited = $versions->save('auth.welcome', 'Welcome!', welcomeHtml());

    expect($again->created)->toBeFalse()
        ->and($again->version->id)->toBe($first->version->id)
        ->and($edited->version->number)->toBe(2);
});

it('rejects a save that fails the lint', function () {
    app(TemplateVersions::class)->save('auth.welcome', 'Welcome', '<p>{{ coupon }}</p>');
})->throws(LintFailed::class);

it('rejects a save for a key the app does not register', function () {
    app(TemplateVersions::class)->save('orders.shipped', 'Shipped', welcomeHtml());
})->throws(InvalidArgumentException::class, 'is not registered');

it('keeps versions immutable', function () {
    $saved = app(TemplateVersions::class)->save('auth.welcome', 'Welcome', welcomeHtml());

    $saved->version->update(['html' => '<p>changed</p>']);
})->throws(LogicException::class, 'immutable');

it('refuses to publish when the hash does not match the version', function () {
    $versions = app(TemplateVersions::class);
    $approved = $versions->save('auth.welcome', 'Welcome', welcomeHtml());
    $edited = $versions->save('auth.welcome', 'Welcome!', welcomeHtml());

    expect(fn () => $versions->publish('auth.welcome', $edited->version->number, $approved->version->content_hash))
        ->toThrow(InvalidArgumentException::class, 'Preview it again');

    expect(MailBuilder::isPublished('auth.welcome'))->toBeFalse();
});

it('publishes the approved version and rolls back to an older one', function () {
    $versions = app(TemplateVersions::class);
    $v1 = $versions->save('auth.welcome', 'Welcome v1', welcomeHtml())->version;
    $v2 = $versions->save('auth.welcome', 'Welcome v2', welcomeHtml())->version;

    $versions->publish('auth.welcome', 2, $v2->content_hash);
    expect(MailBuilder::published('auth.welcome')->number)->toBe(2);

    $versions->publish('auth.welcome', 1, strtoupper($v1->content_hash));
    expect(MailBuilder::published('auth.welcome')->number)->toBe(1)
        ->and($v1->fresh()->published_at)->not->toBeNull();
});

it('refuses to publish content that no longer matches its stored hash', function () {
    $versions = app(TemplateVersions::class);
    $version = $versions->save('auth.welcome', 'Welcome', welcomeHtml())->version;

    DB::table('email_template_versions')->where('id', $version->id)->update(['html' => str_replace('Open your account', 'Steal your account', welcomeHtml())]);

    expect(fn () => $versions->publish('auth.welcome', 1, $version->content_hash))
        ->toThrow(InvalidArgumentException::class, 'Preview it again');

    expect(MailBuilder::isPublished('auth.welcome'))->toBeFalse();
});

it('retries after a unique violation on the version number and keeps nothing from the failed attempt', function () {
    $versions = app(TemplateVersions::class);
    $versions->save('auth.welcome', 'First', welcomeHtml());
    $templateId = EmailTemplate::query()->where('key', 'auth.welcome')->value('id');
    $raced = false;

    EmailTemplateVersion::creating(function () use (&$raced, $templateId): void {
        if ($raced) {
            return;
        }

        $raced = true;
        DB::table('email_template_versions')->insert([
            'email_template_id' => $templateId,
            'number' => 2,
            'subject' => 'Competing save',
            'html' => '<p>competing</p>',
            'content_hash' => str_repeat('a', 64),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    });

    $saved = $versions->save('auth.welcome', 'Second', welcomeHtml());

    // The competing row was written inside the failed attempt's transaction, so it rolled back with it.
    expect($saved->created)->toBeTrue()
        ->and($raced)->toBeTrue()
        ->and($saved->version->subject)->toBe('Second')
        ->and($saved->version->number)->toBe(2)
        ->and(EmailTemplateVersion::query()->orderBy('number')->pluck('subject')->all())->toBe(['First', 'Second']);
});
