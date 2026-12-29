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
        Schema::create('rappelo_numbers', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique();
            $table->boolean('can_send_sms')->default(true);
            $table->timestamp('released_at')->nullable();
            $table->timestamps();
        });

        // Numbers typed by hand so far join the stock, already given to their artisan.
        DB::table('companies')->whereNotNull('twilio_number')->orderBy('id')->each(function (object $company): void {
            DB::table('rappelo_numbers')->insertOrIgnore([
                'number' => $company->twilio_number,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rappelo_numbers');
    }
};
