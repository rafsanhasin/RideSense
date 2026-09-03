<?php


namespace App\Http\Controllers\API;


use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEmergencyContactRequest;
use App\Http\Requests\UpdateEmergencyContactRequest;
use App\Models\EmergencyContact;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class EmergencyContactController extends Controller
{
    public function index()
    {
        return response()->json(
            request()->user()->emergencyContacts()->orderByDesc('is_primary')->get()
        );
    }

    public function store(StoreEmergencyContactRequest $request)
    {
        $user = $request->user();

        $contact = DB::transaction(function () use ($request, $user) {
            // First contact a user adds is automatically primary.
            $isFirstContact = $user->emergencyContacts()->count() === 0;
            $makePrimary = $request->boolean('is_primary') || $isFirstContact;

            if ($makePrimary) {
                $user->emergencyContacts()->update(['is_primary' => false]);
            }

            return $user->emergencyContacts()->create([
                'name'         => $request->name,
                'phone'        => $request->phone,
                'relationship' => $request->relationship,
                'is_primary'   => $makePrimary,
            ]);
        });

        return response()->json($contact, 201);
    }

    public function update(UpdateEmergencyContactRequest $request, EmergencyContact $emergencyContact)
    {
        $this->authorizeOwner($emergencyContact);

        DB::transaction(function () use ($request, $emergencyContact) {
            if ($request->boolean('is_primary')) {
                $emergencyContact->user->emergencyContacts()
                    ->where('id', '!=', $emergencyContact->id)
                    ->update(['is_primary' => false]);
            }

            $emergencyContact->update($request->only([
                'name', 'phone', 'relationship', 'is_primary',
            ]));
        });

        return response()->json($emergencyContact->fresh());
    }

    public function destroy(EmergencyContact $emergencyContact)
    {
        $this->authorizeOwner($emergencyContact);

        $wasPrimary = $emergencyContact->is_primary;
        $user = $emergencyContact->user;

        $emergencyContact->delete();

        // Promote the next-oldest contact to primary so a rider is never left without one.
        if ($wasPrimary) {
            $next = $user->emergencyContacts()->oldest()->first();
            $next?->update(['is_primary' => true]);
        }

        return response()->json(['message' => 'Emergency contact deleted.']);
    }

    private function authorizeOwner(EmergencyContact $emergencyContact) : void
    {
//        if($emergencyContact->user_id !== request()->user()->id) {
//            return response()->json([
//                'success' => false,
//                'message' => 'Unauthorized'
//            ], 403);
//        }
        abort_if($emergencyContact->user_id !== request()->user()->id, 403, 'Unauthorized.');
    }
}
