<?php

namespace App\Http\Controllers;

use App\Services\WarehouseService;
use Illuminate\Http\Request;
use App\Http\Requests\WarehouseProductUpdateRequest;
use Illuminate\Http\JsonResponse;

class WarehouseProductController extends Controller
{
    protected WarehouseService $warehouseService;

    /**
     * Injeksi WarehouseService melalui constructor.
     */
    public function __construct(WarehouseService $warehouseService)
    {
        $this->warehouseService = $warehouseService;
    }

    /**
     * Menghubungkan produk ke gudang tertentu dengan jumlah stok awal.
     */
    public function attach(Request $request, int $warehouseId): JsonResponse
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'stock' => 'required|integer|min:1',
        ]);

        $this->warehouseService->attachProduct(
            $warehouseId,
            $request->input('product_id'),
            $request->input('stock')
        );

        return response()->json(['message' => 'Product attached successfully']);
    }

    /**
     * Melepaskan hubungan produk dari gudang tertentu.
     */
    public function detach(int $warehouseId, int $productId): JsonResponse
    {
        $this->warehouseService->detachProduct($warehouseId, $productId);

        return response()->json(['message' => 'Product detached successfully']);
    }

    /**
     * Memperbarui jumlah stok produk di dalam gudang.
     */
    public function update(WarehouseProductUpdateRequest $request, int $warehouseId, int $productId): JsonResponse
    {
        $warehouseProduct = $this->warehouseService->updateProductStock(
            $warehouseId,
            $productId,
            $request->validated()['stock']
        );

        return response()->json([
            'message' => 'Stock updated successfully',
            'data' => $warehouseProduct,
        ]);
    }
}
