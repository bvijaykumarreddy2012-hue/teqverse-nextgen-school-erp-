<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class MustBeSiteAdmin
{
    /**
     * Ensure the request is authenticated before evaluating role methods.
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

        if ($user->isSiteAdmin()) {
            return $next($request);
        }

        $redirects = [
            'isAdmin' => '/admin/dashboard',
            'isTeacher' => '/teacher/dashboard',
            'isStudent' => '/student/dashboard',
            'isLibrarian' => '/library/dashboard',
            'isAlumni' => '/alumni/dashboard',
            'isReceptionist' => '/receptionist/dashboard',
            'isAccountant' => '/accountant/dashboard',
            'isStockKeeper' => '/stock/stockproduct/show',
            'isNonTeachingStaff' => '/nonteaching/dashboard',
            'isParent' => '/parent/dashboard',
        ];

        foreach ($redirects as $roleCheck => $destination) {
            if ($user->{$roleCheck}()) {
                return redirect($destination);
            }
        }

        abort(403, 'You are not authorized to access the site administration area.');
    }
}
