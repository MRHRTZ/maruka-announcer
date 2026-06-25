<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Services\UserService;
use Symfony\Component\HttpFoundation\Response;

class AutoGuestLogin
{
    protected UserService $userService;

    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            $guestUser = $this->userService->getOrCreateGuestUser();
            Auth::login($guestUser, true);
        }

        return $next($request);
    }
}
