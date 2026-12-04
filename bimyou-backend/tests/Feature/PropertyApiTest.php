<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PropertyInquiryStatus;
use App\Enums\PropertyStatus;
use App\Mail\PropertyInquiryReceived;
use App\Models\Notification;
use App\Models\Property;
use App\Models\PropertyImage;
use App\Models\PropertyInquiry;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Real-estate API: public catalogue, inquiries and the professional's own listings.
 */
class PropertyApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ThrottleRequests::class);
        $this->seed(RoleSeeder::class);

        Storage::fake((string) config('bimyou.uploads_disk'));
        config(['bimyou.currency' => 'EUR']);
    }

    private function pro(): User
    {
        $user = User::factory()->tradesperson()->create();
        $user->assignRole('tradesperson');

        return $user;
    }

    /**
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    private function payload(array $override = []): array
    {
        return array_merge([
            'title' => 'Bright apartment near the sea',
            'description' => 'A very nice apartment with a view of the sea and a big terrace.',
            'listing_type' => 'sale',
            'property_type' => 'apartment',
            'price' => 85000000,
            'city' => 'Casablanca',
            'district' => 'Maarif',
            'surface_m2' => 120,
            'bedrooms' => 3,
            'bathrooms' => 2,
            'amenities' => ['parking', 'elevator'],
        ], $override);
    }

    // ---------------------------------------------------------------------
    // Public catalogue
    // ---------------------------------------------------------------------

    public function test_the_catalogue_only_lists_published_properties(): void
    {
        Property::factory()->create(['title' => 'Visible one']);
        Property::factory()->pending()->create(['title' => 'Waiting one']);
        Property::factory()->rejected()->create(['title' => 'Rejected one']);
        Property::factory()->archived()->create(['title' => 'Archived one']);

        $this->getJson('/api/v1/properties')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Visible one');
    }

    public function test_the_catalogue_can_be_filtered_and_sorted(): void
    {
        Property::factory()->sale()->create(['title' => 'Cheap sale', 'city' => 'Rabat', 'price_minor' => 5000000, 'bedrooms' => 1]);
        Property::factory()->sale()->create(['title' => 'Dear sale', 'city' => 'Casablanca', 'price_minor' => 90000000, 'bedrooms' => 4]);
        Property::factory()->rent()->create(['title' => 'A rental', 'city' => 'Casablanca']);

        $this->getJson('/api/v1/properties?listing_type=rent')->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'A rental');
        $this->getJson('/api/v1/properties?city=casablanca')->assertJsonCount(2, 'data');
        $this->getJson('/api/v1/properties?listing_type=sale&min_price=10000000')->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'Dear sale');
        $this->getJson('/api/v1/properties?listing_type=sale&bedrooms=3')->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'Dear sale');
        $this->getJson('/api/v1/properties?q=cheap')->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/properties?listing_type=sale&sort=price_asc')->assertJsonPath('data.0.title', 'Cheap sale');
        $this->getJson('/api/v1/properties?listing_type=sale&sort=price_desc')->assertJsonPath('data.0.title', 'Dear sale');
        // Unknown filter values are ignored rather than failing.
        $this->getJson('/api/v1/properties?listing_type=nonsense&sort=whatever')->assertOk()->assertJsonCount(3, 'data');
    }

    public function test_a_published_property_hides_private_data_and_counts_views(): void
    {
        $owner = $this->pro();
        $property = Property::factory()->create(['user_id' => $owner->id, 'address' => '12 rue Secrète', 'rejection_reason' => 'internal']);

        $response = $this->getJson("/api/v1/properties/{$property->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $property->id)
            ->assertJsonPath('data.owner.id', $owner->id)
            ->assertJsonMissingPath('data.address')
            ->assertJsonMissingPath('data.rejection_reason')
            ->assertJsonMissingPath('data.owner.email')
            ->assertJsonMissingPath('data.owner.phone');

        $this->assertStringNotContainsString('12 rue Secrète', $response->getContent());
        $this->assertSame(1, $property->fresh()->views_count);
    }

    public function test_an_unpublished_property_is_not_found_publicly(): void
    {
        $property = Property::factory()->pending()->create();

        $this->getJson("/api/v1/properties/{$property->id}")->assertNotFound();
        $this->getJson('/api/v1/properties/not-a-number')->assertNotFound();
    }

    public function test_options_describe_the_form_values(): void
    {
        $this->getJson('/api/v1/properties/options')
            ->assertOk()
            ->assertJsonPath('data.listing_types', ['sale', 'rent'])
            ->assertJsonFragment(['value' => 'land', 'has_rooms' => false]);
    }

    // ---------------------------------------------------------------------
    // Inquiries
    // ---------------------------------------------------------------------

    public function test_a_visitor_can_write_to_the_owner_who_is_notified(): void
    {
        Mail::fake();
        $owner = $this->pro();
        $property = Property::factory()->create(['user_id' => $owner->id]);

        $this->postJson("/api/v1/properties/{$property->id}/inquiries", [
            'name' => 'Sara Alaoui',
            'email' => 'sara@example.com',
            'message' => 'Is the apartment still available?',
        ])->assertCreated();

        $this->assertDatabaseHas('property_inquiries', ['property_id' => $property->id, 'name' => 'Sara Alaoui', 'status' => 'new', 'type' => 'message']);
        $this->assertDatabaseHas('notifications', ['user_id' => $owner->id, 'type' => 'property.inquiry']);
        Mail::assertSent(PropertyInquiryReceived::class, fn (PropertyInquiryReceived $mail) => $mail->hasTo($owner->email));
    }

    public function test_a_visit_request_needs_a_future_date(): void
    {
        $property = Property::factory()->create();
        $payload = ['type' => 'visit', 'name' => 'Sara', 'phone' => '+212 600 000 000', 'message' => 'I would like to visit it.'];

        $this->postJson("/api/v1/properties/{$property->id}/inquiries", $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('preferred_at');

        $this->postJson("/api/v1/properties/{$property->id}/inquiries", $payload + ['preferred_at' => now()->subDay()->toDateTimeString()])
            ->assertUnprocessable()->assertJsonValidationErrors('preferred_at');

        $this->postJson("/api/v1/properties/{$property->id}/inquiries", $payload + ['preferred_at' => now()->addDays(2)->toDateTimeString()])
            ->assertCreated();

        $this->assertDatabaseHas('property_inquiries', ['type' => 'visit', 'phone' => '+212 600 000 000']);
    }

    public function test_an_inquiry_needs_a_way_to_answer_and_ignores_bots(): void
    {
        $property = Property::factory()->create();

        $this->postJson("/api/v1/properties/{$property->id}/inquiries", ['name' => 'No contact', 'message' => 'Hello there, interested.'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');

        $this->postJson("/api/v1/properties/{$property->id}/inquiries", ['name' => 'Bot', 'email' => 'bot@example.com', 'message' => 'Buy cheap stuff now', 'website' => 'http://spam'])
            ->assertUnprocessable()->assertJsonValidationErrors('website');

        $this->assertDatabaseCount('property_inquiries', 0);
    }

    public function test_inquiries_are_only_accepted_on_published_properties_and_not_by_the_owner(): void
    {
        $pending = Property::factory()->pending()->create();
        $this->postJson("/api/v1/properties/{$pending->id}/inquiries", ['name' => 'A', 'email' => 'a@example.com', 'message' => 'Hello, is it free?'])->assertNotFound();

        $owner = $this->pro();
        $own = Property::factory()->create(['user_id' => $owner->id]);
        Sanctum::actingAs($owner);
        $this->postJson("/api/v1/properties/{$own->id}/inquiries", ['name' => 'Me', 'email' => 'me@example.com', 'message' => 'Talking to myself.'])
            ->assertUnprocessable()->assertJsonValidationErrors('message');
    }

    public function test_a_signed_in_user_does_not_have_to_retype_their_details(): void
    {
        $client = User::factory()->client()->create(['name' => 'Karim Client', 'email' => 'karim@example.com']);
        $property = Property::factory()->create();
        Sanctum::actingAs($client);

        $this->postJson("/api/v1/properties/{$property->id}/inquiries", ['message' => 'Please call me back soon.'])->assertCreated();

        $this->assertDatabaseHas('property_inquiries', ['property_id' => $property->id, 'user_id' => $client->id, 'name' => 'Karim Client', 'email' => 'karim@example.com']);
    }

    // ---------------------------------------------------------------------
    // Professional: own listings
    // ---------------------------------------------------------------------

    public function test_a_professional_creates_a_listing_that_waits_for_review(): void
    {
        $pro = $this->pro();
        Sanctum::actingAs($pro);

        $response = $this->postJson('/api/v1/tradesperson/properties', $this->payload([
            'address' => '12 rue Secrète',
            'images' => [UploadedFile::fake()->image('one.jpg', 800, 600), UploadedFile::fake()->image('two.png', 800, 600)],
        ]))
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.price', 85000000)
            ->assertJsonPath('data.address', '12 rue Secrète')
            ->assertJsonCount(2, 'data.images');

        $property = Property::query()->findOrFail($response->json('data.id'));
        $this->assertSame($pro->id, $property->user_id);
        $this->assertSame(PropertyStatus::Pending, $property->status);
        $this->assertNull($property->published_at);
        $this->assertCount(2, $property->images);
        Storage::disk((string) config('bimyou.uploads_disk'))->assertExists($property->images->first()->path);

        // Not public until approved.
        $this->getJson("/api/v1/properties/{$property->id}")->assertNotFound();
    }

    public function test_a_client_cannot_publish_a_property(): void
    {
        Sanctum::actingAs(User::factory()->client()->create());

        $this->postJson('/api/v1/tradesperson/properties', $this->payload())->assertForbidden();
        $this->getJson('/api/v1/tradesperson/properties')->assertForbidden();
    }

    public function test_listing_validation(): void
    {
        Sanctum::actingAs($this->pro());

        $this->postJson('/api/v1/tradesperson/properties', ['title' => 'x'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'description', 'listing_type', 'property_type', 'price', 'city']);

        $this->postJson('/api/v1/tradesperson/properties', $this->payload(['price' => 5]))->assertUnprocessable()->assertJsonValidationErrors('price');
        $this->postJson('/api/v1/tradesperson/properties', $this->payload(['listing_type' => 'swap']))->assertUnprocessable()->assertJsonValidationErrors('listing_type');
        $this->postJson('/api/v1/tradesperson/properties', $this->payload(['amenities' => ['jacuzzi']]))->assertUnprocessable()->assertJsonValidationErrors('amenities.0');
        $this->postJson('/api/v1/tradesperson/properties', $this->payload(['lat' => 33.5]))->assertUnprocessable()->assertJsonValidationErrors('lng');
        $this->postJson('/api/v1/tradesperson/properties', $this->payload(['images' => [UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf')]]))
            ->assertUnprocessable()->assertJsonValidationErrors('images.0');
    }

    public function test_land_needs_an_area_and_has_no_rooms(): void
    {
        Sanctum::actingAs($this->pro());

        $land = $this->payload(['property_type' => 'land', 'surface_m2' => null, 'bedrooms' => 4, 'bathrooms' => 2, 'floor' => 3]);
        $this->postJson('/api/v1/tradesperson/properties', $land)->assertUnprocessable()->assertJsonValidationErrors('land_area_m2');

        $response = $this->postJson('/api/v1/tradesperson/properties', $land + ['land_area_m2' => 1500])->assertCreated();
        $this->assertNull($response->json('data.bedrooms'));
        $this->assertNull($response->json('data.bathrooms'));
        $this->assertNull($response->json('data.floor'));
        $this->assertSame(1500, $response->json('data.land_area_m2'));
    }

    public function test_the_number_of_photos_is_limited(): void
    {
        config(['bimyou.properties.max_images' => 2]);
        Sanctum::actingAs($this->pro());

        $three = array_map(fn (int $i) => UploadedFile::fake()->image("p{$i}.jpg", 400, 300), [1, 2, 3]);
        $this->postJson('/api/v1/tradesperson/properties', $this->payload(['images' => $three]))
            ->assertUnprocessable()->assertJsonValidationErrors('images');
    }

    public function test_the_number_of_listings_per_user_is_limited(): void
    {
        config(['bimyou.properties.max_per_user' => 1]);
        Sanctum::actingAs($this->pro());

        $this->postJson('/api/v1/tradesperson/properties', $this->payload())->assertCreated();
        $this->postJson('/api/v1/tradesperson/properties', $this->payload())->assertUnprocessable()->assertJsonValidationErrors('title');
    }

    public function test_editing_a_published_listing_sends_it_back_to_review(): void
    {
        $pro = $this->pro();
        $property = Property::factory()->create(['user_id' => $pro->id, 'title' => 'Old title for sale']);
        Sanctum::actingAs($pro);

        $this->putJson("/api/v1/tradesperson/properties/{$property->id}", $this->payload(['title' => 'New title for sale']))
            ->assertOk()
            ->assertJsonPath('data.title', 'New title for sale')
            ->assertJsonPath('data.status', 'pending');

        $fresh = $property->fresh();
        $this->assertSame(PropertyStatus::Pending, $fresh->status);
        $this->assertNull($fresh->published_at);
        $this->getJson("/api/v1/properties/{$property->id}")->assertNotFound();
    }

    public function test_photos_can_be_added_and_removed_when_editing(): void
    {
        $pro = $this->pro();
        $property = Property::factory()->pending()->create(['user_id' => $pro->id]);
        $keep = PropertyImage::factory()->create(['property_id' => $property->id, 'path' => 'properties/keep.jpg', 'sort_order' => 1]);
        $drop = PropertyImage::factory()->create(['property_id' => $property->id, 'path' => 'properties/drop.jpg', 'sort_order' => 2]);
        $disk = Storage::disk((string) config('bimyou.uploads_disk'));
        $disk->put('properties/drop.jpg', 'x');
        Sanctum::actingAs($pro);

        $this->post("/api/v1/tradesperson/properties/{$property->id}", $this->payload([
            'remove_image_ids' => [$drop->id],
            'images' => [UploadedFile::fake()->image('new.jpg', 600, 400)],
        ]), ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonCount(2, 'data.images');

        $this->assertDatabaseHas('property_images', ['id' => $keep->id]);
        $this->assertDatabaseMissing('property_images', ['id' => $drop->id]);
        $disk->assertMissing('properties/drop.jpg');
    }

    public function test_a_professional_cannot_touch_someone_elses_listing(): void
    {
        $property = Property::factory()->create();
        Sanctum::actingAs($this->pro());

        $this->getJson("/api/v1/tradesperson/properties/{$property->id}")->assertForbidden();
        $this->putJson("/api/v1/tradesperson/properties/{$property->id}", $this->payload())->assertForbidden();
        $this->deleteJson("/api/v1/tradesperson/properties/{$property->id}")->assertForbidden();
        $this->postJson("/api/v1/tradesperson/properties/{$property->id}/archive")->assertForbidden();
        $this->assertDatabaseHas('properties', ['id' => $property->id]);
    }

    public function test_my_listings_only_shows_mine_and_can_be_filtered_by_status(): void
    {
        $pro = $this->pro();
        Property::factory()->create(['user_id' => $pro->id, 'title' => 'Mine published']);
        Property::factory()->pending()->create(['user_id' => $pro->id, 'title' => 'Mine pending']);
        Property::factory()->create(['title' => 'Not mine']);
        Sanctum::actingAs($pro);

        $this->getJson('/api/v1/tradesperson/properties')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/v1/tradesperson/properties?status=pending')->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'Mine pending');
    }

    public function test_archive_reopen_and_delete(): void
    {
        $pro = $this->pro();
        $property = Property::factory()->create(['user_id' => $pro->id]);
        $image = PropertyImage::factory()->create(['property_id' => $property->id, 'path' => 'properties/gone.jpg']);
        Storage::disk((string) config('bimyou.uploads_disk'))->put('properties/gone.jpg', 'x');
        Sanctum::actingAs($pro);

        $this->postJson("/api/v1/tradesperson/properties/{$property->id}/reopen")->assertUnprocessable();

        $this->postJson("/api/v1/tradesperson/properties/{$property->id}/archive")->assertOk()->assertJsonPath('data.status', 'archived');
        $this->getJson("/api/v1/properties/{$property->id}")->assertNotFound();

        $this->putJson("/api/v1/tradesperson/properties/{$property->id}", $this->payload())->assertUnprocessable()->assertJsonValidationErrors('status');

        $this->postJson("/api/v1/tradesperson/properties/{$property->id}/reopen")->assertOk()->assertJsonPath('data.status', 'pending');

        $this->deleteJson("/api/v1/tradesperson/properties/{$property->id}")->assertNoContent();
        $this->assertDatabaseMissing('properties', ['id' => $property->id]);
        $this->assertDatabaseMissing('property_images', ['id' => $image->id]);
        Storage::disk((string) config('bimyou.uploads_disk'))->assertMissing('properties/gone.jpg');
    }

    public function test_the_owner_reads_and_marks_inquiries_of_their_listings_only(): void
    {
        $pro = $this->pro();
        $mine = Property::factory()->create(['user_id' => $pro->id]);
        $inquiry = PropertyInquiry::factory()->create(['property_id' => $mine->id, 'name' => 'Visitor One']);
        $foreign = PropertyInquiry::factory()->create(['name' => 'Someone Else']);
        Sanctum::actingAs($pro);

        $this->getJson('/api/v1/tradesperson/property-inquiries')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Visitor One')
            ->assertJsonPath('data.0.property_title', $mine->title);

        $this->postJson("/api/v1/tradesperson/property-inquiries/{$foreign->id}/read")->assertForbidden();

        $this->postJson("/api/v1/tradesperson/property-inquiries/{$inquiry->id}/read")
            ->assertOk()
            ->assertJsonPath('data.status', 'read');

        $this->assertSame(PropertyInquiryStatus::Read, $inquiry->fresh()->status);
        $this->getJson('/api/v1/tradesperson/property-inquiries?status=new')->assertJsonCount(0, 'data');
    }

    public function test_property_notifications_reach_the_app_inbox(): void
    {
        Mail::fake();
        $owner = $this->pro();
        $property = Property::factory()->create(['user_id' => $owner->id]);

        $this->postJson("/api/v1/properties/{$property->id}/inquiries", ['name' => 'Sara', 'email' => 'sara@example.com', 'message' => 'Is it still on the market?'])->assertCreated();

        $this->assertSame(1, Notification::query()->where('user_id', $owner->id)->where('type', 'property.inquiry')->count());

        Sanctum::actingAs($owner);
        $this->getJson('/api/v1/notifications')->assertOk()->assertJsonPath('data.0.type', 'property.inquiry');
    }

    public function test_catalogue_can_be_narrowed_to_one_owner(): void
    {
        $a = $this->pro();
        $b = $this->pro();
        $mine = Property::factory()->create(['user_id' => $a->id, 'status' => PropertyStatus::Published]);
        Property::factory()->create(['user_id' => $b->id, 'status' => PropertyStatus::Published]);

        $this->getJson('/api/v1/properties?agent_id='.$a->id)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $mine->id);

        $this->getJson('/api/v1/properties')->assertOk()->assertJsonCount(2, 'data');
    }
}
