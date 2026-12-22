<?php

use App\Support\TradeTemplates;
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
            $table->string('trade', 30)->nullable()->after('slug')->index();
        });

        // Existing artisans still have the service types of the trade they signed up with.
        foreach (TradeTemplates::TRADES as $trade => $template) {
            DB::table('companies')
                ->whereNull('trade')
                ->whereIn('id', DB::table('service_types')->whereIn('label', array_column($template['service_types'], 'label'))->select('company_id'))
                ->update(['trade' => $trade]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropIndex(['trade']);
            $table->dropColumn('trade');
        });
    }
};
