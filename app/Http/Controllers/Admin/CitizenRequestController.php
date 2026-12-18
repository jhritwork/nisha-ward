<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateCitizenRequest;
use App\Models\AuditLog;
use App\Models\CitizenRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CitizenRequestController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->session()->get('citizen_request_filters', []);
        $requests = CitizenRequest::query()
            ->when($filters['q'] ?? null, fn ($q, $search) => $q->where(fn ($query) => $query->where('reference_number', 'like', '%'.$search.'%')->orWhere('citizen_name', 'like', '%'.$search.'%')->orWhere('mobile', 'like', '%'.$search.'%')))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['category'] ?? null, fn ($q, $category) => $q->where('category', $category))
            ->latest('received_at')->paginate(20);

        return view('admin.requests.index', compact('requests', 'filters'));
    }

    public function filter(Request $request): RedirectResponse
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in(CitizenRequest::STATUSES)],
            'category' => ['nullable', Rule::in(CitizenRequest::CATEGORIES)],
        ]);
        $request->session()->put('citizen_request_filters', $request->boolean('clear') ? [] : $filters);

        return redirect()->route('admin.requests.index');
    }

    public function show(CitizenRequest $citizenRequest): View
    {
        AuditLog::record('request.viewed', $citizenRequest);
        $citizenRequest->load('updates.user');

        return view('admin.requests.show', compact('citizenRequest'));
    }

    public function update(UpdateCitizenRequest $request, CitizenRequest $citizenRequest): RedirectResponse
    {
        DB::transaction(function () use ($request, $citizenRequest) {
            $record = CitizenRequest::whereKey($citizenRequest->id)->lockForUpdate()->firstOrFail();
            $oldStatus = $record->status;
            $newStatus = $request->input('status');
            if ($oldStatus === $newStatus && ! $request->filled('note')) {
                throw ValidationException::withMessages(['note' => __('Add a remark or change the status before saving.')]);
            }
            $record->updates()->create([
                'user_id' => $request->user()->id,
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'note' => $request->input('note'),
                'visibility' => $request->input('visibility'),
            ]);
            $record->update(['status' => $newStatus, 'resolved_at' => in_array($newStatus, ['resolved', 'closed'], true) ? ($record->resolved_at ?? now()) : null]);
            AuditLog::record($oldStatus !== $newStatus ? 'request.status_changed' : 'request.remark_added', $record);
        });

        return back()->with('success', __('Request updated. Citizen-facing remarks are for staff to communicate manually; nothing is published or sent automatically.'));
    }

    public function attachment(CitizenRequest $citizenRequest): StreamedResponse
    {
        abort_unless($citizenRequest->attachment_path && Storage::disk('local')->exists($citizenRequest->attachment_path), 404);
        AuditLog::record('request.attachment_downloaded', $citizenRequest);

        return Storage::disk('local')->download($citizenRequest->attachment_path, 'request-photo.'.pathinfo($citizenRequest->attachment_path, PATHINFO_EXTENSION), ['Cache-Control' => 'no-store, private', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function destroy(Request $request, CitizenRequest $citizenRequest): RedirectResponse
    {
        Gate::authorize('delete-citizen-data');
        $request->validate(['confirm_delete' => ['required', 'accepted'], 'confirm_reference' => ['required', Rule::in([$citizenRequest->reference_number])]]);
        DB::transaction(function () use ($citizenRequest) {
            if ($citizenRequest->attachment_path) {
                Storage::disk('local')->delete($citizenRequest->attachment_path);
            }
            AuditLog::record('request.permanently_deleted', $citizenRequest);
            $citizenRequest->delete();
        });

        return redirect()->route('admin.requests.index')->with('success', __('Request, remarks and private attachment deleted from this installation. The operator must also apply the approved backup-retention process.'));
    }
}
