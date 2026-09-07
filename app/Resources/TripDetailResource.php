<?php

namespace App\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class TripDetailResource extends JsonResource
{
    public function toArray($request): array
    {
        $eventCounts = $this->events->groupBy('event_type')->map->count();
        $totalEvents = $eventCounts->sum();

        return [
            'id'             => $this->id,
            'started_at'     => $this->started_at,
            'ended_at'       => $this->ended_at,
            'status'         => $this->status,
            'start_lat'      => $this->start_lat,
            'start_lng'      => $this->start_lng,
            'dest_lat'       => $this->dest_lat,
            'dest_lng'       => $this->dest_lng,
            'start_address'  => $this->start_address,
            'dest_address'   => $this->dest_address,
            'trip_length_km' => $this->trip_length_km,
            'avg_speed_kmh'  => $this->avg_speed_kmh,
            'max_speed_kmh'  => $this->max_speed_kmh,
            'overall_score'  => $this->overall_score,

            // route for map polyline — lat/lng only, no raw sensor noise
            'route' => $this->locationPoints->map(fn ($p) => [
                'lat'   => $p->latitude,
                'lng'   => $p->longitude,
                'speed' => $p->speed_kmh,
            ]),

            'event_summary' => $eventCounts->map(fn ($count, $type) => [
                'event_type' => $type,
                'count'      => $count,
                'percentage' => $totalEvents > 0 ? round(($count / $totalEvents) * 100, 1) : 0,
            ])->values(),
        ];
    }
}
