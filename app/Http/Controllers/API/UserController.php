<?php

namespace App\Http\Controllers\API;

use App\Enums\Gender;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Hash;
use Laravel\Passport\Token;

class UserController
{
    public function getOTP(Request $request): JsonResponse {
        $request->validate([
            'full_name' => 'required|string|max:255',
            'email'  => 'required|email|unique:users,email',
        ]);

        $randomInteger = random_int(11111, 99999);

        $fullName = $request->get('full_name');
        $email = $request->get('email');

        Cache::put($email, $randomInteger, now()->addMinutes(2));

        Log::info("OTP sent for: ".$email." ,OTP: ".$randomInteger);

        try {
            $resend = \Resend::client(env('MAIL_RESEND_API_KEY'));

            $resend->emails->send([
                'from' => 'ridesense@resend.dev',
                'to' => $email,
                'subject' => 'RideSense OTP for Signup',
                'html' => 'Your RideSens signup OTP is : '. $randomInteger
            ]);
            $apiKey = env('MAILGUN_API_KEY');
            $response = \Illuminate\Support\Facades\Http::withBasicAuth('api', $apiKey)
                ->asForm()
                ->post("https://api.mailgun.net/v3/sandboxf126ef6518f84635ad24d7ab4437d576.mailgun.org/messages", [
                    'from' => "Mailgun Sandbox <postmaster@sandboxf126ef6518f84635ad24d7ab4437d576.mailgun.org>",
                    'to' => 'Rafsan <rafsanhasin@yahoo.com>',
                    'subject' => 'Hello Rafsan',
                    'text' => 'Your RideSens signup OTP is : '. $randomInteger,
                ]);
        } catch (\Exception $exception) {
            Log::info("FAILED to send OTP for: ".$email." ,OTP: ".$randomInteger);
            Log::info("Email send EXCEPTION :: ". $exception->getMessage());

            return response()->json([
                'success' => false,
                'message'    => $exception->getMessage()
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message'    => "OTP Generated"
        ], 200);
    }

    public function signup(Request $request): JsonResponse {
        $request->validate([
            'full_name' => 'required|string|max:255',
            'email'  => 'required|email|unique:users,email',
            'otp'  => 'required|digits:5',
            'password' => 'required|min:6'
        ]);

        $fullName = $request->get('full_name');
        $email = $request->get('email');
        $otp = $request->get('otp');
        $password = $request->get('password');

        $otpCache = Cache::get($email);

        if(blank($otpCache)) {
            return response()->json([
                'success' => false,
                'message'    => "Invalid OTP"
            ], 400);
        } elseif ($otpCache != $otp) {
            return response()->json([
                'success' => false,
                'message'    => "Invalid OTP"
            ], 400);
        }

        try {
            User::create([
                'email' => $email,
                'password' => bcrypt($password),
                'name' => $fullName,
                'email_verified_at' => Carbon::now(),
            ]);
        } catch (\Exception $exception) {
            Log::info("User signup Failed:: ". $exception->getMessage());
            return response()->json([
                'success' => false,
                'message'    => "Internal Server Error"
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message'    => "Signup Successful"
        ], 200);
    }

    public function getProfile(Request $request): JsonResponse {
        $user = $request->user();

        return response()->json([
            'success' => true,
            'message' => 'User profile retrieved successfully.',
            'data'    => $user
        ], 200);
    }

    public function updateProfile(Request $request): JsonResponse {
        $request->validate([
            'full_name' => 'sometimes|string|max:255',
            'password' => 'sometimes|min:6',
            'old_password' => 'sometimes|min:6',
            'phone' => 'sometimes|digits:11|regex:/^\d{2}[13456789]\d{8}$/',
            'motorcycle_model' => 'sometimes|string|max:255',
            'gender' => ['sometimes', Rule::enum(Gender::class)],
            'date_of_birth' => ['sometimes', 'date_format:Y-m-d', 'before:today'],
            'profile_photo_url' => 'sometimes|string|max:255',
            'location_sharing_enabled' => 'sometimes|in:0,1|digits:1',
        ],
        [
            'phone.regex' => 'The phone number must be exactly 11 digits and contain a valid operator code.',
        ]);

        $resData = null;

        $fullName = $request->get('full_name');
        $password = $request->get('password');
        $oldPassword = $request->get('old_password');
        $phone = $request->get('phone');
        $motorcycleModel = $request->get('motorcycle_model');
        $gender = $request->get('gender');
        $dob = $request->get('date_of_birth');
        $profilePhotoUrl = $request->get('profile_photo_url');
        $LocationSharingEnabled = $request->get('location_sharing_enabled');

        $user = $request->user();

        if(!blank($fullName)) {
            $user->name = $fullName;
        }

        if(!blank($password)) {
            if(!Hash::check($oldPassword, $user->password)) {
                return response()->json([
                    'success' => false,
                    'message'    => "Old Password is not correct"
                ], 400);
            }

            $user->password = bcrypt($password);

            // 1. Revoke old access tokens
            $tokenIds = $user->tokens()->pluck('id');
            $user->tokens()->update(['revoked' => true]);

// 2. Revoke linked refresh tokens
            if ($tokenIds->isNotEmpty()) {
                DB::table('oauth_refresh_tokens')
                    ->whereIn('access_token_id', $tokenIds)
                    ->update(['revoked' => true]);
            }


            $resData = $user->createToken('auth_token')->accessToken;
        }

        if(!blank($phone)) {
            $user->phone = $phone;
        }

        if(!blank($motorcycleModel)) {
            $user->motorcycle_model = $motorcycleModel;
        }

        if(!blank($gender)) {
            $user->gender = $gender;
        }

        if(!blank($dob)) {
            $user->date_of_birth = $dob;
        }

        if(!blank($profilePhotoUrl)) {
            $user->profile_photo_url = $profilePhotoUrl;
        }

        if(!blank($LocationSharingEnabled)) {
            $user->location_sharing_enabled = $LocationSharingEnabled;
        }

        if(!blank($phone)
            && !blank($motorcycleModel)
            && !blank($dob)
            && !blank($profilePhotoUrl)
            && !blank($LocationSharingEnabled)
        ) {
            $user->profile_completed = 1;
            $user->profile_completed_at = Carbon::now();
        }

        try {
            $user->save();
        } catch (\Exception $exception) {
            Log::info("User update Failed:: ". $exception->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Internal Server Error: '.$exception->getMessage(),
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'User profile updated successfully.',
            'data' => $resData
        ], 200);
    }

    public function logout(Request $request): JsonResponse {
        $user = $request->user();

        // 1. Revoke old access tokens
        $tokenIds = $user->tokens()->pluck('id');
        $user->tokens()->update(['revoked' => true]);

        if ($tokenIds->isNotEmpty()) {
            DB::table('oauth_refresh_tokens')
                ->whereIn('access_token_id', $tokenIds)
                ->update(['revoked' => true]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Successfully Logged Out.'
        ], 200);
    }
}
