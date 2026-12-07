@php
    $setupDocTypes = [
        'owner_identity' => 'Owner Identity',
        'address_proof' => 'Address Proof',
        'pan' => 'PAN Document',
        'gst_certificate' => 'GST Certificate',
        'business_registration' => 'Business Registration',
    ];
@endphp
<section data-setup-kyc class="space-y-4 rounded-xl border p-4 dark:border-zinc-700">
    <h2 class="font-bold">KYC documents (optional)</h2>
    <p class="text-sm text-zinc-500">You can upload up to two documents now, or skip and use Business KYC later.
        Documents are private and reviewed separately from your business application.</p>
    <label class="flex items-center gap-2"><input data-kyc-toggle type="checkbox" name="submit_kyc" value="1"
            @checked(old('submit_kyc'))> Upload KYC now</label>
    <fieldset data-kyc-fields disabled class="space-y-4">
        <label class="block">Legal business name<input data-kyc-required name="legal_name" maxlength="255"
                value="{{ old('legal_name') }}"
                class="mt-1 block w-full rounded-xl border px-3 py-2 dark:bg-zinc-900"></label>
        <label class="block">Entity type<select data-kyc-required name="entity_type"
                class="mt-1 block w-full rounded-xl border px-3 py-2 dark:bg-zinc-900">
                <option value="">Select entity type</option>
                @foreach (['proprietorship' => 'Proprietorship', 'partnership' => 'Partnership', 'llp' => 'LLP', 'private_limited' => 'Private Limited', 'other' => 'Other'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('entity_type') === $value)>{{ $label }}</option>
                @endforeach
            </select></label>
        @foreach ([1, 2] as $slot)
            <div data-kyc-slot class="grid gap-3 md:grid-cols-2">
                <label>Document {{ $slot }} type<select data-kyc-type
                        class="mt-1 block w-full rounded-xl border px-3 py-2 dark:bg-zinc-900">
                        @foreach ($setupDocTypes as $value => $label)
                            <option value="{{ $value }}" @selected($value === ($slot === 1 ? 'owner_identity' : 'address_proof'))>{{ $label }}
                            </option>
                        @endforeach
                    </select></label>
                <label>Document {{ $slot }}
                    {{ $slot === 1 ? '(required if uploading now)' : '(optional)' }}<input data-kyc-file
                        @if ($slot === 1) data-kyc-required @endif type="file"
                        name="documents[{{ $slot === 1 ? 'owner_identity' : 'address_proof' }}]"
                        accept=".pdf,.jpg,.jpeg,.png,.webp" class="mt-1 block w-full rounded-xl border p-2"></label>
            </div>
        @endforeach
        <p class="text-xs text-zinc-500">PDF, JPG, JPEG, PNG or WebP. Maximum 5 MB per document. Choose different types
            for the two files. Files must be reselected after a validation error.</p>
        <label class="flex items-start gap-2"><input data-kyc-required type="checkbox" name="declaration" value="1"
                @checked(old('declaration'))> I confirm these documents are authentic and I am authorized to submit
            them.</label>
    </fieldset>
    <button data-kyc-skip type="button" class="text-sm underline">Skip KYC for now</button>
</section>
