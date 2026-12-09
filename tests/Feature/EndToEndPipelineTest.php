<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Fact;
use App\Models\Section;
use App\Models\User;
use App\Services\Generation\FactVerifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class EndToEndPipelineTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_wizard_confirm_generate_edit_regenerate_and_publish_flow(): void
    {
        $user = User::factory()->create();

        $csvContent = "Menu,Price\nFilter Coffee,INR 60\nMasala Dosa,INR 140\n";
        $csvFile = UploadedFile::fake()->createWithContent('menu.csv', $csvContent);

        // Step 1: Create business with CSV + manual notes
        $storeRes = $this->actingAs($user)->post(route('wizard.store'), [
            'name' => 'Malgudi Filter Coffee',
            'city' => 'Mysuru',
            'language' => 'en',
            'files' => [$csvFile],
            'manual_notes' => 'Authentic South Indian filter coffee & tiffin in Mysuru. Hours: Daily 7 AM - 9 PM. Phone: +91 98450 11223. Filter Coffee: INR 60, Masala Dosa: INR 140.',
        ]);

        $business = Business::query()->where('user_id', $user->id)->firstOrFail();
        $storeRes->assertRedirect();

        // Step 2: Select candidate (or none) -> triggers GatherBusinessDataJob synchronously in tests
        $this->actingAs($user)->post(route('wizard.candidates.select', $business), [
            'candidate_id' => 'none',
        ])->assertRedirect(route('wizard.progress', $business));

        $business->refresh();
        $this->assertSame(Business::STATUS_NEEDS_CONFIRMATION, $business->status);
        $this->assertGreaterThan(0, $business->facts()->count());

        // Step 4: Confirm facts & generate
        $factsPayload = [];
        foreach ($business->facts()->where('status', '!=', Fact::STATUS_CONFLICTING)->get() as $f) {
            $factsPayload[$f->id] = ['action' => 'confirm'];
        }

        // Resolve any conflicts if mock candidate or files disagreed
        $conflictsPayload = [];
        foreach ($business->facts()->where('status', Fact::STATUS_CONFLICTING)->get()->groupBy('key') as $key => $cFacts) {
            $conflictsPayload[$key] = ['mode' => 'selected', 'fact_id' => $cFacts->first()->id];
        }

        $this->actingAs($user)->post(route('wizard.confirm.submit', $business), [
            'language' => 'en',
            'facts' => $factsPayload,
            'conflicts' => $conflictsPayload,
        ])->assertRedirect(route('editor.show', $business));

        $business->refresh();
        $this->assertSame(Business::STATUS_READY, $business->status);
        $this->assertSame(9, $business->sections()->count());

        // Missing sections (no testimonials, no uploaded photos) must be marked missing & hidden
        $testimonials = $business->sections()->where('type', 'testimonials')->firstOrFail();
        $this->assertSame(Section::STATUS_MISSING, $testimonials->status);
        $this->assertFalse($testimonials->visible);

        // Editing a fact marks dependent sections outdated
        $phoneFact = $business->facts()->where('key', 'phone')->firstOrFail();
        $this->actingAs($user)->patchJson(route('editor.facts.update', [$business, $phoneFact]), [
            'value' => '+91 98450 99999',
        ])->assertOk();

        $contactSec = $business->sections()->where('type', 'contact')->firstOrFail();
        $this->assertTrue($contactSec->is_outdated);

        // Regenerate section clears outdated & records undo version
        $this->actingAs($user)->postJson(route('editor.sections.regenerate', [$business, $contactSec]), [
            'instruction' => 'make it concise',
        ])->assertOk();

        $this->assertFalse($contactSec->fresh()->is_outdated);
        $this->assertGreaterThan(0, $contactSec->versions()->count());

        // Undo restores previous version
        $this->actingAs($user)->postJson(route('editor.sections.undo', [$business, $contactSec]))
            ->assertOk()
            ->assertJson(['undone' => true]);

        // Publish and view public URL
        $this->actingAs($user)->post(route('editor.publish', $business), [
            'slug' => 'malgudi-coffee-mysuru',
            'theme' => 'warm-classic',
            'show_footer_badge' => '1',
        ])->assertRedirect();

        $this->get('/s/malgudi-coffee-mysuru')
            ->assertOk()
            ->assertSee('Malgudi Filter Coffee')
            ->assertSee('Built with');
    }

    public function test_verifier_flags_unverified_numbers_and_forbidden_claims(): void
    {
        $business = Business::factory()->create(['name' => 'Calm Spa', 'city' => 'Goa']);
        $fact = Fact::factory()->create([
            'business_id' => $business->id,
            'key' => 'phone',
            'value' => '+91 90000 11111',
            'status' => Fact::STATUS_CONFIRMED,
        ]);

        $verifier = app(FactVerifier::class);
        $flags = $verifier->verify($business, 'about', [
            'title' => 'About Calm Spa',
            'body' => 'Best in city since 1995 with 5000 happy clients!',
        ], collect([$fact]));

        $this->assertNotEmpty($flags);
    }
}
