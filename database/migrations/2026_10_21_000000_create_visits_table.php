<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visits', function (Blueprint $table) {
            $table->id();
            $table->timestamp('visited_at')->index();
            // SHA-256 of a daily-rotated salt + IP + user agent; unlinkable once the salt rotates.
            $table->char('visitor_hash', 64);
            $table->string('path', 255)->nullable();
            $table->string('referrer_host', 255)->nullable();
            $table->string('browser', 64)->nullable();
            $table->string('os', 64)->nullable();
            $table->string('device', 32)->nullable();
            $table->unsignedSmallInteger('screen_width')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visits');
    }
};
