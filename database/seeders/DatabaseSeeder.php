<?php

namespace Database\Seeders;

use App\Models\Business;
use App\Models\Fact;
use App\Models\PublishedVersion;
use App\Models\Section;
use App\Models\Source;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed clearly labeled demo data so the application can be explored immediately.
     */
    public function run(): void
    {
        $demoUser = User::query()->firstOrCreate(
            ['email' => 'demo@aibuildsmywebsite.local'],
            [
                'name' => 'Demo Business Owner',
                'password' => Hash::make('password'),
            ]
        );

        // Clearly labeled demo business #1: Published example site
        $business = Business::query()->firstOrCreate(
            ['slug' => 'demo-saffron-spice-kitchen'],
            [
                'user_id' => $demoUser->id,
                'name' => 'Saffron Spice Kitchen (Demo)',
                'city' => 'Jaipur',
                'status' => Business::STATUS_PUBLISHED,
                'language' => 'en',
                'theme' => 'warm-classic',
                'show_footer_badge' => true,
            ]
        );

        if ($business->facts()->count() === 0) {
            $source = Source::create([
                'business_id' => $business->id,
                'type' => Source::TYPE_MANUAL,
                'label' => 'Demo Restaurant Brochure (Sample Fixture)',
                'status' => Source::STATUS_DONE,
                'raw_text' => 'Saffron Spice Kitchen (Demo) in Jaipur serves traditional Rajasthani thalis and wood-fired breads. Open Daily 11:30 AM - 10:30 PM. Phone: +91 98290 12345. Address: 42 MI Road, Jaipur. Thali Special: INR 450, Dal Baati Churma: INR 380.',
            ]);

            $fName = Fact::create([
                'business_id' => $business->id,
                'key' => 'name',
                'value' => 'Saffron Spice Kitchen (Demo)',
                'source_id' => $source->id,
                'source_excerpt' => 'Saffron Spice Kitchen (Demo) in Jaipur',
                'confidence' => Fact::CONFIDENCE_HIGH,
                'status' => Fact::STATUS_CONFIRMED,
            ]);
            $fCity = Fact::create([
                'business_id' => $business->id,
                'key' => 'city',
                'value' => 'Jaipur',
                'source_id' => $source->id,
                'source_excerpt' => 'Saffron Spice Kitchen (Demo) in Jaipur',
                'confidence' => Fact::CONFIDENCE_HIGH,
                'status' => Fact::STATUS_CONFIRMED,
            ]);
            $fDesc = Fact::create([
                'business_id' => $business->id,
                'key' => 'description',
                'value' => 'Traditional Rajasthani thalis and wood-fired breads.',
                'source_id' => $source->id,
                'source_excerpt' => 'serves traditional Rajasthani thalis and wood-fired breads.',
                'confidence' => Fact::CONFIDENCE_HIGH,
                'status' => Fact::STATUS_CONFIRMED,
            ]);
            $fHours = Fact::create([
                'business_id' => $business->id,
                'key' => 'hours',
                'value' => 'Daily 11:30 AM - 10:30 PM',
                'source_id' => $source->id,
                'source_excerpt' => 'Open Daily 11:30 AM - 10:30 PM.',
                'confidence' => Fact::CONFIDENCE_HIGH,
                'status' => Fact::STATUS_CONFIRMED,
            ]);
            $fPhone = Fact::create([
                'business_id' => $business->id,
                'key' => 'phone',
                'value' => '+91 98290 12345',
                'source_id' => $source->id,
                'source_excerpt' => 'Phone: +91 98290 12345.',
                'confidence' => Fact::CONFIDENCE_HIGH,
                'status' => Fact::STATUS_CONFIRMED,
            ]);
            $fAddr = Fact::create([
                'business_id' => $business->id,
                'key' => 'address',
                'value' => '42 MI Road, Jaipur',
                'source_id' => $source->id,
                'source_excerpt' => 'Address: 42 MI Road, Jaipur.',
                'confidence' => Fact::CONFIDENCE_HIGH,
                'status' => Fact::STATUS_CONFIRMED,
            ]);
            $fPrices = Fact::create([
                'business_id' => $business->id,
                'key' => 'prices',
                'value' => [
                    ['item' => 'Thali Special', 'price' => 'INR 450'],
                    ['item' => 'Dal Baati Churma', 'price' => 'INR 380'],
                ],
                'source_id' => $source->id,
                'source_excerpt' => 'Thali Special: INR 450, Dal Baati Churma: INR 380.',
                'confidence' => Fact::CONFIDENCE_HIGH,
                'status' => Fact::STATUS_CONFIRMED,
            ]);

            $sectionsData = [
                [
                    'type' => 'hero',
                    'status' => Section::STATUS_GENERATED,
                    'order' => 1,
                    'visible' => true,
                    'used_fact_ids' => [$fName->id, $fCity->id, $fDesc->id],
                    'content' => [
                        'headline' => 'Saffron Spice Kitchen (Demo)',
                        'subheadline' => 'Traditional Rajasthani thalis and wood-fired breads in Jaipur.',
                        'cta_text' => 'Call to Reserve',
                        'cta_link' => '#contact',
                    ],
                ],
                [
                    'type' => 'about',
                    'status' => Section::STATUS_GENERATED,
                    'order' => 2,
                    'visible' => true,
                    'used_fact_ids' => [$fDesc->id, $fCity->id],
                    'content' => [
                        'title' => 'Our Kitchen',
                        'body' => 'Located in Jaipur, Saffron Spice Kitchen (Demo) serves traditional Rajasthani thalis and wood-fired breads.',
                    ],
                ],
                [
                    'type' => 'services',
                    'status' => Section::STATUS_GENERATED,
                    'order' => 3,
                    'visible' => true,
                    'used_fact_ids' => [$fDesc->id],
                    'content' => [
                        'title' => 'What We Serve',
                        'items' => [
                            ['name' => 'Rajasthani Thalis', 'description' => 'Traditional Rajasthani thalis prepared fresh daily.'],
                            ['name' => 'Wood-Fired Breads', 'description' => 'Artisanal wood-fired breads served hot.'],
                        ],
                    ],
                ],
                [
                    'type' => 'pricing',
                    'status' => Section::STATUS_GENERATED,
                    'order' => 4,
                    'visible' => true,
                    'used_fact_ids' => [$fPrices->id],
                    'content' => [
                        'title' => 'Menu Highlights',
                        'items' => [
                            ['item' => 'Thali Special', 'price' => 'INR 450'],
                            ['item' => 'Dal Baati Churma', 'price' => 'INR 380'],
                        ],
                    ],
                ],
                [
                    'type' => 'gallery',
                    'status' => Section::STATUS_MISSING,
                    'order' => 5,
                    'visible' => false,
                    'used_fact_ids' => [],
                    'content' => ['title' => 'Gallery', 'message' => 'No uploaded photos yet.'],
                ],
                [
                    'type' => 'testimonials',
                    'status' => Section::STATUS_MISSING,
                    'order' => 6,
                    'visible' => false,
                    'used_fact_ids' => [],
                    'content' => ['title' => 'Testimonials', 'items' => []],
                ],
                [
                    'type' => 'hours_location',
                    'status' => Section::STATUS_GENERATED,
                    'order' => 7,
                    'visible' => true,
                    'used_fact_ids' => [$fHours->id, $fAddr->id, $fCity->id],
                    'content' => [
                        'title' => 'Hours & Location',
                        'hours' => 'Daily 11:30 AM - 10:30 PM',
                        'address' => '42 MI Road, Jaipur',
                        'map_link' => 'https://maps.google.com/?q='.urlencode('42 MI Road, Jaipur'),
                    ],
                ],
                [
                    'type' => 'contact',
                    'status' => Section::STATUS_GENERATED,
                    'order' => 8,
                    'visible' => true,
                    'used_fact_ids' => [$fPhone->id, $fAddr->id],
                    'content' => [
                        'title' => 'Visit or Call',
                        'phone' => '+91 98290 12345',
                        'address' => '42 MI Road, Jaipur',
                    ],
                ],
                [
                    'type' => 'footer',
                    'status' => Section::STATUS_GENERATED,
                    'order' => 9,
                    'visible' => true,
                    'used_fact_ids' => [$fName->id, $fCity->id],
                    'content' => [
                        'copyright' => 'Saffron Spice Kitchen (Demo) · Jaipur',
                    ],
                ],
            ];

            foreach ($sectionsData as $sec) {
                Section::create(array_merge($sec, ['business_id' => $business->id]));
            }

            PublishedVersion::create([
                'business_id' => $business->id,
                'version' => 1,
                'published_at' => now(),
                'is_live' => true,
                'snapshot' => [
                    'business' => [
                        'name' => $business->name,
                        'city' => $business->city,
                        'slug' => $business->slug,
                        'language' => $business->language,
                        'theme' => $business->theme,
                        'show_footer_badge' => true,
                    ],
                    'sections' => $sectionsData,
                    'media' => [],
                    'facts' => [
                        'name' => 'Saffron Spice Kitchen (Demo)',
                        'city' => 'Jaipur',
                        'description' => 'Traditional Rajasthani thalis and wood-fired breads.',
                        'phone' => '+91 98290 12345',
                        'address' => '42 MI Road, Jaipur',
                        'hours' => 'Daily 11:30 AM - 10:30 PM',
                    ],
                ],
            ]);
        }
    }
}
