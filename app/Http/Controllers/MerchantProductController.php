<?php

namespace App\Http\Controllers;

use App\Services\MerchantProductService;
use App\Http\Requests\MerchantProductRequest;
use App\Http\Requests\MerchantProductUpdateRequest;
use Illuminate\Http\JsonResponse;

class MerchantProductController extends Controller
{
    private MerchantProductService $merchantProductService;

    /**
     * Injeksi MerchantProductService melalui constructor.
     */
    public function __construct(MerchantProductService $merchantProductService)
    {
        $this->merchantProductService = $merchantProductService;
    }

    /**
     * Menugaskan produk dari gudang ke merchant (Store).
     */
    public function store(MerchantProductRequest $request, int $merchant): JsonResponse
    {
        $validated = $request->validated();

        // Menambahkan ID merchant ke data yang divalidasi
        $validated['merchant_id'] = $merchant;

        $merchantProduct = $this->merchantProductService->assignProductToMerchant($validated);

        return response()->json([
            'message' => 'Product assigned to merchant successfully',
            'data' => $merchantProduct,
        ], 201);
    }

    /**
     * Memperbarui stok produk milik merchant di gudang tertentu.
     */
    public function update(
        MerchantProductUpdateRequest $request,
        int $merchantId,
        int $productId
    ): JsonResponse {
        $validated = $request->validated();

        $merchantProduct = $this->merchantProductService->updateStock(
            $merchantId,
            $productId,
            $validated['stock'],
            $validated['warehouse_id']
        );

        return response()->json([
            'message' => 'Stock updated successfully',
            'data' => $merchantProduct,
        ]);
    }

    /**
     * Melepaskan hubungan produk dari merchant (Destroy).
     */
    public function destroy(int $merchant, int $product): JsonResponse
    {
        $this->merchantProductService->removeProductFromMerchant($merchant, $product);

        return response()->json([
            'message' => 'Product detached from merchant successfully',
        ]);
    }
}
