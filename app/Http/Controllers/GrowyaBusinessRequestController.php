<?php
namespace App\Http\Controllers;
use App\Models\Business;
use Illuminate\Http\Request;
class GrowyaBusinessRequestController extends Controller {
    public function index(Request $request) {
        $businesses = \App\Services\BusinessSetupProgressService::prepare(
            Business::where('owner_id', $request->user()->id)->latest('id')
        )->get();
        $setups = $businesses->mapWithKeys(fn ($business) => [
            $business->id => app(\App\Services\BusinessSetupProgressService::class)->forBusiness($business, $request->user()),
        ])->all();
        // Counts/progress are safe; existing applications response must not expose private documents.
        $businesses->each(fn ($business) => $business->unsetRelation('latestKycSubmission'));
        return view('growya-dashboards.business-requests', compact('businesses', 'setups'));
    }
}
