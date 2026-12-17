<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Nama tabel eksisting di database db_pos_csk.
     *
     * @var string
     */
    protected $table = 'users';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'store_id',
        'name',
        'branch_name',
        'phone',
        'address',
        'email',
        'password',
        'is_active',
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
            'is_active' => 'boolean',
        ];
    }

    /**
     * Memastikan user adalah Owner pusat (branch_name bernilai NULL dan akun aktif).
     */
    public function isOwner(): bool
    {
        return is_null($this->branch_name) && (bool) $this->is_active;
    }

    /**
     * Memastikan user adalah Kasir Cabang / Gerobak (branch_name terisi dan akun aktif).
     */
    public function isBranchCashier(): bool
    {
        return ! is_null($this->branch_name) && (bool) $this->is_active;
    }
}