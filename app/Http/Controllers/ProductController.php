<?php

namespace App\Http\Controllers;

use App\Services\ProductService;
use App\Http\Resources\ProductResource;
use App\Http\Requests\ProductRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class ProductController extends Controller
{
    protected ProductService $productService;

    /**
     * Injeksi ProductService melalui constructor.
     */
    public function __construct(ProductService $productService)
    {
        $this->productService = $productService;
    }

    /**
     * Menampilkan daftar produk dengan kolom tertentu.
     */
    public function index(Request $request): JsonResponse
    {
        $fields   = ["id", "name", "thumbnail", "price", "about", "category_id"];
        $perPage  = (int) $request->query('per_page', 10);

        $products = $this->productService->getAll($fields, $perPage);

        return response()->json(ProductResource::collection($products));
    }

    /**
     * Menampilkan detail produk berdasarkan ID.
     */
    public function show(int $id): JsonResponse
    {
        try {
            $fields = [
                "id",
                "name",
                "thumbnail",
                "price",
                "about",
                "category_id",
            ];

            $product = $this->productService->getById($id, $fields);

            return response()->json(new ProductResource($product));
        } catch (ModelNotFoundException $e) {
            return response()->json(
                [
                    "message" => "product not found",
                ],
                404,
            );
        }
    }

    /**
     * Menyimpan produk baru.
     */
    public function store(ProductRequest $request): JsonResponse
    {
        // Validasi dilakukan otomatis oleh ProductRequest
        $product = $this->productService->create($request->validated());

        return response()->json(new ProductResource($product), 201);
    }

    /**
     * Memperbarui data produk yang sudah ada.
     */
    public function update(ProductRequest $request, int $id): JsonResponse
    {
        try {
            $product = $this->productService->update(
                $id,
                $request->validated(),
            );

            return response()->json(new ProductResource($product));
        } catch (ModelNotFoundException $e) {
            return response()->json(
                [
                    "message" => "product not found",
                ],
                404,
            );
        }
    }

    /**
     * Menghapus produk dari database.
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $this->productService->delete($id);

            return response()->json([
                "message" => "product deleted successfully",
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json(
                [
                    "message" => "product not found",
                ],
                404,
            );
        }
    }
}
