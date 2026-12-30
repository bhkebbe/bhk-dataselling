<?php

namespace App\Console\Commands;

use App\Models\AirtimeTransaction;
use App\Models\WalletFunding;
use App\Models\WalletTransfer;
use App\Models\WalletTransaction;
use Illuminate\Console\Command;

class PreviewHistoricalCorrections extends Command
{
    protected $signature = 'treasury:historical-corrections-preview';

    protected $description = 'Preview historical financial corrections without changing records';

    private array $rows = [];

    public function handle(): int
    {
        $this->info('HISTORICAL CORRECTION PREVIEW');
        $this->line('Read-only: no financial records will be changed.');
        $this->newLine();

        $this->previewFundings();
        $this->previewTransfers();
        $this->previewAirtime();

        $this->newLine();
        $this->table(
            ['Source', 'ID', 'Amount (NGN)', 'Result', 'Reason'],
            $this->rows
        );

        $eligible = collect($this->rows)
            ->where(3, 'ELIGIBLE')
            ->count();

        $held = count($this->rows) - $eligible;

        $this->newLine();
        $this->info('Source records: ' . count($this->rows));
        $this->info('Eligible source records: ' . $eligible);
        $this->warn('Held for manual review: ' . $held);

        $this->line(
            'Potential accounting events: ' .
            (($eligible - 7) * 2 + min($eligible, 7))
        );

        $this->comment(
            'This is a source-level preview only. It does not approve or execute corrections.'
        );

        return self::SUCCESS;
    }

    private function previewFundings(): void
    {
        foreach ([15, 19, 20, 22, 25] as $id) {
            $funding = WalletFunding::query()->find($id);

            if (!$funding) {
                $this->add('Paystack funding', $id, '—', 'HELD', 'Source record not found.');
                continue;
            }

            $metadata = $funding->metadata;

            if (is_string($metadata)) {
                $metadata = json_decode($metadata, true);
            } elseif (is_object($metadata)) {
                $metadata = (array) $metadata;
            }

            $verifiedId = is_array($metadata)
                ? data_get($metadata, 'verification.id')
                : null;

            $transaction = is_scalar($verifiedId)
                ? WalletTransaction::query()
                    ->where('user_id', $funding->user_id)
                    ->where('wallet_id', $funding->wallet_id)
                    ->where('category', 'wallet_funding')
                    ->where('type', 'credit')
                    ->where('status', 'successful')
                    ->where('external_reference', (string) $verifiedId)
                    ->first()
                : null;

            $valid = $funding->status === 'successful'
                && strtolower((string) $funding->provider) === 'paystack'
                && strtoupper((string) $funding->currency) === 'NGN'
                && $transaction
                && bccomp((string) $transaction->amount, (string) $funding->amount, 2) === 0;

            $this->add(
                'Paystack funding',
                $id,
                $funding->amount,
                $valid ? 'ELIGIBLE' : 'HELD',
                $valid ? 'Verified Paystack ID and matching wallet credit.' :
                    'Funding status, metadata, wallet credit or amount needs review.'
            );
        }
    }

    private function previewTransfers(): void
    {
        foreach ([1, 2] as $id) {
            $transfer = WalletTransfer::query()->find($id);

            if (!$transfer) {
                $this->add('Wallet transfer', $id, '—', 'HELD', 'Source record not found.');
                continue;
            }

            $debit = WalletTransaction::query()
                ->where('external_reference', $transfer->reference . '-DEBIT')
                ->first();

            $credit = WalletTransaction::query()
                ->where('external_reference', $transfer->reference . '-CREDIT')
                ->first();

            $valid = $transfer->status === 'completed'
                && $debit && $credit
                && $debit->type === 'debit'
                && $credit->type === 'credit'
                && $debit->category === 'wallet_transfer'
                && $credit->category === 'wallet_transfer'
                && $debit->status === 'successful'
                && $credit->status === 'successful'
                && (int) $debit->user_id === (int) $transfer->sender_user_id
                && (int) $credit->user_id === (int) $transfer->recipient_user_id
                && (int) $debit->wallet_id === (int) $transfer->sender_wallet_id
                && (int) $credit->wallet_id === (int) $transfer->recipient_wallet_id
                && bccomp((string) $debit->amount, (string) $transfer->amount, 2) === 0
                && bccomp((string) $credit->amount, (string) $transfer->amount, 2) === 0;

            $this->add(
                'Wallet transfer',
                $id,
                $transfer->amount,
                $valid ? 'ELIGIBLE' : 'HELD',
                $valid ? 'Matching sender debit and recipient credit.' :
                    'Transfer ownership, status, references or amounts need review.'
            );
        }
    }

