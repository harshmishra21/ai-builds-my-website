<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Section;
use App\Models\User;
use App\Services\Publishing\Publisher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublishAndSlugTest extends TestCase
{
    use RefreshDatabase;

    public function test_slug_uniqueness_handles_collisions(): void
    {
        $user = User::factory()->create();
        Business::factory()->create(['user_id' => $user->id, 'slug' => 'demo-cafe-jaipur']);
        Business::factory()->create(['user_id' => $user->id, 'slug' => 'demo-cafe-jaipur-2']);

        $slug = Business::generateUniqueSlug('Demo Cafe', 'Jaipur');

        $this->assertSame('demo-cafe-jaipur-3', $slug);
    }

    public function test_publish_creates_immutable_snapshot_and_supports_unpublish_republish(): void
    {
        $user = User::factory()->create();
        $business = Business::factory()->create([
            'user_id' => $user->id,
            'name' => 'Kaveri Books',
            'city' => 'Bengaluru',
            'slug' => 'kaveri-books',
            'theme' => 'modern-light',
        ]);

        $hero = Section::factory()->create([
            'business_id' => $business->id,
            'type' => 'hero',
            'order' => 1,
            'visible' => true,
            'content' => [
                'headline' => 'Kaveri Books v1',
                'subheadline' => 'Independent bookshop in Bengaluru.',
                'cta_text' => 'Contact',
            ],
        ]);

        $publisher = app(Publisher::class);
        $v1 = $publisher->publish($business);

        $this->assertSame(1, $v1->version);
        $this->assertTrue($v1->is_live);

        // Public URL renders v1 snapshot
        $this->get('/s/kaveri-books')
            ->assertOk()
            ->assertSee('Kaveri Books v1');

        // Draft edit in editor must NOT alter the live public site before republishing
        $hero->update([
            'content' => [
                'headline' => 'Kaveri Books DRAFT v2',
                'subheadline' => 'Updated draft.',
                'cta_text' => 'Contact',
            ],
        ]);

        $this->get('/s/kaveri-books')
            ->assertOk()
            ->assertSee('Kaveri Books v1')
            ->assertDontSee('Kaveri Books DRAFT v2');

        // Unpublish returns 404
        $this->actingAs($user)->post(route('editor.unpublish', $business))->assertRedirect();
        $this->get('/s/kaveri-books')->assertNotFound();

        // Republish serves v2 with updated draft
        $this->actingAs($user)->post(route('editor.publish', $business), [
            'slug' => 'kaveri-books',
            'theme' => 'dark-bold',
        ])->assertRedirect();

        $this->get('/s/kaveri-books')
            ->assertOk()
            ->assertSee('Kaveri Books DRAFT v2');

        $this->assertDatabaseHas('published_versions', [
            'business_id' => $business->id,
            'version' => 2,
            'is_live' => true,
        ]);
    }

    public function test_users_cannot_access_other_users_businesses(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($other)->get(route('editor.show', $business))->assertForbidden();
        $this->actingAs($other)->get(route('wizard.confirm', $business))->assertForbidden();
        $this->actingAs($other)->post(route('editor.publish', $business))->assertForbidden();
    }
}
