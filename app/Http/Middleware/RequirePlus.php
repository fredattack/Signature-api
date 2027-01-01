<?php

namespace App\Http\Middleware;

use App\Actions\Subscription\CheckPremiumAccessAction;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequirePlus
{
    public function __construct(private readonly CheckPremiumAccessAction $plus) {}

    /**
     * The whole Fans tab belongs to signIdol+
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $this->plus->execute($user)) {
            return response()->json(['message' => 'The fans are for signIdol+.', 'code' => 'plus_required'], 403);
        }

        return $next($request);
    }
}
