<?php
// app/Services/TripScoringService.php

namespace App\Services;

use App\Models\Trip;

class TripScoringService
{
    public function score(Trip $trip): int
    {
        $totalPenalty = $trip->events()->sum('penalty_applied'); // stored as negative ints

        $score = 100 + $totalPenalty; // penalty_applied is negative, so this subtracts

        return max(0, min(100, $score));
    }

    public function evaluation(int $score): string
    {
        return match (true) {
            $score >= 80 => 'Safe',
            $score >= 50 => 'Moderately Safe',
            default      => 'Unsafe',
        };
    }
}
