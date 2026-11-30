<?php

use App\Achievements\Triggers;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Commandes personnalisées du mode terminal (administration → Mode terminal). */
    public function up(): void
    {
        Schema::create('terminal_commands', function (Blueprint $table) {
            $table->id();
            $table->string('name', 32)->unique();
            $table->string('aliases', 255)->nullable();      // séparés par des espaces
            $table->string('description', 150)->nullable();  // ligne affichée par « help »
            $table->string('type', 10)->default('text');     // text, link, alias
            $table->text('content')->nullable();             // texte affiché
            $table->string('target', 500)->nullable();       // URL ou commande cible
            $table->boolean('is_hidden')->default(false);    // absente de help et de l'autocomplétion
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        // Succès des commandes cachées.
        $now = now();
        $position = (int) DB::table('achievements')->max('position');
        foreach (Triggers::terminalDefaults() as $row) {
            DB::table('achievements')->insert($row + ['position' => ++$position, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        DB::table('achievements')->where('trigger', 'terminal_secret_commands')->delete();
        Schema::dropIfExists('terminal_commands');
    }
};
