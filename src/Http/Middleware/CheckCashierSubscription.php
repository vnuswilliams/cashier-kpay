<?php

namespace VnusWilliams\CashierKPay\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckCashierSubscription
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, ?string $planSlug = null): Response
    {
        $user = $request->user();

        if (! $user || ! $user->hasActiveSubscription()) {
            return $this->deny($request);
        }

        if ($planSlug && $user->currentPlan()?->slug !== $planSlug) {
            return $this->deny($request);
        }

        return $next($request);
    }

    /**
     * Deny the request with appropriate response.
     */
    private function deny(Request $request): Response
    {
        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'You do not have an active subscription.',
            ], 403);
        }

        return redirect()->route('home')->with('error', 'You do not have an active subscription.');
    }
}
