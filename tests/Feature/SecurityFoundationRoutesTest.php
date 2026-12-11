<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace Tests\Feature;

use App\Http\Middleware\MustBeSchoolAdmin;
use App\Http\Middleware\MustBeSiteAdmin;
use Illuminate\Http\Request;
use Tests\TestCase;

class SecurityFoundationRoutesTest extends TestCase
{
    public function test_cache_clear_maintenance_endpoint_is_not_publicly_registered(): void
    {
        $this->get('/cache-clear')->assertNotFound();
    }

    public function test_sms_test_endpoint_is_not_publicly_registered(): void
    {
        $this->get('/checksms')->assertNotFound();
    }

    public function test_school_admin_middleware_redirects_guests_to_login(): void
    {
        $request = Request::create('/admin/dashboard', 'GET');
        $request->setUserResolver(static fn () => null);

        $response = (new MustBeSchoolAdmin())->handle(
            $request,
            static fn () => response('unexpected access')
        );

        $this->assertTrue($response->isRedirect(route('login')));
    }

    public function test_site_admin_middleware_redirects_guests_to_login(): void
    {
        $request = Request::create('/plugins', 'GET');
        $request->setUserResolver(static fn () => null);

        $response = (new MustBeSiteAdmin())->handle(
            $request,
            static fn () => response('unexpected access')
        );

        $this->assertTrue($response->isRedirect(route('login')));
    }
}
