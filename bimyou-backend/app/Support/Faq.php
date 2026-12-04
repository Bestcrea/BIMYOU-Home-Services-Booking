<?php

declare(strict_types=1);

namespace App\Support;

use App\Services\OtpService;

/**
 * Content of the public FAQ page (and its FAQPage JSON-LD).
 *
 * Every answer restates something the product does today (see the booking,
 * payment, review, dispute, verification and real-estate code). Do not add
 * policies, guarantees, response times or legal promises here.
 */
final class Faq
{
    /**
     * @return list<array{id: string, title: string, items: list<array{q: string, a: string}>}>
     */
    public static function groups(): array
    {
        return [
            ['id' => 'clients', 'title' => __('For clients'), 'items' => self::clients()],
            ['id' => 'booking', 'title' => __('Bookings and jobs'), 'items' => self::booking()],
            ['id' => 'professionals', 'title' => __('For professionals'), 'items' => self::professionals()],
            ['id' => 'payments', 'title' => __('Payments and safety'), 'items' => self::payments()],
            ['id' => 'realestate', 'title' => __('Real estate'), 'items' => self::realEstate()],
            ['id' => 'account', 'title' => __('Account and support'), 'items' => self::account()],
        ];
    }

    /**
     * The questions shown on the home page (a selection of the full list).
     *
     * @return list<array{q: string, a: string}>
     */
    public static function featured(): array
    {
        $wanted = [
            __('What is BIMYON?'),
            __('How do I book a professional?'),
            __('How are professionals verified?'),
            __('When do I pay?'),
            __('Who can publish a property?'),
            __('How much does BIMYON cost for professionals?'),
        ];

        $all = collect(self::groups())->pluck('items')->flatten(1);

        return $all->filter(fn (array $item): bool => in_array($item['q'], $wanted, true))->values()->all();
    }

    /**
     * @return list<array{q: string, a: string}>
     */
    private static function clients(): array
    {
        return [
            [
                'q' => __('What is BIMYON?'),
                'a' => __('BIMYON is a marketplace that connects homeowners with verified tradespeople such as plumbers, electricians and painters. This website lets you browse service categories and professional profiles; bookings are made in the BIMYON mobile app.'),
            ],
            [
                'q' => __('Do I need an account to browse professionals?'),
                'a' => __('No. You can browse service categories and professional profiles without signing in. You need a client account to book a job.'),
            ],
            [
                'q' => __('Is BIMYON free for clients?'),
                'a' => __('Creating an account and browsing are free. You only pay the price of the service once your job is completed; BIMYON adds no fee on top of it.'),
            ],
            [
                'q' => __('How do I book a professional?'),
                'a' => __('Open the BIMYON app, describe your job, choose a date and time, and send your request. You can address it to a specific professional or leave it open for a professional nearby to accept. You can follow the status of your booking in the app.'),
            ],
            [
                'q' => __('How are professionals verified?'),
                'a' => __('Professionals submit identity documents that the BIMYON team reviews. Only professionals whose profile has been approved appear on this website and can be chosen for a booking.'),
            ],
            [
                'q' => __('Can I cancel a booking?'),
                'a' => __('A booking can be cancelled by the client or by the professional while it is pending or accepted. Once the job is in progress it can no longer be cancelled; if there is a problem you can open a dispute instead.'),
            ],
            [
                'q' => __('Can I leave a review?'),
                'a' => __('Yes. Once a booking is completed, the client can rate the professional and add a comment in the app. Each booking can be reviewed once.'),
            ],
            [
                'q' => __('Why do I receive a verification code?'),
                'a' => __('When you create an account we send a 6-digit code to your email address or phone number to confirm that it is yours. The code is valid for :minutes minutes and you can ask for a new one.', ['minutes' => OtpService::EXPIRY_MINUTES]),
            ],
            [
                'q' => __('Can I sign in with my phone number?'),
                'a' => __('Yes. You can sign in with the email address or the phone number you registered with, together with your password.'),
            ],
            [
                'q' => __('Which languages are available?'),
                'a' => __('BIMYON is available in Arabic, French and English. Use the language switcher at the top of the page.'),
            ],
            [
                'q' => __('Where is BIMYON available?'),
                'a' => __('BIMYON is built for Morocco. Verified professionals are available in :cities and the surrounding areas.', ['cities' => implode(', ', array_map(fn (string $city): string => __($city), PublicSite::cities()))]),
            ],
        ];
    }

