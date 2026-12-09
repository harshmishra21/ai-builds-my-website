<?php

namespace Tests\Unit;

use App\Models\Business;
use App\Models\Fact;
use App\Models\FactConflict;
use App\Models\Source;
use App\Services\Facts\ConflictDetector;
use App\Services\Generation\SiteGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class ConflictDetectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_detects_conflicting_phones_and_blocks_generation_until_resolved(): void
    {
        $business = Business::factory()->create();
        $sourceA = Source::factory()->create(['business_id' => $business->id, 'label' => 'Brochure PDF']);
        $sourceB = Source::factory()->create(['business_id' => $business->id, 'label' => 'Website']);

        $factA = Fact::factory()->create([
            'business_id' => $business->id,
            'key' => 'phone',
            'value' => '+91 98111 00001',
            'source_id' => $sourceA->id,
            'status' => Fact::STATUS_EXTRACTED,
        ]);
        $factB = Fact::factory()->create([
            'business_id' => $business->id,
            'key' => 'phone',
            'value' => '+91 98111 99999',
            'source_id' => $sourceB->id,
            'status' => Fact::STATUS_EXTRACTED,
        ]);

        $detector = new ConflictDetector();
        $conflicts = $detector->detect($business);

        $this->assertSame(['phone'], $conflicts);
        $this->assertSame(Fact::STATUS_CONFLICTING, $factA->fresh()->status);
        $this->assertSame(Fact::STATUS_CONFLICTING, $factB->fresh()->status);
        $this->assertTrue($business->hasUnresolvedConflicts());

        // Generation must throw while conflict is unresolved
        $generator = app(SiteGenerator::class);
        $this->expectException(RuntimeException::class);
        $generator->generate($business);
    }

    public function test_normalizes_equivalent_phones_and_remembers_resolved_conflicts(): void
    {
        $business = Business::factory()->create();
        $sourceA = Source::factory()->create(['business_id' => $business->id]);
        $sourceB = Source::factory()->create(['business_id' => $business->id]);

        Fact::factory()->create([
            'business_id' => $business->id,
            'key' => 'phone',
            'value' => '+91 98111-22334',
            'source_id' => $sourceA->id,
            'status' => Fact::STATUS_EXTRACTED,
        ]);
        Fact::factory()->create([
            'business_id' => $business->id,
            'key' => 'phone',
            'value' => '9811122334',
            'source_id' => $sourceB->id,
            'status' => Fact::STATUS_EXTRACTED,
        ]);

        $detector = new ConflictDetector();
        $this->assertSame([], $detector->detect($business));

        // Now test remembering resolved conflicts
        $hourFact = Fact::factory()->create([
            'business_id' => $business->id,
            'key' => 'hours',
            'value' => '9am - 6pm',
            'source_id' => $sourceA->id,
            'status' => Fact::STATUS_CONFIRMED,
        ]);
        Fact::factory()->create([
            'business_id' => $business->id,
            'key' => 'hours',
            'value' => '10am - 8pm',
            'source_id' => $sourceB->id,
            'status' => Fact::STATUS_REJECTED,
        ]);

        FactConflict::create([
            'business_id' => $business->id,
            'key' => 'hours',
            'resolved_fact_id' => $hourFact->id,
            'resolution_mode' => FactConflict::MODE_SELECTED,
            'resolved_at' => now(),
        ]);

        // Re-running conflict detector must respect resolved conflict
        $this->assertSame([], $detector->detect($business));
        $this->assertSame(Fact::STATUS_CONFIRMED, $hourFact->fresh()->status);
    }
}
