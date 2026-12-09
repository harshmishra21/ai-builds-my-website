<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Fact extends Model
{
    use HasFactory;

    public const CONFIDENCE_HIGH = 'high';
    public const CONFIDENCE_MEDIUM = 'medium';
    public const CONFIDENCE_LOW = 'low';

    public const STATUS_EXTRACTED = 'extracted';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_USER_PROVIDED = 'user_provided';
    public const STATUS_CONFLICTING = 'conflicting';

    public const ALLOWED_KEYS = [
        'name',
        'tagline',
        'description',
        'category',
        'phone',
        'email',
        'whatsapp',
        'address',
        'city',
        'hours',
        'services',
        'prices',
        'social_instagram',
        'social_facebook',
        'social_linkedin',
        'social_x',
        'social_youtube',
        'website',
        'map_link',
        'rating',
        'testimonials',
        'year_founded',
        'team',
        'certifications',
    ];

    public const MULTI_VALUE_KEYS = [
        'phone',
        'email',
        'services',
        'prices',
        'testimonials',
        'team',
        'certifications',
    ];

    protected $fillable = [
        'business_id',
        'key',
        'value',
        'source_id',
        'source_excerpt',
        'confidence',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'array',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(Source::class);
    }

    public function isUsableForGeneration(): bool
    {
        return in_array($this->status, [
            self::STATUS_CONFIRMED,
            self::STATUS_USER_PROVIDED,
        ], true);
    }

    public function formattedValue(): string
    {
        if (is_string($this->value)) {
            return $this->value;
        }
        if (is_numeric($this->value)) {
            return (string) $this->value;
        }
        if (is_array($this->value)) {
            if (array_is_list($this->value)) {
                return collect($this->value)->map(function ($item) {
                    if (is_array($item)) {
                        return implode(' — ', array_filter(array_map('strval', $item)));
                    }

                    return (string) $item;
                })->implode(' | ');
            }

            return collect($this->value)
                ->map(fn ($v, $k) => is_string($k) ? "{$k}: ".(is_scalar($v) ? $v : json_encode($v)) : (string) $v)
                ->implode(', ');
        }

        return '';
    }
}
