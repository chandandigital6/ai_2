# Groya: Google business setup and pagination update

## Included

- Google business-name/city search with an explicit Search button (no paid request on every keystroke).
- Business create + edit forms: selecting a result fills name, address, PIN, phone, website, country/state/city and latitude/longitude, where available. Review before saving. Existing logo, WhatsApp, category, ownership and approval are not automatically changed.
- Business map-location form: the same search fills coordinates only; Save Map Location continues to save coordinates only.
- Authenticated Flutter search/details APIs; existing business create/update APIs accept the additional fields.
- Google place ID and website columns; existing coordinate columns are reused. No new Composer/NPM package.
- Conventional controller-rendered pagination uses real, same-origin GET anchors and retains filters. URLs no longer depend on JavaScript or an incorrectly detected HTTP origin. Production URL generation follows HTTPS when APP_URL is HTTPS, including API paginator metadata.
- Reactive Livewire component pagination (e.g. Users CRUD) is deliberately preserved; it still requires a working Livewire script/update endpoint.

## Deploy on your existing server

1. Back up the deployed code and database. Overlay the supplied updated project files; preserve the server's existing `.env`, `vendor`, writable storage, uploaded images and filesystem symlinks. Do not replace production configuration with `.env.example`. A changed-files list is included.
2. Set these values in the SERVER `.env` (never commit the real key):

```dotenv
APP_ENV=production
APP_URL=https://groya.in
GOOGLE_PLACES_ENABLED=true
GOOGLE_PLACES_API_KEY=YOUR_SERVER_KEY
GOOGLE_PLACES_LANGUAGE=en
```

Enable Places API (New) and billing for that Google Cloud project. Restrict the key to Places API (New) and the server's outgoing IP(s). A browser-referrer-only key will not work for these server calls. Do not send the key to Flutter.

3. From the project root, run only the new migration and refresh caches:

```bash
php artisan optimize:clear
php artisan migrate --path=database/migrations/2026_12_04_120000_add_google_place_fields_to_businesses.php --force
php artisan config:cache
php artisan view:cache
```

No Composer install/update and no npm build are needed for these changes when deploying over the existing working app. The new browser script is a plain public/js file. Do not upload a local `public/hot` file. Keep the web server document root at the project's `public` directory. Reload long-lived workers/Octane if used so they pick up the new configuration.

4. Open Business Create or Edit. Search a name with its city, select the right listing, verify details, choose any unmatched city/state manually, then submit using the existing save button. State/city matching uses active local records with normalized exact names, scoped by their parent. It does not guess districts or create new location records. A different spelling may require manual selection. India-only business details are accepted.
5. Open Business Map Location and test the coordinate search/save separately.
6. On a list with more than one page, set a search/filter and click Next, a page number, Previous, and reload. Confirm the rows and URL change and the filter remains. Repeat on the specific production screen that originally failed.

## Flutter/API integration

Base: `https://groya.in/api/v1`

Headers:

```http
Authorization: Bearer YOUR_GROYA_TOKEN
Accept: application/json
```

### Search

```http
GET /business-places/search?q=Real%20Victory%20Groups%20Kanpur
```

`q`: required string, 3–200 characters. Up to five matches per request; there is no search-result pagination in this UI.

```json
{"data":[{"place_id":"GOOGLE_PLACE_ID","name":"Example Business","address":"Example address"}],"attribution":"Google Maps"}
```

### Details

```http
GET /business-places/details?place_id=GOOGLE_PLACE_ID
```

`place_id`: required, maximum 255 characters, letters/digits/underscore/hyphen. Use the ID returned by search.

```json
{"data":{"google_place_id":"GOOGLE_PLACE_ID","name":"Example Business","address":"Example address","pincode":"208001","country_id":1,"state_id":null,"city_id":null,"state_name":"Uttar Pradesh","city_name":"Kanpur","latitude":26.4,"longitude":80.3,"phone":null,"website":null,"opening_hours":[],"google_maps_url":null,"business_status":"OPERATIONAL","location_match_complete":false},"attribution":"Google Maps"}
```

