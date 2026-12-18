<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    /**
     * Send users to the landing page of their role, and guests to the login page.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        return redirect()->route($request->user()?->role->homeRoute() ?? 'login');
    }
}
