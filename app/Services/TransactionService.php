<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\TransactionRepository;
use App\Repositories\ProductRepository;
use App\Repositories\MerchantRepository;
use App\Repositories\MerchantProductRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class TransactionService
{
    private TransactionRepository $transactionRepository;
    private ProductRepository $productRepository;
    private MerchantRepository $merchantRepository;
    private MerchantProductRepository $merchantProductRepository;

    public function __construct(
        TransactionRepository $transactionRepository,
        ProductRepository $productRepository,
        MerchantRepository $merchantRepository,
        MerchantProductRepository $merchantProductRepository
    ) {
        $this->transactionRepository = $transactionRepository;
        $this->productRepository = $productRepository;
        $this->merchantRepository = $merchantRepository;
        $this->merchantProductRepository = $merchantProductRepository;
    }

    public function getAll(array $fields, int $perPage = 15)
    {
        return $this->transactionRepository->getAll($fields, $perPage);
    }

    public function getDashboardSummary(User $user): array
    {
        if ($user->hasRole('manager')) {
            return $this->transactionRepository->summary(null);
        }

        // Keeper tanpa merchant tidak punya transaksi; id 0 tidak pernah dipakai.
        return $this->transactionRepository->summary($user->merchant?->id ?? 0);
    }

    public function getTransactionById(int $id, array $fields)
    {
        $transaction = $this->transactionRepository->getById($id, $fields ?? ['*']);

        if (!$transaction) {
            throw ValidationException::withMessages([
                'transaction_id' => 'Transaction not found',
            ]);
        }

        return $transaction;
    }

    public function getTransactionsByMerchantId(int $merchantId, array $fields)
    {
        $merchant = $this->merchantRepository->getById($merchantId, ['id', 'keeper_id']);

        if (!$merchant) {
            throw ValidationException::withMessages([
                'merchant_id' => 'Merchant not found',
            ]);
        }

        if (Auth::id() != $merchant->keeper_id) {
            throw ValidationException::withMessages([
                'authorization' => ['Unauthorized: You can only process transactions for your assigned merchant'],
            ]);
        }

        return $this->transactionRepository->getTransactionsByMerchant($merchantId, $fields ?? ['*']);
    }

    public function createTransaction(array $data)
    {
        return DB::transaction(function () use ($data) {
            $merchant = $this->merchantRepository->getById($data['merchant_id'], ['id', 'keeper_id']);

            if (!$merchant) {
                throw ValidationException::withMessages([
                    'merchant_id' => 'Merchant not found',
                ]);
            }

            if (Auth::id() != $merchant->keeper_id) {
                throw ValidationException::withMessages([
                    'authorization' => ['Unauthorized: You can only process transactions for your assigned merchant'],
                ]);
            }

            $products = [];

            $subTotal = 0;

            foreach ($data['products'] as $productData) {
                $merchantProduct  = $this->merchantProductRepository->getByMerchantAndProduct($data['merchant_id'], $productData['product_id']);

                if (!$merchantProduct || $merchantProduct->stock < $productData['quantity']) {
                    throw ValidationException::withMessages([
                        'stock' => ['Insufficient stock for product ' . $productData['product_id']],
                    ]);
                }

                $product = $this->productRepository->getById($productData['product_id'], ['id', 'name', 'price']);

                if (!$product) {
                    throw ValidationException::withMessages([
                        'product_id' => ["Product ID {$productData['product_id']} not found."]
                    ]);
                }

                $price = $product->price;
                $productSubTotal = $productData['quantity'] * $price;
                $subTotal += $productSubTotal;

                $products[] = [
                    'product_id' => $productData['product_id'],
                    'quantity' => $productData['quantity'],
                    'price' => $price,
                    'sub_total' => $productSubTotal,
                ];

                if ($merchantProduct->stock < $productData['quantity']) {
                    throw ValidationException::withMessages([
                        'stock' => ['Insufficient stock for product ' . $productData['product_id']],
                    ]);
                }

                $newStock = $merchantProduct->stock - $productData['quantity'];

                $this->merchantProductRepository->updateStock($data['merchant_id'], $productData['product_id'], $newStock);
            }

            $taxTotal = $subTotal * 0.1;
            $grandTotal = $subTotal + $taxTotal;

            $transaction = $this->transactionRepository->create([
                'name' => $data['name'],
                'phone' => $data['phone'],
                'merchant_id' => $data['merchant_id'],
                'sub_total' => $subTotal,
                'tax_total' => $taxTotal,
                'grand_total' => $grandTotal,
            ]);

            $this->createTransactionProducts($transaction->id, $products);

            return $transaction->fresh();
        });
    }

    public function getById(int $id, array $fields)
    {
        return $this->transactionRepository->getById($id, $fields);
    }


    public function update(int $id, array $data)
    {
        return $this->transactionRepository->update($id, $data);
    }

    public function delete(int $id)
    {
        return DB::transaction(function () use ($id) {
            $transaction = $this->transactionRepository->getById($id, ['*']);

            // Kembalikan stok ke merchant untuk setiap produk di transaksi ini
            foreach ($transaction->transactionProducts as $tp) {
                $merchantProduct = $this->merchantProductRepository
                    ->getByMerchantAndProduct($transaction->merchant_id, $tp->product_id);

                if ($merchantProduct) {
                    $this->merchantProductRepository->updateStock(
                        $transaction->merchant_id,
                        $tp->product_id,
                        $merchantProduct->stock + $tp->quantity
                    );
                }
            }

            return $this->transactionRepository->delete($id);
        });
    }

    public function createTransactionProducts(int $transactionId, array $products)
    {
        return $this->transactionRepository->createTransactionProducts($transactionId, $products);
    }

    public function getTransactionsByMerchant(int $merchantId)
    {
        return $this->transactionRepository->getTransactionsByMerchant($merchantId);
    }
}
