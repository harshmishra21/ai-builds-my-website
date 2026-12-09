<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Section extends Model
{
    use HasFactory;

    public const TYPES = [
        'hero',
        'about',
        'services',
        'pricing',
        'gallery',
        'testimonials',
        'hours_location',
        'contact',
        'footer',
    ];

    public const TYPE_LABELS = [
        'hero' => 'Hero Banner',
        'about' => 'About Us',
        'services' => 'Services',
        'pricing' => 'Pricing & Menu',
        'gallery' => 'Photo Gallery',
        'testimonials' => 'Testimonials',
        'hours_location' => 'Hours & Location',
        'contact' => 'Contact',
        'footer' => 'Footer',
    ];

    public const STATUS_GENERATED = 'generated';
    public const STATUS_MISSING = 'missing';
    public const STATUS_NEEDS_REVIEW = 'needs_review';
    public const STATUS_OUTDATED = 'outdated';

    protected $fillable = [
        'business_id',
        'type',
        'status',
        'content',
        'order',
        'visible',
        'used_fact_ids',
        'needs_review',
        'review_flags',
        'is_outdated',
    ];

    protected function casts(): array
    {
        return [
            'content' => 'array',
            'visible' => 'boolean',
            'used_fact_ids' => 'array',
            'needs_review' => 'boolean',
            'review_flags' => 'array',
            'is_outdated' => 'boolean',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(SectionVersion::class)->orderByDesc('version');
    }

    public function label(): string
    {
        return self::TYPE_LABELS[$this->type] ?? ucfirst(str_replace('_', ' ', $this->type));
    }

    /**
     * Save current content snapshot to section_versions, keeping at most the latest 5 versions.
     */
    public function recordVersion(?string $instruction = null): void
    {
        $nextVersion = ((int) $this->versions()->max('version')) + 1;

        $this->versions()->create([
            'version' => $nextVersion,
            'content' => $this->content ?? [],
            'used_fact_ids' => $this->used_fact_ids ?? [],
            'instruction' => $instruction,
            'created_at' => now(),
        ]);

        $keepIds = $this->versions()
            ->orderByDesc('version')
            ->limit(5)
            ->pluck('id');

        $this->versions()
            ->whereNotIn('id', $keepIds)
            ->delete();
    }
}
