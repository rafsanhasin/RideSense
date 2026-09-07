<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSensorBatchRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'location_points'                  => ['sometimes', 'array'],
            'location_points.*.elapsed_ms'      => ['required', 'integer', 'min:0'],
            'location_points.*.recorded_at'     => ['required', 'date'],
            'location_points.*.latitude'        => ['required', 'numeric', 'between:-90,90'],
            'location_points.*.longitude'       => ['required', 'numeric', 'between:-180,180'],
            'location_points.*.speed_kmh'       => ['nullable', 'numeric'],
            'location_points.*.bearing'         => ['nullable', 'numeric'],
            'location_points.*.accuracy_m'      => ['nullable', 'numeric'],

            'gyroscope_readings'                    => ['sometimes', 'array'],
            'gyroscope_readings.*.elapsed_ms'       => ['required', 'integer', 'min:0'],
            'gyroscope_readings.*.yaw'              => ['required', 'numeric'],
            'gyroscope_readings.*.pitch'            => ['required', 'numeric'],
            'gyroscope_readings.*.roll'             => ['required', 'numeric'],
            'gyroscope_readings.*.is_calibration_ref' => ['sometimes', 'boolean'],

            'acceleration_readings'               => ['sometimes', 'array'],
            'acceleration_readings.*.elapsed_ms'  => ['required', 'integer', 'min:0'],
            'acceleration_readings.*.accel_x'     => ['required', 'numeric'],
            'acceleration_readings.*.accel_y'     => ['required', 'numeric'],
            'acceleration_readings.*.accel_z'     => ['required', 'numeric'],

            'events'                    => ['sometimes', 'array'],
            'events.*.event_type'       => ['required', Rule::in([
                'smooth_accel', 'moderate_accel', 'aggressive_accel',
                'hard_brake', 'severe_brake', 'sudden_direction_change', 'zigzag',
            ])],
            'events.*.elapsed_ms'       => ['required', 'integer', 'min:0'],
            'events.*.severity'         => ['nullable', 'numeric'],
        ];
    }
}
