<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;


class AuthController extends Controller
{
    public function signup(Request $request)
    {
        $validateUser = Validator::make(
            $request->all(),
            [
                'name' => 'required',
                'email' => 'required|email|unique:users,email',
                'password' => 'required',
            ]
        );

        if ($validateUser->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation error',
                'errors' => $validateUser->errors()->all(),
            ], 422);
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => $request->password,
        ]);

        return response()->json([
            'status' => true,
            'user' => $user,
        ], 200);
    }

    public function login(Request $request)
    {
        $validateUser = Validator::make(
            $request->all(),
            [
                'email' => 'required|email',
                'password' => 'required',
                'device_name' => 'nullable|string|max:255',
                'device_id' => 'nullable|string|max:255',
            ]
        );

        if ($validateUser->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation error',
                'errors' => $validateUser->errors()->all(),
            ], 422);
        }

        if (! Auth::attempt(['email' => $request->email, 'password' => $request->password])) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid credentials',
            ], 401);
        }

        /** @var User $authuser */
        $authuser = Auth::user();
        $otherDeviceCount = $authuser->tokens()->count();
        $deviceName = $this->resolveDeviceName($request);
        $newToken = $authuser->createToken($deviceName, ['*'], now()->addMinutes(10));
        $accessToken = $newToken->accessToken;

        $accessToken->forceFill([
            'device_name' => $deviceName,
            'device_id' => $this->resolveDeviceId($request),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'logged_in_at' => now(),
        ])->save();

        return response()->json([
            'status' => true,
            'message' => $otherDeviceCount > 0
                ? 'Login successful. Other devices are still active.'
                : 'Login successful.',
            'token' => $newToken->plainTextToken,
            'type' => 'bearer',
            'device' => [
                'name' => $accessToken->device_name,
                'device_id' => $accessToken->device_id,
                'ip_address' => $accessToken->ip_address,
            ],
            'has_other_devices' => $otherDeviceCount > 0,
            'active_device_count' => $otherDeviceCount + 1,
        ], 200);
    }

    public function devices(Request $request)
    {
        $currentTokenId = optional($request->user()->currentAccessToken())->id;

        $devices = $request->user()
            ->tokens()
            ->latest('id')
            ->get()
            ->map(function ($token) use ($currentTokenId) {
                return [
                    'id' => $token->id,
                    'name' => $token->device_name ?: $token->name,
                    'device_id' => $token->device_id,
                    'ip_address' => $token->ip_address,
                    'user_agent' => $token->user_agent,
                    'logged_in_at' => $token->logged_in_at,
                    'last_used_at' => $token->last_used_at,
                    'is_current' => $token->id === $currentTokenId,
                ];
            })
            ->values();

        return response()->json([
            'status' => true,
            'devices' => $devices,
        ], 200);
    }

    public function logout(Request $request)
    {
        $currentToken = $request->user()->currentAccessToken();

        if ($currentToken) {
            $currentToken->delete();
        }

        return response()->json([
            'status' => true,
            'message' => 'Current device logged out successfully.',
        ], 200);
    }

    public function logoutOtherDevices(Request $request)
    {
        $currentToken = $request->user()->currentAccessToken();

        if (! $currentToken) {
            return response()->json([
                'status' => false,
                'message' => 'Current access token not found.',
            ], 400);
        }

        $deletedCount = $request->user()
            ->tokens()
            ->where('id', '!=', $currentToken->id)
            ->delete();

        return response()->json([
            'status' => true,
            'message' => 'Other devices logged out successfully.',
            'deleted_devices' => $deletedCount,
        ], 200);
    }

    private function resolveDeviceName(Request $request): string
    {
        if ($request->filled('device_name')) {
            return $request->string('device_name')->toString();
        }

        return $request->userAgent() ?: 'Unknown device';
    }

    private function resolveDeviceId(Request $request): ?string
    {
        $deviceId = $request->input('device_id', $request->header('X-Device-Id'));

        return is_string($deviceId) && $deviceId !== '' ? $deviceId : null;
    }
}
