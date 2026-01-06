<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Organization;
use App\Models\User;

class EnsureOrgBelongs
{
    public function handle(Request $request, Closure $next)
    {
        $org_slug = $request->route('org');

        if (!$org_slug) {
            return $next($request);
        }

        // Find organization
        $organization = Organization::where('slug', $org_slug)
            ->where('is_active', 1)
            ->firstOrFail();

        // Verify user has access
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user = User::find(Auth::id());
        if (!$user->isMemberOf($organization)) {
            abort(403, 'You do not have access to this organization');
        }

        // Store in session
        session(['current_org' => $organization]);

        return $next($request);
    }
}