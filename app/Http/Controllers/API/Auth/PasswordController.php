<?php

namespace App\Http\Controllers\API\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuthService;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;

class PasswordController extends Controller
{
    public function __construct(
        protected AuthService $authService
    ) {}

    public function forgot(ForgotPasswordRequest $request)
    {
        $this->authService->sendResetLink($request->validated());

        return response()->json([
            'status' => true,
            'message' => 'Password reset link sent'
        ]);
    }

    public function reset(ResetPasswordRequest $request)
    {
        // $this->authService->resetPassword($request->validated());

        $status = $this->authService->sendResetLink($request->validated());

        if ($status !== \Password::RESET_LINK_SENT) {
            return response()->json([
                'status' => false,
                'message' => __($status)
            ], 400);
        }

        return response()->json([
            'status' => true,
            'message' => 'Password reset successful'
        ]);
    }
}