    private function previewAirtime(): void
    {
        foreach ([2, 3, 4, 5, 6, 7, 8, 9, 11, 12] as $id) {
            $airtime = AirtimeTransaction::query()->find($id);

            if (!$airtime) {
                $this->add('Airtime', $id, '—', 'HELD', 'Source record not found.');
                continue;
            }

            $amount = $airtime->charged_amount ?? $airtime->amount;
            $evidence = $this->classifyFailure($airtime);

            $debit = WalletTransaction::query()
                ->where('user_id', $airtime->user_id)
                ->where('type', 'debit')
                ->where('category', 'airtime')
                ->where('status', 'successful')
                ->where('external_reference', (string) $airtime->reference)
                ->first();

            $refund = WalletTransaction::query()
                ->where('user_id', $airtime->user_id)
                ->where('type', 'credit')
                ->where('category', 'airtime_refund')
                ->where('status', 'successful')
                ->where('external_reference', (string) $airtime->refund_reference)
                ->first();

            $valid = in_array($airtime->status, ['failed', 'reversed'], true)
                && $evidence !== null
                && $debit && $refund
                && (int) $debit->wallet_id === (int) $refund->wallet_id
                && (int) $debit->user_id === (int) $airtime->user_id
                && (int) $refund->user_id === (int) $airtime->user_id
                && bccomp((string) $debit->amount, (string) $amount, 2) === 0
                && bccomp((string) $refund->amount, (string) $amount, 2) === 0;

            $reason = $valid
                ? 'Evidence: ' . $evidence . '; matching debit and refund.'
                : 'Failure evidence or matching wallet debit/refund needs manual review.';

            $this->add(
                'Airtime',
                $id,
                $amount,
                $valid ? 'ELIGIBLE' : 'HELD',
                $reason
            );
        }
    }

    private function classifyFailure(AirtimeTransaction $airtime): ?string
    {
        $response = $airtime->provider_response;

        if (is_string($response)) {
            $response = json_decode($response, true);
        } elseif (is_object($response)) {
            $response = (array) $response;
        }

        if (!is_array($response)) {
            $response = [];
        }

        $records = [];

        if (
            isset($response['verified_outcome'])
            && isset($response['verification_source'])
        ) {
            $records[] = $response;
        }

        if (isset($response['verification']) && is_array($response['verification'])) {
            $records[] = $response['verification'];
        }

        foreach (($response['verification_history'] ?? []) as $record) {
            if (is_array($record)) {
                $records[] = $record;
            }
        }

        foreach ($records as $record) {
            if (
                ($record['verified_outcome'] ?? null) === 'failed'
                && in_array(
                    $record['verification_source'] ?? null,
                    [
                        'explicit_provider_failure_status',
                        'trusted_confirmation',
                        'initial_provider_response',
                    ],
                    true
                )
            ) {
                return 'provider-confirmed failure';
            }
        }

        $resolution = strtolower(trim((string) $airtime->resolution_note));

        if (str_contains($resolution, 'before the provider request was sent')) {
            return 'application failure before provider request';
        }

        $rawBody = data_get($response, 'raw.body', []);
        $bodyStatus = strtolower((string) data_get($rawBody, 'status', ''));
        $legacyStatus = strtolower((string) data_get($rawBody, 'Status', ''));

        $explicitFailure = $bodyStatus === 'fail';

        $confirmedNonDelivery = str_contains($resolution, 'confirmed failure')
            && (
                str_contains($resolution, 'no airtime')
                || str_contains($resolution, 'did not receive')
                || str_contains($resolution, 'not receive')
                || str_contains($resolution, 'not deliver')
            );

        if ($explicitFailure && $confirmedNonDelivery) {
            return 'provider failure with resolution confirmation';
        }

        return null;
    }

    private function add(
        string $source,
        int $id,
        $amount,
        string $result,
        string $reason
    ): void {
        $this->rows[] = [
            $source,
            $id,
            $amount,
            $result,
            $reason,
        ];
    }
}
