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
        Schema::table('companies', function (Blueprint $table) {
            $table->timestamp('cancelled_at')->nullable()->after('suspended_at');
            $table->timestamp('data_purged_at')->nullable()->after('cancelled_at');
            $table->text('missed_call_sms')->nullable()->after('voice_message');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn(['cancelled_at', 'data_purged_at', 'missed_call_sms']);
        });
    }
};
