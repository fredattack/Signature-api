<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Auth\DeleteAccountAction;
use App\Actions\Auth\DisableMfaAction;
use App\Actions\Auth\ForgotPasswordAction;
use App\Actions\Auth\LoginUserAction;
use App\Actions\Auth\LogoutUserAction;
use App\Actions\Auth\OauthAppleAction;
use App\Actions\Auth\OauthGoogleAction;
use App\Actions\Auth\RefreshTokenAction;
use App\Actions\Auth\RegisterUserAction;
use App\Actions\Auth\ResetPasswordAction;
use App\Actions\Auth\SetupMfaAction;
use App\Actions\Auth\VerifyMfaAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\DisableMfaRequest;
use App\Http\Requests\Auth\EmailRequest;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\LogoutRequest;
use App\Http\Requests\Auth\OauthAppleRequest;
use App\Http\Requests\Auth\OauthGoogleRequest;
use App\Http\Requests\Auth\RefreshTokenRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\VerifyMfaRequest;
use App\Http\Resources\AuthResource;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    /**
     * Register a new user
     */
    public function register(
        RegisterRequest $request,
        RegisterUserAction $action
    ): JsonResponse {
        /** @var array{email: string, password: string, first_name?: string, last_name?: string} $validated */
        $validated = $request->validated();
        $result = $action->execute($validated);

        return (new AuthResource($result))->response()->setStatusCode(201);
    }

    /**
     * Login user
     */
    public function login(
        LoginRequest $request,
        LoginUserAction $action
    ): AuthResource {
        /** @var array{email: string, password: string, mfa_code?: string|null} $validated */
        $validated = $request->validated();
        $result = $action->execute($validated);

        return new AuthResource($result);
    }

    /**
     * Tell whether an address has an account, so that the app asks for the
     * right thing: a new password, or the one that exists. Registering says it
     * too, and the same limit slows down whoever tries many addresses.
     */
    public function email(EmailRequest $request): JsonResponse
    {
        return response()->json([
            'data' => ['known' => User::where('email', $request->validated('email'))->exists()],
        ]);
    }

    /**
     * Refresh access token
     */
    public function refresh(
        RefreshTokenRequest $request,
        RefreshTokenAction $action
    ): AuthResource {
        /** @var array{refresh_token: string} $validated */
        $validated = $request->validated();
        $result = $action->execute($validated);

        return new AuthResource($result);
    }

    /**
     * Logout user
     */
    public function logout(
        LogoutRequest $request,
        LogoutUserAction $action
    ): JsonResponse {
        /** @var array{refresh_token: string} $validated */
        $validated = $request->validated();
        $action->execute($validated);

        return response()->json([
            'message' => 'Successfully logged out.',
        ]);
    }

    /**
     * Send password reset link
     */
    public function forgotPassword(
        ForgotPasswordRequest $request,
        ForgotPasswordAction $action
    ): JsonResponse {
        /** @var array{email: string} $validated */
        $validated = $request->validated();
        $result = $action->execute($validated);

        return response()->json($result);
    }

    /**
     * Reset password with token
     */
    public function resetPassword(
        ResetPasswordRequest $request,
        ResetPasswordAction $action
    ): JsonResponse {
        /** @var array{token: string, email: string, password: string} $validated */
        $validated = $request->validated();
        $result = $action->execute($validated);

        return response()->json($result);
    }

    /**
     * Setup MFA for user (generate secret and QR code)
     */
    public function setupMfa(
        Request $request,
        SetupMfaAction $action
    ): JsonResponse {
        $result = $action->execute($this->user($request));

        return response()->json([
            'data' => $result,
        ]);
    }

    /**
     * Verify MFA code and enable MFA
     */
    public function verifyMfa(
        VerifyMfaRequest $request,
        VerifyMfaAction $action
    ): JsonResponse {
        /** @var array{code: string} $validated */
        $validated = $request->validated();
        $result = $action->execute($this->user($request), $validated);

        return response()->json($result);
    }

    /**
     * Disable MFA for user
     */
    public function disableMfa(
        DisableMfaRequest $request,
        DisableMfaAction $action
    ): JsonResponse {
        /** @var array{code: string} $validated */
        $validated = $request->validated();
        $result = $action->execute($this->user($request), $validated);

        return response()->json($result);
    }

    /**
     * Authenticate with Apple OAuth
     */
    public function oauthApple(
        OauthAppleRequest $request,
        OauthAppleAction $action
    ): AuthResource {
        /** @var array{identity_token: string} $validated */
        $validated = $request->validated();
        $result = $action->execute($validated);

        return new AuthResource($result);
    }

    /**
     * Authenticate with Google OAuth
     */
    public function oauthGoogle(
        OauthGoogleRequest $request,
        OauthGoogleAction $action
    ): AuthResource {
        /** @var array{identity_token: string} $validated */
        $validated = $request->validated();
        $result = $action->execute($validated);

        return new AuthResource($result);
    }

    /**
     * Get the authenticated user
     */
    public function me(Request $request): UserResource
    {
        return new UserResource($this->user($request));
    }

    /**
     * Delete the account of the authenticated user, for good
     */
    public function deleteAccount(Request $request, DeleteAccountAction $action): JsonResponse
    {
        /** @var array{password?: string|null} $validated */
        $validated = $request->validate(['password' => ['nullable', 'string']]);
        $action->execute($this->user($request), $validated);

        return response()->json(['message' => 'Account deleted.']);
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
