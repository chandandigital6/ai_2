<?php

namespace App\Http\Controllers;

use App\Models\Business;

class BusinessShareController extends Controller
{
    private function find(string $username): Business
    {
        return Business::query()->where('business_username', strtolower($username))
            ->where('status', 'active')->where('verification_status', 'approved')->firstOrFail();
    }

    public function open(string $username)
    {
        $business = $this->find($username);
        return redirect()->route('public.business.home', $business->slug);
    }

    public function resolve(string $username)
    {
        $business = $this->find($username);
        return response()->json(['data' => [
            'id' => $business->id,
            'business_username' => $business->business_username,
            'name' => $business->name,
            'slug' => $business->slug,
            'public_share_url' => $business->public_share_url,
        ]]);
    }
}
