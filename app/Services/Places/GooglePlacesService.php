<?php

namespace App\Services\Places;

use App\Models\City;
use App\Models\Country;
use App\Models\State;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class GooglePlacesService
{
    private function call(string $path, string $fields, ?array $body = null, array $query = []): array
    {
        abort_unless(config('google_places.enabled') && config('google_places.key'), 503,
            'Google business search is not configured. You can enter details manually.');
        try {
            $http = Http::acceptJson()->connectTimeout(5)->timeout(15)->withHeaders([
                'X-Goog-Api-Key' => config('google_places.key'),
                'X-Goog-FieldMask' => $fields,
            ]);
            $url = 'https://places.googleapis.com/v1/'.$path;
            $response = $body === null
                ? $http->get($url, array_merge(['languageCode' => config('google_places.language')], $query))
                : $http->post($url, $body);
        } catch (ConnectionException $e) {
            // Do not log the outgoing request, which carries the server API key.
            abort(503, 'Google business search is temporarily unavailable. Please try again.');
        }
        abort_if($response->status() === 429, 503, 'Google search quota is unavailable. Try again later.');
        abort_if($response->status() === 404, 404, 'The selected Google business could not be found.');
        abort_unless($response->successful(), 502, 'Google business search failed. Please check the server configuration.');

        return $response->json() ?? [];
    }

    public function search(string $query): array
    {
        $result = $this->call('places:searchText', 'places.id,places.displayName,places.formattedAddress', [
            'textQuery' => $query,
            'languageCode' => config('google_places.language'),
            'regionCode' => 'IN',
            'pageSize' => 5,
        ]);

        return array_map(fn ($p) => [
            'place_id' => $p['id'], 'name' => $p['displayName']['text'] ?? '',
            'address' => $p['formattedAddress'] ?? '',
        ], $result['places'] ?? []);
    }

    public function suggest(string $query, ?string $sessionToken = null): array
    {
        $body = ['input' => $query, 'includedRegionCodes' => ['in'], 'languageCode' => config('google_places.language')];
        if ($sessionToken) $body['sessionToken'] = $sessionToken;
        $result = $this->call('places:autocomplete', 'suggestions.placePrediction.placeId,suggestions.placePrediction.structuredFormat', $body);
        $rows = [];
        foreach ($result['suggestions'] ?? [] as $suggestion) {
            $p = $suggestion['placePrediction'] ?? null;
            if (empty($p['placeId'])) continue;
            $rows[] = ['place_id' => $p['placeId'], 'name' => $p['structuredFormat']['mainText']['text'] ?? '',
                'address' => $p['structuredFormat']['secondaryText']['text'] ?? ''];
        }
        return array_slice($rows, 0, 5);
    }

    public function details(string $id, ?string $sessionToken = null): array
    {
        $p = $this->call('places/'.rawurlencode($id),
            'id,displayName,formattedAddress,addressComponents,location,nationalPhoneNumber,internationalPhoneNumber,websiteUri,regularOpeningHours,googleMapsUri,businessStatus', null, $sessionToken ? ['sessionToken' => $sessionToken] : []);
        $components = $p['addressComponents'] ?? [];
        $component = function (string $type, string $field = 'longText') use ($components): ?string {
            foreach ($components as $part) {
                if (in_array($type, $part['types'] ?? [], true)) {
                    return $part[$field] ?? null;
                }
            }
            return null;
        };
        abort_unless($component('country', 'shortText') === 'IN', 422, 'Please select a business in India.');
        $country = Country::query()->where('iso_code', 'IND')->where('is_active', true)->first();
        $normalize = fn ($text) => preg_replace('/[^a-z0-9]/', '', Str::ascii(Str::lower($text ?? '')));
        $stateName = $component('administrative_area_level_1');
        $state = $country ? State::query()->where('country_id', $country->id)->where('is_active', true)
            ->get(['id', 'name'])->first(fn ($s) => $normalize($s->name) === $normalize($stateName)) : null;
        $cityNames = array_filter([$component('locality'), $component('postal_town')]);
        $city = $state ? City::query()->where('state_id', $state->id)->where('is_active', true)
            ->get(['id', 'name'])->first(fn ($c) => in_array($normalize($c->name), array_map($normalize, $cityNames), true)) : null;

        return [
            'google_place_id' => $p['id'], 'name' => $p['displayName']['text'] ?? '',
            'address' => $p['formattedAddress'] ?? '', 'pincode' => $component('postal_code'),
            'country_id' => $country?->id, 'state_id' => $state?->id, 'city_id' => $city?->id,
            'state_name' => $stateName, 'city_name' => $component('locality') ?? $component('postal_town'),
            'latitude' => $p['location']['latitude'] ?? null, 'longitude' => $p['location']['longitude'] ?? null,
            'phone' => $p['internationalPhoneNumber'] ?? $p['nationalPhoneNumber'] ?? null,
            'website' => $p['websiteUri'] ?? null,
            'opening_hours' => $p['regularOpeningHours']['weekdayDescriptions'] ?? [],
            'google_maps_url' => $p['googleMapsUri'] ?? null,
            'business_status' => $p['businessStatus'] ?? null,
            'location_match_complete' => (bool) ($country && $state && $city),
        ];
    }
}
