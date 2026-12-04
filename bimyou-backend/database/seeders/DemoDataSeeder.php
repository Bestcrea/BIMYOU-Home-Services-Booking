<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use App\Enums\PaymentStatus;
use App\Enums\PriceType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Booking;
use App\Models\ClientProfile;
use App\Models\Dispute;
use App\Models\Document;
use App\Models\Message;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\Review;
use App\Models\ServiceCategory;
use App\Models\TradespersonProfile;
use App\Models\TradespersonService;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    /**
     * Seed demo clients, approved tradespeople, and end-to-end bookings.
     */
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new \RuntimeException('DemoDataSeeder creates accounts with a known password and must never run in production. Use `php artisan bimyou:create-admin`.');
        }

        $password = Hash::make('password');

        $admin = User::factory()->admin()->create([
            'name' => 'BIMYON Admin',
            'email' => 'admin@bimyou.test',
            'phone' => '+33600000001',
            'password' => $password,
            'status' => UserStatus::Active,
        ]);
        $admin->assignRole('admin');

        $clients = collect([
            ['name' => 'Amina Benali', 'email' => 'amina@bimyou.test', 'phone' => '+33600001001', 'city' => 'Paris'],
            ['name' => 'Lucas Moreau', 'email' => 'lucas@bimyou.test', 'phone' => '+33600001002', 'city' => 'Lyon'],
            ['name' => 'Sofia Rossi', 'email' => 'sofia@bimyou.test', 'phone' => '+33600001003', 'city' => 'Marseille'],
        ])->map(function (array $row) use ($password): User {
            $user = User::factory()->client()->create([
                'name' => $row['name'],
                'email' => $row['email'],
                'phone' => $row['phone'],
                'password' => $password,
            ]);
            $user->assignRole(UserRole::Client->value);

            ClientProfile::factory()->for($user)->create([
                'default_address' => '12 Rue de la Paix, '.$row['city'].', France',
                'default_lat' => fake()->latitude(43.0, 49.0),
                'default_lng' => fake()->longitude(-1.0, 7.0),
            ]);

            return $user;
        });

        $categories = ServiceCategory::query()->whereNull('parent_id')->get()->keyBy('slug');
        $plumber = $categories->get('plumbers');
        $electrician = $categories->get('electricians');
        $painter = $categories->get('painters-decorators');
        $engineer = $categories->get('engineers');

        if (! $plumber || ! $electrician || ! $painter || ! $engineer) {
            throw new \RuntimeException('Required service categories are missing. Run ServiceCategorySeeder first.');
        }

        $trades = collect([
            [
                'name' => 'Karim Haddad',
                'email' => 'karim@bimyou.test',
                'phone' => '+33600002001',
                'category' => $plumber,
                'price_type' => PriceType::Hourly,
                'base_price' => 4500,
            ],
            [
                'name' => 'Claire Dupont',
                'email' => 'claire@bimyou.test',
                'phone' => '+33600002002',
                'category' => $electrician,
                'price_type' => PriceType::Fixed,
                'base_price' => 12000,
            ],
            [
                'name' => 'Noah Bernard',
                'email' => 'noah@bimyou.test',
                'phone' => '+33600002003',
                'category' => $painter,
                'price_type' => PriceType::Quote,
                'base_price' => 0,
            ],
        ])->map(function (array $row) use ($password, $engineer): User {
            $user = User::factory()->tradesperson()->create([
                'name' => $row['name'],
                'email' => $row['email'],
                'phone' => $row['phone'],
                'password' => $password,
            ]);
            $user->assignRole(UserRole::Tradesperson->value);

            $profile = TradespersonProfile::factory()->approved()->for($user)->create([
                'jobs_completed' => fake()->numberBetween(8, 40),
                'rating_avg' => fake()->randomFloat(2, 4.2, 5.0),
            ]);

            TradespersonService::factory()->for($profile, 'tradesperson')->create([
                'category_id' => $row['category']->id,
                'price_type' => $row['price_type'],
                'base_price' => $row['base_price'],
            ]);

            if ($engineer instanceof ServiceCategory && $row['category']->isNot($engineer)) {
                TradespersonService::factory()->for($profile, 'tradesperson')->create([
                    'category_id' => $engineer->id,
                    'price_type' => PriceType::Hourly,
                    'base_price' => 5500,
                ]);
            }

            foreach (DocumentType::cases() as $type) {
                Document::factory()->for($profile, 'tradesperson')->create([
                    'type' => $type,
                    'status' => DocumentStatus::Approved,
                ]);
            }

            return $user;
        });

        $amina = $clients[0];
        $lucas = $clients[1];
        $sofia = $clients[2];
        $karim = $trades[0];
        $claire = $trades[1];
        $noah = $trades[2];

        $pending = Booking::factory()->unmatched()->create([
            'client_id' => $amina->id,
            'category_id' => $plumber->id,
            'description' => 'Leaking kitchen tap needs replacing this week.',
            'address' => $amina->clientProfile->default_address,
            'lat' => $amina->clientProfile->default_lat,
            'lng' => $amina->clientProfile->default_lng,
        ]);

        $accepted = Booking::factory()->accepted()->create([
            'client_id' => $lucas->id,
            'tradesperson_id' => $claire->id,
            'category_id' => $electrician->id,
            'description' => 'Install two new outdoor sockets on the terrace.',
            'address' => $lucas->clientProfile->default_address,
            'lat' => $lucas->clientProfile->default_lat,
            'lng' => $lucas->clientProfile->default_lng,
        ]);

        $completed = Booking::factory()->completed()->create([
            'client_id' => $sofia->id,
            'tradesperson_id' => $karim->id,
            'category_id' => $plumber->id,
            'description' => 'Unblocked the main bathroom drain and replaced the trap.',
            'address' => $sofia->clientProfile->default_address,
            'lat' => $sofia->clientProfile->default_lat,
            'lng' => $sofia->clientProfile->default_lng,
        ]);

        $disputed = Booking::factory()->disputed()->create([
            'client_id' => $amina->id,
            'tradesperson_id' => $noah->id,
            'category_id' => $painter->id,
            'description' => 'Living room repaint — finish quality is being disputed.',
            'address' => $amina->clientProfile->default_address,
            'lat' => $amina->clientProfile->default_lat,
            'lng' => $amina->clientProfile->default_lng,
        ]);

        Message::factory()->create([
            'booking_id' => $accepted->id,
            'sender_id' => $lucas->id,
            'body' => 'Hi Claire, can you come Thursday afternoon?',
        ]);
        Message::factory()->create([
            'booking_id' => $accepted->id,
            'sender_id' => $claire->id,
            'body' => 'Thursday at 14:00 works. I will bring the outdoor-rated sockets.',
        ]);
        Message::factory()->create([
            'booking_id' => $completed->id,
            'sender_id' => $sofia->id,
            'body' => 'Thank you, the drain is flowing perfectly.',
        ]);

        Payment::factory()->captured()->create([
            'booking_id' => $completed->id,
            'amount' => 8500,
            'platform_fee' => 1275,
            'payout_amount' => 7225,
        ]);
        Payment::factory()->create([
            'booking_id' => $accepted->id,
            'amount' => 12000,
            'platform_fee' => 1800,
            'payout_amount' => 10200,
            'status' => PaymentStatus::Pending,
        ]);
        Payment::factory()->create([
            'booking_id' => $disputed->id,
            'amount' => 20000,
            'platform_fee' => 3000,
            'payout_amount' => 17000,
            'status' => PaymentStatus::Pending,
        ]);

        Review::factory()->create([
            'booking_id' => $completed->id,
            'client_id' => $sofia->id,
            'tradesperson_id' => $karim->id,
            'rating' => 5,
            'comment' => 'Fast, tidy, and explained the fix clearly.',
        ]);

        Dispute::factory()->create([
            'booking_id' => $disputed->id,
            'raised_by' => $amina->id,
            'reason' => 'Paint finish is uneven on the chimney breast.',
        ]);

        Notification::factory()->unread()->create([
            'user_id' => $amina->id,
            'type' => 'booking.created',
            'payload' => ['booking_id' => $pending->id, 'title' => 'Booking submitted'],
        ]);
        Notification::factory()->unread()->create([
            'user_id' => $claire->id,
            'type' => 'booking.accepted',
            'payload' => ['booking_id' => $accepted->id, 'title' => 'New accepted job'],
        ]);
        Notification::factory()->create([
            'user_id' => $sofia->id,
            'type' => 'booking.completed',
            'payload' => ['booking_id' => $completed->id, 'title' => 'Job completed'],
            'read_at' => now(),
        ]);

        Booking::factory()->create([
            'client_id' => $lucas->id,
            'tradesperson_id' => $karim->id,
            'category_id' => $plumber->id,
            'status' => BookingStatus::InProgress,
            'description' => 'Water heater service visit in progress.',
            'address' => $lucas->clientProfile->default_address,
            'lat' => $lucas->clientProfile->default_lat,
            'lng' => $lucas->clientProfile->default_lng,
        ]);
    }
}
