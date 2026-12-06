<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name',
    'email',
    'phone',
    'password',
    'role',
    'team_role',
    'county_id',
    'constituency_id',
    'ward_id',
    'village_id',
    'polling_station_name',
    'assigned_ward_ids',
    'registered_by',
    'is_active',
    'can_view_issue_contacts',
    'can_register_team',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLES = [
        'leader' => 'Leader (Candidate)',
        'pa' => 'Personal Assistant (PA)',
        'regional_coordinator' => 'Regional Coordinator',
        'ward_coordinator' => 'Ward Coordinator',
        'village_mobilizer' => 'Village Mobilizer',
    ];

    /**
     * Maps an HQ "command role" (users.team_role) to a value the users.role column accepts.
     * users.team_role keeps the exact title; users.role only needs a valid enum value.
     */
    public static function systemRoleFor(?string $teamRole): ?string
    {
        return match ($teamRole) {
            'aspirant', 'chief_campaigner', 'admin' => 'chief_campaigner',
            'personal_assistant', 'pa' => 'pa',
            default => null,
        };
    }

    public function canManageUsers(): bool
    {
        return $this->isExecutive() || $this->role === 'ward_coordinator';
    }

    public function scopeForTerritory(Builder $query, self $actor): Builder
    {
        if ($actor->isExecutive()) {
            return $query;
        }

        if ($actor->role === 'ward_coordinator') {
            return $query->where('role', 'village_mobilizer')
                ->where('ward_id', $actor->ward_id);
        }

        $wardIds = $actor->accessibleWardIds() ?? [];
        if ($wardIds !== []) {
            return $query->whereIn('ward_id', $wardIds);
        }

        return $query->whereKey($actor->id);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'assigned_ward_ids' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return (bool) $this->is_active;
    }

    public function isExecutive(): bool
    {
        return in_array($this->role, ['chief_campaigner', 'pa', 'admin'], true);
    }

    public function accessibleWardIds(): ?array
    {
        if ($this->isExecutive()) {
            return null;
        }

        if ($this->role === 'regional_coordinator') {
            return array_map('intval', $this->assigned_ward_ids ?? []);
        }

        return $this->ward_id ? [(int) $this->ward_id] : [];
    }

    public function canAccessSpeechBrief(SpeechBrief $brief): bool
{
    if ($this->isExecutive()) {
        return true;
    }

    if ($this->role === 'village_mobilizer') {
        if ($this->village_id !== null) {
            return (int) $brief->village_id === (int) $this->village_id;
        }

        return $this->ward_id !== null && (int) $brief->ward_id === (int) $this->ward_id;
    }

    $wardIds = $this->accessibleWardIds() ?? [];

    return $brief->ward_id !== null && in_array((int) $brief->ward_id, $wardIds, true);
}

    public function ward(): BelongsTo
    {
        return $this->belongsTo(Ward::class);
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function registrar(): BelongsTo
    {
        return $this->belongsTo(self::class, 'registered_by');
    }
}