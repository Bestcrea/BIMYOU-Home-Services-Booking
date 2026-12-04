<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\UserStatus;
use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\Users;
use App\Models\Booking;
use App\Models\User;
use App\Support\ChartSvg;
use App\Support\Csv;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class AdminUsersAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->admin = User::factory()->admin()->create();
        $this->admin->assignRole('admin');
        $this->actingAs($this->admin);
    }

    public function test_dashboard_renders_cards_charts_and_every_period(): void
    {
        User::factory()->client()->count(2)->create();

        foreach (['7d', '30d', '90d', '12m'] as $period) {
            Livewire::test(Dashboard::class)
                ->call('setPeriod', $period)
                ->assertSet('period', $period)
                ->assertSee('Overview')
                ->assertSee('Bookings by status');
        }
    }

    public function test_dashboard_ignores_unknown_periods(): void
    {
        Livewire::test(Dashboard::class)->call('setPeriod', 'forever')->assertSet('period', '30d');
    }

    public function test_dashboard_exports_a_csv(): void
    {
        Livewire::test(Dashboard::class)->call('exportCsv')->assertFileDownloaded();
    }

    public function test_admin_adds_a_client(): void
    {
        Livewire::test(Users::class)
            ->call('create')
            ->set('name', 'Amina Benali')
            ->set('email', 'amina@example.ma')
            ->set('phone', '+212600000001')
            ->set('password', 'Secret2026ok')
            ->set('city', 'Casablanca')
            ->set('address', '12 rue des Orangers')
            ->call('save')
            ->assertHasNoErrors();

        $user = User::query()->where('email', 'amina@example.ma')->firstOrFail();
        $this->assertSame('Casablanca', $user->clientProfile->default_city);
        $this->assertSame('12 rue des Orangers', $user->clientProfile->default_address);
        $this->assertSame('client', $user->role->value);
        $this->assertTrue(Hash::check('Secret2026ok', $user->password));
        $this->assertNotNull($user->clientProfile);
    }

    public function test_editing_a_client_updates_address_and_city(): void
    {
        $user = User::factory()->client()->create();

        Livewire::test(Users::class)
            ->call('edit', $user->id)
            ->set('city', 'Rabat')
            ->set('address', '5 avenue Hassan II')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Rabat', $user->fresh()->clientProfile->default_city);
    }

    public function test_adding_a_user_needs_a_contact_and_a_strong_password(): void
    {
        Livewire::test(Users::class)
            ->call('create')
            ->set('name', 'No Contact')
            ->set('password', 'short')
            ->call('save')
            ->assertHasErrors(['password']);

        Livewire::test(Users::class)
            ->call('create')
            ->set('name', 'No Contact')
            ->set('password', 'Secret2026ok')
            ->call('save')
            ->assertHasErrors(['email']);
    }

    public function test_admin_edits_a_user(): void
    {
        $user = User::factory()->client()->create(['email' => 'old@example.ma']);

        Livewire::test(Users::class)
            ->call('edit', $user->id)
            ->set('name', 'New Name')
            ->set('email', 'new@example.ma')
            ->set('status', 'suspended')
            ->call('save')
            ->assertHasNoErrors();

        $user->refresh();
        $this->assertSame('New Name', $user->name);
        $this->assertSame('new@example.ma', $user->email);
        $this->assertSame(UserStatus::Suspended, $user->status);
    }

    public function test_admin_sets_a_new_password_and_the_user_is_signed_out(): void
    {
        $user = User::factory()->client()->create();
        $user->createToken('app');

        Livewire::test(Users::class)
            ->call('openPassword', $user->id)
            ->set('newPassword', 'Another2026pw')
            ->set('newPasswordConfirmation', 'Another2026pw')
            ->call('savePassword')
            ->assertHasNoErrors();

        $this->assertTrue(Hash::check('Another2026pw', $user->fresh()->password));
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_password_confirmation_must_match(): void
    {
        $user = User::factory()->client()->create();

        Livewire::test(Users::class)
            ->call('openPassword', $user->id)
            ->set('newPassword', 'Another2026pw')
            ->set('newPasswordConfirmation', 'Different2026pw')
            ->call('savePassword')
            ->assertHasErrors(['newPasswordConfirmation']);
    }

    public function test_deleting_an_account_without_history_removes_it_for_good(): void
    {
        $user = User::factory()->client()->create(['email' => 'gone@example.ma']);

        Livewire::test(Users::class)->call('delete', $user->id);

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_deleting_an_account_with_history_anonymises_it_and_hides_it_from_the_list(): void
    {
        $client = User::factory()->client()->create(['name' => 'Visible Client', 'email' => 'past@example.ma']);
        Booking::factory()->create(['client_id' => $client->id, 'status' => BookingStatus::Completed]);

        Livewire::test(Users::class)
            ->assertSee('Visible Client')
            ->call('delete', $client->id)
            ->assertDontSee('Visible Client');

        $client->refresh();
        $this->assertSame('Deleted user', $client->name);
        $this->assertNull($client->email);
        $this->assertSame(UserStatus::Suspended, $client->status);
        $this->assertDatabaseHas('bookings', ['client_id' => $client->id]);
    }

    public function test_accounts_with_open_bookings_cannot_be_deleted(): void
    {
        $client = User::factory()->client()->create(['email' => 'busy@example.ma']);
        Booking::factory()->create(['client_id' => $client->id, 'status' => BookingStatus::Pending]);

        Livewire::test(Users::class)->call('delete', $client->id);

        $this->assertSame('busy@example.ma', $client->fresh()->email);
    }

    public function test_staff_accounts_cannot_be_managed_from_the_users_page(): void
    {
        $other = User::factory()->admin()->create();
        $other->assignRole('admin');

        Livewire::test(Users::class)->call('delete', $other->id)->assertForbidden();
    }

    public function test_users_are_exported_and_imported_as_csv(): void
    {
        User::factory()->client()->create(['email' => 'exists@example.ma']);

        Livewire::test(Users::class)->call('exportCsv')->assertFileDownloaded();

        $csv = "name,email,phone,role,password\n"
            ."Omar Alaoui,omar@example.ma,,client,Secret2026ok\n"
            ."Dup,exists@example.ma,,client,Secret2026ok\n"
            ."Weak,weak@example.ma,,client,abc\n";
        $file = UploadedFile::fake()->createWithContent('users.csv', $csv);

        $component = Livewire::test(Users::class)->set('importFile', $file)->call('import');

        $this->assertSame(1, $component->get('importReport')['created']);
        $this->assertSame(1, $component->get('importReport')['skipped']);
        $this->assertCount(1, $component->get('importReport')['errors']);
        $this->assertDatabaseHas('users', ['email' => 'omar@example.ma']);
        $this->assertDatabaseMissing('users', ['email' => 'weak@example.ma']);
    }

    public function test_csv_cells_cannot_start_a_spreadsheet_formula(): void
    {
        $this->assertSame("'=SUM(A1)", Csv::cell('=SUM(A1)'));
        $this->assertSame("'@cmd", Csv::cell('@cmd'));
        $this->assertSame('+212600000000', Csv::cell('+212600000000'));
        $this->assertSame('ok', Csv::cell('ok'));
    }

    public function test_chart_geometry(): void
    {
        $line = ChartSvg::line([0, 5, 10], 100, 50);
        $this->assertSame(10, $line['max']);
        $this->assertCount(3, $line['points']);

        $donut = ChartSvg::donut(['a' => 1, 'b' => 3]);
        $this->assertSame(25.0, $donut[0]['share']);
        $this->assertSame([], ChartSvg::donut(['a' => 0]));
    }
}
