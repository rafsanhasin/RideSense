<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAccidentAlertRequest;
use App\Http\Requests\UpdateAccidentAlertRequest;
use App\Models\AccidentAlert;
use App\Models\Trip;

class AccidentAlertController extends Controller
{
    public function store(StoreAccidentAlertRequest $request, Trip $trip)
    {
        $user = $request->user();
        abort_if($trip->rider_id !== $user->id, 403, 'Unauthorized.');

        $alert = AccidentAlert::create([
            'trip_id'        => $trip->id,
            'user_id'        => $user->id,
            'triggered_at'   => now(),
            'elapsed_ms'     => $request->elapsed_ms,
            'latitude'       => $request->latitude,
            'longitude'      => $request->longitude,
            'trigger_reason' => $request->trigger_reason,
            'status'         => 'pending',
        ]);

        return response()->json([
            'alert'              => $alert,
            'emergency_contacts' => $user->emergencyContacts()->orderByDesc('is_primary')->get(),
        ], 201);
    }

    public function show(AccidentAlert $accidentAlert)
    {
        $this->authorizeOwner($accidentAlert, request()->user());

        return response()->json(
            $accidentAlert->load('contactedEmergencyContact')
        );
    }

    public function update(UpdateAccidentAlertRequest $request, AccidentAlert $accidentAlert)
    {
        $this->authorizeOwner($accidentAlert, $request->user());

        $accidentAlert->update([
            'status'                          => $request->status,
            'contacted_emergency_contact_id'  => $request->contacted_emergency_contact_id,
            'resolved_at'                     => in_array($request->status, ['confirmed', 'false_alarm', 'auto_resolved'])
                ? now()
                : $accidentAlert->resolved_at,
        ]);

        return response()->json($accidentAlert->fresh());
    }

    private function authorizeOwner(AccidentAlert $accidentAlert, $user): void
    {
        abort_if($accidentAlert->user_id !== $user->id, 403, 'Unauthorized.');
    }
}
