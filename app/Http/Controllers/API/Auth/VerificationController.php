<?php

namespace App\Http\Controllers\API\Auth;

use Illuminate\Foundation\Auth\EmailVerificationRequest;
use App\Http\Controllers\Controller;

class VerificationController extends Controller
{
    // public function verify(EmailVerificationRequest $request)
    // {
    //     $request->fulfill();

    //     return response()->json([
    //         'status' => true,
    //         'message' => 'Email verified successfully'
    //     ]);
    // }

    public function verify(EmailVerificationRequest $request)
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect(config('app.frontend_url'));
        }

        $request->fulfill();

        return response()->view('emails.verification-success', [
            'frontendUrl' => config('app.frontend_url')
        ]);
    }
}
