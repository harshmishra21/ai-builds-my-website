<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FactConflict extends Model
{
    use HasFactory;

    public const MODE_SELECTED = 'selected';
    public const MODE_USE_BOTH = 'use_both';
    public const MODE_CUSTOM = 'custom';

    protected $fillable = [
        'business_id',
        'key',
        'resolved_fact_id',
        'resolution_mode',
        'custom_value',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'custom_value' => 'array',
            'resolved_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function resolvedFact(): BelongsTo
    {
        return $this->belongsTo(Fact::class, 'resolved_fact_id');
    }
}
