<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OverpassPoiService
{
    private const ENDPOINT = 'https://overpass-api.de/api/interpreter';

    private const TAGS = [
        'fuel'     => 'amenity=fuel',
        'workshop' => 'shop=motorcycle',
    ];

    public function nearby(float $lat, float $lng, float $radiusKm, ?string $type = null): array
    {
        $radiusM = (int) ($radiusKm * 1000);
        $tagFilters = $type ? [self::TAGS[$type]] : array_values(self::TAGS);

        $clauses = collect($tagFilters)
            ->map(fn ($tag) => "node[{$tag}](around:{$radiusM},{$lat},{$lng});")
            ->implode('');

        $query = "[out:json][timeout:10];({$clauses});out body;";

        try {
            $response = Http::timeout(10)->asForm()->post(self::ENDPOINT, ['data' => $query]);

            if (! $response->successful()) {
                Log::warning('Overpass API request failed', ['status' => $response->status()]);
                return [];
            }

            return collect($response->json('elements', []))->map(fn ($el) => [
                'name'      => $el['tags']['name'] ?? 'Unnamed',
                'type'      => isset($el['tags']['amenity']) ? 'fuel' : 'workshop',
                'latitude'  => $el['lat'],
                'longitude' => $el['lon'],
                'source'    => 'osm',
            ])->toArray();
        } catch (\Throwable $e) {
            Log::warning('Overpass API request errored', ['message' => $e->getMessage()]);
            return []; // fail soft — curated results still return below
        }
    }
}
