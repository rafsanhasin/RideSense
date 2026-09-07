<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateThresholdConfigRequest;
use App\Models\ThresholdConfig;
use Illuminate\Support\Facades\Cache;

class ThresholdConfigController extends Controller
{
    // GET /config/thresholds — app fetches this once at trip start
    public function index()
    {
        $thresholds = Cache::remember('thresholds', 300, function () {
            return ThresholdConfig::pluck('value', 'key');
        });

        return response()->json($thresholds);
    }

    // GET /admin/thresholds — full detail for the admin panel
    public function adminIndex()
    {
        return response()->json(
            ThresholdConfig::orderBy('key')->get()
        );
    }

    // PATCH /admin/thresholds/{id}
    public function update(UpdateThresholdConfigRequest $request, ThresholdConfig $thresholdConfig)
    {
        $thresholdConfig->update([
            'value'      => $request->value,
            'updated_by' => $request->user()->id,
        ]);

        Cache::forget('thresholds');

        return response()->json($thresholdConfig->fresh());
    }
}
