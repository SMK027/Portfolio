<?php

use App\Achievements\Triggers;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Succès des défis CTF de la machine SSH. */
    public function up(): void
    {
        $now = now();
        $position = (int) DB::table('achievements')->max('position');

        foreach (Triggers::ctfDefaults() as $row) {
            DB::table('achievements')->insert($row + ['position' => ++$position, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        DB::table('achievements')->where('trigger', 'sandbox_ctf')->delete();
    }
};
