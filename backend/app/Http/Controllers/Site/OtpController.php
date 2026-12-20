<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Http\Requests\Site\OtpSendRequest;
use App\Http\Requests\Site\OtpVerifyRequest;
use App\Services\Otp;
use Illuminate\Http\JsonResponse;

/** Website OTP widget (public/scripts/site.js [data-otp]), Step 16c-2. */
class OtpController extends Controller
{
    public function send(OtpSendRequest $request, Otp $otp): JsonResponse
    {
        $error = $otp->send($request->validated('mobile'));

        return $error ? response()->json(['message' => $error], 429) : response()->json((object) []);
    }

    public function verify(OtpVerifyRequest $request, Otp $otp): JsonResponse
    {
        $data = $request->validated();
        if (! $otp->verify($data['mobile'], $data['code'])) {
            return response()->json([
                'message' => 'That code is not right or has expired.',
                'errors' => ['code' => ['That code is not right or has expired.']],
            ], 422);
        }

        return response()->json((object) []);
    }
}
