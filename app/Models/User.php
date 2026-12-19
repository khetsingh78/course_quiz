<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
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
        ];
    }

    public function purchage()
    {
        // return $this->belongsTo(Order::class, 'user_id', 'id');
        return $this->hasOne(Order::class, 'user_id', 'id');
    }

    public function subscription()
    {
        // return $this->belongsTo(Order::class, 'user_id', 'id');
        return $this->hasOne(UserSubscription::class, 'user_id', 'id')->latest();
    }

    public function orders()
    {
        return $this->hasMany(Order::class, 'user_id', 'id')->latest();
    }

    public function subscriptions()
    {
        return $this->hasMany(UserSubscription::class, 'user_id', 'id')->latest();
    }

    public function quizAttempts()
    {
        return $this->hasMany(quiz_attempts::class, 'user_id', 'id')->latest('submitted_at');
    }
}