    /**
     * @return list<array{q: string, a: string}>
     */
    private static function booking(): array
    {
        return [
            [
                'q' => __('What information do I need to give when I book?'),
                'a' => __('You choose the type of service, describe the job, give the address and location of the job, and pick the date and time you want. You can also choose a specific professional.'),
            ],
            [
                'q' => __('Should I choose a professional or leave my request open?'),
                'a' => __('If you choose a professional, your request goes to that person. If you leave it open, approved professionals in that service whose working area covers your location can accept it, and the first to accept takes the job.'),
            ],
            [
                'q' => __('What if nobody answers my request?'),
                'a' => __('You can cancel the request while it is still pending and send a new one, either open or addressed to another professional. You can also write to our team from the contact page.'),
            ],
            [
                'q' => __('Can I chat with the professional and send photos?'),
                'a' => __('Yes. Each booking has a private conversation between the client and the professional. You can send text, photos (JPG, PNG or WebP) or PDF files of up to 10 MB each.'),
            ],
            [
                'q' => __('What do hourly, fixed and quote prices mean?'),
                'a' => __('Each professional chooses a price type for every service. Hourly and fixed prices are shown on the profile with a base price. With "quote on request" no price is shown: describe your job and agree the details with the professional in the booking conversation.'),
            ],
            [
                'q' => __('Who changes the status of a booking?'),
                'a' => __('The professional accepts the job, marks it as in progress when the work starts and as completed when it is done. The client or the professional can cancel while the booking is pending or accepted. Each change is notified in the app.'),
            ],
            [
                'q' => __('Can I choose the date and time of the job?'),
                'a' => __('Yes. You pick the date and time when you send your request. The professional then accepts it or not; nothing starts until the booking is accepted.'),
            ],
        ];
    }

    private static function fmt(float $pct): string
    {
        return rtrim(rtrim(number_format($pct, 2, '.', ''), '0'), '.');
    }

    /**
     * @return list<array{q: string, a: string}>
     */
    private static function professionals(): array
    {
        $pct = (string) config('bimyou.platform_fee_pct');

        return [
            [
                'q' => __('How do I join as a professional?'),
                'a' => __('Create a professional account on this website or in the BIMYON Pro app, then upload photos of your documents (ID card, certificate, insurance) in the app so the BIMYON team can verify your account.'),
            ],
            [
                'q' => __('Which documents do I need to upload?'),
                'a' => __('You can upload an ID card, a certificate and an insurance document as JPG, PNG or PDF files of up to 10 MB each. They are stored privately and only used to verify your profile.'),
            ],
            [
                'q' => __('When does my profile appear on the website?'),
                'a' => __('Only after the BIMYON team has approved your profile. Profiles that are pending or rejected are not listed, and uploading a new document sends your profile back for review.'),
            ],
            [
                'q' => __('How will I know if my profile is approved or rejected?'),
                'a' => __('You receive a notification in the app when the team reviews your profile. If it is rejected, the notification gives the reason, and you can upload new documents so that it is reviewed again.'),
            ],
            [
                'q' => __('How do I set my prices?'),
                'a' => __('In the app you add each service you offer with a price type (hourly, fixed price or quote on request) and a base price. Clients see these on your profile.'),
            ],
            [
                'q' => __('Can I offer several services?'),
                'a' => __('Yes. You can add as many services as you offer, change their prices, and switch a service on or off without deleting it.'),
            ],
            [
                'q' => __('How do I receive jobs?'),
                'a' => __('Clients can send you a request directly, or leave it open. Set your location and working radius (from 1 to 200 km) in your profile: open requests in your services inside that area can be accepted by you.'),
            ],
            [
                'q' => __('How much does BIMYON cost for professionals?'),
                'a' => __('Joining is free. BIMYON retains a platform fee of :pct% of each payment made for a completed job; the rest is your payout.', ['pct' => $pct]),
            ],
            [
                'q' => __('How much does BIMYON cost for real estate agents?'),
                'a' => __('Publishing listings is free. The BIMYON commission on the real estate branch is :pct%, against :services% for home services.', ['pct' => self::fmt(\App\Support\Pricing::realEstatePct()), 'services' => self::fmt(\App\Support\Pricing::pct())]),
            ],
            [
                'q' => __('How does a job progress?'),
                'a' => __('A booking starts as pending. The professional accepts it, marks it as in progress when the work starts and as completed when the work is done. The other party is notified in the app when the status changes.'),
            ],
            [
                'q' => __('Where can I see my earnings?'),
                'a' => __('The earnings screen of the BIMYON Pro app lists your paid jobs with the amount paid, the BIMYON platform fee and your payout.'),
            ],
        ];
    }

