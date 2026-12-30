<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(\Illuminate\Foundation\Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// Airtime reconciliation: checks original provider references
// and safely resolves confirmed transaction outcomes.
Schedule::command('airtime:reconcile-status --limit=50')
    ->everyFiveMinutes()
    ->withoutOverlapping(10);

// Reconcile durable Paystack webhook events, including DVA assignments and deposits.
Schedule::command('paystack:reconcile-webhooks --limit=50 --retry-minutes=2 --stale-minutes=10')
    ->everyFiveMinutes()
    ->withoutOverlapping(10);

// Automatically verify pending Paystack wallet fundings.
Schedule::command('wallet:reconcile-fundings --limit=100 --minutes=2')
    ->everyFiveMinutes()
    ->withoutOverlapping(10);

// Reconcile pending Airtime-to-Cash transactions against their original providers.
Schedule::command('airtime-to-cash:reconcile-status --limit=50')
    ->everyFiveMinutes()
    ->withoutOverlapping(10);

// Monitor enabled Airtime-to-Cash providers using read-only health checks.
Schedule::command('airtime-to-cash:monitor')
    ->everyFiveMinutes()
    ->withoutOverlapping(10);

// Monitor enabled Airtime-to-Cash provider wallet balances using read-only checks.
Schedule::command('airtime-to-cash:monitor-balances')
    ->everyFiveMinutes()
    ->withoutOverlapping(10);

// Monitor enabled BHK API providers every 15 minutes.
// SMEAPI uses its existing read-only account endpoint;
// AccessVTU is configuration-only until its official endpoint is confirmed.
Schedule::command('providers:monitor')
    ->everyFifteenMinutes()
    ->withoutOverlapping(10);

// Submit queued AccessVTU data purchases through the protected outbox.
Schedule::command('accessvtu:submit-data-outbox --limit=20')
    ->everyMinute()
    ->withoutOverlapping(10);

// Reconcile pending AccessVTU data transactions against provider status.
Schedule::command('accessvtu:reconcile-data --limit=50')
    ->everyFiveMinutes()
    ->withoutOverlapping(10);


// Process persisted WhatsApp webhook events independently of provider fulfillment.
Schedule::command('whatsapp:process-webhook-events --limit=20 --max-attempts=10 --retry-minutes=2')
    ->everyMinute()
    ->withoutOverlapping(10);

// Send queued WhatsApp replies and redemption prompts through Meta Cloud API.
Schedule::command('whatsapp:send-outbound-messages --limit=20 --max-attempts=5')
    ->everyMinute()
    ->withoutOverlapping(10);

// Submit queued AccessVTU WhatsApp data voucher redemptions once.
Schedule::command('accessvtu:submit-data-voucher-redemptions --limit=20')
    ->everyMinute()
    ->withoutOverlapping(10);

// Reconcile submitted AccessVTU WhatsApp data voucher redemptions.
Schedule::command('accessvtu:reconcile-data-voucher-redemptions --limit=50')
    ->everyFiveMinutes()
    ->withoutOverlapping(10);


// Reconcile pending VTpass Data purchases without resubmitting them.
Schedule::command('vtpass:reconcile-data --limit=30')
    ->everyFiveMinutes()
    ->withoutOverlapping(10);

// Record read-only SMEAPI Data status checks without resolving transactions.
Schedule::command('smeapi:reconcile-data')
    ->everyFiveMinutes()
    ->withoutOverlapping(10);
