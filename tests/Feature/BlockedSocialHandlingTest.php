<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Fact;
use App\Models\Source;
use App\Models\User;
use App\Services\Ingestion\LinkFetcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BlockedSocialHandlingTest extends TestCase
{
    use RefreshDatabase;

    public function test_blocked_instagram_link_marks_source_blocked_stores_url_fact_and_accepts_manual_paste(): void
    {
        $user = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $user->id]);

        $source = Source::create([
            'business_id' => $business->id,
            'type' => Source::TYPE_LINK,
            'label' => 'instagram.com',
            'url' => 'https://www.instagram.com/saffronspicejaipur/',
            'status' => Source::STATUS_QUEUED,
        ]);

        Http::fake([
            'www.instagram.com/*' => Http::response('<html><title>Login • Instagram</title><body>Log in to Instagram</body></html>', 403),
        ]);

        $fetcher = app(LinkFetcher::class);
        $updated = $fetcher->fetch($source);

        $this->assertSame(Source::STATUS_BLOCKED, $updated->status);
        $this->assertStringContainsString("Instagram doesn't allow automatic reading", (string) $updated->error_message);

        // Social URL itself is still preserved as a user_provided fact
        $this->assertDatabaseHas('facts', [
            'business_id' => $business->id,
            'key' => 'social_instagram',
            'source_id' => $source->id,
            'status' => Fact::STATUS_USER_PROVIDED,
        ]);

        // Now user pastes their Instagram bio inline
        $response = $this->actingAs($user)->post(route('wizard.confirm.paste', [$business, $source]), [
            'pasted_text' => 'Handcrafted Rajasthani food in Jaipur. Call +91 98290 55555. Hours: 11 AM - 10 PM.',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sources', [
            'business_id' => $business->id,
            'type' => Source::TYPE_USER_PASTED,
            'status' => Source::STATUS_DONE,
        ]);
        $this->assertDatabaseHas('facts', [
            'business_id' => $business->id,
            'key' => 'phone',
        ]);
    }

    public function test_ssrf_blocks_private_and_loopback_urls(): void
    {
        $fetcher = app(LinkFetcher::class);

        $this->assertFalse($fetcher->isSafePublicUrl('http://127.0.0.1/admin'));
        $this->assertFalse($fetcher->isSafePublicUrl('http://192.168.1.10/secret'));
        $this->assertFalse($fetcher->isSafePublicUrl('http://169.254.169.254/latest/meta-data/'));
        $this->assertFalse($fetcher->isSafePublicUrl('file:///etc/passwd'));
    }
}
