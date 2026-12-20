<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, HasRoles, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'email_verified_at',
        'password',
        'referral_code_id',
        'referred_by_id',
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'utm_term',
        'utm_content',
        'first_seen_at',
        'profile_completed_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'profile_completed_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // =====================================================
    // RELATIONSHIPS
    // =====================================================

    /**
     * User's profile (extended information).
     */
    public function profile()
    {
        return $this->hasOne(UserProfile::class);
    }

    /**
     * User's preferences (notification and display settings).
     */
    public function preferences()
    {
        return $this->hasOne(UserPreference::class);
    }

    /**
     * Custom user_roles pivot (for primary role tracking).
     */
    public function userRoles()
    {
        return $this->hasMany(UserRole::class);
    }

    /**
     * Role change audit trail.
     */
    public function roleChangeLogs()
    {
        return $this->hasMany(RoleChangeLog::class);
    }

    /**
     * Property listings owned by this user.
     */
    public function listings()
    {
        return $this->hasMany(Listing::class);
    }

    /**
     * Favorites by this user.
     */
    public function favorites()
    {
        return $this->hasMany(Favorite::class);
    }

    /**
     * Saved searches by this user.
     */
    public function savedSearches()
    {
        return $this->hasMany(SavedSearch::class);
    }

    /**
     * User's verifications.
     */
    public function verifications()
    {
        return $this->hasMany(Verification::class);
    }

    /**
     * Credit wallet for this user.
     */
    public function creditWallet()
    {
        return $this->hasOne(CreditWallet::class);
    }

    /**
     * Credit transactions for this user.
     */
    public function creditTransactions()
    {
        return $this->hasMany(CreditTransaction::class);
    }

    /**
     * Active subscription for this user.
     */
    public function activeSubscription()
    {
        return $this->hasOne(Subscription::class)->where('status', 'active')->latest();
    }

    /**
     * Leads sent by this user.
     */
    public function leads()
    {
        return $this->hasMany(Lead::class);
    }

    /**
     * Leads received (as listing owner).
     */
    public function receivedLeads()
    {
        return $this->hasMany(Lead::class, 'owner_id');
    }

    /**
     * KoiFind requests by this user.
     */
    public function koifindRequests()
    {
        return $this->hasMany(KoifindRequest::class);
    }

    public function koifindApplications()
    {
        return $this->hasMany(KoifindApplication::class);
    }

    /**
     * Rental agreements as tenant.
     */
    public function tenantAgreements()
    {
        return $this->hasMany(RentalAgreement::class, 'tenant_id');
    }

    /**
     * Rental agreements as landlord.
     */
    public function landlordAgreements()
    {
        return $this->hasMany(RentalAgreement::class, 'landlord_id');
    }

    /**
     * Organizations owned by this user.
     */
    public function organizations()
    {
        return $this->hasMany(Organization::class);
    }

    /**
     * Service provider profile.
     */
    public function serviceProvider()
    {
        return $this->hasOne(ServiceProvider::class);
    }

    /**
     * Audit logs for this user.
     */
    public function auditLogs()
    {
        return $this->hasMany(AuditLog::class);
    }

    /**
     * Activity logs for this user.
     */
    public function activityLogs()
    {
        return $this->hasMany(ActivityLog::class);
    }

    // =====================================================
    // HELPER METHODS
    // =====================================================

    /**
     * Get the user's primary role.
     */
    public function getPrimaryRole()
    {
        $userRole = $this->userRoles()->where('is_primary', true)->first()
            ?? $this->userRoles()->first();

        return $userRole?->role ?? $this->roles()->first();
    }

    /**
     * Check if user can switch roles.
     */
    public function canSwitchRole()
    {
        $primaryRole = $this->getPrimaryRole();

        return $primaryRole && $primaryRole->is_switchable;
    }

    /**
     * Get user's avatar URL.
     */
    public function getAvatarUrl()
    {
        $profile = $this->profile;
        if ($profile && $profile->avatar) {
            return asset('storage/'.$profile->avatar);
        }

        return asset('images/default-avatar.png');
    }

    /**
     * Check if user is verified.
     */
    public function isVerified()
    {
        return $this->email_verified_at !== null;
    }

    /**
     * Check if user is phone verified.
     */
    public function isPhoneVerified()
    {
        $profile = $this->profile;

        return $profile && $profile->phone_verified_at !== null;
    }

    /**
     * Get the user's highest verified tier slug.
     * Only returns a tier when an approved self_declaration also exists (KYC gate).
     * Rank order: physical(5) > property(4) > owner(3) > tenant(2) > phone(1).
     * Returns null if no approved self_declaration row exists.
     */
    public function highestVerifiedTier(): ?string
    {
        $hasApprovedDeclaration = $this->selfDeclarations()
            ->where('status', 'approved')
            ->exists();

        if (! $hasApprovedDeclaration) {
            return null;
        }

        $ranks = [
            'physical' => 5,
            'property' => 4,
            'owner' => 3,
            'tenant' => 2,
            'phone' => 1,
        ];

        $tiers = $this->verifications()
            ->where('verification_types.kind', 'tier')
            ->where('verifications.status', 'approved')
            ->join('verification_types', 'verifications.verification_type_id', 'verification_types.id')
            ->pluck('verification_types.slug')
            ->all();

        $bestTier = null;
        $bestRank = 0;

        foreach ($tiers as $tier) {
            $rank = $ranks[$tier] ?? 0;
            if ($rank > $bestRank) {
                $bestRank = $rank;
                $bestTier = $tier;
            }
        }

        return $bestTier;
    }

    public function markProfileCompleteIfNeeded(): bool
    {
        if ($this->profile_completed_at) {
            return false;
        }

        $profile = $this->profile()->first();

        if (! $this->name || ! $profile || ! $profile->phone
            || ! $profile->division_id || ! $profile->district_id || ! $profile->area_id) {
            return false;
        }

        $this->forceFill(['profile_completed_at' => now()])->save();

        return true;
    }

    /**
     * Get the user's self declarations.
     */
    public function selfDeclarations()
    {
        return $this->hasOne(SelfDeclaration::class);
    }

    /**
     * Get user's full address.
     */
    public function getFullAddress()
    {
        $profile = $this->profile;
        if (! $profile) {
            return '';
        }

        return collect([
            $profile->address,
            $profile->area->name ?? null,
            $profile->district->name ?? null,
            $profile->division->name ?? null,
        ])->filter()->implode(', ');
    }

    /**
     * Check if user is active.
     */
    public function isActive()
    {
        return true; // All users are active by default
    }
}
