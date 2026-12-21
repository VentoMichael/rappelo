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
        Schema::table('invoices', function (Blueprint $table) {
            $table->string('hosted_invoice_url')->nullable()->after('pdf_url');
            $table->string('buyer_name')->nullable()->after('company_id');
            $table->string('buyer_vat_number')->nullable()->after('buyer_name');
            $table->json('buyer_address')->nullable()->after('buyer_vat_number');
            $table->unsignedSmallInteger('reminders_sent')->default(0)->after('paid_at');
            $table->timestamp('last_reminder_at')->nullable()->after('reminders_sent');
            $table->string('peppol_document_id')->nullable()->after('peppol_status');
            $table->timestamp('peppol_sent_at')->nullable()->after('peppol_document_id');
            $table->text('peppol_error')->nullable()->after('peppol_sent_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn([
                'hosted_invoice_url', 'buyer_name', 'buyer_vat_number', 'buyer_address', 'reminders_sent',
                'last_reminder_at', 'peppol_document_id', 'peppol_sent_at', 'peppol_error',
            ]);
        });
    }
};
