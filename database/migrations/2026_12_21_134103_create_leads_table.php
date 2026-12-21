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
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('call_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('service_type_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_urgent')->default(false);
            $table->text('description');
            $table->json('triage_answers')->nullable();
            $table->string('source')->default('direct');
            $table->string('status')->default('new');
            $table->string('public_token', 64)->unique();
            $table->text('internal_note')->nullable();
            $table->text('decline_message')->nullable();
            $table->timestamp('consent_at');
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('callback_promised_at')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'status', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
