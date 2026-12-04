<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\ContactMessageStatus;
use App\Enums\UserStatus;
use App\Livewire\Admin\Announcements;
use App\Models\Booking;
use App\Models\ContactMessage;
use App\Models\Notification;
use App\Models\PortfolioImage;
use App\Models\Review;
use App\Models\ServiceCategory;
use App\Models\TradespersonProfile;
use App\Models\TradespersonService;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AccountDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ThrottleRequests::class);
        $this->seed(RoleSeeder::class);
        $this->withUnencryptedCookie('bimyon_locale', 'en');
        Storage::fake('public');
    }

    private function pro(): User
    {
        $pro = User::factory()->tradesperson()->create(['name' => 'Youssef Alami']);
        TradespersonProfile::factory()->approved()->create(['user_id' => $pro->id]);

        return $pro;
    }

    private function staff(): User
    {
        $admin = User::factory()->admin()->create();
        $admin->assignRole('admin');

        return $admin;
    }

    // ------------------------------------------------------------------ client

    public function test_every_client_page_opens_and_the_shell_has_the_header_tools(): void
    {
        $client = User::factory()->client()->create(['name' => 'Amina Benali']);

        $this->actingAs($client)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Your dashboard')
            ->assertSee('Amina Benali')
            ->assertSee(route('account'), false)
            ->assertSee('id="ac-full"', false)
            ->assertSee('id="ac-theme"', false)
            ->assertSee(route('locale.switch', 'fr'), false);

        foreach (['dash.services', 'dash.bookings', 'dash.favorites', 'dash.reviews', 'dash.notifications', 'dash.support', 'dash.help', 'dash.settings'] as $name) {
            $this->actingAs($client)->get(route($name))->assertOk();
        }
    }

    public function test_guests_are_sent_to_sign_in(): void
    {
        $this->get(route('dash.bookings'))->assertRedirect(route('login'));
        $this->get(route('dash.notifications'))->assertRedirect(route('login'));
    }

    public function test_roles_cannot_open_each_others_pages(): void
    {
        $client = User::factory()->client()->create();
        $pro = $this->pro();

        $this->actingAs($client)->get(route('dash.my-services'))->assertForbidden();
        $this->actingAs($client)->get(route('dash.portfolio'))->assertForbidden();
        $this->actingAs($client)->get(route('dash.jobs'))->assertForbidden();
        $this->actingAs($pro)->get(route('dash.favorites'))->assertForbidden();
        $this->actingAs($pro)->get(route('dash.bookings'))->assertForbidden();
    }

    public function test_the_services_page_lists_the_categories_and_filters_them(): void
    {
        $client = User::factory()->client()->create();
        ServiceCategory::factory()->create(['name' => 'Plumbing Zed', 'slug' => 'plumbing-zed', 'parent_id' => null]);
        ServiceCategory::factory()->create(['name' => 'Painting Qux', 'slug' => 'painting-qux', 'parent_id' => null]);

        $this->actingAs($client)->get(route('dash.services'))->assertOk()->assertSee('Plumbing Zed')->assertSee('Painting Qux');
        $this->actingAs($client)->get(route('dash.services', ['q' => 'Plumbing']))->assertOk()->assertSee('Plumbing Zed')->assertDontSee('Painting Qux');
    }

    public function test_a_client_cancels_a_pending_booking_but_not_someone_elses(): void
    {
        $client = User::factory()->client()->create();
        $other = User::factory()->client()->create();
        $mine = Booking::factory()->unmatched()->create(['client_id' => $client->id]);
        $theirs = Booking::factory()->unmatched()->create(['client_id' => $other->id]);

        $this->actingAs($client)->post(route('dash.bookings.cancel', $mine))->assertRedirect();
        $this->assertSame(BookingStatus::Cancelled, $mine->fresh()->status);

        $this->actingAs($client)->post(route('dash.bookings.cancel', $theirs))->assertNotFound();
        $this->assertSame(BookingStatus::Pending, $theirs->fresh()->status);
    }

    public function test_a_completed_booking_cannot_be_cancelled(): void
    {
        $client = User::factory()->client()->create();
        $done = Booking::factory()->completed()->create(['client_id' => $client->id]);

        $this->actingAs($client)->post(route('dash.bookings.cancel', $done))->assertSessionHasErrors('booking');
        $this->assertSame(BookingStatus::Completed, $done->fresh()->status);
    }

    public function test_favourites_can_be_added_listed_and_removed(): void
    {
        $client = User::factory()->client()->create();
        $pro = $this->pro();

        $this->actingAs($client)->post(route('dash.favorites.toggle', $pro))->assertRedirect();
        $this->assertTrue($client->favoriteTradespeople()->whereKey($pro->id)->exists());

        $this->actingAs($client)->get(route('dash.favorites'))->assertOk()->assertSee('Youssef Alami');

        $this->actingAs($client)->post(route('dash.favorites.toggle', $pro))->assertRedirect();
        $this->assertFalse($client->favoriteTradespeople()->whereKey($pro->id)->exists());
    }

    public function test_a_pending_professional_cannot_be_saved_as_favourite(): void
    {
        $client = User::factory()->client()->create();
        $pending = User::factory()->tradesperson()->create();
        TradespersonProfile::factory()->create(['user_id' => $pending->id]);

        $this->actingAs($client)->post(route('dash.favorites.toggle', $pending))->assertNotFound();
    }

    public function test_a_client_reviews_a_completed_job_once(): void
    {
        $client = User::factory()->client()->create();
        $pro = $this->pro();
        $booking = Booking::factory()->completed()->create(['client_id' => $client->id, 'tradesperson_id' => $pro->id]);

        $this->actingAs($client)->get(route('dash.reviews'))->assertOk()->assertSee('Jobs waiting for your review');

        $this->actingAs($client)->post(route('dash.reviews.store', $booking), ['rating' => 5, 'comment' => 'Great work'])
            ->assertRedirect(route('dash.reviews'));

        $this->assertSame(1, Review::query()->where('booking_id', $booking->id)->count());
        $this->assertEquals(5.0, (float) $pro->tradespersonProfile->fresh()->rating_avg);

        $this->actingAs($client)->post(route('dash.reviews.store', $booking), ['rating' => 1])->assertSessionHasErrors('booking');
        $this->assertSame(1, Review::query()->where('booking_id', $booking->id)->count());
    }

    public function test_a_pending_booking_cannot_be_reviewed(): void
    {
        $client = User::factory()->client()->create();
        $booking = Booking::factory()->create(['client_id' => $client->id]);

        $this->actingAs($client)->post(route('dash.reviews.store', $booking), ['rating' => 4])->assertSessionHasErrors('rating');
        $this->assertSame(0, Review::query()->count());
    }

    // ----------------------------------------------------------------- support

    public function test_the_support_form_lands_in_the_admin_messages(): void
    {
        $client = User::factory()->client()->create(['name' => 'Amina Benali', 'email' => 'amina@example.test']);

        $this->actingAs($client)->post(route('dash.support.send'), ['subject' => 'Help needed', 'message' => 'I cannot find my booking.'])
            ->assertRedirect(route('dash.support'));

        $message = ContactMessage::query()->firstOrFail();
        $this->assertSame('Amina Benali', $message->name);
        $this->assertSame('amina@example.test', $message->email);
        $this->assertSame(ContactMessageStatus::New, $message->status);

        $this->actingAs($client)->get(route('dash.support'))->assertOk()->assertSee('Help needed')->assertSee('Sent');
    }

    public function test_the_support_form_is_validated(): void
    {
        $client = User::factory()->client()->create();

        $this->actingAs($client)->post(route('dash.support.send'), ['subject' => '', 'message' => 'short'])
            ->assertSessionHasErrors(['subject', 'message']);
        $this->assertSame(0, ContactMessage::query()->count());
    }

    // ----------------------------------------------------------- notifications

    public function test_notifications_are_listed_read_and_deleted_only_by_their_owner(): void
    {
        $client = User::factory()->client()->create();
        $other = User::factory()->client()->create();

        $mine = Notification::query()->create(['user_id' => $client->id, 'type' => 'admin.announcement', 'payload' => ['title' => 'Hello world', 'message' => 'Body text']]);
        $theirs = Notification::query()->create(['user_id' => $other->id, 'type' => 'admin.announcement', 'payload' => ['title' => 'Private', 'message' => 'x']]);

        $this->actingAs($client)->get(route('dash.notifications'))->assertOk()->assertSee('Hello world')->assertDontSee('Private');

        $this->actingAs($client)->post(route('dash.notifications.read', $theirs))->assertNotFound();
        $this->actingAs($client)->post(route('dash.notifications.read', $mine))->assertRedirect();
        $this->assertNotNull($mine->fresh()->read_at);

        $this->actingAs($client)->delete(route('dash.notifications.destroy', $mine))->assertRedirect();
        $this->assertNull(Notification::query()->find($mine->id));
        $this->assertNotNull(Notification::query()->find($theirs->id));
    }

    public function test_mark_all_as_read(): void
    {
        $client = User::factory()->client()->create();
        Notification::query()->create(['user_id' => $client->id, 'type' => 'admin.announcement', 'payload' => ['title' => 'A', 'message' => 'a']]);
        Notification::query()->create(['user_id' => $client->id, 'type' => 'admin.announcement', 'payload' => ['title' => 'B', 'message' => 'b']]);

        $this->actingAs($client)->post(route('dash.notifications.read-all'))->assertRedirect();

        $this->assertSame(0, $client->appNotifications()->whereNull('read_at')->count());
    }

    // ---------------------------------------------------------------- settings

    public function test_settings_update_the_details_and_default_address(): void
    {
        $client = User::factory()->client()->create();

        $this->actingAs($client)->put(route('dash.settings.update'), [
            'name' => 'Amina B.', 'phone' => '+212611223344', 'default_city' => 'Rabat', 'default_address' => '12 rue X',
        ])->assertRedirect();

        $client->refresh();
        $this->assertSame('Amina B.', $client->name);
        $this->assertSame('Rabat', $client->clientProfile->default_city);
    }

    public function test_the_password_is_changed_from_the_settings(): void
    {
        $client = User::factory()->client()->create(['password' => 'OldPassword2026x']);

        $this->actingAs($client)->put(route('dash.settings.password'), [
            'current_password' => 'wrong', 'password' => 'NewPassword2026x', 'password_confirmation' => 'NewPassword2026x',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($client)->put(route('dash.settings.password'), [
            'current_password' => 'OldPassword2026x', 'password' => 'NewPassword2026x', 'password_confirmation' => 'NewPassword2026x',
        ])->assertRedirect(route('dash.settings'));
    }

    public function test_deleting_the_account_needs_the_password_and_no_open_booking(): void
    {
        $client = User::factory()->client()->create(['password' => 'OldPassword2026x']);
        Booking::factory()->unmatched()->create(['client_id' => $client->id]);

        $this->actingAs($client)->delete(route('dash.settings.destroy'), ['delete_password' => 'nope'])->assertSessionHasErrors('delete_password');
        $this->actingAs($client)->delete(route('dash.settings.destroy'), ['delete_password' => 'OldPassword2026x'])->assertSessionHasErrors('delete_password');
        $this->assertSame(UserStatus::Active, $client->fresh()->status);

        Booking::query()->where('client_id', $client->id)->update(['status' => BookingStatus::Cancelled]);

        $this->actingAs($client)->delete(route('dash.settings.destroy'), ['delete_password' => 'OldPassword2026x'])->assertRedirect(route('home'));
        $this->assertNull($client->fresh()?->email);
    }

    // ---------------------------------------------------------------- pro pages

    public function test_every_pro_page_opens(): void
    {
        $pro = $this->pro();

        $this->actingAs($pro)->get(route('dashboard'))->assertOk()->assertSee('Pro dashboard')->assertSee(route('provider.properties.index'), false)->assertSee(route('account'), false);

        foreach (['dash.jobs', 'dash.reviews', 'dash.profile', 'dash.my-services', 'dash.portfolio', 'dash.notifications', 'dash.support', 'dash.help', 'dash.settings'] as $name) {
            $this->actingAs($pro)->get(route($name))->assertOk();
        }

        $this->actingAs($pro)->get(route('dash.jobs', ['tab' => 'requests']))->assertOk();
    }

    public function test_a_professional_adds_edits_hides_and_removes_a_service_with_the_price_in_dh(): void
    {
        $pro = $this->pro();
        $category = ServiceCategory::factory()->create(['parent_id' => null]);

        $this->actingAs($pro)->post(route('dash.my-services.store'), [
            'category_id' => $category->id, 'price_type' => 'hourly', 'price' => '150.50', 'title' => 'Fast and clean', 'description' => 'All materials included', 'city' => 'Rabat',
        ])->assertRedirect(route('dash.my-services'));

        $service = TradespersonService::query()->firstOrFail();
        $this->assertSame(15050, $service->base_price);
        $this->assertTrue($service->is_active);

        $this->actingAs($pro)->get(route('dash.my-services'))->assertOk()->assertSee('Fast and clean');

        // The same category cannot be added twice.
        $this->actingAs($pro)->post(route('dash.my-services.store'), ['category_id' => $category->id, 'price_type' => 'fixed', 'price' => '10'])
            ->assertSessionHasErrors('category_id');

        $this->actingAs($pro)->put(route('dash.my-services.update', $service), ['category_id' => $category->id, 'price_type' => 'quote'])->assertRedirect();
        $this->assertSame(0, $service->fresh()->base_price);

        $this->actingAs($pro)->post(route('dash.my-services.toggle', $service))->assertRedirect();
        $this->assertFalse($service->fresh()->is_active);

        $this->actingAs($pro)->delete(route('dash.my-services.destroy', $service))->assertRedirect(route('dash.my-services'));
        $this->assertSame(0, TradespersonService::query()->count());
    }

    public function test_a_price_is_required_unless_the_service_is_on_quote(): void
    {
        $pro = $this->pro();
        $category = ServiceCategory::factory()->create(['parent_id' => null]);

        $this->actingAs($pro)->post(route('dash.my-services.store'), ['category_id' => $category->id, 'price_type' => 'fixed'])->assertSessionHasErrors('price');
    }

    public function test_a_professional_cannot_touch_another_professionals_service(): void
    {
        $pro = $this->pro();
        $someoneElse = TradespersonProfile::factory()->approved()->create();
        $service = TradespersonService::factory()->create(['tradesperson_id' => $someoneElse->id]);

        $this->actingAs($pro)->delete(route('dash.my-services.destroy', $service))->assertNotFound();
        $this->actingAs($pro)->post(route('dash.my-services.toggle', $service))->assertNotFound();
        $this->assertSame(1, TradespersonService::query()->count());
    }

    public function test_the_profile_and_photo_are_saved(): void
    {
        $pro = $this->pro();

        $this->actingAs($pro)->put(route('dash.profile.update'), [
            'name' => 'Youssef A.', 'phone' => '+212600000001', 'bio' => 'Plumber for 10 years', 'city' => 'Rabat',
            'address' => '1 rue Y', 'years_experience' => 10, 'service_radius_km' => 25,
        ])->assertRedirect();

        $pro->refresh();
        $this->assertSame('Youssef A.', $pro->name);
        $this->assertSame('Plumber for 10 years', $pro->tradespersonProfile->bio);
        $this->assertSame(25, $pro->tradespersonProfile->service_radius_km);

        $this->actingAs($pro)->post(route('dash.profile.avatar'), ['avatar' => UploadedFile::fake()->image('me.jpg', 300, 300)])->assertRedirect();
        $path = $pro->fresh()->avatar_path;
        $this->assertNotNull($path);
        Storage::disk('public')->assertExists($path);

        $this->actingAs($pro)->delete(route('dash.profile.avatar.remove'))->assertRedirect();
        $this->assertNull($pro->fresh()->avatar_path);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_the_photo_must_be_an_image(): void
    {
        $pro = $this->pro();

        $this->actingAs($pro)->post(route('dash.profile.avatar'), ['avatar' => UploadedFile::fake()->create('virus.pdf', 10, 'application/pdf')])
            ->assertSessionHasErrors('avatar');
    }

    public function test_the_portfolio_accepts_photos_captions_and_deletion_within_the_limit(): void
    {
        $pro = $this->pro();

        $this->actingAs($pro)->post(route('dash.portfolio.store'), [
            'images' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.png')],
            'caption' => 'Bathroom renovation',
        ])->assertRedirect();

        $this->assertSame(2, PortfolioImage::query()->count());
        $image = PortfolioImage::query()->orderBy('id')->firstOrFail();
        Storage::disk('public')->assertExists($image->path);

        $this->actingAs($pro)->put(route('dash.portfolio.update', $image), ['caption' => 'New caption'])->assertRedirect();
        $this->assertSame('New caption', $image->fresh()->caption);

        $this->actingAs($pro)->get(route('dash.portfolio'))->assertOk()->assertSee('New caption');

        $this->actingAs($pro)->delete(route('dash.portfolio.destroy', $image))->assertRedirect();
        $this->assertSame(1, PortfolioImage::query()->count());
        Storage::disk('public')->assertMissing($image->path);
    }

    public function test_the_portfolio_limit_is_enforced(): void
    {
        $pro = $this->pro();
        $profile = $pro->tradespersonProfile;

        for ($i = 0; $i < PortfolioImage::LIMIT; $i++) {
            $profile->portfolioImages()->create(['path' => "portfolio/p{$i}.jpg", 'sort_order' => $i]);
        }

        $this->actingAs($pro)->post(route('dash.portfolio.store'), ['images' => [UploadedFile::fake()->image('x.jpg')]])->assertSessionHasErrors('images');
        $this->assertSame(PortfolioImage::LIMIT, PortfolioImage::query()->count());
    }

    public function test_portfolio_images_of_others_cannot_be_deleted(): void
    {
        $pro = $this->pro();
        $other = TradespersonProfile::factory()->approved()->create();
        $image = $other->portfolioImages()->create(['path' => 'portfolio/z.jpg', 'sort_order' => 1]);

        $this->actingAs($pro)->delete(route('dash.portfolio.destroy', $image))->assertNotFound();
        $this->assertSame(1, PortfolioImage::query()->count());
    }

    public function test_a_professional_accepts_starts_and_completes_a_job(): void
    {
        $pro = $this->pro();
        $category = ServiceCategory::factory()->create(['parent_id' => null]);
        $profile = $pro->tradespersonProfile;
        $profile->services()->create(['category_id' => $category->id, 'price_type' => 'hourly', 'base_price' => 5000, 'is_active' => true]);

        $client = User::factory()->client()->create();
        $booking = Booking::factory()->unmatched()->create(['client_id' => $client->id, 'category_id' => $category->id]);

        $this->actingAs($pro)->get(route('dash.jobs', ['tab' => 'requests']))->assertOk()->assertSee('Accept this job');

        $this->actingAs($pro)->post(route('dash.jobs.status', $booking), ['status' => 'accepted'])->assertRedirect();
        $booking->refresh();
        $this->assertSame(BookingStatus::Accepted, $booking->status);
        $this->assertSame($pro->id, $booking->tradesperson_id);

        $this->actingAs($pro)->post(route('dash.jobs.status', $booking), ['status' => 'in_progress'])->assertRedirect();
        $this->actingAs($pro)->post(route('dash.jobs.status', $booking), ['status' => 'completed'])->assertRedirect();
        $this->assertSame(BookingStatus::Completed, $booking->fresh()->status);

        // The client was notified of the changes.
        $this->assertGreaterThan(0, $client->appNotifications()->where('type', 'booking.status_changed')->count());
    }

    public function test_a_professional_cannot_skip_steps_or_touch_another_professionals_job(): void
    {
        $pro = $this->pro();
        $other = $this->pro();
        $mine = Booking::factory()->accepted()->create(['tradesperson_id' => $pro->id]);
        $theirs = Booking::factory()->accepted()->create(['tradesperson_id' => $other->id]);

        $this->actingAs($pro)->post(route('dash.jobs.status', $mine), ['status' => 'completed'])->assertSessionHasErrors('status');
        $this->actingAs($pro)->post(route('dash.jobs.status', $theirs), ['status' => 'in_progress'])->assertForbidden();
        $this->assertSame(BookingStatus::Accepted, $theirs->fresh()->status);
    }

    // ---------------------------------------------------- admin announcements

    public function test_an_announcement_reaches_the_chosen_audience_only(): void
    {
        $client = User::factory()->client()->create();
        $pro = $this->pro();
        $suspended = User::factory()->client()->suspended()->create();

        Livewire::actingAs($this->staff())->test(Announcements::class)
            ->set('audience', 'clients')->set('title', 'Eid offer')->set('body', '20% off this week')
            ->call('send')->assertHasNoErrors();

        $this->assertSame(1, $client->appNotifications()->where('type', 'admin.announcement')->count());
        $this->assertSame(0, $pro->appNotifications()->count());
        $this->assertSame(0, $suspended->appNotifications()->count());

        $this->actingAs($client)->get(route('dash.notifications'))->assertOk()->assertSee('Eid offer')->assertSee('20% off this week');
    }

    public function test_an_announcement_can_target_one_account_or_everyone(): void
    {
        $client = User::factory()->client()->create(['email' => 'amina@example.test']);
        $pro = $this->pro();

        $component = Livewire::actingAs($this->staff())->test(Announcements::class)
            ->set('audience', 'user')->set('email', 'amina@example.test')->set('title', 'Only you')->set('body', 'Hello')->call('send');

        $this->assertSame(1, $client->appNotifications()->count());
        $this->assertSame(0, $pro->appNotifications()->count());

        $component->set('audience', 'everyone')->set('title', 'To all')->set('body', 'Hi all')->call('send');
        $this->assertSame(2, $client->appNotifications()->count());
        $this->assertSame(1, $pro->appNotifications()->count());
    }

    public function test_an_announcement_to_an_unknown_email_is_refused_and_it_is_validated(): void
    {
        Livewire::actingAs($this->staff())->test(Announcements::class)
            ->set('audience', 'user')->set('email', 'nobody@example.test')->set('title', 'x')->set('body', 'y')
            ->call('send')->assertHasErrors('email');

        Livewire::actingAs($this->staff())->test(Announcements::class)
            ->set('title', '')->set('body', '')->call('send')->assertHasErrors(['title', 'body']);

        $this->assertSame(0, Notification::query()->count());
    }

    public function test_an_announcement_can_be_withdrawn(): void
    {
        $client = User::factory()->client()->create();
        $component = Livewire::actingAs($this->staff())->test(Announcements::class)
            ->set('audience', 'clients')->set('title', 'Oops')->set('body', 'Wrong text')->call('send');

        $batch = Notification::query()->firstOrFail()->payload['batch'];
        $component->call('retract', $batch);

        $this->assertSame(0, $client->appNotifications()->count());
    }

    public function test_only_staff_can_open_the_announcements_page(): void
    {
        $client = User::factory()->client()->create();

        $this->assertContains($this->actingAs($client)->get('/admin/announcements')->getStatusCode(), [302, 403]);
        $this->actingAs($this->staff())->get('/admin/announcements')->assertOk()->assertSee('Announcements');
    }
}
