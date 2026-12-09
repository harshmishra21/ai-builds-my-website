<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Business extends Model
{
    use HasFactory, SoftDeletes;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_IDENTIFYING = 'identifying';
    public const STATUS_GATHERING = 'gathering';
    public const STATUS_NEEDS_CONFIRMATION = 'needs_confirmation';
    public const STATUS_GENERATING = 'generating';
    public const STATUS_READY = 'ready';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_FAILED = 'failed';

    public const THEMES = [
        'modern-light' => 'Modern Light',
        'dark-bold' => 'Dark Bold',
        'warm-classic' => 'Warm Classic',
        'minimal' => 'Minimal',
    ];

    public const LANGUAGES = [
        'en' => 'English',
        'hi' => 'Hindi (हिन्दी)',
    ];

    protected $fillable = [
        'user_id',
        'name',
        'city',
        'slug',
        'status',
        'language',
        'theme',
        'selected_candidate',
        'show_footer_badge',
        'progress_state',
    ];

    protected function casts(): array
    {
        return [
            'selected_candidate' => 'array',
            'show_footer_badge' => 'boolean',
            'progress_state' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sources(): HasMany
    {
        return $this->hasMany(Source::class);
    }

    public function candidates(): HasMany
    {
        return $this->hasMany(Candidate::class);
    }

    public function facts(): HasMany
    {
        return $this->hasMany(Fact::class);
    }

    public function factConflicts(): HasMany
    {
        return $this->hasMany(FactConflict::class);
    }

    public function media(): HasMany
    {
        return $this->hasMany(BusinessMedia::class)->orderBy('sort_order');
    }

    public function sections(): HasMany
    {
        return $this->hasMany(Section::class)->orderBy('order');
    }

    public function publishedVersions(): HasMany
    {
        return $this->hasMany(PublishedVersion::class)->orderByDesc('version');
    }

    public function livePublishedVersion(): HasOne
    {
        return $this->hasOne(PublishedVersion::class)->where('is_live', true);
    }

    public function aiLogs(): HasMany
    {
        return $this->hasMany(AiLog::class);
    }

    /**
     * Generate a collision-free URL slug from the business name and optional city.
     */
    public static function generateUniqueSlug(string $name, ?string $city = null, ?int $ignoreId = null): string
    {
        $base = Str::slug(trim($name.($city ? ' '.$city : '')));
        if ($base === '') {
            $base = 'business';
        }
        $base = Str::limit($base, 140, '');

        $slug = $base;
        $counter = 2;

        while (static::withTrashed()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = Str::limit($base, 130, '').'-'.$counter;
            $counter++;
        }

        return $slug;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_DRAFT => 'Draft',
            self::STATUS_IDENTIFYING => 'Identifying',
            self::STATUS_GATHERING => 'Gathering Data',
            self::STATUS_NEEDS_CONFIRMATION => 'Needs Confirmation',
            self::STATUS_GENERATING => 'Generating',
            self::STATUS_READY => 'Ready',
            self::STATUS_PUBLISHED => 'Published',
            self::STATUS_FAILED => 'Needs Attention',
            default => ucfirst(str_replace('_', ' ', $this->status)),
        };
    }

    public function hasUnresolvedConflicts(): bool
    {
        return $this->facts()
            ->where('status', Fact::STATUS_CONFLICTING)
            ->exists();
    }
}
