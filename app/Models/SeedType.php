<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SeedType extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'cares_per_level',
        'harvest_reward',
    ];

    public function trees()
    {
        return $this->hasMany(Tree::class);
    }
}
