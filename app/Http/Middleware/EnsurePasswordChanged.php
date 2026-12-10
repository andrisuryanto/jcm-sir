<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordChanged
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        if ($user !== null
            && $user->must_change_password
            && ! $request->routeIs([
                'password.change',
                'password.change.store',
                'auth.temporary-password',
                'logout',
            ])) {
            return redirect()->route('password.change');
        }

        return $next($request);
    }
}
