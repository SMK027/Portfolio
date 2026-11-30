<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Résultats des audits Lighthouse et axe envoyés par l'intégration continue (une ligne par URL). */
    public function up(): void
    {
        Schema::create('quality_audits', function (Blueprint $table) {
            $table->id();
            $table->string('run_id', 64)->index();
            $table->string('commit', 40)->nullable();
            $table->string('url', 500);
            $table->unsignedTinyInteger('performance')->nullable();
            $table->unsignedTinyInteger('accessibility')->nullable();
            $table->unsignedTinyInteger('best_practices')->nullable();
            $table->unsignedTinyInteger('seo')->nullable();
            $table->unsignedSmallInteger('axe_violations')->nullable();
            $table->json('axe_details')->nullable();
            $table->string('report_url', 500)->nullable();
            $table->timestamp('created_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quality_audits');
    }
};
