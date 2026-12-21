<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('phone');
            $table->string('email');
            $table->string('twilio_number')->nullable()->unique();
            $table->text('voice_message')->nullable();
            $table->json('postcodes')->nullable();
            $table->boolean('accepts_urgent')->default(true);
            $table->boolean('notify_via_sms')->default(true);
            $table->boolean('notify_via_mail')->default(true);
            $table->string('status')->default('trialing')->index();
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('grace_ends_at')->nullable();
            $table->timestamp('suspended_at')->nullable();
            $table->unsignedInteger('sms_quota')->default(100);
            $table->unsignedInteger('sms_used_this_month')->default(0);
            $table->unsignedInteger('sms_daily_cap')->default(30);
            $table->json('allowed_embed_domains')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};
