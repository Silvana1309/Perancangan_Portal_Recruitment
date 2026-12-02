<?php

namespace App\Models;

use App\Support\EmailVerificationCode;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const CREATED_AT = 'dibuat_pada';

    public const UPDATED_AT = 'diperbarui_pada';

    protected $table = 'pengguna';

    // Laravel's login, "remember me" and password checks read these column names.
    protected $authPasswordName = 'kata_sandi';

    protected $rememberTokenName = 'token_ingat';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'nama',
        'email',
        'kata_sandi',
        'peran',
        'no_telepon',
        'domisili',
        'url_portofolio',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'kata_sandi',
        'token_ingat',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_terverifikasi_pada' => 'datetime',
            'kata_sandi' => 'hashed',
        ];
    }

    public function jobApplications(): HasMany
    {
        return $this->hasMany(JobApplication::class, 'id_pengguna');
    }

    public function isHrd(): bool
    {
        return $this->peran === 'hrd';
    }

    public function hasVerifiedEmail(): bool
    {
        return $this->email_terverifikasi_pada !== null;
    }

    public function markEmailAsVerified(): bool
    {
        return $this->forceFill(['email_terverifikasi_pada' => $this->freshTimestamp()])->save();
    }

    /**
     * Applicants verify their email with a 6-digit code instead of a link.
     */
    public function sendEmailVerificationNotification(): void
    {
        app(EmailVerificationCode::class)->send($this);
    }
}
