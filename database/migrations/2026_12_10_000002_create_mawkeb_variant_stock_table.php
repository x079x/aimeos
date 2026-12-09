<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Stock per size/colour combination (App\Support\VariantStock). Additive. */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('mawkeb_variant_stock')) {
            Schema::create('mawkeb_variant_stock', function (Blueprint $table) {
                $table->id();
                $table->string('siteid', 255);
                $table->unsignedBigInteger('prodid');
                $table->string('size', 40)->default('');
                $table->string('color', 40)->default('');
                $table->integer('qty')->default(0);
                $table->timestamps();
                $table->unique(['siteid', 'prodid', 'size', 'color'], 'mawkeb_variant_stock_unique');
            });
        }
        if (Schema::hasTable('mawkeb_order_flags') && !Schema::hasColumn('mawkeb_order_flags', 'variant_stock_taken')) {
            Schema::table('mawkeb_order_flags', function (Blueprint $table) {
                $table->boolean('variant_stock_taken')->default(false);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mawkeb_variant_stock');
        if (Schema::hasColumn('mawkeb_order_flags', 'variant_stock_taken')) {
            Schema::table('mawkeb_order_flags', fn (Blueprint $table) => $table->dropColumn('variant_stock_taken'));
        }
    }
};
