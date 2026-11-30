<?php

namespace Tests\Feature;

use App\Mail\WeeklyDigestMail;
use App\Models\Setting;
use App\Models\User;
use App\Services\WeeklyDigest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class WeeklyDigestTest extends TestCase
{
    use RefreshDatabase;

    public function test_digest_is_emailed_to_active_admins(): void
    {
        Mail::fake();
        $admin = User::factory()->create(['global_role' => 'admin', 'is_active' => true]);
        User::factory()->create(['global_role' => 'admin', 'is_active' => false]);

        $this->assertSame(1, app(WeeklyDigest::class)->send());

        Mail::assertSent(WeeklyDigestMail::class, fn ($mail) => $mail->hasTo($admin->email));
        $this->assertStringContainsString('Pages vues', (new WeeklyDigestMail(app(WeeklyDigest::class)->collect()))->render());
    }

    public function test_email_can_be_disabled(): void
    {
        Mail::fake();
        User::factory()->create(['global_role' => 'admin', 'is_active' => true]);
        Setting::set(WeeklyDigest::EMAIL_SETTING, false);

        $this->assertSame(0, app(WeeklyDigest::class)->send());
        Mail::assertNothingSent();
    }
}
