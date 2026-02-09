<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\HasApiTokens;
use App\Notifications\VerifyEmailWithCode;
use App\Services\EmailVerificationCodeService;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, \App\Traits\Auditable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role_id',
        'state_id',
        'partner_id',
        'phone',
        'state_of_residence',
        'address',
        'is_rccg_member',
        'account_type',
        'rccg_region_id',
        'rccg_province_id',
        'denomination',
        'organization_name',
        'organization_website',
        'organization_social',
        'region',
        'parish_name',
        'profile_photo_path',
        'google_id',
        'facebook_id',
        'avatar',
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
            'password' => 'hashed',
            'is_rccg_member' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $user): void {
            if ($user->state_id !== null) {
                return;
            }

            $resolvedStateId = self::resolveStateIdFromResidence($user->state_of_residence);
            if ($resolvedStateId !== null) {
                $user->state_id = $resolvedStateId;
            }
        });
    }

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function outreachSessions()
    {
        return $this->hasMany(OutreachSession::class);
    }

    public function sendEmailVerificationNotification(): void
    {
        if ($this->hasVerifiedEmail()) {
            return;
        }

        $service = app(EmailVerificationCodeService::class);
        $payload = $service->createForUser($this);

        $this->notify(new VerifyEmailWithCode(
            code: $payload['code'],
            expiresInMinutes: $service->expiresInMinutes,
        ));
    }

    public function hasActualRole($roleName): bool
    {
        return (bool) ($this->role && $this->role->name === $roleName);
    }

    public function hasRole($roleName)
    {
        if (!$this->role) {
            return false;
        }

        $actualRoleName = $this->role->name;

        if (
            $actualRoleName === Role::SUPER_ADMIN
            && Auth::check()
            && Auth::id() === $this->id
            && app()->bound('session')
        ) {
            $viewAsRole = session('view_as_role');
            if (is_string($viewAsRole) && $viewAsRole !== '') {
                return $viewAsRole === $roleName;
            }
        }

        return $actualRoleName === $roleName;
    }

    public function partner()
    {
        return $this->belongsTo(Partner::class);
    }
    
    public function accessibleInitiatives()
    {
        return $this->belongsToMany(Initiative::class, 'initiative_user');
    }

    public function state()
    {
        return $this->belongsTo(State::class);
    }

    public function rccgRegion()
    {
        return $this->belongsTo(RccgRegion::class);
    }

    public function rccgProvince()
    {
        return $this->belongsTo(RccgProvince::class);
    }

    public static function resolveStateIdFromResidence(?string $stateOfResidence): ?int
    {
        $stateValue = trim((string) $stateOfResidence);
        if ($stateValue === '') {
            return null;
        }

        $normalized = mb_strtolower($stateValue);
        $aliases = [
            'fct - abuja' => 'FCT',
            'fct-abuja' => 'FCT',
            'abuja' => 'FCT',
            'federal capital territory' => 'FCT',
        ];

        $candidate = $aliases[$normalized] ?? $stateValue;

        return State::query()
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($candidate)])
            ->value('id');
    }

    public function resolveStateId(bool $persist = false): ?int
    {
        if ($this->state_id) {
            return (int) $this->state_id;
        }

        $resolvedStateId = self::resolveStateIdFromResidence($this->state_of_residence);

        if ($persist && $resolvedStateId !== null) {
            $this->forceFill(['state_id' => $resolvedStateId])->saveQuietly();
        }

        return $resolvedStateId;
    }
}
