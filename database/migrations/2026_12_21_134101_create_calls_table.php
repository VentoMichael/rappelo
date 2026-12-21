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
        Schema::create('calls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('provider_call_sid')->unique();
            $table->string('public_token', 32)->unique();
            $table->string('from_number')->nullable();
            $table->string('from_type');
            $table->string('status');
            $table->timestamp('sms_sent_at')->nullable();
            $table->unsignedBigInteger('lead_id')->nullable()->index();
            $table->timestamps();

            $table->index(['company_id', 'from_number', 'sms_sent_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('calls');
    }
};
