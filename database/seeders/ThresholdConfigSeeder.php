<?php

namespace Database\Seeders;

use App\Models\ThresholdConfig;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ThresholdConfigSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $defaults = [
            // detection thresholds
            ['key' => 'harsh_accel_threshold_kmh_s', 'value' => 5.0, 'description' => 'km/h per second above which acceleration is flagged aggressive'],
            ['key' => 'harsh_brake_threshold_kmh_s', 'value' => -6.0, 'description' => 'km/h per second below which braking is flagged hard'],
            ['key' => 'zigzag_yaw_amplitude_deg', 'value' => 15.0, 'description' => 'minimum yaw-rate amplitude to count as zig-zag oscillation'],
            ['key' => 'zigzag_min_direction_changes', 'value' => 3, 'description' => 'sign changes within the rolling window to flag zig-zag'],

            // penalty table — Table 2 in the proposal
            ['key' => 'penalty_smooth_accel', 'value' => 0, 'description' => 'Score penalty: smooth acceleration'],
            ['key' => 'penalty_moderate_accel', 'value' => -2, 'description' => 'Score penalty: moderate acceleration'],
            ['key' => 'penalty_aggressive_accel', 'value' => -5, 'description' => 'Score penalty: aggressive acceleration'],
            ['key' => 'penalty_hard_brake', 'value' => -5, 'description' => 'Score penalty: hard braking'],
            ['key' => 'penalty_severe_brake', 'value' => -10, 'description' => 'Score penalty: severe braking'],
            ['key' => 'penalty_sudden_direction_change', 'value' => -5, 'description' => 'Score penalty: sudden direction change'],
            ['key' => 'penalty_zigzag', 'value' => -7, 'description' => 'Score penalty: potential unstable/zig-zag movement'],
        ];

        foreach ($defaults as $row) {
            ThresholdConfig::updateOrInsert(['key' => $row['key']], $row);
        }
    }
}
