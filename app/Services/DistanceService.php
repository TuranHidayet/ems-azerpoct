<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class DistanceService
{
    public static function calculateDistance($fromLat, $fromLng, $toLat, $toLng)
    {
        $apiKey = config('services.google_maps.key');

        $url = "https://maps.googleapis.com/maps/api/directions/json";

        $response = Http::get($url, [
            'origin' => "$fromLat,$fromLng",
            'destination' => "$toLat,$toLng",
            'key' => $apiKey,
        ]);

        if (!$response->successful() || empty($response['routes'])) {
            return null;
        }

        return $response['routes'][0]['legs'][0]['distance']['value'] / 1000; // km
    }
}
