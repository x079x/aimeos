<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Shipment outbox for the MAWKEB carrier integration.
 * Additive only: creates new tables, never touches Aimeos or existing data.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('mawkeb_shipments')) {
            Schema::create('mawkeb_shipments', function (Blueprint $table) {
                $table->id();
                $table->string('siteid');
                $table->string('site_code', 255);
                $table->unsignedBigInteger('order_id');
                $table->string('reference', 191)->unique(); // idempotency key sent to the carrier
                $table->string('carrier', 32);
                $table->string('state', 32)->index();
                $table->decimal('cod_amount', 12, 2)->nullable();
                $table->json('payload');
                $table->unsignedInteger('attempts')->default(0);
                $table->timestamp('next_attempt_at')->nullable()->index();
                $table->timestamp('locked_until')->nullable();
                $table->string('carrier_tracking_id', 191)->nullable();
                $table->string('carrier_status', 64)->nullable();
                $table->text('last_error')->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->timestamp('synced_at')->nullable();
                $table->timestamps();
                $table->unique(['siteid', 'order_id']);
                $table->index(['siteid', 'state']);
            });
        }

        if (!Schema::hasTable('mawkeb_shipment_events')) {
            Schema::create('mawkeb_shipment_events', function (Blueprint $table) {
                $table->id();
                $table->foreignId('shipment_id')->constrained('mawkeb_shipments')->cascadeOnDelete();
                $table->string('siteid');
                $table->string('event', 64);
                $table->string('actor', 191)->nullable();
                $table->json('data')->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->index(['siteid', 'shipment_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mawkeb_shipment_events');
        Schema::dropIfExists('mawkeb_shipments');
    }
};
