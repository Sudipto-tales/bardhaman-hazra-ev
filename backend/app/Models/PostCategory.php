<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PostCategory extends Model
{
    protected $fillable = ['name', 'sort_order'];

    /** Posts in this category (joined by name, the shape the public page uses). */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class, 'category', 'name');
    }
}
