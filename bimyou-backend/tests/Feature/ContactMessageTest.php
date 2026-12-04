<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ContactMessageStatus;
use App\Livewire\Admin\ContactMessages;
use App\Mail\ContactMessageReceived;
use App\Models\ContactMessage;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Public contact form and the support inbox in the admin panel.
 */
class ContactMessageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ThrottleRequests::class);
        $this->seed(RoleSeeder::class);
        $this->withUnencryptedCookie('bimyon_locale', 'en');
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
    private function payload(array $override = []): array
    {
        return array_merge([
            'name' => 'Yasmine Idrissi',
            'email' => 'yasmine@example.com',
            'phone' => '+212 600 000 000',
            'subject' => 'Partnership',
            'message' => 'Hello, we would like to talk about a partnership.',
        ], $override);
    }

    public function test_the_contact_page_shows_the_form(): void
    {
        $this->get('/contact')
            ->assertOk()
            ->assertSee('Send us a message')
            ->assertSee('name="message"', false)
            ->assertSee(route('contact.store'), false);
    }

    public function test_a_visitor_sends_a_message_that_is_stored_and_mailed_to_support(): void
    {
        Mail::fake();
        config(['bimyou.support_email' => 'support@bimyou.test']);

        $this->post('/contact', $this->payload())
            ->assertRedirect(route('contact').'#contact-form')
            ->assertSessionHas('status');

        $this->assertDatabaseHas('contact_messages', [
            'email' => 'yasmine@example.com',
            'subject' => 'Partnership',
            'status' => ContactMessageStatus::New->value,
            'locale' => 'en',
        ]);

        Mail::assertSent(ContactMessageReceived::class, function (ContactMessageReceived $mail): bool {
            return $mail->hasTo('support@bimyou.test') && $mail->hasReplyTo('yasmine@example.com');
        });
    }

    public function test_a_mail_failure_does_not_lose_the_message(): void
    {
        config(['bimyou.support_email' => 'support@bimyou.test']);
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP down'));

        $this->post('/contact', $this->payload())->assertRedirect()->assertSessionHas('status');

        $this->assertDatabaseCount('contact_messages', 1);
    }

    public function test_the_form_is_validated_and_bots_are_rejected(): void
    {
        Mail::fake();

        $this->from('/contact')
            ->post('/contact', $this->payload(['email' => 'not-an-email', 'message' => 'short']))
            ->assertRedirect('/contact')
            ->assertSessionHasErrors(['email', 'message']);

        $this->post('/contact', $this->payload(['website' => 'http://spam.example']))
            ->assertSessionHasErrors('website');

        $this->assertDatabaseCount('contact_messages', 0);
        Mail::assertNothingSent();
    }

    public function test_the_inbox_is_open_to_admin_and_support_only(): void
    {
        $this->actingAs($this->staff('support'))->get('/admin/messages')->assertOk();
        $this->actingAs($this->staff('admin'))->get('/admin/messages')->assertOk();
        $this->actingAs($this->staff('finance'))->get('/admin/messages')->assertForbidden();
    }

    public function test_the_inbox_lists_new_messages_and_opening_one_marks_it_read(): void
    {
        $support = $this->staff('support');
        $new = ContactMessage::factory()->create(['name' => 'Fresh Sender']);
        ContactMessage::factory()->read()->create(['name' => 'Old Sender']);

        $this->actingAs($support);

        Livewire::test(ContactMessages::class)
            ->assertSee('Fresh Sender')
            ->assertDontSee('Old Sender')
            ->set('status', 'all')
            ->assertSee('Old Sender')
            ->call('view', $new->id)
            ->assertSee($new->message);

        $new->refresh();
        $this->assertSame(ContactMessageStatus::Read, $new->status);
        $this->assertNotNull($new->read_at);
        $this->assertSame($support->id, $new->handled_by);
    }

    public function test_messages_can_be_archived_marked_unread_and_deleted(): void
    {
        $message = ContactMessage::factory()->read()->create();

        $this->actingAs($this->staff('admin'));

        Livewire::test(ContactMessages::class)->call('archive', $message->id);
        $this->assertSame(ContactMessageStatus::Archived, $message->fresh()->status);

        Livewire::test(ContactMessages::class)->call('markUnread', $message->id);
        $this->assertSame(ContactMessageStatus::New, $message->fresh()->status);
        $this->assertNull($message->fresh()->read_at);

        Livewire::test(ContactMessages::class)->call('delete', $message->id);
        $this->assertDatabaseMissing('contact_messages', ['id' => $message->id]);
    }
}
