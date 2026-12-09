<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Store pages and menu links, back-in-stock requests and review photos. Additive. */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('mawkeb_pages')) {
            Schema::create('mawkeb_pages', function (Blueprint $table) {
                $table->id();
                $table->string('siteid', 255);
                $table->string('slug', 80);
                $table->string('title', 120);
                $table->text('body')->nullable();
                $table->string('url', 300)->nullable(); // set for plain menu links (no page body)
                $table->string('place', 10)->default('footer'); // header, footer, both, none
                $table->unsignedSmallInteger('position')->default(0);
                $table->boolean('status')->default(true);
                $table->timestamps();
                $table->unique(['siteid', 'slug']);
            });
        }
        if (!Schema::hasTable('mawkeb_stock_alerts')) {
            Schema::create('mawkeb_stock_alerts', function (Blueprint $table) {
                $table->id();
                $table->string('siteid', 255);
                $table->unsignedBigInteger('prodid');
                $table->string('size', 60)->default('');
                $table->string('color', 60)->default('');
                $table->string('phone', 20);
                $table->string('name', 80)->nullable();
                $table->timestamp('notified_at')->nullable();
                $table->timestamps();
                $table->unique(['siteid', 'prodid', 'size', 'color', 'phone']);
                $table->index(['siteid', 'notified_at']);
            });
        }
        if (!Schema::hasTable('mawkeb_review_media')) {
            Schema::create('mawkeb_review_media', function (Blueprint $table) {
                $table->id();
                $table->string('siteid', 255);
                $table->unsignedBigInteger('review_id');
                $table->string('path', 255);
                $table->timestamps();
                $table->index(['siteid', 'review_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mawkeb_review_media');
        Schema::dropIfExists('mawkeb_stock_alerts');
        Schema::dropIfExists('mawkeb_pages');
    }
};
