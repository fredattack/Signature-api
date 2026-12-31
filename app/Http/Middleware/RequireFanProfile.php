<?php

namespace App\Http\Middleware;

use App\Models\FanProfile;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireFanProfile
{
    /**
     * Without a profile there is no birth date: the fan sees nothing yet
     *
     * A suspended fan still reads why, and may contest it.
     */
    public function handle(Request $request, Closure $next, string $suspended = 'refused'): Response
    {
        $profile = FanProfile::firstWhere('user_id', $request->user()?->id);

        if (! $profile) {
            return response()->json(['message' => 'Create a fan profile first.', 'code' => 'profile_required'], 403);
        }

        if ($profile->suspended_at && $suspended !== 'allowed') {
            return response()->json(['message' => 'This fan profile is suspended.', 'code' => 'suspended'], 403);
        }

        $request->attributes->set('fan', $profile);

        return $next($request);
    }
}
