<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordIsChanged
{
    /**
     * Send users with a temporary password to the page where they replace it.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->must_change_password) {
            return $next($request);
        }

        abort_if($request->expectsJson() || $request->hasHeader('X-Livewire'), 403, 'กรุณาเปลี่ยนรหัสผ่านก่อนใช้งาน');

        return redirect()->guest(route('password.change'));
    }
}
