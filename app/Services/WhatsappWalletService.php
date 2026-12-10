<?php

namespace App\Services;

use App\Models\WhatsappSetting;
use App\Models\WhatsappWallet;
use App\Models\WhatsappWalletTransaction;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class WhatsappWalletService
{
    /**
     * Get or initialize a restaurant's WhatsApp wallet.
     */
    public function getOrCreateWallet(int $restaurantId): WhatsappWallet
    {
        return WhatsappWallet::firstOrCreate(
            ['restaurant_id' => $restaurantId],
            [
                'balance' => 0.00,
                'total_credited' => 0.00,
                'total_debited' => 0.00,
            ]
        );
    }

    /**
     * Current global per-SMS / WhatsApp message rate.
     */
    public function getGlobalRate(): float
    {
        return WhatsappSetting::getGlobalRate();
    }

    /**
     * Check whether a restaurant has enough balance to send N messages at the current global rate.
     */
    public function hasSufficientBalance(int $restaurantId, int $messageCount = 1): bool
    {
        $rate = $this->getGlobalRate();
        if ($rate <= 0) {
            return true;
        }

        $wallet = $this->getOrCreateWallet($restaurantId);
        return (float) $wallet->balance >= round($rate * max(1, $messageCount), 2);
    }

    /**
     * Atomically credit a restaurant's WhatsApp wallet.
     */
    public function credit(
        int $restaurantId,
        float $amount,
        string $referenceType = 'admin_adjustment',
        ?string $referenceId = null,
        string $description = 'Wallet credited',
        ?int $createdBy = null,
        array $meta = []
    ): WhatsappWalletTransaction {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            throw new InvalidArgumentException('Credit amount must be greater than zero.');
        }

        return DB::transaction(function () use ($restaurantId, $amount, $referenceType, $referenceId, $description, $createdBy, $meta) {
            $this->getOrCreateWallet($restaurantId);

            $wallet = WhatsappWallet::where('restaurant_id', $restaurantId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($referenceId !== null) {
                $existing = WhatsappWalletTransaction::where('restaurant_id', $restaurantId)
                    ->where('reference_type', $referenceType)
                    ->where('reference_id', $referenceId)
                    ->first();
                if ($existing) {
                    return $existing;
                }
            }

            $balanceBefore = (float) $wallet->balance;
            $balanceAfter = round($balanceBefore + $amount, 2);

            $wallet->balance = $balanceAfter;
            $wallet->total_credited = round((float) $wallet->total_credited + $amount, 2);
            $wallet->save();

            return WhatsappWalletTransaction::create([
                'restaurant_id' => $restaurantId,
                'wallet_id' => $wallet->id,
                'type' => 'credit',
                'amount' => $amount,
                'rate_applied' => null,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'description' => $description,
                'meta' => $meta ?: null,
                'created_by' => $createdBy,
            ]);
        });
    }

    /**
     * Atomically debit a custom amount from a restaurant's WhatsApp wallet.
     */
    public function debit(
        int $restaurantId,
        float $amount,
        string $referenceType = 'admin_adjustment',
        ?string $referenceId = null,
        string $description = 'Wallet debited',
        ?int $createdBy = null,
        ?float $rateApplied = null,
        array $meta = [],
        bool $allowNegative = false
    ): WhatsappWalletTransaction {
        $amount = round($amount, 2);
        if ($amount < 0) {
            throw new InvalidArgumentException('Debit amount cannot be negative.');
        }

        return DB::transaction(function () use (
            $restaurantId,
            $amount,
            $referenceType,
            $referenceId,
            $description,
            $createdBy,
            $rateApplied,
            $meta,
            $allowNegative
        ) {
            $this->getOrCreateWallet($restaurantId);

            $wallet = WhatsappWallet::where('restaurant_id', $restaurantId)
                ->lockForUpdate()
                ->firstOrFail();

            $balanceBefore = (float) $wallet->balance;
            if (!$allowNegative && $balanceBefore < $amount) {
                throw new RuntimeException('Insufficient WhatsApp wallet balance.');
            }

            $balanceAfter = round($balanceBefore - $amount, 2);

            $wallet->balance = $balanceAfter;
            $wallet->total_debited = round((float) $wallet->total_debited + $amount, 2);
            $wallet->save();

            return WhatsappWalletTransaction::create([
                'restaurant_id' => $restaurantId,
                'wallet_id' => $wallet->id,
                'type' => 'debit',
                'amount' => $amount,
                'rate_applied' => $rateApplied,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'description' => $description,
                'meta' => $meta ?: null,
                'created_by' => $createdBy,
            ]);
        });
    }

    /**
     * Deduct the current global per-SMS rate for one (or N) WhatsApp message(s).
     */
    public function debitForMessage(
        int $restaurantId,
        int $messageCount = 1,
        ?string $referenceId = null,
        string $description = 'WhatsApp message sent',
        ?int $createdBy = null,
        array $meta = []
    ): WhatsappWalletTransaction {
        $count = max(1, $messageCount);
        $rate = $this->getGlobalRate();
        $charge = round($rate * $count, 2);

        return $this->debit(
            $restaurantId,
            $charge,
            'whatsapp_message',
            $referenceId,
            $description,
            $createdBy,
            $rate,
            array_merge($meta, ['message_count' => $count])
        );
    }
}
