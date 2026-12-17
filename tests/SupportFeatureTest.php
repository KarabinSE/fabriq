<?php

namespace Karabin\Fabriq\Tests;

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\View;
use Karabin\Fabriq\Mail\SupportReport;

class SupportFeatureTest extends AdminUserTestCase
{
    /** @test **/
    public function it_sends_the_support_description_and_attaches_diagnostics()
    {
        Mail::fake();

        $diagnostics = [
            'route' => [
                'routeName' => 'pages.edit',
                'path' => '/admin/pages',
            ],
            'browser' => ['language' => 'sv-SE'],
            'longValue' => str_repeat('x', 300),
            'axiosErrors' => [
                [
                    'status' => 500,
                    'code' => 'ERR_BAD_RESPONSE',
                    'method' => 'GET',
                    'url' => '/api/pages',
                ],
            ],
        ];
        $axiosErrors = $diagnostics['axiosErrors'];
        $submittedDiagnostics = $diagnostics;
        unset($diagnostics['axiosErrors']);

        $expectedDiagnosticsAttachment = json_encode(
            $diagnostics,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        );
        $expectedAxiosErrorsAttachment = json_encode(
            $axiosErrors,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        );

        $response = $this->json('POST', route('support'), [
            'description' => 'I cannot save my page.',
            'diagnostics' => $submittedDiagnostics,
        ]);

        $response->assertNoContent();
        $this->assertContains(
            realpath(__DIR__.'/../resources/fabriq/views'),
            View::getFinder()->getPaths(),
        );

        Mail::assertQueued(SupportReport::class, function (SupportReport $mail) use ($diagnostics, $axiosErrors, $expectedDiagnosticsAttachment, $expectedAxiosErrorsAttachment) {
            $rendered = $mail->render();

            $this->assertSame('I cannot save my page.', $mail->description);
            $this->assertSame($diagnostics, $mail->diagnostics);
            $this->assertSame($axiosErrors, $mail->axiosErrors);
            $this->assertTrue($mail->hasTo(config('fabriq.support.recipient')));
            $this->assertTrue($mail->hasReplyTo('albin@infab.io'));
            $this->assertTrue($mail->hasAttachedData($expectedDiagnosticsAttachment, 'support-diagnostics.json', [
                'mime' => 'application/json',
            ]));
            $this->assertTrue($mail->hasAttachedData($expectedAxiosErrorsAttachment, 'support-axios-errors.json', [
                'mime' => 'application/json',
            ]));
            $this->assertStringContainsString('I cannot save my page.', $rendered);
            $this->assertStringContainsString('support-diagnostics.json', $rendered);
            $this->assertStringContainsString('support-axios-errors.json', $rendered);
            $this->assertStringNotContainsString(str_repeat('x', 300), $rendered);

            return true;
        });
    }

    /** @test **/
    public function it_rejects_support_reports_without_a_description()
    {
        Mail::fake();

        $response = $this->json('POST', route('support'), [
            'description' => '',
            'diagnostics' => [],
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('description');
        Mail::assertNothingQueued();
    }

    /** @test **/
    public function it_rejects_non_array_axios_errors()
    {
        Mail::fake();

        $response = $this->json('POST', route('support'), [
            'description' => 'I cannot save my page.',
            'diagnostics' => ['axiosErrors' => 'invalid'],
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('diagnostics.axiosErrors');
        Mail::assertNothingQueued();
    }
}
