<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCitizenRequest;
use App\Models\CitizenRequest;
use App\Notifications\CitizenRequestReceived;
use App\Support\Privacy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CitizenRequestController extends Controller
{
    public function create(): View
    {
        return view('public.citizen.form', ['intakeReady' => Privacy::ready(), 'policy' => Privacy::settings()]);
    }

    public function store(StoreCitizenRequest $request): RedirectResponse
    {
        abort_unless(Privacy::ready(), 503, __('Citizen intake is not yet enabled. The owner must approve the privacy notice and operational policy.'));
        $path = $request->hasFile('attachment') ? $request->file('attachment')->store('citizen-attachments', 'local') : null;
        try {
            $citizenRequest = DB::transaction(function () use ($request, $path) {
                $record = CitizenRequest::create($request->safe()->except(['attachment', 'consent', 'website']) + [
                    'reference_number' => 'WO-'.strtoupper(bin2hex(random_bytes(10))),
                    'attachment_path' => $path,
                    'status' => 'new',
                    'privacy_consent_at' => now(),
                    'privacy_notice_version' => Privacy::settings()['privacy_version'],
                    'received_at' => now(),
                ]);
                $record->updates()->create(['old_status' => null, 'new_status' => 'new', 'note' => 'Request received by the ward office.', 'visibility' => 'internal']);

                return $record;
            });
        } catch (\Throwable $exception) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }
        $notificationFailed = false;
        if ($notificationEmail = Privacy::settings()['notification_email']) {
            try {
                Notification::route('mail', $notificationEmail)
                    ->notify(new CitizenRequestReceived($citizenRequest->id, $citizenRequest->reference_number));
            } catch (\Throwable $exception) {
                $notificationFailed = true;
                Log::warning('Ward office notification delivery failed; request remains available in office dashboard.', ['request_id' => $citizenRequest->id]);
            }
        }

        return redirect()->route('citizen.confirmation')
            ->with('citizen_reference', $citizenRequest->reference_number)
            ->with('notification_failed', $notificationFailed);
    }

    public function confirmation(Request $request): Response
    {
        $reference = $request->session()->pull('citizen_reference');
        abort_unless($reference, 404);

        return response()->view('public.citizen.confirmation', compact('reference'))->header('Cache-Control', 'no-store, private')->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
