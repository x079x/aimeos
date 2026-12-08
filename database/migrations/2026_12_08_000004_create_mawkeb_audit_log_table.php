<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Audit trail for platform-administrator actions. Additive only. */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('mawkeb_audit_log')) {
            Schema::create('mawkeb_audit_log', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('actor_email', 191)->nullable();
                $table->string('action', 64);
                $table->string('target_type', 32);
                $table->string('target_id', 64);
                $table->json('data')->nullable();
                $table->string('ip', 45)->nullable();
                $table->timestamp('created_at')->useCurrent()->index();
                $table->index(['target_type', 'target_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mawkeb_audit_log');
    }
};
