<?php

use App\Services\Places\GooglePlacesService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    config(['google_places.key' => 'fake-test-key', 'google_places.enabled' => true]);
    Http::preventStrayRequests();
});

test('places search uses server credentials and returns only the list fields', function () {
    Http::fake(['places.googleapis.com/*' => Http::response(['places' => [[
        'id' => 'ChIJ_test', 'displayName' => ['text' => 'Demo Shop'],
        'formattedAddress' => 'Kanpur, India',
    ]]])]);
    $rows = app(GooglePlacesService::class)->search('Demo Shop Kanpur');
    expect($rows)->toBe([['place_id' => 'ChIJ_test', 'name' => 'Demo Shop', 'address' => 'Kanpur, India']]);
    Http::assertSent(fn ($r) => $r->method() === 'POST'
        && $r->hasHeader('X-Goog-Api-Key', 'fake-test-key')
        && $r['pageSize'] === 5 && $r['textQuery'] === 'Demo Shop Kanpur');
});

test('missing configuration makes no external request', function () {
    config(['google_places.key' => null]);
    try { app(GooglePlacesService::class)->search('Demo Shop'); }
    catch (HttpException $e) { expect($e->getStatusCode())->toBe(503); Http::assertNothingSent(); return; }
    $this->fail('Expected a 503 configuration failure');
});

test('google quota errors do not expose upstream errors or credentials', function () {
    Http::fake(['places.googleapis.com/*' => Http::response(['error' => ['message' => 'secret upstream details']], 429)]);
    try { app(GooglePlacesService::class)->search('Demo Shop'); }
    catch (HttpException $e) {
        expect($e->getStatusCode())->toBe(503);
        expect($e->getMessage())->not->toContain('secret')->not->toContain('fake-test-key');
        return;
    }
    $this->fail('Expected a quota failure');
});

test('non Indian business details are refused before local location matching', function () {
    Http::fake(['places.googleapis.com/*' => Http::response([
        'id' => 'ChIJ_abroad', 'addressComponents' => [['types' => ['country'], 'shortText' => 'US']],
    ])]);
    try { app(GooglePlacesService::class)->details('ChIJ_abroad'); }
    catch (HttpException $e) { expect($e->getStatusCode())->toBe(422); return; }
    $this->fail('Expected an India-only error');
});

test('pagination links preserve filters and drop an incorrect upstream HTTP origin', function () {
    $paginator = new LengthAwarePaginator(range(1, 15), 60, 15, 2, ['path' => 'http://wrong-host.test/businesses']);
    $paginator->appends(['search' => 'Demo & Shop']);
    $html = (string) $paginator->links('pagination.growya');
    expect($html)->toContain('/businesses?search=Demo%20%26%20Shop&amp;page=3')
        ->not->toContain('wrong-host.test')->not->toContain('wire:click');
});

test('autocomplete maps Google predictions and forwards an optional billing session', function () {
    $token = '550e8400-e29b-41d4-a716-446655440000';
    Http::fake(['places.googleapis.com/*' => Http::response(['suggestions' => [
        ['placePrediction' => ['placeId' => 'ChIJ_demo', 'structuredFormat' => [
            'mainText' => ['text' => 'Demo Shop'], 'secondaryText' => ['text' => 'Kanpur, India'],
        ]]],
        ['queryPrediction' => ['text' => ['text' => 'ignore query predictions']]],
    ]])]);
    expect(app(GooglePlacesService::class)->suggest('Demo Shop', $token))->toBe([
        ['place_id' => 'ChIJ_demo', 'name' => 'Demo Shop', 'address' => 'Kanpur, India'],
    ]);
    Http::assertSent(fn ($r) => str_ends_with($r->url(), 'places:autocomplete')
        && $r['sessionToken'] === $token && $r['includedRegionCodes'] === ['in']);
});
