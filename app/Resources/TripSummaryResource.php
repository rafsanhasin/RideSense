<?php

namespace App\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class TripSummaryResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'             => $this->id,
            'started_at'     => $this->started_at,
            'ended_at'       => $this->ended_at,
            'status'         => $this->status,
            'trip_length_km' => $this->trip_length_km,
            'avg_speed_kmh'  => $this->avg_speed_kmh,
            'max_speed_kmh'  => $this->max_speed_kmh,
            'overall_score'  => $this->overall_score,
            'start_address'  => $this->start_address,
            'dest_address'   => $this->dest_address,
        ];
    }
}
