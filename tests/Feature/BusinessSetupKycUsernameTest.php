<?php

use App\Models\Business;
use App\Models\Country;
use App\Models\State;
use App\Models\City;
use App\Models\User;
use App\Models\GrowyaKycSubmission;
use App\Services\GrowyaKycSubmissionService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');
    $this->owner = User::factory()->create(['status' => 'active']);
    $country = Country::forceCreate(['name' => 'India', 'iso_code' => 'IND', 'is_active' => true]);
    $state = State::forceCreate(['name' => 'Uttar Pradesh', 'country_id' => $country->id, 'is_active' => true]);
    $city = City::forceCreate(['name' => 'Kanpur', 'state_id' => $state->id, 'is_active' => true]);
    $this->setupBody = ['name' => 'Setup Fixture', 'business_username' => 'setup-fixture', 'state_id' => $state->id, 'city_id' => $city->id];
    Sanctum::actingAs($this->owner, ['growya']);
});

function onboardingRequest($test, array $extra = [])
{
    return Business::withoutEvents(fn () => $test->postJson('/api/v1/businesses', array_merge($test->setupBody, $extra)));
}

function onboardingFiles(): array
{
    return ['owner_identity' => UploadedFile::fake()->create('identity.pdf', 10, 'application/pdf'),
        'address_proof' => UploadedFile::fake()->create('address.pdf', 10, 'application/pdf')];
}

test('business setup skips KYC without producing empty submissions', function () {
    onboardingRequest($this, ['business_username' => 'My-Shop', 'submit_kyc' => false])->assertCreated();
    $business = Business::firstOrFail();
    expect($business->business_username)->toBe('my-shop');
    expect($business->verification_status)->toBe('pending');
    expect($business->public_share_url)->toEndWith('/biz/my-shop');
    $this->assertDatabaseCount('growya_kyc_submissions', 0);
});

test('two setup documents use existing private KYC tables and the later upload flow still works', function () {
    onboardingRequest($this, ['submit_kyc' => true, 'legal_name' => 'Legal Merchant', 'entity_type' => 'proprietorship', 'declaration' => true, 'documents' => onboardingFiles()])->assertCreated();
    $business = Business::firstOrFail();
    $submission = GrowyaKycSubmission::with('documents')->firstOrFail();
    expect($submission->business_id)->toBe($business->id);
    expect($submission->status)->toBe('pending');
    expect($submission->documents)->toHaveCount(2);
    foreach ($submission->documents as $doc) {
        Storage::disk('local')->assertExists($doc->file_path);
        Storage::disk('public')->assertMissing($doc->file_path);
    }
    $this->getJson('/api/v1/businesses/'.$business->id.'/kyc')->assertOk()->assertJsonCount(1, 'data.submissions');
    $this->postJson('/api/v1/businesses/'.$business->id.'/kyc', ['legal_name'=>'Legal Merchant','entity_type'=>'proprietorship','declaration'=>true,'documents'=>onboardingFiles()])->assertUnprocessable();
    $this->assertDatabaseCount('growya_kyc_submissions', 1);
});

test('invalid optional KYC is rejected before a business or files are created', function () {
    onboardingRequest($this, ['submit_kyc' => true, 'legal_name' => 'Legal Merchant', 'entity_type' => 'proprietorship', 'documents' => onboardingFiles()])->assertUnprocessable()->assertJsonValidationErrors('declaration');
    $this->assertDatabaseCount('businesses', 0);
    expect(Storage::disk('local')->allFiles())->toBeEmpty();
});

test('a merchant who skipped setup KYC can submit using the original endpoint later', function () {
    onboardingRequest($this)->assertCreated();
    $business = Business::firstOrFail();
    $this->postJson('/api/v1/businesses/'.$business->id.'/kyc', ['legal_name'=>'Legal Merchant','entity_type'=>'proprietorship','declaration'=>true,'documents'=>onboardingFiles()])->assertOk();
    $this->assertDatabaseCount('growya_kyc_submissions', 1);
});

test('duplicate username is refused and the saved username cannot be erased or changed', function () {
    onboardingRequest($this)->assertCreated();
    onboardingRequest($this)->assertUnprocessable()->assertJsonValidationErrors('business_username');
    $business = Business::firstOrFail();
    Business::withoutEvents(fn () => $this->putJson('/api/v1/businesses/'.$business->id, array_merge($this->setupBody, ['business_username'=>'changed-name'])))->assertUnprocessable()->assertJsonValidationErrors('business_username');
    Business::withoutEvents(fn () => $this->putJson('/api/v1/businesses/'.$business->id, array_merge($this->setupBody, ['business_username'=>null])))->assertOk();
    expect($business->fresh()->business_username)->toBe('setup-fixture');
});

test('pending business cannot be resolved publicly but approved active business can', function () {
    onboardingRequest($this)->assertCreated();
    $business = Business::firstOrFail();
    $this->get('/biz/setup-fixture')->assertNotFound();
    $this->getJson('/api/v1/business-by-username/setup-fixture')->assertNotFound();
    $business->updateQuietly(['verification_status'=>'approved']);
    $this->get('/biz/setup-fixture')->assertRedirect(route('public.business.home', $business->slug));
    $this->getJson('/api/v1/business-by-username/SETUP-FIXTURE')->assertOk()->assertJsonPath('data.id', $business->id)->assertJsonMissingPath('data.documents');
    $business->updateQuietly(['status'=>'inactive']);
    $this->get('/biz/setup-fixture')->assertNotFound();
});

test('more than two documents during setup is refused before saving', function () {
    $files = onboardingFiles();
    $files['pan'] = UploadedFile::fake()->create('pan.pdf', 10, 'application/pdf');
    onboardingRequest($this, ['submit_kyc'=>true,'legal_name'=>'Legal Merchant','entity_type'=>'proprietorship','declaration'=>true,'documents'=>$files])->assertUnprocessable()->assertJsonValidationErrors('documents');
    $this->assertDatabaseCount('businesses', 0);
});

test('a KYC database failure rolls back business creation and cleans private files', function () {
    \Illuminate\Support\Facades\Event::listen('eloquent.creating: App\\Models\\GrowyaKycDocument', function () { throw new \RuntimeException('Simulated document write failure'); });
    onboardingRequest($this, ['submit_kyc'=>true,'legal_name'=>'Legal Merchant','entity_type'=>'proprietorship','declaration'=>true,'documents'=>onboardingFiles()])->assertStatus(500);
    $this->assertDatabaseCount('businesses', 0);
    $this->assertDatabaseCount('growya_kyc_submissions', 0);
    expect(Storage::disk('local')->allFiles())->toBeEmpty();
});

test('an empty second file slot does not make the optional second document required', function () {
    onboardingRequest($this, ['submit_kyc'=>true,'legal_name'=>'Legal Merchant','entity_type'=>'proprietorship','declaration'=>true,'documents'=>[
        'owner_identity'=>UploadedFile::fake()->create('identity.pdf',10,'application/pdf'), 'address_proof'=>null,
    ]])->assertCreated();
    $this->assertDatabaseCount('growya_kyc_documents', 1);
});
