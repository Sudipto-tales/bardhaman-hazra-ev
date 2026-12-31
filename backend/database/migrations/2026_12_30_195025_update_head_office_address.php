<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Head office moved: new address + Google Maps link on the seeded `hq` showroom (production is never reseeded). */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('showrooms')->where('code', 'hq')->update([
            'address' => 'Gopalnagar Ave, Ichlabad, Bardhaman, Gopalnagar P, West Bengal 713103',
            'maps_url' => 'https://maps.app.goo.gl/aJhPtyoZv4mcpLZKA',
        ]);
    }

    public function down(): void
    {
        DB::table('showrooms')->where('code', 'hq')->update([
            'address' => 'Ghordourchati More, Below LIC Division Office, Bardhaman, West Bengal 713103',
            'maps_url' => 'https://maps.app.goo.gl/c5sXVm5k3UXsruF26',
        ]);
    }
};
