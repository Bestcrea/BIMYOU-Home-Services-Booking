<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_an_admin_from_an_interactive_password(): void
    {
        $this->artisan('bimyou:create-admin', ['email' => 'Boss@Example.test'])
            ->expectsQuestion('Password (min 12 characters, hidden)', 'a-long-passw0rd-ok')
            ->expectsQuestion('Confirm password', 'a-long-passw0rd-ok')
            ->assertSuccessful();

        $admin = User::query()->where('email', 'boss@example.test')->firstOrFail();
        $this->assertTrue($admin->hasRole('admin'));
        $this->assertSame(UserRole::Admin, $admin->role);
    }

    public function test_it_rejects_weak_or_mismatched_passwords(): void
    {
        $this->artisan('bimyou:create-admin', ['email' => 'boss@example.test'])
            ->expectsQuestion('Password (min 12 characters, hidden)', 'short')
            ->expectsQuestion('Confirm password', 'short')
            ->assertFailed();

        $this->artisan('bimyou:create-admin', ['email' => 'boss@example.test'])
            ->expectsQuestion('Password (min 12 characters, hidden)', 'a-long-passw0rd-ok')
            ->expectsQuestion('Confirm password', 'different-passw0rd')
            ->assertFailed();

        $this->assertSame(0, User::query()->count());
    }

    public function test_it_refuses_to_reuse_a_client_account_email(): void
    {
        User::factory()->client()->create(['email' => 'client@example.test']);

        $this->artisan('bimyou:create-admin', ['email' => 'client@example.test'])
            ->expectsQuestion('Password (min 12 characters, hidden)', 'a-long-passw0rd-ok')
            ->expectsQuestion('Confirm password', 'a-long-passw0rd-ok')
            ->assertFailed();
    }

    public function test_demo_data_is_never_seeded_in_production(): void
    {
        $this->app['env'] = 'production';

        // `--force` is required by db:seed in production; DemoDataSeeder must still refuse.
        $this->artisan('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true])->assertSuccessful();

        $this->assertSame(0, User::query()->count());

        $this->expectException(\RuntimeException::class);
        (new DemoDataSeeder)->run();
    }
}
