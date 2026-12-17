<?php

namespace Karabin\Fabriq\Http\Controllers\Api\Fabriq;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Mail;
use Karabin\Fabriq\Http\Controllers\Controller;
use Karabin\Fabriq\Http\Requests\SupportRequest;
use Karabin\Fabriq\Mail\SupportReport;

class SupportController extends Controller
{
    public function __invoke(SupportRequest $request): Response
    {
        $validated = $request->validated();
        $replyToEmail = data_get($request->user(), 'email');

        if (! \is_string($replyToEmail) || \filter_var($replyToEmail, FILTER_VALIDATE_EMAIL) === false) {
            abort(401);
        }

        $axiosErrors = $validated['diagnostics']['axiosErrors'] ?? [];
        unset($validated['diagnostics']['axiosErrors']);

        Mail::to(config('fabriq.support.recipient'))
            ->queue(new SupportReport(
                $validated['description'],
                $validated['diagnostics'],
                $axiosErrors,
                $replyToEmail,
            ));

        return response()->noContent();
    }
}
