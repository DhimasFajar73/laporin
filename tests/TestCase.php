<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    //

    /**
     * Berganti user di tengah tes sama dengan login sebagai orang lain, jadi sidik
     * password user sebelumnya (AuthenticateSession) tidak boleh ikut terbawa.
     */
    public function actingAs(\Illuminate\Contracts\Auth\Authenticatable $user, $guard = null)
    {
        $this->app['session']->forget('password_hash_web');

        return parent::actingAs($user, $guard);
    }
}
