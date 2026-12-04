<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PropertyInquiryStatus;
use App\Enums\PropertyStatus;
use App\Livewire\Admin\Properties as AdminProperties;
use App\Mail\PropertyReviewed;
use App\Models\Property;
use App\Models\PropertyInquiry;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Real-estate website: public pages, the professional's space and the admin moderation.
 */
class PropertyWebTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ThrottleRequests::class);
        $this->seed(RoleSeeder::class);

        Storage::fake((string) config('bimyou.uploads_disk'));
        config(['bimyou.currency' => 'EUR']);

        // The public site defaults to Arabic; these tests assert the English copy unless stated.
        $this->withUnencryptedCookie('bimyon_locale', 'en');
    }

    private function pro(): User
    {
        $user = User::factory()->tradesperson()->create();
        $user->assignRole('tradesperson');

        return $user;
    }

    private function staff(string $role): User
    {
        $user = User::factory()->admin()->create();
        $user->assignRole($role);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    private function form(array $override = []): array
    {
        return array_merge([
            'title' => 'Sunny villa with a garden',
            'description' => 'A beautiful villa with a large garden, a pool and a quiet street.',
            'listing_type' => 'sale',
            'property_type' => 'villa',
            'price' => '1 250 000,50',
            'city' => 'Marrakech',
            'district' => 'Palmeraie',
            'surface_m2' => 300,
            'bedrooms' => 4,
            'bathrooms' => 3,
            'amenities' => ['pool', 'garden'],
        ], $override);
    }

    // ---------------------------------------------------------------------
    // Public pages
    // ---------------------------------------------------------------------

    public function test_the_listing_page_shows_published_properties_only(): void
    {
        Property::factory()->create(['title' => 'Published flat']);
        Property::factory()->pending()->create(['title' => 'Pending flat']);

        $this->get('/properties')
            ->assertOk()
            ->assertSee('Published flat')
            ->assertDontSee('Pending flat');
    }

    public function test_prices_are_typed_in_major_units_on_the_search_form(): void
    {
        Property::factory()->sale()->create(['title' => 'Expensive flat', 'price_minor' => 50000000]);
        Property::factory()->sale()->create(['title' => 'Budget flat', 'price_minor' => 5000000]);

        $this->get('/properties?min_price=100000')->assertOk()->assertSee('Expensive flat')->assertDontSee('Budget flat');
        $this->get('/properties?max_price=100000')->assertOk()->assertSee('Budget flat')->assertDontSee('Expensive flat');
    }

    public function test_search_filters_and_empty_state(): void
    {
        Property::factory()->rent()->create(['title' => 'Rental flat', 'city' => 'Rabat']);
        Property::factory()->sale()->create(['title' => 'Sale house', 'city' => 'Fes']);

        $this->get('/properties?listing_type=rent')->assertSee('Rental flat')->assertDontSee('Sale house');
        $this->get('/properties?city=Fes')->assertSee('Sale house')->assertDontSee('Rental flat');
        $this->get('/properties?q=zzzz')->assertOk()->assertSee('No properties match your search.');
        // Garbage in the query string never breaks the page.
        $this->get('/properties?min_price[]=1&sort=%00&bedrooms=abc')->assertOk();
    }

    public function test_pages_render_in_every_language(): void
    {
        Property::factory()->create(['title' => 'Lovely home', 'slug' => 'lovely-home']);

        foreach (['en' => 'Real estate', 'fr' => 'Immobilier', 'ar' => 'العقارات'] as $locale => $word) {
            $this->withUnencryptedCookie('bimyon_locale', $locale)->get('/properties')->assertOk()->assertSee($word);
            $this->withUnencryptedCookie('bimyon_locale', $locale)->get('/properties/lovely-home')->assertOk()->assertSee('Lovely home');
        }
    }

    public function test_the_detail_page_shows_the_facts_but_never_the_owners_contact_details(): void
    {
        $owner = $this->pro();
        $property = Property::factory()->sale()->create([
            'user_id' => $owner->id,
            'title' => 'Sea view flat',
            'slug' => 'sea-view-flat',
            'address' => '12 rue Secrète',
            'price_minor' => 85000000,
            'lat' => 33.5731,
            'lng' => -7.5898,
        ]);

        $response = $this->get('/properties/sea-view-flat')
            ->assertOk()
            ->assertSee('Sea view flat')
            ->assertSee('€850 000.00')
            ->assertSee('openstreetmap.org/export/embed.html', false)
            ->assertSee('Contact the owner');

        $this->assertStringNotContainsString('12 rue Secrète', $response->getContent());
        $this->assertStringNotContainsString((string) $owner->email, $response->getContent());
        if (filled($owner->phone)) {
            $this->assertStringNotContainsString((string) $owner->phone, $response->getContent());
        }
        $this->assertSame(1, $property->fresh()->views_count);
    }

    public function test_a_rental_shows_the_monthly_price(): void
    {
        Property::factory()->rent()->create(['slug' => 'rental', 'price_minor' => 650000]);

        $this->get('/properties/rental')->assertOk()->assertSee('€6 500.00')->assertSee('/ month');
    }

    public function test_unpublished_listings_are_only_visible_to_their_owner(): void
    {
        $owner = $this->pro();
        Property::factory()->pending()->create(['user_id' => $owner->id, 'slug' => 'my-pending', 'title' => 'My pending flat']);

        $this->get('/properties/my-pending')->assertNotFound();
        $this->actingAs($this->pro())->get('/properties/my-pending')->assertNotFound();

        $this->actingAs($owner)->get('/properties/my-pending')
            ->assertOk()
            ->assertSee('Only you can see this listing.')
            ->assertDontSee('Contact the owner');

        // The owner looking at their own listing is not a view.
        $this->assertSame(0, Property::query()->where('slug', 'my-pending')->value('views_count'));
    }

    public function test_the_home_page_and_sitemap_include_published_listings(): void
    {
        Property::factory()->create(['title' => 'Homepage teaser flat', 'slug' => 'teaser-flat']);
        Property::factory()->pending()->create(['title' => 'Hidden pending flat', 'slug' => 'hidden-flat']);

        $this->get('/')->assertOk()->assertSee('Homepage teaser flat')->assertDontSee('Hidden pending flat');

        $xml = (string) $this->get('/sitemap.xml')->assertOk()->getContent();
        $this->assertStringContainsString('<loc>'.route('properties.show', 'teaser-flat').'</loc>', $xml);
        $this->assertStringNotContainsString('hidden-flat', $xml);
        $this->assertStringContainsString('<loc>'.route('properties.index').'</loc>', $xml);
    }

    // ---------------------------------------------------------------------
    // Inquiry form
    // ---------------------------------------------------------------------

    public function test_a_visitor_sends_a_message_from_the_detail_page(): void
    {
        $owner = $this->pro();
        $property = Property::factory()->create(['user_id' => $owner->id, 'slug' => 'contact-me']);

        $this->post('/properties/contact-me/inquiries', [
            'type' => 'message',
            'name' => 'Sara Alaoui',
            'email' => 'sara@example.com',
            'message' => 'Is it still available please?',
        ])
            ->assertRedirect(route('properties.show', 'contact-me').'#contact')
            ->assertSessionHas('status');

        $this->assertDatabaseHas('property_inquiries', ['property_id' => $property->id, 'name' => 'Sara Alaoui']);
        $this->assertDatabaseHas('notifications', ['user_id' => $owner->id, 'type' => 'property.inquiry']);
    }

    public function test_the_inquiry_form_validates_and_rejects_bots(): void
    {
        Property::factory()->create(['slug' => 'strict']);

        $this->from('/properties/strict')
            ->post('/properties/strict/inquiries', ['name' => 'No contact', 'message' => 'Hello, I am interested.'])
            ->assertRedirect('/properties/strict')
            ->assertSessionHasErrors('email');

        $this->post('/properties/strict/inquiries', ['name' => 'Bot', 'email' => 'bot@example.com', 'message' => 'Cheap pills here!', 'website' => 'spam'])
            ->assertSessionHasErrors('website');

        $this->assertDatabaseCount('property_inquiries', 0);
    }

    public function test_inquiries_on_unpublished_listings_are_refused(): void
    {
        Property::factory()->pending()->create(['slug' => 'not-live']);

        $this->post('/properties/not-live/inquiries', ['name' => 'A', 'email' => 'a@example.com', 'message' => 'Anybody there?'])->assertNotFound();
    }

    // ---------------------------------------------------------------------
    // Professional space
    // ---------------------------------------------------------------------

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get('/dashboard/properties')->assertRedirect();
        $this->get('/dashboard/properties/create')->assertRedirect();
    }

    public function test_clients_cannot_use_the_professional_space(): void
    {
        $client = User::factory()->client()->create();

        $this->actingAs($client)->get('/dashboard/properties')->assertForbidden();
        $this->actingAs($client)->get('/dashboard/properties/create')->assertForbidden();
        $this->actingAs($client)->post('/dashboard/properties', $this->form())->assertForbidden();
    }

    public function test_a_professional_sees_their_listings_and_the_form(): void
    {
        $pro = $this->pro();
        Property::factory()->create(['user_id' => $pro->id, 'title' => 'My own listing']);
        Property::factory()->create(['title' => 'Somebody elses listing']);

        $this->actingAs($pro)->get('/dashboard/properties')
            ->assertOk()
            ->assertSee('My own listing')
            ->assertDontSee('Somebody elses listing');

        $this->actingAs($pro)->get('/dashboard/properties/create')->assertOk()->assertSee('name="title"', false);
    }

    public function test_creating_a_listing_parses_the_price_and_waits_for_review(): void
    {
        $pro = $this->pro();

        $this->actingAs($pro)
            ->post('/dashboard/properties', $this->form())
            ->assertRedirect(route('provider.properties.index'))
            ->assertSessionHas('status');

        $property = Property::query()->firstOrFail();
        $this->assertSame($pro->id, $property->user_id);
        $this->assertSame(PropertyStatus::Pending, $property->status);
        $this->assertSame(125000050, $property->price_minor);
        $this->assertSame(['pool', 'garden'], $property->amenities);

        // Not public until an administrator approves it.
        // The author is still signed in inside the test: look at it as a visitor.
        $this->app['auth']->forgetGuards();
        $this->get('/properties/'.$property->slug)->assertNotFound();
    }

    public function test_photos_are_uploaded_with_the_listing(): void
    {
        $pro = $this->pro();

        $this->actingAs($pro)
            ->post('/dashboard/properties', $this->form([
                'images' => [UploadedFile::fake()->image('front.jpg', 800, 600), UploadedFile::fake()->image('back.jpg', 800, 600)],
            ]))
            ->assertRedirect(route('provider.properties.index'));

        $property = Property::query()->firstOrFail();
        $this->assertCount(2, $property->images);
        foreach ($property->images as $image) {
            Storage::disk((string) config('bimyou.uploads_disk'))->assertExists($image->path);
        }
    }

    public function test_the_form_is_validated(): void
    {
        $pro = $this->pro();

        $this->actingAs($pro)->from('/dashboard/properties/create')
            ->post('/dashboard/properties', $this->form(['title' => '', 'price' => 'abc', 'listing_type' => 'swap']))
            ->assertRedirect('/dashboard/properties/create')
            ->assertSessionHasErrors(['title', 'price', 'listing_type']);

        // Land needs an area.
        $this->actingAs($pro)->from('/dashboard/properties/create')
            ->post('/dashboard/properties', $this->form(['property_type' => 'land', 'surface_m2' => null, 'land_area_m2' => null]))
            ->assertSessionHasErrors();

        $this->assertDatabaseCount('properties', 0);
    }

    public function test_suspended_professionals_cannot_publish(): void
    {
        $pro = User::factory()->tradesperson()->suspended()->create();
        $pro->assignRole('tradesperson');

        $this->actingAs($pro)->post('/dashboard/properties', $this->form())->assertForbidden();
        $this->assertDatabaseCount('properties', 0);
    }

    public function test_editing_a_published_listing_sends_it_back_to_review(): void
    {
        $pro = $this->pro();
        $property = Property::factory()->create(['user_id' => $pro->id, 'title' => 'Old title']);

        $this->actingAs($pro)->get("/dashboard/properties/{$property->id}/edit")->assertOk()->assertSee('Old title');

        $this->actingAs($pro)
            ->put("/dashboard/properties/{$property->id}", $this->form(['title' => 'New title for the flat']))
            ->assertRedirect(route('provider.properties.index'));

        $property->refresh();
        $this->assertSame('New title for the flat', $property->title);
        $this->assertSame(PropertyStatus::Pending, $property->status);
    }

    public function test_a_professional_cannot_touch_someone_elses_listing(): void
    {
        $property = Property::factory()->create();
        $intruder = $this->pro();

        $this->actingAs($intruder)->get("/dashboard/properties/{$property->id}/edit")->assertForbidden();
        $this->actingAs($intruder)->put("/dashboard/properties/{$property->id}", $this->form())->assertForbidden();
        $this->actingAs($intruder)->post("/dashboard/properties/{$property->id}/archive")->assertForbidden();
        $this->actingAs($intruder)->delete("/dashboard/properties/{$property->id}")->assertForbidden();

        $this->assertDatabaseHas('properties', ['id' => $property->id, 'status' => PropertyStatus::Published->value]);
    }

    public function test_archive_reopen_and_delete(): void
    {
        $pro = $this->pro();
        $property = Property::factory()->create(['user_id' => $pro->id, 'slug' => 'to-archive']);

        $this->actingAs($pro)->post("/dashboard/properties/{$property->id}/archive")->assertRedirect(route('provider.properties.index'));
        $this->assertSame(PropertyStatus::Archived, $property->fresh()->status);
        $this->app['auth']->forgetGuards();
        $this->get('/properties/to-archive')->assertNotFound();

        $this->actingAs($pro)->post("/dashboard/properties/{$property->id}/reopen")->assertRedirect(route('provider.properties.index'));
        $this->assertSame(PropertyStatus::Pending, $property->fresh()->status);

        $this->actingAs($pro)->delete("/dashboard/properties/{$property->id}")->assertRedirect(route('provider.properties.index'));
        $this->assertDatabaseMissing('properties', ['id' => $property->id]);
    }

    public function test_inquiries_inbox_is_private_and_can_be_marked_as_read(): void
    {
        $pro = $this->pro();
        $mine = Property::factory()->create(['user_id' => $pro->id]);
        $theirs = Property::factory()->create();

        $inquiry = PropertyInquiry::factory()->create(['property_id' => $mine->id, 'name' => 'Karim Bennani']);
        $other = PropertyInquiry::factory()->create(['property_id' => $theirs->id, 'name' => 'Leila Stranger']);

        $this->actingAs($pro)->get('/dashboard/properties/inquiries')
            ->assertOk()
            ->assertSee('Karim Bennani')
            ->assertDontSee('Leila Stranger');

        $this->actingAs($pro)->post("/dashboard/properties/inquiries/{$other->id}/read")->assertForbidden();
        $this->assertSame(PropertyInquiryStatus::New, $other->fresh()->status);

        $this->actingAs($pro)->post("/dashboard/properties/inquiries/{$inquiry->id}/read")->assertRedirect();
        $this->assertSame(PropertyInquiryStatus::Read, $inquiry->fresh()->status);
        $this->assertNotNull($inquiry->fresh()->read_at);
    }

    public function test_the_dashboard_links_to_the_properties_space(): void
    {
        $pro = $this->pro();
        $property = Property::factory()->create(['user_id' => $pro->id]);
        PropertyInquiry::factory()->create(['property_id' => $property->id]);

        $this->actingAs($pro)->get('/dashboard')->assertOk()->assertSee(route('provider.properties.index'));
    }

    // ---------------------------------------------------------------------
    // Admin moderation
    // ---------------------------------------------------------------------

    public function test_staff_can_open_the_moderation_page_but_finance_cannot(): void
    {
        $this->actingAs($this->staff('support'))->get('/admin/properties')->assertOk();
        $this->actingAs($this->staff('admin'))->get('/admin/properties')->assertOk();
        $this->actingAs($this->staff('finance'))->get('/admin/properties')->assertForbidden();
    }

    public function test_the_moderation_queue_lists_pending_listings(): void
    {
        Property::factory()->pending()->create(['title' => 'Waiting for review']);
        Property::factory()->create(['title' => 'Already online']);

        $this->actingAs($this->staff('admin'));

        Livewire::test(AdminProperties::class)
            ->assertSee('Waiting for review')
            ->assertDontSee('Already online')
            ->set('status', 'all')
            ->assertSee('Already online')
            ->set('search', 'Waiting')
            ->assertSee('Waiting for review')
            ->assertDontSee('Already online');
    }

    public function test_approving_publishes_the_listing_and_tells_the_owner(): void
    {
        Mail::fake();
        $admin = $this->staff('admin');
        $owner = $this->pro();
        $property = Property::factory()->pending()->create(['user_id' => $owner->id, 'slug' => 'approve-me']);

        $this->actingAs($admin);

        Livewire::test(AdminProperties::class)->call('approve', $property->id);

        $property->refresh();
        $this->assertSame(PropertyStatus::Published, $property->status);
        $this->assertNotNull($property->published_at);
        $this->assertSame($admin->id, $property->reviewed_by);
        $this->get('/properties/approve-me')->assertOk();

        $this->assertDatabaseHas('notifications', ['user_id' => $owner->id, 'type' => 'property.approved']);
        Mail::assertSent(PropertyReviewed::class, fn (PropertyReviewed $mail) => $mail->hasTo($owner->email));
    }

    public function test_rejecting_keeps_the_listing_offline_and_gives_the_reason(): void
    {
        Mail::fake();
        $owner = $this->pro();
        $property = Property::factory()->pending()->create(['user_id' => $owner->id, 'slug' => 'reject-me']);

        $this->actingAs($this->staff('support'));

        Livewire::test(AdminProperties::class)
            ->call('startReject', $property->id)
            ->set('reason', 'Photos are missing.')
            ->call('reject');

        $property->refresh();
        $this->assertSame(PropertyStatus::Rejected, $property->status);
        $this->assertSame('Photos are missing.', $property->rejection_reason);
        $this->get('/properties/reject-me')->assertNotFound();

        $this->assertDatabaseHas('notifications', ['user_id' => $owner->id, 'type' => 'property.rejected']);
        Mail::assertSent(PropertyReviewed::class);

        // The owner sees the reason in their space.
        $this->actingAs($owner)->get('/dashboard/properties')->assertSee('Photos are missing.');
    }

    public function test_staff_can_feature_and_delete_listings(): void
    {
        $property = Property::factory()->create(['is_featured' => false]);

        $this->actingAs($this->staff('admin'));

        Livewire::test(AdminProperties::class)->call('toggleFeatured', $property->id);
        $this->assertTrue($property->fresh()->is_featured);

        Livewire::test(AdminProperties::class)->call('delete', $property->id);
        $this->assertDatabaseMissing('properties', ['id' => $property->id]);
    }

    public function test_moderation_actions_are_closed_to_non_staff(): void
    {
        $property = Property::factory()->pending()->create();

        $this->actingAs($this->pro());
        $this->get('/admin/properties')->assertForbidden();

        $this->assertSame(PropertyStatus::Pending, $property->fresh()->status);
    }
}
