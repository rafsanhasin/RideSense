<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\NearbyPoiRequest;
use App\Http\Requests\StorePoiRequest;
use App\Http\Requests\ReviewPoiRequest;
use App\Models\Poi;
use App\Services\OverpassPoiService;

class PoiController extends Controller
{
    public function __construct(private OverpassPoiService $overpass) {}

    public function nearby(NearbyPoiRequest $request)
    {
        $lat = $request->float('lat');
        $lng = $request->float('lng');
        $radius = $request->float('radius', 2.0); // default 2km per proposal
        $type = $request->input('type');

        $osmResults = $this->overpass->nearby($lat, $lng, $radius, $type);

        $curated = Poi::query()
            ->where('status', 'approved')
            ->when($type, fn ($q) => $q->where('type', $type))
            ->get()
            ->filter(fn ($poi) => $this->haversineKm($lat, $lng, $poi->latitude, $poi->longitude) <= $radius)
            ->map(fn ($poi) => [
                'id'        => $poi->id,
                'name'      => $poi->name,
                'type'      => $poi->type,
                'latitude'  => $poi->latitude,
                'longitude' => $poi->longitude,
                'source'    => 'curated',
            ])
            ->values();

        return response()->json([
            'results' => $curated->concat($osmResults)->values(),
        ]);
    }

    public function store(StorePoiRequest $request)
    {
        $poi = Poi::create([
            'type'         => $request->type,
            'name'         => $request->name,
            'latitude'     => $request->latitude,
            'longitude'    => $request->longitude,
            'source'       => 'curated',
            'status'       => 'pending',
            'submitted_by' => $request->user()->id,
        ]);

        return response()->json($poi, 201);
    }

    private function haversineKm($lat1, $lon1, $lat2, $lon2): float
    {
        $earthRadiusKm = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;

        return $earthRadiusKm * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    public function adminIndex()
    {
        return response()->json(
            Poi::where('status', 'pending')->orderBy('created_at')->get()
        );
    }

    public function review(ReviewPoiRequest $request, Poi $poi)
    {
        $poi->update([
            'status'      => $request->status,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        return response()->json($poi->fresh());
    }
}
