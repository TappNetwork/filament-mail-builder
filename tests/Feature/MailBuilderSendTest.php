<?php

use Illuminate\Support\Facades\Mail;
use Tapp\FilamentMailBuilder\Facades\MailBuilder;
use Tapp\FilamentMailBuilder\Mail\TemplateMailable;
use Tapp\FilamentMailBuilder\Templates\TemplateVersions;

it('sends the published version, not a newer draft, with escaped values', function () {
    Mail::fake();
    $versions = app(TemplateVersions::class);
    $live = $versions->save('auth.welcome', 'Welcome {{ first_name }}', welcomeHtml())->version;
    $versions->publish('auth.welcome', $live->number, $live->content_hash);
    $versions->save('auth.welcome', 'Draft subject', welcomeHtml());

    MailBuilder::send('auth.welcome', 'jordan@example.com', [
        'first_name' => 'Jordan <img src=x>',
        'company' => 'Acme Health',
        'action_url' => 'https://example.com/app',
    ]);

    Mail::assertSent(TemplateMailable::class, function (TemplateMailable $mail) {
        expect($mail->hasTo('jordan@example.com'))->toBeTrue()
            ->and($mail->version->number)->toBe(1)
            ->and($mail->rendered->subject)->toBe('Welcome Jordan <img src=x>')
            ->and($mail->rendered->html)->toContain('Hello Jordan &lt;img src=x&gt;')
            ->and($mail->rendered->html)->toContain('href="https://example.com/app"')
            ->and($mail->rendered->text)->toContain('Hello Jordan <img src=x>');

        return true;
    });
});

it('refuses to send a template with no published version', function () {
    app(TemplateVersions::class)->save('auth.welcome', 'Welcome', welcomeHtml());

    MailBuilder::mailable('auth.welcome');
})->throws(InvalidArgumentException::class, 'has no published version');

it('puts the subject on the wire as written, without html escaping', function () {
    $versions = app(TemplateVersions::class);
    $live = $versions->save('auth.welcome', 'Q&A with {{ company }} <team>', welcomeHtml())->version;
    $versions->publish('auth.welcome', $live->number, $live->content_hash);

    MailBuilder::send('auth.welcome', 'jordan@example.com', [
        'first_name' => 'Jordan',
        'company' => 'R&D',
        'action_url' => 'https://example.com/app',
    ]);

    $message = app('mail.manager')->mailer('array')->getSymfonyTransport()->messages()->last()->getOriginalMessage();

    expect($message->getSubject())->toBe('Q&A with R&D <team>')
        ->and($message->getHtmlBody())->toContain('Hello Jordan');
});
