<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->string('verified_phone', 20)->nullable()->after('phone');
            $table->timestamp('setup_completed_at')->nullable();
            $table->timestamp('terms_accepted_at')->nullable();
        });

        // Artisans who already use Rappelo keep sending SMS without any new step.
        DB::table('companies')->update(['verified_phone' => DB::raw('phone'), 'setup_completed_at' => now()]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn(['verified_phone', 'setup_completed_at', 'terms_accepted_at']);
        });
    }
};
