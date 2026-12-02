<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ActiveEffect extends Model
{
    use HasFactory;

    protected $fillable = [
        'tree_id',
        'item_id',
        'starts_at',
        'expires_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'status' => 'boolean',
        ];
    }

    public function tree()
    {
        return $this->belongsTo(Tree::class);
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }
}
