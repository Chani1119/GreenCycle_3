<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Tree extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'seed_type_id',
        'name',
    ];

    protected $casts = [
        'level' => 'integer',
        'health' => 'integer',
        'progress' => 'integer',
        'next_care_at' => 'datetime',
        'last_decay_at' => 'datetime',
        'last_cared_at' => 'datetime',
        'harvested_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function seedType()
    {
        return $this->belongsTo(SeedType::class);
    }

    public function activeEffects()
    {
        return $this->hasMany(ActiveEffect::class);
    }
}
