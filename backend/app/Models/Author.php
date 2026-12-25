<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Author extends Model
{
    protected $fillable = ['slug', 'name', 'role', 'color'];

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }
}
