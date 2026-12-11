<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2026 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Ensures a parent can access only a child linked to that parent within
 * the same school. This is applied to parent API routes after authentication.
 */
class EnsureChildBelongsToParent
{
    public function handle(Request $request, Closure $next, string $param = 'student_id')
    {
        $parent = $request->user();

        abort_unless($parent && $parent->isParent(), 403);

        $studentId = $request->route($param);

        $isOwnChild = $parent->children()
            ->where('student_id', $studentId)
            ->where('school_id', $parent->school_id)
            ->whereHas('userStudent', function ($query) use ($parent) {
                $query->where('school_id', $parent->school_id);
            })
            ->exists();

        abort_unless($isOwnChild, 403);

        return $next($request);
    }
}
