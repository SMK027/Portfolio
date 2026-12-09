<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Superviseurs désormais gérés sur la plateforme de supervision centralisée. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('supervisors');
    }

    public function down(): void
    {
        Schema::create('supervisors', function (Blueprint $table) {
            $table->id();
            $table->string('username', 50)->unique();
            $table->string('pin_hash');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->json('permissions');
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });
    }
};
