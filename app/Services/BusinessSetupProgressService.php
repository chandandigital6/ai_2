<?php

namespace App\Services;

use App\Models\Business;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class BusinessSetupProgressService
{
    public static function prepare(Builder $query): Builder
    {
        return $query->with(['hours', 'socialLinks', 'latestKycSubmission.documents'])
            ->withCount(['products', 'services', 'gallery']);
    }

    public function visible(User $user, Business $business): bool
    {
        return $user->status === 'active'
            && ((int) $business->owner_id === (int) $user->id || $user->hasRole('super_admin', 'web'));
    }

    public function forBusiness(Business $business, User $user): ?array
    {
        if (! $this->visible($user, $business)) {
            return null;
        }
        $business->loadMissing(['hours', 'socialLinks', 'latestKycSubmission.documents']);
        foreach (['products', 'services', 'gallery'] as $relation) {
            if (! array_key_exists($relation.'_count', $business->getAttributes())) {
                $business->loadCount($relation);
            }
        }
        $access = app(BusinessAccessService::class);
        $action = function (string $label, string $route, string $permission) use ($business, $user, $access): ?array {
            if (! $access->can($user, $business, $permission)) {
                return null;
            }
            return ['label' => $label, 'url' => route($route, $business)];
        };
        $edit = $action('Update details', 'businesses.edit', 'business.update');
        $kyc = $business->latestKycSubmission;
        $currentDocuments = $kyc?->documents->filter(fn ($doc) => ! $doc->expires_on || $doc->expires_on->endOfDay()->isFuture());
        $kycReady = $kyc && in_array($kyc->status, ['pending', 'approved'], true)
            && $currentDocuments->isNotEmpty()
            && (! $kyc->reverify_by || $kyc->reverify_by->endOfDay()->isFuture());
        $kycDetail = match ($kyc?->status) {
            'pending' => $kycReady ? 'Uploaded · KYC review pending' : 'KYC review pending · documents need renewal',
            'approved' => $kycReady ? 'KYC approved' : 'KYC needs renewal',
            'rejected' => 'KYC rejected · open documents to correct and resubmit',
            default => 'Optional · upload now or later',
        };
        $catalogueActions = array_filter([
            $action('Add product', 'businesses.products.create', 'products.create'),
            $action('Add service', 'businesses.services.create', 'services.create'),
        ]);
        $items = [];
        $add = function (string $key, string $label, bool $done, bool $optional, string $detail, array $actions) use (&$items): void {
            $items[] = compact('key', 'label', 'done', 'optional', 'detail') + ['actions' => array_values(array_filter($actions))];
        };
        $add('profile', 'Business profile', filled($business->name) && filled($business->description) && filled($business->category_id), false,
            'Business name, category and description', [$edit]);
        $add('contact', 'Contact details', filled($business->phone) || filled($business->email) || filled($business->whatsapp), false,
            'Add a phone number, email or WhatsApp number', [$edit]);
        $add('address', 'Business address', filled($business->address) && filled($business->pincode) && filled($business->country_id) && filled($business->state_id) && filled($business->city_id), false,
            'Street address, pincode, country, state and city', [$edit]);
        $add('username', 'Business username', filled($business->business_username), false,
            'Your unique business ID for sharing', [$edit]);
        $add('logo', 'Business logo', filled($business->logo), true, 'Upload your business logo', [$edit]);
        $add('cover', 'Cover image', filled($business->cover), true, 'Upload a cover photo for your showroom', [$edit]);
        $add('map', 'Map location', $business->latitude !== null && $business->longitude !== null, true,
            'Set the map pin so customers can find you', [$action('Set location', 'growya.nearby.location.edit', 'business.update')]);
        $add('kyc', 'KYC documents', (bool) $kycReady, true, $kycDetail,
            [$action($kyc ? 'View KYC / resubmit' : 'Upload documents', 'growya.kyc.owner', 'documents.view')]);
        $add('catalogue', 'Products or services', $business->products_count > 0 || $business->services_count > 0, true,
            $business->products_count.' products · '.$business->services_count.' services. Add whichever fits your business.', $catalogueActions);
        $add('hours', 'Business hours', $business->hours->pluck('day_of_week')->unique()->count() === 7, true,
            'Set opening hours or closed status for all seven days', [$action('Set hours', 'businesses.hours.index', 'business.hours.manage')]);
        $add('gallery', 'Business gallery', $business->gallery_count > 0, true,
            $business->gallery_count.' gallery items. Add store, team or work photos.', [$action('Upload photos', 'businesses.gallery.create', 'gallery.manage')]);
        $add('social', 'Website or social links', filled($business->website) || $business->socialLinks->contains(fn ($link) => filled($link->url)), true,
            'Connect your website or social profiles', [$action('Manage links', 'businesses.social-links.index', 'business.social.manage')]);
        $completed = count(array_filter($items, fn ($item) => $item['done']));
        $total = count($items);
        return [
            'business_id' => $business->id,
            'completed' => $completed, 'pending' => $total - $completed, 'total' => $total,
            'percent' => (int) round($completed * 100 / $total),
            'approval_status' => $business->verification_status,
            'listing_status' => $business->status,
            'kyc_status' => $kyc?->status,
            'items' => $items,
        ];
    }
}
