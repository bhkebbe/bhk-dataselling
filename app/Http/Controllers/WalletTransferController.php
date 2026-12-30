<?php

namespace App\Http\Controllers;

use App\Models\Wallet;
use App\Models\WalletTransfer;
use App\Services\WalletTransferService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use RuntimeException;

class WalletTransferController extends Controller
{
    /**
     * Verify a recipient using their wallet number.
     */
    public function verifyRecipient(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'wallet_number' => [
                'required',
                'string',
                'max:20',
            ],
        ]);

        $walletNumber = $this->normalizeWalletNumber(
            $validated['wallet_number']
        );

        if (!$walletNumber) {
            return response()->json([
                'success' => false,
                'message' => 'Enter a valid Nigerian wallet number.',
            ], 422);
        }

        $wallet = Wallet::with('user')
            ->where('wallet_number', $walletNumber)
            ->where('status', 'active')
            ->first();

        if (
            !$wallet ||
            !$wallet->user ||
            !in_array($wallet->user->role, ['customer', 'agent'], true)
        ) {
            return response()->json([
                'success' => false,
                'message' => 'No eligible wallet was found for this number.',
            ], 404);
        }

        if ((int) $wallet->user_id === (int) Auth::id()) {
            return response()->json([
                'success' => false,
                'message' => 'You cannot transfer money to yourself.',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Recipient verified successfully.',
            'data' => [
                'name' => $wallet->user->name,
                'role' => ucfirst($wallet->user->role),
                'wallet_number' => $wallet->wallet_number,
            ],
        ]);
    }

    /**
     * Submit a confirmed wallet transfer.
     */
    public function store(
        Request $request,
        WalletTransferService $transferService
    ): JsonResponse {
        $validated = $request->validate([
            'wallet_number' => [
                'required',
                'string',
                'max:20',
            ],
            'amount' => [
                'required',
                'numeric',
                'regex:/^\d{1,7}(?:\.\d{1,2})?$/',
                'min:1',
                'max:1000000',
            ],
            'idempotency_key' => [
                'required',
                'string',
                'regex:/^[A-Za-z0-9-]{20,100}$/',
            ],
        ]);

        $walletNumber = $this->normalizeWalletNumber(
            $validated['wallet_number']
        );

        if (!$walletNumber) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid recipient wallet number.',
            ], 422);
        }

        $recipientWallet = Wallet::with('user')
            ->where('wallet_number', $walletNumber)
            ->where('status', 'active')
            ->first();

        if (
            !$recipientWallet ||
            !$recipientWallet->user ||
            !in_array(
                $recipientWallet->user->role,
                ['customer', 'agent'],
                true
            )
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Recipient wallet could not be found.',
            ], 404);
        }

        $sender = Auth::user();
        $recipient = $recipientWallet->user;

        if (!$sender) {
            return response()->json([
                'success' => false,
                'message' => 'Please log in to continue.',
            ], 401);
        }

        if ((int) $sender->id === (int) $recipient->id) {
            return response()->json([
                'success' => false,
                'message' => 'You cannot transfer money to yourself.',
            ], 422);
        }

        try {
            $transfer = $transferService->transfer(
                $sender,
                $recipient,
                (string) $validated['amount'],
                $validated['idempotency_key']
            );

            return response()->json([
                'success' => true,
                'message' => 'Your wallet transfer was successful.',
                'data' => [
                    'reference' => $transfer->reference,
                    'amount' => $transfer->amount,
                    'sender' => $transfer->sender->name,
                    'recipient' => $transfer->recipient->name,
                    'recipient_wallet' => $transfer->recipientWallet->wallet_number,
                    'completed_at' => $transfer->completed_at?->toDateTimeString(),
                    'sender_balance' => $transfer->senderWallet->fresh()->balance,
                    'receipt_url' => route(
                        $sender->role === 'agent'
                            ? 'agent.wallet.transfers.receipt'
                            : 'wallet.transfers.receipt',
                        ['reference' => $transfer->reference]
                    ),
                ],
            ]);
        } catch (RuntimeException $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], 422);
        } catch (\Throwable $exception) {
            Log::error('Wallet transfer failed.', [
                'sender_id' => $sender->id,
                'recipient_id' => $recipient->id,
                'error' => $exception->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Unable to complete this transfer. Please try again.',
            ], 500);
        }
    }

    /**
     * Display a transfer receipt to either party.
     */
    public function receipt(string $reference): View
    {
        $user = Auth::user();

        $transfer = WalletTransfer::with([
            'sender',
            'recipient',
            'senderWallet',
            'recipientWallet',
        ])
            ->where('reference', $reference)
            ->where('status', 'completed')
            ->where(function ($query) use ($user) {
                $query->where('sender_user_id', $user->id)
                    ->orWhere('recipient_user_id', $user->id);
            })
            ->firstOrFail();

        return view('wallet.transfers.receipt', compact('transfer'));
    }

    /**
     * Normalize Nigerian wallet numbers:
     * 08012345678, 8012345678, +2348012345678.
     */
    private function normalizeWalletNumber(string $number): ?string
    {
        $number = preg_replace('/\D+/', '', trim($number));

        if (str_starts_with($number, '234') && strlen($number) === 13) {
            $number = substr($number, 3);
        } elseif (
            strlen($number) === 11 &&
            str_starts_with($number, '0')
        ) {
            $number = substr($number, 1);
        }

        return preg_match('/^[789][0-9]{9}$/', $number)
            ? $number
            : null;
    }
}
