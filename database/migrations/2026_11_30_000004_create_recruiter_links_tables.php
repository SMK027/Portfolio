<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Liens recruteur : page de synthèse personnalisée envoyée avec une candidature,
     * avec suivi des ouvertures, du temps passé et du téléchargement du CV.
     */
    public function up(): void
    {
        Schema::create('recruiter_links', function (Blueprint $table) {
            $table->id();
            $table->string('token', 40)->unique();
            $table->string('label', 150);
            $table->foreignId('internship_contact_id')->nullable()->constrained()->nullOnDelete();
            $table->text('message')->nullable();
            $table->json('project_ids')->nullable();
            $table->boolean('includes_cv')->default(true);
            $table->boolean('is_active')->default(true);
            $table->dateTime('expires_at')->nullable();
            $table->dateTime('first_opened_at')->nullable();
            $table->dateTime('last_opened_at')->nullable();
            $table->dateTime('cv_downloaded_at')->nullable();
            $table->timestamps();
        });

        Schema::create('recruiter_link_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recruiter_link_id')->constrained()->cascadeOnDelete();
            $table->dateTime('viewed_at');
            $table->unsignedInteger('duration')->default(0); // secondes
            $table->char('country', 2)->nullable();
            $table->string('device', 20)->nullable();
            $table->string('browser', 50)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recruiter_link_views');
        Schema::dropIfExists('recruiter_links');
    }
};
