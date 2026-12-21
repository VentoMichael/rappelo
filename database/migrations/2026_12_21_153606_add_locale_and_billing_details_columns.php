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
            $table->string('locale', 5)->default('fr')->after('email');
            $table->string('vat_number')->nullable()->after('locale');
            $table->string('billing_address')->nullable()->after('vat_number');
            $table->string('billing_postcode', 10)->nullable()->after('billing_address');
            $table->string('billing_city')->nullable()->after('billing_postcode');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('locale', 5)->nullable()->after('phone');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->string('locale', 5)->nullable()->after('postcode');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn(['locale', 'vat_number', 'billing_address', 'billing_postcode', 'billing_city']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('locale');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn('locale');
        });
    }
};
