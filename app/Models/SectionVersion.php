<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SectionVersion extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'section_id',
        'version',
        'content',
        'used_fact_ids',
        'instruction',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'content' => 'array',
            'used_fact_ids' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }
}
