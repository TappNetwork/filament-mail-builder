<?php

use Illuminate\Support\Facades\Mail;
use Tapp\FilamentMailBuilder\Facades\MailBuilder;
use Tapp\FilamentMailBuilder\Mail\TemplateMailable;
use Tapp\FilamentMailBuilder\Models\EmailTemplate;

it('sends a mailable from a template key with filled values', function () {
    Mail::fake();

    EmailTemplate::factory()->create([
        'key' => 'auth.welcome',
        'subject' => 'Welcome {{ first_name }}',
    ]);

    MailBuilder::send('auth.welcome', 'jordan@example.com', [
        'first_name' => 'Jordan',
        'company' => 'DE Health Force',
    ]);

    Mail::assertSent(TemplateMailable::class, function (TemplateMailable $mail) {
        expect($mail->hasTo('jordan@example.com'))->toBeTrue()
            ->and($mail->rendered['subject'])->toBe('Welcome Jordan')
            ->and($mail->rendered['html'])->toContain('Hello Jordan')
            ->and($mail->rendered['html'])->toContain('DE Health Force')
            ->and($mail->rendered['text'])->toContain('Jordan');

        return true;
    });
});
