<?php

namespace App\Http\Controllers\API;

use App\Http\Requests\EndTripRequest;
use App\Http\Requests\StoreSensorBatchRequest;
use App\Http\Requests\StoreTripRequest;
use App\Models\ThresholdConfig;
use App\Models\Trip;
use App\Resources\TripDetailResource;
use App\Resources\TripSummaryResource;
use App\Services\TripScoringService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TripController
{
    public function __construct(private TripScoringService $scoringService) {}

    public function store(StoreTripRequest $request)
    {
        // A rider shouldn't have two trips running at once — the sensor-batch
        // and end endpoints assume a single active trip per rider.
        $existingActive = $request->user()->trips()->where('status', 'in_progress')->exists();

        if ($existingActive) {
            return response()->json([
                'message' => 'You already have a trip in progress. End it before starting a new one.',
            ], 409);
        }

        $trip = $request->user()->trips()->create([
            'start_lat'  => $request->start_lat,
            'start_lng'  => $request->start_lng,
            'dest_lat'   => $request->dest_lat,
            'dest_lng'   => $request->dest_lng,
            'status'     => 'in_progress',
            'started_at' => now(),
        ]);

        return response()->json($trip, 201);
    }

    public function storeSensorBatch(StoreSensorBatchRequest $request, Trip $trip)
    {
        $this->authorizeActiveTrip($trip, $request->user());

        $now = now();

        DB::transaction(function () use ($request, $trip, $now) {
            if ($points = $request->input('location_points', [])) {
                $rows = array_map(fn ($p) => [
                    'trip_id'     => $trip->id,
                    'elapsed_ms'  => $p['elapsed_ms'],
                    'recorded_at' => $p['recorded_at'],
                    'latitude'    => $p['latitude'],
                    'longitude'   => $p['longitude'],
                    'speed_kmh'   => $p['speed_kmh'] ?? null,
                    'bearing'     => $p['bearing'] ?? null,
                    'accuracy_m'  => $p['accuracy_m'] ?? null,
                ], $points);

                foreach (array_chunk($rows, 500) as $chunk) {
                    DB::table('location_points')->insert($chunk);
                }
            }

            if ($gyro = $request->input('gyroscope_readings', [])) {
                $rows = array_map(fn ($g) => [
                    'trip_id'            => $trip->id,
                    'elapsed_ms'         => $g['elapsed_ms'],
                    'yaw'                => $g['yaw'],
                    'pitch'              => $g['pitch'],
                    'roll'               => $g['roll'],
                    'is_calibration_ref' => $g['is_calibration_ref'] ?? false,
                ], $gyro);

                foreach (array_chunk($rows, 500) as $chunk) {
                    DB::table('gyroscope_readings')->insert($chunk);
                }
            }

            if ($accel = $request->input('acceleration_readings', [])) {
                $rows = array_map(function ($a) use ($trip) {
                    $magnitude = sqrt(($a['accel_x'] ** 2) + ($a['accel_y'] ** 2) + ($a['accel_z'] ** 2));

                    return [
                        'trip_id'    => $trip->id, // set below via array_map closure use
                        'elapsed_ms' => $a['elapsed_ms'],
                        'accel_x'    => $a['accel_x'],
                        'accel_y'    => $a['accel_y'],
                        'accel_z'    => $a['accel_z'],
                        'magnitude'  => $magnitude,
                    ];
                }, $accel);

                foreach (array_chunk($rows, 500) as $chunk) {
                    DB::table('acceleration_readings')->insert($chunk);
                }
            }

            if ($events = $request->input('events', [])) {
                $penalties = ThresholdConfig::whereIn('key', array_map(
                    fn ($type) => "penalty_{$type}", array_column($events, 'event_type')
                ))->pluck('value', 'key');

                $rows = array_map(fn ($e) => [
                    'trip_id'         => $trip->id,
                    'event_type'      => $e['event_type'],
                    'elapsed_ms'       => $e['elapsed_ms'],
                    'severity'         => $e['severity'] ?? null,
                    'penalty_applied'  => (int) ($penalties["penalty_{$e['event_type']}"] ?? 0),
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ], $events);

                foreach (array_chunk($rows, 500) as $chunk) {
                    DB::table('events')->insert($chunk);
                }
            }
        });

        return response()->json(['message' => 'Batch stored.'], 201);
    }

    private function authorizeActiveTrip(Trip $trip, $user): void
    {
        abort_if($trip->rider_id !== $user->id, 403, 'Unauthorized.');
        abort_if($trip->status !== 'in_progress', 409, 'Trip is not in progress.');
    }

    public function end(EndTripRequest $request, Trip $trip)
    {
        $this->authorizeActiveTrip($trip, $request->user());

        $points = $trip->locationPoints()->orderBy('elapsed_ms')->get(['latitude', 'longitude', 'speed_kmh']);
        $distanceKm = $this->calculateDistanceKm($points);
        $speeds = $points->pluck('speed_kmh')->filter();

        $score = $this->scoringService->score($trip);

        $trip->update([
            'dest_lat'       => $request->dest_lat,
            'dest_lng'       => $request->dest_lng,
            'dest_address'   => $request->dest_address,
            'trip_length_km' => round($distanceKm, 3),
            'avg_speed_kmh'  => $speeds->isNotEmpty() ? round($speeds->avg(), 2) : null,
            'max_speed_kmh'  => $speeds->isNotEmpty() ? round($speeds->max(), 2) : null,
            'overall_score'  => $score,
            'status'         => 'completed',
            'ended_at'       => now(),
        ]);

        $user = $request->user();
        $newTotal = $user->total_trips + 1;
        $newAvg = $user->avg_score === null
            ? $score
            : (($user->avg_score * $user->total_trips) + $score) / $newTotal;

        $user->update([
            'total_trips' => $newTotal,
            'avg_score'   => round($newAvg, 1),
        ]);

        return response()->json([
            'trip'       => $trip->fresh(),
            'evaluation' => $this->scoringService->evaluation($score),
            'event_summary' => $trip->events()
                ->selectRaw('event_type, count(*) as count')
                ->groupBy('event_type')
                ->pluck('count', 'event_type'),
        ]);
    }

    private function calculateDistanceKm($points): float
    {
        $total = 0.0;
        $prev = null;

        foreach ($points as $point) {
            if ($prev) {
                $total += $this->haversine($prev->latitude, $prev->longitude, $point->latitude, $point->longitude);
            }
            $prev = $point;
        }

        return $total;
    }

    private function haversine($lat1, $lon1, $lat2, $lon2): float
    {
        $earthRadiusKm = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadiusKm * $c;
    }

    public function index(Request $request)
    {
        $trips = $request->user()
            ->trips()
            ->orderByDesc('started_at')
            ->paginate(15);

        return TripSummaryResource::collection($trips);
    }

    public function show(Trip $trip)
    {
        $this->authorizeOwner($trip, request()->user());

        $trip->load(['locationPoints' => fn ($q) => $q->orderBy('elapsed_ms'), 'events']);

        return new TripDetailResource($trip);
    }

    private function authorizeOwner(Trip $trip, $user): void
    {
        abort_if($trip->rider_id !== $user->id, 403, 'Unauthorized.');
    }
}
