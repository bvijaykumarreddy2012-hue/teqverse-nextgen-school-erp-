<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\\Http\\Controllers\\Auth;

use App\\Http\\Controllers\\Controller;
use App\\Models\\User;
use Illuminate\\Support\\Facades\\Auth;

class ImpersonateController extends Controller
{
    /**
     * Start impersonation only for a supported role in the actor's school.
     *
     * School administrators must never be able to cross a school boundary.
     */
    public function impersonate($id)
    {
        $this->startImpersonation($id, [User::TEACHER_USERGROUP_ID], true);

        return redirect('/teacher/dashboard');
    }

    public function librarianimpersonate($id)
    {
        $this->startImpersonation($id, [User::LIBRARIAN_USERGROUP_ID], true);

        return redirect('/library/dashboard');
    }

    public function studentimpersonate($id)
    {
        $this->startImpersonation($id, [User::STUDENT_USERGROUP_ID], true);

        return redirect('/student/dashboard');
    }

    /**
     * Platform site administrators may impersonate school administrators,
     * but never another platform administrator.
     */
    public function schoolAdminimpersonate($id)
    {
        $this->startImpersonation($id, [
            User::SCHOOLADMIN_USERGROUP_ID,
            User::SCHOOLSUBADMIN_USERGROUP_ID,
        ], false);

        return redirect('/admin/dashboard');
    }

    /**
     * Stop impersonation and return to the original account's dashboard.
     */
    public function stopImpersonate()
    {
        $user = Auth::user();

        abort_unless($user, 401);

        $user->stopImpersonating();

        if ($user->usergroup_id == User::TEACHER_USERGROUP_ID) {
            return redirect('/teacher/dashboard');
        }

        if ($user->usergroup_id == User::SCHOOLADMIN_USERGROUP_ID
            || $user->usergroup_id == User::SCHOOLSUBADMIN_USERGROUP_ID) {
            return redirect('/admin/dashboard');
        }

        if ($user->usergroup_id == User::SITEADMIN_USERGROUP_ID
            || $user->usergroup_id == User::SITESUBADMIN_USERGROUP_ID) {
            return redirect('/superadmin/dashboard');
        }

        if ($user->usergroup_id == User::STUDENT_USERGROUP_ID) {
            return redirect('/student/dashboard');
        }

        if ($user->usergroup_id == User::LIBRARIAN_USERGROUP_ID) {
            return redirect('/library/dashboard');
        }

        if ($user->usergroup_id == User::RECEPTIONIST_USERGROUP_ID) {
            return redirect('/receptionist/dashboard');
        }

        if ($user->usergroup_id == User::ACCOUNTANT_USERGROUP_ID) {
            return redirect('/accountant/dashboard');
        }

        abort(403, 'No dashboard is available for this account.');
    }

    /**
     * Validate the acting user's privilege, target role, and tenant boundary.
     *
     * @param  int|string  $id
     * @param  array<int>  $allowedUsergroups
     */
    private function startImpersonation($id, array $allowedUsergroups, bool $sameSchool): User
    {
        $actor = Auth::user();

        abort_unless($actor, 401);

        if ($sameSchool) {
            abort_unless($actor->isAdmin(), 403);
            abort_unless($actor->school_id, 403);
        } else {
            abort_unless($actor->isSiteAdmin(), 403);
        }

        $query = User::query()
            ->whereKey($id)
            ->whereIn('usergroup_id', $allowedUsergroups);

        if ($sameSchool) {
            $query->where('school_id', $actor->school_id);
        }

        $target = $query->firstOrFail();

        abort_unless((int) $target->id !== (int) $actor->id, 403);

        $actor->setImpersonating($target->id);

        return $target;
    }
}
