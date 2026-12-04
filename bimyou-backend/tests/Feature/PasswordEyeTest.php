<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PasswordEyeTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_sign_up_pages_get_the_show_password_button(): void
    {
        foreach (['/register/client', '/register/tradesperson', '/login'] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('pw-eye', false)
                ->assertSee('Show password');
        }
    }

    public function test_the_admin_sign_in_page_has_the_show_password_button(): void
    {
        $this->get('/admin/login')->assertOk()->assertSee('pw-eye', false)->assertSee('x-data', false);
    }
}
