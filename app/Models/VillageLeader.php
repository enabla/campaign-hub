<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class VillageLeader extends Model
{
    protected $fillable = [
        'ward_id',
        'full_name',
        'phone',
        'role_title',
        'suggested_by',
        'is_hq_confirmed',
        'confirmed_by',
        'confirmed_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_hq_confirmed' => 'boolean',
            'confirmed_at' => 'datetime',
        ];
    }

    public function ward(): BelongsTo
    {
        return $this->belongsTo(Ward::class);
    }

    public function villages(): BelongsToMany
    {
        return $this->belongsToMany(Village::class, 'village_village_leader')
            ->withPivot('is_primary')
            ->withTimestamps();
    }

    public function suggestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'suggested_by');
    }

    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function confirmByHq(User $hqUser): void
    {
        $this->update([
            'is_hq_confirmed' => true,
            'confirmed_by' => $hqUser->getKey(),
            'confirmed_at' => now(),
        ]);
    }
}