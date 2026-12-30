<?php

namespace App\Repositories;

use App\Models\Transaction;
use App\Models\TransactionProduct;

class TransactionRepository
{
    public function getAll(array $fields, int $perPage = 15)
    {
        return Transaction::select($fields)
            ->with($this->history(['merchant.keeper'])) // eager loading
            ->latest()
            ->paginate($perPage);
    }

    /** Total atas semua transaksi; merchantId null berarti semua merchant. */
    public function summary(?int $merchantId): array
    {
        $query = Transaction::query()
            ->when($merchantId !== null, fn ($q) => $q->where('merchant_id', $merchantId));

        return [
            'total_transactions' => (clone $query)->count(),
            'total_revenue' => (int) (clone $query)->sum('grand_total'),
            'total_products_sold' => (int) TransactionProduct::whereIn('transaction_id', $query->select('id'))->sum('quantity'),
        ];
    }

    public function getById(int $id, array $fields)
    {
        return Transaction::select($fields)
            ->with($this->history(['merchant.keeper']))
            ->findOrFail($id);
    }

    public function create(array $data)
    {
        return Transaction::create($data);
    }

    public function update(int $id, array $data)
    {
        $transaction = Transaction::findOrFail($id);
        $transaction->update($data);

        return $transaction;
    }

    public function delete(int $id)
    {
        $transaction = Transaction::findOrFail($id);
        $transaction->delete();
    }

    public function createTransactionProducts(int $transactionId, array $products)
    {
        foreach ($products as $product) {
            $subTotal = $product['quantity'] * $product['price'];

            TransactionProduct::create([
                'transaction_id' => $transactionId,
                'product_id' => $product['product_id'],
                'quantity' => $product['quantity'],
                'price' => $product['price'],
                'sub_total' => $subTotal,
            ]);
        }
    }

    public function getTransactionsByMerchant(int $merchantId)
    {
        return Transaction::where('merchant_id', $merchantId)
            ->select(['*'])
            ->with($this->history(['merchant']))
            ->latest()
            ->paginate(10);
    }

    /**
     * Relasi untuk riwayat transaksi: produk, kategori, dan merchant yang sudah
     * dihapus (soft delete) tetap ikut, supaya transaksi lama tetap terbaca.
     */
    private function history(array $relations): array
    {
        $withTrashed = fn ($query) => $query->withTrashed();

        return array_merge($relations, [
            'merchant' => $withTrashed,
            'transactionProducts.product' => $withTrashed,
            'transactionProducts.product.category' => $withTrashed,
        ]);
    }
}