    /**
     * @return list<array{q: string, a: string}>
     */
    private static function payments(): array
    {
        return [
            [
                'q' => __('When do I pay?'),
                'a' => __('Once the professional has marked the job as completed, you pay for it in the app.'),
            ],
            [
                'q' => __('How do I pay?'),
                'a' => __('From the completed booking in the app, through our online payment provider. Amounts are shown and charged in one currency (currently :currency).', ['currency' => PublicSite::currencyLabel()]),
            ],
            [
                'q' => __('Does BIMYON add a fee for clients?'),
                'a' => __("No. The amount charged is the service price set by the professional; BIMYON's platform fee is taken out of the professional's payout."),
            ],
            [
                'q' => __('Can I get a refund?'),
                'a' => __('Refunds are handled by the BIMYON team. If there is a problem with a job you have paid for, open a dispute in the app and describe what happened; the team reviews it.'),
            ],
            [
                'q' => __('What happens if something goes wrong with a job?'),
                'a' => __('The client or the professional can open a dispute for a booking in the app. The booking is then marked as disputed and the BIMYON team reviews it.'),
            ],
            [
                'q' => __('How is a dispute closed?'),
                'a' => __('A member of the BIMYON team reviews the dispute, records a decision (resolved or dismissed) with notes, and the booking goes back to completed.'),
            ],
            [
                'q' => __('Can reviews be removed?'),
                'a' => __('Only the client of a completed booking can write a review, once per booking. The BIMYON team can remove a review that does not respect the rules.'),
            ],
            [
                'q' => __('What do professional profiles show publicly?'),
                'a' => __("A profile shows the professional's name, bio, years of experience, services and prices, rating and client reviews. Phone numbers, email addresses, addresses and identity documents are never shown on this website."),
            ],
            [
                'q' => __('Who can see my identity documents?'),
                'a' => __('Documents are stored privately. They can only be viewed by the professional who uploaded them and by authorised BIMYON staff reviewing them.'),
            ],
        ];
    }

    /**
     * @return list<array{q: string, a: string}>
     */
    private static function realEstate(): array
    {
        $images = (string) config('bimyou.properties.max_images', 12);
        $limit = (string) config('bimyou.properties.max_per_user', 50);

        return [
            [
                'q' => __('Can I look for a property on BIMYON?'),
                'a' => __('Yes. The Real estate page lists properties for sale and for rent. You can filter by type, city, price, bedrooms and surface, and open any listing for photos, details and a map.'),
            ],
            [
                'q' => __('Which types of property can be listed?'),
                'a' => __('Apartments, villas, houses, riads, land, farms, shops, offices, warehouses and other properties, either for sale or for rent.'),
            ],
            [
                'q' => __('Who can publish a property?'),
                'a' => __('Professionals with an active BIMYON account can add properties from their dashboard. Client accounts can browse listings and contact owners but cannot publish.'),
            ],
            [
                'q' => __('Why is my listing not visible yet?'),
                'a' => __('Every listing is reviewed by the BIMYON team before it goes online. If it is rejected you see the reason in your dashboard. Editing a published listing sends it back for review.'),
            ],
            [
                'q' => __('How many photos and listings can I add?'),
                'a' => __('Up to :images photos per listing and up to :limit listings per account.', ['images' => $images, 'limit' => $limit]),
            ],
            [
                'q' => __('How do I contact the owner of a property?'),
                'a' => __('Use the form on the listing page to send a message or ask for a visit. The owner receives it by notification and e-mail and answers you directly. Phone numbers and e-mail addresses of owners are not displayed on the site.'),
            ],
            [
                'q' => __('Does BIMYON handle the sale or the rental itself?'),
                'a' => __('No. BIMYON publishes the listings and passes on your messages. Any visit, price discussion or agreement is between you and the owner, and payments for properties are not made through BIMYON.'),
            ],
        ];
    }

    /**
     * @return list<array{q: string, a: string}>
     */
    private static function account(): array
    {
        return [
            [
                'q' => __('I did not receive my verification code. What can I do?'),
                'a' => __('Ask for a new code from the verification screen (you can request another one after :seconds seconds). A code is valid for :minutes minutes, and after :attempts wrong attempts you have to wait before trying again.', ['seconds' => OtpService::RESEND_COOLDOWN_SECONDS, 'minutes' => OtpService::EXPIRY_MINUTES, 'attempts' => OtpService::MAX_VERIFY_ATTEMPTS]),
            ],
            [
                'q' => __('I forgot my password. What should I do?'),
                'a' => __('Use the "Forgot your password?" link on the sign-in page. We send you a code to choose a new password.'),
            ],
            [
                'q' => __('Can I delete my account?'),
                'a' => __('Yes, from the app, by confirming with your password. An account cannot be deleted while it has a booking that is pending, accepted, in progress or disputed.'),
            ],
            [
                'q' => __('How do I contact the BIMYON team?'),
                'a' => __('Use the contact page: write to us from the form, by e-mail, by phone or on WhatsApp. Your message is read by our support team.'),
            ],
        ];
    }

    /**
     * schema.org FAQPage built from the same data as the page.
     *
     * @return array<string, mixed>
     */
    public static function jsonLd(): array
    {
        $entities = [];

        foreach (self::groups() as $group) {
            foreach ($group['items'] as $item) {
                $entities[] = [
                    '@type' => 'Question',
                    'name' => $item['q'],
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => $item['a'],
                    ],
                ];
            }
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $entities,
        ];
    }
}
