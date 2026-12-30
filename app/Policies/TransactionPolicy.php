<?php

namespace App\Policies;

use App\Models\Transaction;
use App\Models\User;

class TransactionPolicy
{
    /** Manager melihat semua; keeper hanya transaksi merchant yang ia jaga. */
    public function view(User $user, Transaction $transaction): bool
    {
        return $user->hasRole('manager') || $transaction->merchant?->keeper_id === $user->id;
    }
}
