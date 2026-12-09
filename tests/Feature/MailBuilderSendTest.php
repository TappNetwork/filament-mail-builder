<?php

use Illuminate\Support\Facades\Mail;
use Tapp\FilamentMailBuilder\Facades\MailBuilder;
use Tapp\FilamentMailBuilder\Mail\TemplateMailable;
use Tapp\FilamentMailBuilder\Preview\TemplatePreviewer;
use Tapp\FilamentMailBuilder\Rendering\VariableInterpolator;
use Tapp\FilamentMailBuilder\Templates\MailTemplate;
use Tapp\FilamentMailBuilder\Templates\TemplateRegistry;
use Tapp\FilamentMailBuilder\Templates\TemplateVersions;
use Workbench\App\Mail\WelcomeEmail;

function publishWelcome(string $subject = 'Welcome {{ first_name }}'): void
{
    $versions = app(TemplateVersions::class);
    $live = $versions->save('auth.welcome', $subject, welcomeHtml())->version;
    $versions->publish('auth.welcome', $live->number, $live->content_hash);
}

/**
 * @param  array<string, string>  $data
 */
function welcomeWithData(array $data): MailTemplate
{
    return new class($data) implements MailTemplate
    {
        public function __construct(private array $values) {}

        public static function key(): string
        {
            return WelcomeEmail::key();
        }

        public static function name(): string
        {
            return WelcomeEmail::name();
        }

        public static function description(): string
        {
            return WelcomeEmail::description();
        }

        public static function variables(): array
        {
            return WelcomeEmail::variables();
        }

        public function data(): array
        {
            return $this->values;
        }
    };
}

it('sends the published version, not a newer draft, with escaped values', function () {
    Mail::fake();
    $versions = app(TemplateVersions::class);
    $live = $versions->save('auth.welcome', 'Welcome {{ first_name }}', welcomeHtml())->version;
    $versions->publish('auth.welcome', $live->number, $live->content_hash);
    $versions->save('auth.welcome', 'Draft subject', welcomeHtml());

    MailBuilder::send(new WelcomeEmail('Jordan <img src=x>', 'Acme Health', 'https://example.com/app'), 'jordan@example.com');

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

    MailBuilder::mailable(new WelcomeEmail('Jordan', 'Acme Health', 'https://example.com/app'));
})->throws(InvalidArgumentException::class, 'has no published version');

it('puts the subject on the wire as written, without html escaping', function () {
    $versions = app(TemplateVersions::class);
    $live = $versions->save('auth.welcome', 'Q&A with {{ company }} <team>', welcomeHtml())->version;
    $versions->publish('auth.welcome', $live->number, $live->content_hash);

    MailBuilder::send(new WelcomeEmail('Jordan', 'R&D', 'https://example.com/app'), 'jordan@example.com');

    $message = app('mail.manager')->mailer('array')->getSymfonyTransport()->messages()->last()->getOriginalMessage();

    expect($message->getSubject())->toBe('Q&A with R&D <team>')
        ->and($message->getHtmlBody())->toContain('Hello Jordan');
});

it('sends plain values with no preview highlight or variable markers', function () {
    publishWelcome();
    fakeScreenshots();
    $template = new WelcomeEmail('Jordan', 'Acme Health', 'https://example.com/app');

    MailBuilder::send($template, 'jordan@example.com');

    $message = app('mail.manager')->mailer('array')->getSymfonyTransport()->messages()->last()->getOriginalMessage();
    $preview = app(TemplatePreviewer::class)->preview(app(TemplateRegistry::class)->get('auth.welcome'), 'Welcome {{ first_name }}', welcomeHtml());

    expect($preview->rendered->html)->toContain(VariableInterpolator::HIGHLIGHT_ATTRIBUTE)
        ->and($message->getHtmlBody())->toContain('Hello Jordan')
        ->and($message->getHtmlBody())->not->toContain(VariableInterpolator::HIGHLIGHT_ATTRIBUTE)
        ->and($message->getHtmlBody())->not->toContain(VariableInterpolator::HIGHLIGHT_STYLE)
        ->and($message->getHtmlBody())->not->toContain('{{')
        ->and($message->getTextBody())->not->toContain('{{')
        ->and(MailBuilder::render($template)->html)->not->toContain(VariableInterpolator::HIGHLIGHT_ATTRIBUTE);
});

it('refuses to send when data() leaves out a declared variable', function () {
    publishWelcome();

    MailBuilder::mailable(welcomeWithData(['first_name' => 'Jordan', 'company' => 'Acme Health']));
})->throws(LogicException::class, 'Missing: action_url. Undeclared: none.');

it('refuses to send when data() returns an undeclared variable', function () {
    publishWelcome();

    MailBuilder::mailable(welcomeWithData(['first_name' => 'Jordan', 'company' => 'Acme Health', 'action_url' => 'https://example.com/app', 'ssn' => '123']));
})->throws(LogicException::class, 'Missing: none. Undeclared: ssn.');

it('refuses to send a template class that is not registered', function () {
    publishWelcome();
    config()->set('filament-mail-builder.templates', []);

    MailBuilder::mailable(new WelcomeEmail('Jordan', 'Acme Health', 'https://example.com/app'));
})->throws(InvalidArgumentException::class, 'is not registered');
