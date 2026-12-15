<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Resources\UserResource;
use Illuminate\Support\Facades\Auth;

class PasswordController extends Controller
{
    /**
     * Replace the password someone was given with their own.
     */
    public function update(ChangePasswordRequest $request): UserResource
    {
        $user = $request->user();
        $user->forceFill([
            'password' => $request->validated('password'),
            'must_change_password' => false,
        ])->save();

        // Sessions are tied to the password: log in again here, which ends the ones on other devices.
        $guard = Auth::guard('web');
        $guard->login($user, $request->hasCookie($guard->getRecallerName()));

        return new UserResource($user);
    }
}
