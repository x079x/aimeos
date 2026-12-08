<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Merchant teams: a role per user (NULL = store owner, so existing merchants keep full access)
 * and single-use invitation links. Additive only.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'mawkeb_role')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('mawkeb_role', 20)->nullable();
                $table->timestamp('mawkeb_disabled_at')->nullable();
            });
        }
        if (!Schema::hasTable('mawkeb_invitations')) {
            Schema::create('mawkeb_invitations', function (Blueprint $table) {
                $table->id();
                $table->string('siteid', 255)->index();
                $table->string('email', 191);
                $table->string('name', 80)->nullable();
                $table->string('role', 20);
                $table->string('token_hash', 64)->unique();
                $table->unsignedBigInteger('invited_by')->nullable();
                $table->timestamp('expires_at');
                $table->timestamp('accepted_at')->nullable();
                $table->timestamp('revoked_at')->nullable();
                $table->timestamps();
                $table->index(['siteid', 'email']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mawkeb_invitations');
        if (Schema::hasColumn('users', 'mawkeb_role')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn(['mawkeb_role', 'mawkeb_disabled_at']);
            });
        }
    }
};
