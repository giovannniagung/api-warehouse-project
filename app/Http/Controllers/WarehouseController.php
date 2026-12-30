<?php

namespace App\Http\Controllers;

use App\Services\WarehouseService;
use App\Http\Resources\WarehouseResource;
use App\Http\Requests\WarehouseRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class WarehouseController extends Controller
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
     * Menampilkan daftar gudang dengan kolom tertentu.
     */
    public function index(Request $request): JsonResponse
    {
        $fields  = ['id', 'name', 'photo', 'phone'];
        $perPage = (int) $request->query('per_page', 10);

        $warehouses = $this->warehouseService->getAll($fields, $perPage);

        return response()->json(WarehouseResource::collection($warehouses));
    }

    /**
     * Menampilkan detail gudang berdasarkan ID.
     */
    public function show(int $id): JsonResponse
    {
        try {
            $fields = ['id', 'name', 'photo', 'phone', 'address']; // Kolom yang ditentukan secara manual

            $warehouse = $this->warehouseService->getById($id, $fields);

            return response()->json(new WarehouseResource($warehouse));
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'message' => 'warehouse not found',
            ], 404);
        }
    }

    /**
     * Menyimpan data gudang baru.
     */
    public function store(WarehouseRequest $request): JsonResponse
    {
        // Menggunakan data yang sudah divalidasi dari WarehouseRequest
        $warehouse = $this->warehouseService->create($request->validated());

        return response()->json(new WarehouseResource($warehouse), 201);
    }

    /**
     * Memperbarui data gudang yang sudah ada.
     */
    public function update(WarehouseRequest $request, int $id): JsonResponse
    {
        try {
            $warehouse = $this->warehouseService->update($id, $request->validated());

            return response()->json(new WarehouseResource($warehouse));
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'message' => 'warehouse not found',
            ], 404);
        }
    }

    public function destroy(int $id): JsonResponse
    {
        try {
            $warehouse = $this->warehouseService->delete($id);

            return response()->json([
                'message' => 'warehouse deleted successfully',
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'message' => 'warehouse not found',
            ], 404);
        }
    }
}
