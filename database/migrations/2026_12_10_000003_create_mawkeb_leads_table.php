<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Abandoned checkouts: what a shopper typed before leaving (App\Support\Leads). Additive. */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('mawkeb_leads')) {
            Schema::create('mawkeb_leads', function (Blueprint $table) {
                $table->id();
                $table->string('siteid', 255);
                $table->string('session_key', 64);
                $table->string('name', 80)->nullable();
                $table->string('phone', 20);
                $table->string('zone', 80)->nullable();
                $table->text('items')->nullable();
                $table->decimal('total', 12, 2)->default(0);
                $table->unsignedBigInteger('order_id')->nullable();
                $table->timestamp('contacted_at')->nullable();
                $table->timestamps();
                $table->unique(['siteid', 'session_key']);
                $table->index(['siteid', 'order_id', 'updated_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mawkeb_leads');
    }
};
