<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Admin\Account;
use App\Livewire\Admin\Dashboard;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\ServiceCategory;
use App\Models\User;
use App\Services\AdminDashboardService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AdminAccountAndFiltersTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->admin = User::factory()->admin()->create([
            'email' => 'boss@example.ma',
            'password' => 'OldPassword2026x',
        ]);
        $this->admin->assignRole('admin');
        $this->actingAs($this->admin);
    }

    // ----------------------------------------------------------------- account

    public function test_the_account_page_is_available_to_staff(): void
    {
        $this->get('/admin/account')->assertOk()->assertSee('My account');
    }

    public function test_a_guest_cannot_open_the_account_page(): void
    {
        auth()->logout();

        $this->get('/admin/account')->assertRedirect(route('admin.login'));
    }

    public function test_details_are_updated_without_the_password_when_the_email_is_unchanged(): void
    {
        Livewire::test(Account::class)
            ->set('name', 'New Boss')
            ->set('phone', '+212611223344')
            ->call('saveProfile')
            ->assertHasNoErrors();

        $this->assertSame('New Boss', $this->admin->fresh()->name);
        $this->assertSame('+212611223344', $this->admin->fresh()->phone);
    }

    public function test_changing_the_email_needs_the_current_password(): void
    {
        Livewire::test(Account::class)
            ->set('email', 'new@example.ma')
            ->call('saveProfile')
            ->assertHasErrors(['profilePassword']);

        $this->assertSame('boss@example.ma', $this->admin->fresh()->email);

        Livewire::test(Account::class)
            ->set('email', 'new@example.ma')
            ->set('profilePassword', 'OldPassword2026x')
            ->call('saveProfile')
            ->assertHasNoErrors();

        $this->assertSame('new@example.ma', $this->admin->fresh()->email);
    }

    public function test_the_email_must_be_unique(): void
    {
        User::factory()->client()->create(['email' => 'taken@example.ma']);

        Livewire::test(Account::class)
            ->set('email', 'taken@example.ma')
            ->set('profilePassword', 'OldPassword2026x')
            ->call('saveProfile')
            ->assertHasErrors(['email']);
    }

    public function test_the_password_is_changed_and_tokens_are_revoked(): void
    {
        $this->admin->createToken('phone');

        Livewire::test(Account::class)
            ->set('currentPassword', 'OldPassword2026x')
            ->set('newPassword', 'BrandNewPassword2026')
            ->set('newPasswordConfirmation', 'BrandNewPassword2026')
            ->call('savePassword')
            ->assertHasNoErrors();

        $this->assertTrue(Hash::check('BrandNewPassword2026', $this->admin->fresh()->password));
        $this->assertSame(0, $this->admin->tokens()->count());
    }

    public function test_a_wrong_current_password_is_refused(): void
    {
        Livewire::test(Account::class)
            ->set('currentPassword', 'not-the-password')
            ->set('newPassword', 'BrandNewPassword2026')
            ->set('newPasswordConfirmation', 'BrandNewPassword2026')
            ->call('savePassword')
            ->assertHasErrors(['currentPassword']);

        $this->assertTrue(Hash::check('OldPassword2026x', $this->admin->fresh()->password));
    }

    public function test_a_short_or_unconfirmed_password_is_refused(): void
    {
        Livewire::test(Account::class)
            ->set('currentPassword', 'OldPassword2026x')
            ->set('newPassword', 'short1')
            ->set('newPasswordConfirmation', 'other')
            ->call('savePassword')
            ->assertHasErrors(['newPassword', 'newPasswordConfirmation']);
    }

    public function test_an_avatar_can_be_uploaded_and_removed(): void
    {
        Storage::fake(config('bimyou.uploads_disk', 'public'));

        Livewire::test(Account::class)
            ->set('avatar', UploadedFile::fake()->image('me.png', 200, 200))
            ->call('saveAvatar')
            ->assertHasNoErrors();

        $path = $this->admin->fresh()->avatar_path;
        $this->assertNotNull($path);
        Storage::disk(config('bimyou.uploads_disk', 'public'))->assertExists($path);

        Livewire::test(Account::class)->call('removeAvatar');

        $this->assertNull($this->admin->fresh()->avatar_path);
        Storage::disk(config('bimyou.uploads_disk', 'public'))->assertMissing($path);
    }

    public function test_only_images_are_accepted_as_avatar(): void
    {
        Storage::fake(config('bimyou.uploads_disk', 'public'));

        Livewire::test(Account::class)
            ->set('avatar', UploadedFile::fake()->create('evil.pdf', 10, 'application/pdf'))
            ->call('saveAvatar')
            ->assertHasErrors(['avatar']);
    }

    public function test_other_devices_can_be_signed_out(): void
    {
        config(['session.driver' => 'database']);

        foreach (['other-one', 'other-two'] as $id) {
            DB::table('sessions')->insert([
                'id' => $id,
                'user_id' => $this->admin->id,
                'ip_address' => '10.0.0.1',
                'user_agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X) Safari/605',
                'payload' => '',
                'last_activity' => now()->timestamp,
            ]);
        }

        Livewire::test(Account::class)->call('signOutSession', 'other-one');
        $this->assertDatabaseMissing('sessions', ['id' => 'other-one']);
        $this->assertDatabaseHas('sessions', ['id' => 'other-two']);

        Livewire::test(Account::class)->call('signOutOtherSessions');
        $this->assertDatabaseMissing('sessions', ['id' => 'other-two']);
    }

    public function test_one_staff_member_cannot_sign_out_anothers_device(): void
    {
        config(['session.driver' => 'database']);
        $other = User::factory()->admin()->create();

        DB::table('sessions')->insert([
            'id' => 'not-mine', 'user_id' => $other->id, 'ip_address' => '10.0.0.2',
            'user_agent' => 'x', 'payload' => '', 'last_activity' => now()->timestamp,
        ]);

        Livewire::test(Account::class)->call('signOutSession', 'not-mine');

        $this->assertDatabaseHas('sessions', ['id' => 'not-mine']);
    }

    // ----------------------------------------------------------- dashboard filter

    public function test_the_dashboard_shows_one_filter_button(): void
    {
        Livewire::test(Dashboard::class)
            ->assertSee('Filters')
            ->assertSee('Custom range');
    }

    public function test_a_custom_range_replaces_the_period(): void
    {
        $from = now()->subDays(10)->format('Y-m-d');
        $to = now()->subDays(2)->format('Y-m-d');

        Livewire::test(Dashboard::class)
            ->set('from', $from)
            ->set('to', $to)
            ->assertSet('period', 'custom');
    }

    public function test_choosing_a_preset_clears_the_custom_range(): void
    {
        Livewire::test(Dashboard::class)
            ->set('from', now()->subDays(10)->format('Y-m-d'))
            ->set('to', now()->format('Y-m-d'))
            ->call('setPeriod', '7d')
            ->assertSet('period', '7d')
            ->assertSet('from', '')
            ->assertSet('to', '');
    }

    public function test_reversed_or_unreadable_dates_are_handled(): void
    {
        Livewire::test(Dashboard::class)
            ->set('from', now()->format('Y-m-d'))
            ->set('to', now()->subDays(5)->format('Y-m-d'))
            ->assertSet('period', 'custom')
            ->assertSet('from', now()->subDays(5)->format('Y-m-d'));

        Livewire::test(Dashboard::class)
            ->set('from', 'garbage')
            ->set('to', '2026-13-45')
            ->assertSet('period', '30d')
            ->assertSet('from', '');
    }

    public function test_reset_returns_to_the_defaults(): void
    {
        Livewire::test(Dashboard::class)
            ->call('setPeriod', '90d')
            ->set('category', (string) ServiceCategory::factory()->create()->id)
            ->call('resetFilters')
            ->assertSet('period', '30d')
            ->assertSet('category', '');
    }

    public function test_the_range_never_goes_into_the_future_or_beyond_a_year(): void
    {
        $service = app(AdminDashboardService::class);

        [, $start, $end] = $service->resolveRange('custom', now()->subYears(3)->format('Y-m-d'), now()->addMonth()->format('Y-m-d'));

        $this->assertTrue($end->lte(now()->endOfDay()));
        $this->assertLessThanOrEqual(366 + 31, (int) round($start->diffInDays($end, true)) + 1);
    }

    public function test_the_category_filter_limits_bookings_and_revenue(): void
    {
        $plumbing = ServiceCategory::factory()->create(['parent_id' => null]);
        $roofing = ServiceCategory::factory()->create(['parent_id' => null]);

        $inPlumbing = Booking::factory()->create(['category_id' => $plumbing->id]);
        Booking::factory()->count(2)->create(['category_id' => $roofing->id]);

        Payment::factory()->captured()->create(['booking_id' => $inPlumbing->id, 'amount' => 5000, 'platform_fee' => 500, 'payout_amount' => 4500]);

        $service = app(AdminDashboardService::class);

        $all = $service->overview('30d');
        $filtered = $service->overview('30d', null, null, $plumbing->id);
        $other = $service->overview('30d', null, null, $roofing->id);

        $this->assertSame(3, $all['totals']['bookings']);
        $this->assertSame(1, $filtered['totals']['bookings']);
        $this->assertSame(5000, $filtered['totals']['revenue']);
        $this->assertSame(0, $other['totals']['revenue']);
    }

    public function test_the_filtered_dashboard_exports_a_csv(): void
    {
        Livewire::test(Dashboard::class)
            ->set('from', now()->subDays(6)->format('Y-m-d'))
            ->set('to', now()->format('Y-m-d'))
            ->call('exportCsv')
            ->assertFileDownloaded();
    }
}
