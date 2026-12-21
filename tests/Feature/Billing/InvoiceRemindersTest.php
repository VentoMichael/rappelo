<?php

use App\Filament\Resources\Invoices\Pages\ListInvoices;
use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\User;
use App\Notifications\Billing\InvoiceReminder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    Notification::fake();
    $this->actingAs(User::factory()->create(['is_admin' => true]));
});

test('an admin sends a reminder for an unpaid invoice with its payment link', function () {
    $invoice = Invoice::factory()->create(['status' => 'open', 'paid_at' => null, 'hosted_invoice_url' => 'https://invoice.stripe.com/i/abc']);

    Livewire::test(ListInvoices::class)->callAction(TestAction::make('sendReminder')->table($invoice));

    Notification::assertSentTo($invoice->company, InvoiceReminder::class, function (InvoiceReminder $notification) use ($invoice): bool {
        return $notification->toMail($invoice->company)->actionUrl === 'https://invoice.stripe.com/i/abc';
    });
    expect($invoice->refresh()->reminders_sent)->toBe(1)
        ->and($invoice->last_reminder_at)->not->toBeNull()
        ->and(AuditLog::query()->where('action', 'invoice.reminder_sent')->exists())->toBeTrue();
});

test('a paid invoice offers no reminder', function () {
    $invoice = Invoice::factory()->create(['status' => 'paid']);

    Livewire::test(ListInvoices::class)->assertActionHidden(TestAction::make('sendReminder')->table($invoice));
});

test('reminders for a selection skip the paid invoices', function () {
    $open = Invoice::factory()->count(2)->create(['status' => 'open', 'paid_at' => null]);
    $paid = Invoice::factory()->create(['status' => 'paid']);

    Livewire::test(ListInvoices::class)
        ->selectTableRecords([...$open->modelKeys(), $paid->id])
        ->callAction(TestAction::make('sendReminders')->table()->bulk());

    Notification::assertSentTimes(InvoiceReminder::class, 2);
    Notification::assertNotSentTo($paid->company, InvoiceReminder::class);
    expect($paid->refresh()->reminders_sent)->toBe(0);
});
