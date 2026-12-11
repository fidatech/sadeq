<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ApiToken;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/** Sign-in of the mobile app: username and password give a token. */
class AuthController extends Controller
{
    public function login(Request $request)
    {
        $data = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
            'device' => 'nullable|string|max:120',
        ]);

        $user = User::where('username', $data['username'])->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => __('auth.failed')], 422);
        }
        if (! $user->hasRole('admin')) {
            return response()->json(['message' => __('ui.app_no_access')], 403);
        }

        return response()->json([
            'token' => ApiToken::issue($user, $data['device'] ?? null),
            'user' => $this->profile($user),
        ]);
    }

    public function me(Request $request)
    {
        return response()->json(['user' => $this->profile($request->user())]);
    }

    public function logout(Request $request)
    {
        $request->attributes->get('api_token')?->delete();

        return response()->json(['message' => 'ok']);
    }

    /** What the app needs to know about the signed-in user and the company. */
    private function profile(User $user): array
    {
        $setting = Setting::first();

        return [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'permissions' => $user->getAllPermissions()->pluck('name')->values(),
            'company' => [
                'name' => $setting->company_name ?? config('app.name'),
                'address' => $setting->address ?? null,
                'logo' => ! empty($setting?->logo) ? asset('images/'.$setting->logo) : null,
            ],
        ];
    }
}
