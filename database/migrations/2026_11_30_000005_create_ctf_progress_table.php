<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Progression des visiteurs dans les défis CTF de la machine SSH (indices dévoilés, drapeaux validés). */
    public function up(): void
    {
        Schema::create('ctf_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('achievement_visitor_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('challenge');
            $table->unsignedTinyInteger('hints')->default(0);
            $table->unsignedSmallInteger('points')->nullable();
            $table->dateTime('solved_at')->nullable();
            $table->timestamps();
            $table->unique(['achievement_visitor_id', 'challenge']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ctf_progress');
    }
};
