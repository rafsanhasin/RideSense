<?php

namespace App\Http\Controllers\API;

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
            'email'  => 'required|email',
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
}
