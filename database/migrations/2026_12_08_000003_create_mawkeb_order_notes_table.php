<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Merchant notes and order history (status changes, cancellations). Additive only. */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('mawkeb_order_notes')) {
            Schema::create('mawkeb_order_notes', function (Blueprint $table) {
                $table->id();
                $table->string('siteid');
                $table->unsignedBigInteger('order_id');
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('kind', 20)->default('note'); // note | status | cancel
                $table->text('body');
                $table->timestamp('created_at')->useCurrent();
                $table->index(['siteid', 'order_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mawkeb_order_notes');
    }
};
