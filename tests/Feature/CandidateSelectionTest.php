<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Candidate;
use App\Models\Source;
use App\Models\User;
use App\Services\Ingestion\CandidateResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CandidateSelectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_selecting_one_candidate_discards_others_and_uses_only_chosen_data(): void
    {
        $user = User::factory()->create();
        $business = Business::factory()->create([
            'user_id' => $user->id,
            'name' => 'Sunrise Dental',
            'city' => null,
            'status' => Business::STATUS_IDENTIFYING,
        ]);

        $resolver = app(CandidateResolver::class);
        $discovery = $resolver->discover($business);

        $this->assertGreaterThan(1, $discovery['candidates']->count());
        $this->assertTrue($discovery['city_needed']);

        $chosen = $discovery['candidates']->first();
        $other = $discovery['candidates']->last();

        $response = $this->actingAs($user)->post(route('wizard.candidates.select', $business), [
            'candidate_id' => (string) $chosen->id,
            'city' => 'Pune',
        ]);

        $response->assertRedirect(route('wizard.progress', $business));

        $this->assertDatabaseHas('candidates', [
            'id' => $chosen->id,
            'chosen' => true,
        ]);
        $this->assertDatabaseMissing('candidates', [
            'id' => $other->id,
        ]);
        $this->assertSame('Pune', $business->fresh()->city);
        $this->assertDatabaseHas('sources', [
            'business_id' => $business->id,
            'type' => Source::TYPE_SEARCH,
            'url' => $chosen->link,
        ]);
    }

    public function test_choosing_none_of_these_discards_all_candidates_and_records_manual_notes(): void
    {
        $user = User::factory()->create();
        $business = Business::factory()->create([
            'user_id' => $user->id,
            'name' => 'Royal Salon',
            'city' => 'Jaipur',
        ]);

        Candidate::factory()->count(2)->create(['business_id' => $business->id]);

        $response = $this->actingAs($user)->post(route('wizard.candidates.select', $business), [
            'candidate_id' => 'none',
            'manual_details' => 'Royal Salon Jaipur. Phone: +91 99887 76655.',
        ]);

        $response->assertRedirect(route('wizard.progress', $business));
        $this->assertSame(0, $business->candidates()->count());
        $this->assertDatabaseHas('sources', [
            'business_id' => $business->id,
            'type' => Source::TYPE_MANUAL,
        ]);
    }
}
