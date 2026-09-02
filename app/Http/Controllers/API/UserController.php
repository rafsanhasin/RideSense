<?php

namespace App\Http\Controllers\API;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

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
            Mail::raw('OTP is : '. $randomInteger, function ($message)  use ($email) {
                $message->to($email)
                    ->from('info@test-z0vklo63wmxl7qrx.mlsender.net')
                    ->subject('RideSense OTP for Signup');
            });
        } catch (\Exception $exception) {
            Log::info("FAILED to send OTP for: ".$email." ,OTP: ".$randomInteger);
            Log::info("Email send EXCEPTION :: ". $exception->getMessage());

            return response()->json([
                'success' => false,
                'message'    => "Failed to send OTP to email"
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
                'name' => $fullName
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
}
