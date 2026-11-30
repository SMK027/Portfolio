<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Historique des contrôles de la page de statut publique (toutes les 5 minutes, 90 jours). */
    public function up(): void
    {
        Schema::create('status_checks', function (Blueprint $table) {
            $table->id();
            $table->string('component', 32);
            $table->string('status', 16); // operational, degraded, outage, maintenance
            $table->dateTime('checked_at');
            $table->index(['component', 'checked_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('status_checks');
    }
};
