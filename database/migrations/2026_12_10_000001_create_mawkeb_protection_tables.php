<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Fake-order protection: per-store blocked phones and per-order confirmation. Additive. */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('mawkeb_blocked_phones')) {
            Schema::create('mawkeb_blocked_phones', function (Blueprint $table) {
                $table->id();
                $table->string('siteid', 255);
                $table->string('phone', 20);
                $table->string('reason', 200)->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
                $table->unique(['siteid', 'phone']);
            });
        }
        if (!Schema::hasTable('mawkeb_order_flags')) {
            Schema::create('mawkeb_order_flags', function (Blueprint $table) {
                $table->id();
                $table->string('siteid', 255);
                $table->unsignedBigInteger('order_id');
                $table->string('phone', 20)->nullable()->index();
                $table->timestamp('confirmed_at')->nullable();
                $table->unsignedBigInteger('confirmed_by')->nullable();
                $table->timestamps();
                $table->unique(['siteid', 'order_id']);
                $table->index(['siteid', 'phone']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mawkeb_order_flags');
        Schema::dropIfExists('mawkeb_blocked_phones');
    }
};
