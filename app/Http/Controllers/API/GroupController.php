<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\InviteGroupMemberRequest;
use App\Http\Requests\RespondGroupInviteRequest;
use App\Http\Requests\StoreGroupRequest;
use App\Models\Group;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GroupController extends Controller
{
    public function store(StoreGroupRequest $request)
    {
        $group = DB::transaction(function () use ($request) {
            $group = Group::create([
                'name'       => $request->name,
                'created_by' => $request->user()->id,
            ]);

            $group->members()->create([
                'user_id'   => $request->user()->id,
                'status'    => 'accepted',
                'joined_at' => now(),
            ]);

            return $group;
        });

        return response()->json($group->load('members'), 201);
    }

    public function invite(InviteGroupMemberRequest $request, Group $group)
    {
        $this->authorizeMember($group, $request->user());

        $invitee = $request->user_id
            ? User::findOrFail($request->user_id)
            : User::where('phone', $request->phone)->firstOrFail();

        abort_if(
            $group->members()->where('user_id', $invitee->id)->exists(),
            409,
            'User is already a member or has a pending invite.'
        );

        $member = $group->members()->create([
            'user_id' => $invitee->id,
            'status'  => 'invited',
        ]);

        return response()->json($member, 201);
    }

    public function respond(RespondGroupInviteRequest $request, Group $group)
    {
        $member = $group->members()
            ->where('user_id', $request->user()->id)
            ->where('status', 'invited')
            ->firstOrFail();

        $member->update([
            'status'    => $request->status,
            'joined_at' => $request->status === 'accepted' ? now() : null,
        ]);

        return response()->json($member->fresh());
    }

    public function members(Group $group)
    {
        $this->authorizeMember($group, request()->user());

        $members = $group->acceptedMembers()
            ->with(['user' => function ($q) {
                $q->select('id', 'name', 'profile_photo_url', 'location_sharing_enabled');
            }])
            ->get();

        $data = $members->map(function ($member) {
            $user = $member->user;
            $location = null;

            if ($user->location_sharing_enabled) {
                $activeTrip = $user->trips()->where('status', 'in_progress')->first();

                $lastPoint = $activeTrip
                    ?->locationPoints()
                    ->orderByDesc('elapsed_ms')
                    ->first(['latitude', 'longitude', 'recorded_at']);

                if ($lastPoint) {
                    $location = [
                        'latitude'    => $lastPoint->latitude,
                        'longitude'   => $lastPoint->longitude,
                        'recorded_at' => $lastPoint->recorded_at,
                    ];
                }
            }

            return [
                'user_id'  => $user->id,
                'name'     => $user->name,
                'photo'    => $user->profile_photo_url,
                'location' => $location, // null = not sharing or not currently on a trip
            ];
        });

        return response()->json($data);
    }

    public function leave(Group $group)
    {
        $member = $group->members()
            ->where('user_id', request()->user()->id)
            ->firstOrFail();

        $member->delete();

        return response()->json(['message' => 'Left group.']);
    }

    public function index(Request $request)
    {
        $groups = Group::whereHas('members', fn ($q) => $q
            ->where('user_id', $request->user()->id)
            ->where('status', 'accepted')
        )->withCount('acceptedMembers')->get();

        return response()->json($groups);
    }
    private function authorizeMember(Group $group, $user): void
    {
        abort_unless(
            $group->members()->where('user_id', $user->id)->where('status', 'accepted')->exists(),
            403,
            'You are not a member of this group.'
        );
    }
}
