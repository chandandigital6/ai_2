<?php

namespace App\Services;

use App\Models\Business;
use App\Models\GrowyaKycDocument;
use App\Models\GrowyaKycEvent;
use App\Models\GrowyaKycSubmission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class GrowyaKycSubmissionService
{
    public function validateData(Request $request, int $maximumDocuments = 5): array
    {
        $input = $request->all();
        if (isset($input['documents']) && is_array($input['documents'])) {
            $input['documents'] = array_filter($input['documents'], fn ($file) => $file !== null);
        }
        $data = \Illuminate\Support\Facades\Validator::make($input, [
            'legal_name' => ['required', 'string', 'max:255'],
            'entity_type' => ['required', Rule::in(['proprietorship', 'partnership', 'llp', 'private_limited', 'other'])],
            'documents' => ['required', 'array', 'min:1', 'max:'.$maximumDocuments],
            'documents.*' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'expires_on' => ['nullable', 'array'],
            'expires_on.*' => ['nullable', 'date', 'after:today'],
            'declaration' => ['accepted'],
        ])->validate();
        $allowed = ['gst_certificate', 'pan', 'business_registration', 'owner_identity', 'address_proof'];
        $uploads = array_filter((array) $request->file('documents', []), fn ($file) => $file !== null);
        foreach ($uploads as $type => $file) {
            if (! in_array($type, $allowed, true)) {
                throw ValidationException::withMessages(['documents' => 'Unsupported document type.']);
            }
        }
        return $data;
    }

    // Callers authorize the business operation before invoking this shared writer.
    public function submit(Request $request, Business $business, int $maximumDocuments = 5, array &$newPaths = []): GrowyaKycSubmission
    {
        $data = $this->validateData($request, $maximumDocuments);
        $uploads = array_filter((array) $request->file('documents', []), fn ($file) => $file !== null);
        // Declaration ka proof: kisne, kab aur kis IP se accept kiya (extra column ki zaroorat nahi).
        $declaration = 'Owner confirmed document authenticity | user #'.auth()->id().' | '.now()->toIso8601String().' | IP '.$request->ip();

        $paths = [];
        try {
            // Hold the business row so simultaneous submissions cannot create two pending reviews.
            $submission = DB::transaction(function () use ($business, $data, $uploads, $declaration, &$paths, &$newPaths) {
                Business::whereKey($business->id)->lockForUpdate()->firstOrFail();
                if (GrowyaKycSubmission::where('business_id', $business->id)->where('status', 'pending')->exists()) {
                    throw ValidationException::withMessages(['documents' => 'A KYC request is already pending review.']);
                }
                $previous = GrowyaKycSubmission::with('documents')->where('business_id', $business->id)->latest('id')->first();

                $submission = GrowyaKycSubmission::create([
                    'business_id' => $business->id,
                    'submitted_by' => auth()->id(),
                    'legal_name' => trim($data['legal_name']),
                    'entity_type' => $data['entity_type'],
                    'status' => 'pending',
                    'declaration' => $declaration,
                ]);
                foreach ($uploads as $type => $file) {
                    $path = $file->store('growya-kyc/'.$business->id.'/'.$submission->id, 'local');
                    if (! $path) {
                        throw new \RuntimeException('Private document storage failed.');
                    }
                    $paths[] = $path;
                    $newPaths[] = $path;
                    GrowyaKycDocument::create([
                        'submission_id' => $submission->id,
                        'document_type' => $type,
                        'file_path' => $path,
                        'original_name' => mb_substr(basename($file->getClientOriginalName()), 0, 255),
                        'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                        'file_size' => $file->getSize(),
                        'expires_on' => data_get($data, 'expires_on.'.$type),
                    ]);
                }

                // Reverification: pichla KYC approved tha to jo documents naye upload nahi hue,
                // wo (expire na hue ho to) saath carry-over hote hain. Rejected submission ke documents
                // carry-over nahi hote, kyunki admin ne unhe reject kiya tha.
                $carried = 0;
                if ($previous && $previous->status === 'approved') {
                    foreach ($previous->documents as $old) {
                        if (isset($uploads[$old->document_type])) {
                            continue;
                        }
                        if ($old->expires_on && now()->gt($old->expires_on)) {
                            continue;
                        }
                        if (! Storage::disk('local')->exists($old->file_path)) {
                            continue;
                        }
                        GrowyaKycDocument::create([
                            'submission_id' => $submission->id,
                            'document_type' => $old->document_type,
                            'file_path' => $old->file_path, // same private file; $paths me nahi, to rollback par delete nahi hogi
                            'original_name' => $old->original_name,
                            'mime_type' => $old->mime_type,
                            'file_size' => $old->file_size,
                            'expires_on' => $old->expires_on,
                        ]);
                        $carried++;
                    }
                }

                GrowyaKycEvent::create([
                    'submission_id' => $submission->id,
                    'actor_id' => auth()->id(),
                    'action' => 'submitted',
                    'reason' => $carried > 0 ? $carried.' previously approved document(s) carried over.' : null,
                ]);

                return $submission;
            });
        } catch (\Throwable $e) {
            foreach ($paths as $path) {
                Storage::disk('local')->delete($path);
            }
            throw $e;
        }
        return $submission;
    }

    public function notify(Business $business, GrowyaKycSubmission $submission): void
    {
        try {
            $notify = app(GrowyaNotificationService::class);
            $notify->send($notify->superAdmins(), 'business_kyc_submitted', 'New KYC submission', $business->name.' submitted KYC documents for review.', route('growya.kyc.admin.show', $submission, false), $business->id);
        } catch (\Throwable $e) {
            report($e); // A delivery failure must not turn an already-saved KYC into a duplicate retry.
        }
    }
}
