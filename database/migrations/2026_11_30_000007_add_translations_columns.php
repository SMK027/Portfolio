<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Version anglaise des contenus (App\Models\Concerns\HasTranslations). */
    private const TABLES = ['profiles', 'pages', 'projects', 'articles', 'experiences', 'educations', 'diplomas', 'certifications', 'skills', 'skill_categories', 'hobbies', 'themes'];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->json('translations')->nullable());
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn('translations'));
        }
    }
};
