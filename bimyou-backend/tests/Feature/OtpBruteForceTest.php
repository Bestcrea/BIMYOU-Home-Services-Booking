<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\OtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Tests\TestCase;

class OtpBruteForceTest extends TestCase
{
    use RefreshDatabase;

    public function test_wrong_codes_are_capped_even_if_the_right_code_follows(): void
    {
        $service = app(OtpService::class);
        $user = User::factory()->client()->create();
        $otp = $service->send($user, 'email');
        $wrong = $otp->code === '000000' ? '111111' : '000000';

        for ($i = 0; $i < OtpService::MAX_VERIFY_ATTEMPTS; $i++) {
            try {
                $service->verify($user, $wrong);
                $this->fail('A wrong code must not verify.');
            } catch (ValidationException) {
                // expected
            }
        }

        $this->expectException(TooManyRequestsHttpException::class);
        $service->verify($user, $otp->code);
    }
}
