<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class Access
{
    public function handle(Request $request, Closure $next, string $level = 'active')
    {
        $user = $request->user();
        abort_if(!$user || $user->locked, 403);
        abort_if(($level === 'admin' && !$user->admin) || ($level === 'member' && $user->admin), 403);
        return $next($request);
    }
}
