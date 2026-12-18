<?php

namespace App\Http\Responses;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;

class LoginResponse implements LoginResponseContract
{
    /**
     * Return to the scanned QR page, or to the landing page of the user's role.
     *
     * Other intended URLs are ignored because tablets are shared between roles.
     *
     * @param  Request  $request
     */
    public function toResponse($request): JsonResponse|RedirectResponse
    {
        if ($request->wantsJson()) {
            return response()->json(['two_factor' => false]);
        }

        return redirect()->to(self::destination($request->user()));
    }

    public static function destination(User $user): string
    {
        $intended = (string) session()->pull('url.intended');

        return str_starts_with((string) parse_url($intended, PHP_URL_PATH), '/scan/')
            ? $intended
            : route($user->role->homeRoute());
    }
}
