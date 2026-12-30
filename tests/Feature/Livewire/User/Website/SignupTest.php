<?php

namespace Tests\Feature\Livewire\User\Website;

use Tests\TestCase;

class SignupTest extends TestCase
{
    public function test_legacy_signup_address_redirects_to_the_canonical_form(): void
    {
        $this->get('/user/signup')->assertRedirect('/register');
    }
}
