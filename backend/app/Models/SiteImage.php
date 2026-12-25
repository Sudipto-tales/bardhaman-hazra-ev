<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A design image on the public site replaced by a library image (18h §4).
 * key = slot in config/site_images.php (the file under public/assets it replaces).
 */
class SiteImage extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    public function media() { return $this->belongsTo(Media::class); }
}
