<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Séries d'articles : nom libre partagé et ordre de lecture dans la série. */
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->string('series', 120)->nullable()->index()->after('excerpt');
            $table->unsignedSmallInteger('series_position')->nullable()->after('series');
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->dropIndex(['series']);
            $table->dropColumn(['series', 'series_position']);
        });
    }
};
