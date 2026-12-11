<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class MustBeParent
{
    /**
     * Ensure the request is authenticated before checking the parent role.
     *
     * @param  Request  $request
     * @param  Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->guest(route('login'));
        }

        if ($user->isParent()) {
            return $next($request);
        }

        $redirects = [
            'isSiteAdmin' => '/superadmin/dashboard',
            'isAdmin' => '/admin/dashboard',
            'isTeacher' => '/teacher/dashboard',
            'isStudent' => '/student/dashboard',
            'isLibrarian' => '/library/dashboard',
        ];

        foreach ($redirects as $roleCheck => $destination) {
            if ($user->{$roleCheck}()) {
                return redirect($destination);
            }
        }

        abort(403, 'You are not authorized to access the parent area.');
    }
}
