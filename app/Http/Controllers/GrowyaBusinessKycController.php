<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\GrowyaKycDocument;
use App\Models\GrowyaKycEvent;
use App\Models\GrowyaKycSubmission;
use App\Services\BusinessAccessService;
use App\Services\GrowyaNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class GrowyaBusinessKycController extends Controller
{
    private function adminOnly(): void
    {
        abort_unless(auth()->user()?->hasRole('super_admin', 'web'), 403);
    }

    private function ownerOnly(Business $business): void
    {
        // Business ka status (active/inactive) yahan check nahi hota: owner ko KYC karne dena chahiye
        // chahe listing abhi active na ho. Sirf active user + owner (ya super admin) allowed hai.
        abort_unless(
            auth()->check()
                && auth()->user()->status === 'active'
                && ((int) $business->owner_id === (int) auth()->id() || auth()->user()->hasRole('super_admin', 'web') || app(BusinessAccessService::class)->can(auth()->user(), $business, request()->isMethodSafe() ? 'documents.view' : 'documents.manage')),
            403
        );
    }

    private function visible(GrowyaKycSubmission $submission): void
    {
        abort_unless(auth()->user()?->hasRole('super_admin', 'web') || (int) $submission->business->owner_id === (int) auth()->id() || app(BusinessAccessService::class)->can(auth()->user(), $submission->business, 'documents.view'), 403);
    }

    public function owner(Business $business)
    {
        $this->ownerOnly($business);
        $submissions = GrowyaKycSubmission::with(['documents', 'reviewer:id,name'])->where('business_id', $business->id)->latest('id')->get();

        return view('growya-kyc.owner', compact('business', 'submissions'));
    }

    public function submit(Request $request, Business $business, GrowyaNotificationService $notify)
    {
        $this->ownerOnly($business);
        $service = app(\App\Services\GrowyaKycSubmissionService::class);
        $submission = $service->submit($request, $business);
        $service->notify($business, $submission);

        return back()->with('success', 'KYC submitted securely for review.');
    }

    public function admin(Request $request)
    {
        $this->adminOnly();
        $status = $request->validate(['status' => ['nullable', Rule::in(['pending', 'approved', 'rejected', 'all'])]])['status'] ?? 'pending';
        $query = GrowyaKycSubmission::with(['business:id,name,owner_id', 'submitter:id,name'])->latest('id');
        if ($status !== 'all') {
            $query->where('status', $status);
        }
        $submissions = $query->paginate(20)->withQueryString();

        return view('growya-kyc.admin', compact('submissions', 'status'));
    }

    public function adminShow(GrowyaKycSubmission $submission)
    {
        $this->adminOnly();
        $submission->load(['business', 'documents', 'submitter:id,name', 'reviewer:id,name', 'events.actor:id,name']);

        return view('growya-kyc.review', compact('submission'));
    }

    public function review(Request $request, GrowyaKycSubmission $submission, GrowyaNotificationService $notify)
    {
        $this->adminOnly();
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'reason' => ['required_if:decision,rejected', 'nullable', 'string', 'min:5', 'max:2000'],
            'reverify_by' => ['nullable', 'date', 'after:today'],
        ]);
        DB::transaction(function () use ($submission, $data) {
            $locked = GrowyaKycSubmission::whereKey($submission->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages(['decision' => 'This submission is already reviewed.']);
            }
            if (! $locked->documents()->exists()) {
                throw ValidationException::withMessages(['decision' => 'No documents uploaded.']);
            }
            $locked->update([
                'status' => $data['decision'],
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'review_reason' => $data['reason'] ?? null,
                'reverify_by' => $data['decision'] === 'approved' ? ($data['reverify_by'] ?? null) : null,
            ]);
            GrowyaKycEvent::create(['submission_id' => $locked->id, 'actor_id' => auth()->id(), 'action' => $data['decision'], 'reason' => $data['reason'] ?? null]);
        }, 3);

        $business = $submission->business;
        $message = 'KYC review for '.$business->name.': '.$data['decision'].'.';
        if ($data['decision'] === 'rejected' && ! empty($data['reason'])) {
            // Owner ko wajah notification mein hi dikh jaye.
            $message .= ' Reason: '.Str::limit($data['reason'], 200);
        }
        $notify->send([(int) $business->owner_id], 'business_kyc_reviewed', 'Business KYC '.ucfirst($data['decision']), $message, route('growya.kyc.owner', $business, false), $submission->business_id);

        return back()->with('success', 'Review saved.');
    }

    public function download(GrowyaKycSubmission $submission, GrowyaKycDocument $document)
    {
        $this->visible($submission);
        abort_unless((int) $document->submission_id === (int) $submission->id, 404);
        abort_unless(Storage::disk('local')->exists($document->file_path), 404);

        return Storage::disk('local')->download($document->file_path, $document->original_name);
    }
}
