<?php

namespace Tests\Unit;

use App\Contracts\AiProvider;
use App\Models\Business;
use App\Models\Fact;
use App\Models\Source;
use App\Services\Facts\FactExtractor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FactExcerptVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_drops_hallucinated_facts_whose_excerpt_is_not_in_source_text(): void
    {
        $business = Business::factory()->create(['name' => 'Apex Clinic']);
        $source = Source::factory()->create([
            'business_id' => $business->id,
            'raw_text' => 'Apex Clinic offers dental checkups. Phone: +91 98100 55443. Open Mon-Fri 9am-6pm.',
        ]);

        $fakeAi = new class implements AiProvider
        {
            public function generateStructuredJson(
                string $systemPrompt,
                string $userPrompt,
                string $purpose,
                ?int $businessId = null,
                ?array $responseSchema = null,
                ?string $modelOverride = null,
                array $context = []
            ): array {
                return [
                    'facts' => [
                        [
                            'key' => 'phone',
                            'value' => '+91 98100 55443',
                            'source_excerpt' => 'Phone: +91 98100 55443.',
                            'confidence' => 'high',
                        ],
                        [
                            // Hallucinated fact whose excerpt does NOT appear in raw_text
                            'key' => 'year_founded',
                            'value' => '1998',
                            'source_excerpt' => 'Serving patients since 1998 with 50 awards.',
                            'confidence' => 'high',
                        ],
                        [
                            // Hallucinated price
                            'key' => 'prices',
                            'value' => [['item' => 'Root Canal', 'price' => 'INR 9999']],
                            'source_excerpt' => 'Root Canal costs INR 9999',
                            'confidence' => 'medium',
                        ],
                    ],
                ];
            }

            public function ocrFile(string $absolutePath, string $mimeType, ?int $businessId = null): string
            {
                return '';
            }
        };

        $extractor = new FactExtractor($fakeAi);
        $count = $extractor->extractFromSource($business, $source);

        $this->assertSame(1, $count);
        $this->assertDatabaseHas('facts', [
            'business_id' => $business->id,
            'key' => 'phone',
            'status' => Fact::STATUS_EXTRACTED,
        ]);
        $this->assertDatabaseMissing('facts', [
            'business_id' => $business->id,
            'key' => 'year_founded',
        ]);
        $this->assertDatabaseMissing('facts', [
            'business_id' => $business->id,
            'key' => 'prices',
        ]);
    }
}
