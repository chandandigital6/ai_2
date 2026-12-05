<?php

namespace App\Http\Controllers;

use App\Services\Places\GooglePlacesService;
use Illuminate\Http\Request;

class GooglePlacesController extends Controller
{
    public function search(Request $request, GooglePlacesService $places)
    {
        if (is_string($request->input('q'))) {
            $request->merge(['q' => trim($request->input('q'))]);
        }
        $data = $request->validate(['q' => ['required', 'string', 'min:3', 'max:200']]);
        return response()->json(['data' => $places->search(trim($data['q'])), 'attribution' => 'Google Maps'])
            ->header('Cache-Control', 'private, no-store');
    }

    public function suggest(Request $request, GooglePlacesService $places)
    {
        if (is_string($request->input('q'))) $request->merge(['q' => trim($request->input('q'))]);
        $data = $request->validate(['q' => ['required', 'string', 'min:3', 'max:200'], 'session_token' => ['nullable', 'uuid']]);
        return response()->json(['data' => $places->suggest($data['q'], $data['session_token'] ?? null), 'attribution' => 'Google Maps'])
            ->header('Cache-Control', 'private, no-store');
    }

    public function details(Request $request, GooglePlacesService $places)
    {
        $data = $request->validate(['place_id' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z0-9_-]+$/'], 'session_token' => ['nullable', 'uuid']]);
        return response()->json(['data' => $places->details($data['place_id'], $data['session_token'] ?? null), 'attribution' => 'Google Maps'])
            ->header('Cache-Control', 'private, no-store');
    }
}