This is an illustrative shape, not a live response. IDs must come from your own API result; never hard-code the illustrative IDs. Fields may be null or missing at Google; `opening_hours` may be empty. No email, GST, UPI, WhatsApp, business description, category, logo, cover or verified ownership is guaranteed by Places. Opening hours and Maps URL are returned for preview; this change does not automatically write them to the business hours/social-link tables.

Prefill an editable form. A false `location_match_complete` requires local dropdown selection. Clear stale state/city selections; load the state's cities before selecting city_id. Display Google Maps attribution with the results. Keep Google response data in transient UI memory; do not add raw responses to analytics/logging/offline caches.

### Save through existing endpoints

```http
POST /businesses
PUT /businesses/{business}
```

Continue supplying the existing required business fields (name, valid state_id/city_id and other form values). Added optional fields:

- `google_place_id`: nullable string, max 255; an identifier, NOT proof of ownership.
- `website`: nullable HTTP/HTTPS URL, max 2048.
- `latitude`: nullable number, -90 to 90; required if longitude is supplied.
- `longitude`: nullable number, -180 to 180; required if latitude is supplied.

Do not set an owner, approval status or WhatsApp based on a selected Google listing. Existing authorization and approval remain in force. This integration does not connect a Google Business Profile account via OAuth, claim ownership, or update Google listings.

### Errors

- 401: API authentication missing/expired.
- 403: inactive account or token without the existing Growya scope.
- 422: invalid query/place ID, unsupported country or business form validation.
- 429: Groya per-user endpoint rate limit, 20/minute for each route.
- 503: missing server key/disabled integration, timeout or Google quota unavailable.
- 502: upstream Google failure, including a key/API/billing restriction failure.
- 404: selected Google place no longer exists.

Search and details responses carry `Cache-Control: private, no-store`. The key and upstream error bodies are not returned to the client. Google requests have connection/overall timeouts and no automatic paid retries.

## Google content use

Search results are fetched on demand and shown with Google Maps attribution. We do not persist raw Google responses, reviews or photos. A selected place ID can be retained. Google imposes field-specific storage/reuse restrictions on Places content; reviewing a prefilled form is not a blanket exemption. Before enabling permanent reuse of Google-derived business content in your directory, ensure your Google Maps agreement permits the intended use; otherwise retain the place ID, use fresh permitted display data and collect the merchant's independently supplied account details. Business Profile OAuth is a separate integration if managed listings are needed.

References:
- https://developers.google.com/maps/documentation/places/web-service/text-search
- https://developers.google.com/maps/documentation/places/web-service/place-details
- https://developers.google.com/maps/documentation/places/web-service/policies

## Pagination scope and live troubleshooting

The uploaded code has no live server logs or browser network trace. The exact original production failure could not be reproduced here. The change directly addresses ordinary Blade pagination links, preserved query filters, and HTTP/HTTPS URL generation; it is not a claim that every production environment issue has been confirmed fixed.

If only the Livewire Users screen fails, inspect the browser Network/Console for its Livewire script and update endpoint. They must return JS/JSON rather than a 404/419/500/login HTML page. Correct the server routing/session/asset issue shown by that response. Do not disable CSRF or authentication. A screenshot of that failed request plus the page URL identifies the remaining issue. The provided standard pagination does not replace Livewire WithPagination.

## Verification in this workspace

- JavaScript syntax check passed.
- Five Node tests passed: query encoding, short-query rejection/no double binding, safe text rendering, detail/parent-child fill ordering, error recovery and coordinate-only forms.
- Changed/new non-Blade PHP files passed a PHP grammar parser check.
- PHP/Pest test cases are supplied for Google payload/credentials, unavailable configuration, quota errors, India-only enforcement and pagination URLs/filter preservation.
- PHP runtime and vendor dependencies are not present here, so Laravel/Pest, migrations and Blade compilation could NOT be executed. No live Google calls were made; no real key was supplied. Run on your development/test server:

```bash
php artisan test --compact tests/Unit/GooglePlacesTest.php
node --test tests/js/google-places.cjs
```

Then perform the deployment smoke checks above. Existing subscription/approval/permissions must still apply.
