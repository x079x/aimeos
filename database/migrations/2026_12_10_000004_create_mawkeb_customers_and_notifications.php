<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Customer notes/tags per store, Telegram links and the order notification outbox. Additive. */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('mawkeb_customers')) {
            Schema::create('mawkeb_customers', function (Blueprint $table) {
                $table->id();
                $table->string('siteid', 255);
                $table->string('phone', 20);
                $table->string('tag', 20)->nullable();
                $table->text('note')->nullable();
                $table->timestamps();
                $table->unique(['siteid', 'phone']);
            });
        }
        if (!Schema::hasTable('mawkeb_telegram_links')) {
            Schema::create('mawkeb_telegram_links', function (Blueprint $table) {
                $table->id();
                $table->string('siteid', 255);
                $table->unsignedBigInteger('user_id');
                $table->string('token', 64)->unique();
                $table->string('chat_id', 40)->nullable();
                $table->string('chat_name', 120)->nullable();
                $table->timestamp('linked_at')->nullable();
                $table->timestamps();
                $table->index(['siteid', 'chat_id']);
            });
        }
        if (!Schema::hasTable('mawkeb_notifications')) {
            Schema::create('mawkeb_notifications', function (Blueprint $table) {
                $table->id();
                $table->string('siteid', 255);
                $table->unsignedBigInteger('order_id');
                $table->string('channel', 20)->default('telegram');
                $table->unsignedSmallInteger('attempts')->default(0);
                $table->text('last_error')->nullable();
                $table->timestamp('sent_at')->nullable();
                $table->timestamps();
                $table->unique(['siteid', 'order_id', 'channel']);
                $table->index(['sent_at', 'attempts']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mawkeb_notifications');
        Schema::dropIfExists('mawkeb_telegram_links');
        Schema::dropIfExists('mawkeb_customers');
    }
};
