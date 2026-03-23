<?php

namespace App\Http\Controllers;

use App\Services\MerchantService;
use App\Http\Resources\MerchantResource;
use App\Http\Requests\MerchantRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Auth;

class MerchantController extends Controller
{
    protected MerchantService $merchantService;

    /**
     * Injeksi MerchantService melalui constructor.
     */
    public function __construct(MerchantService $merchantService)
    {
        $this->merchantService = $merchantService;
    }

    /**
     * Menampilkan daftar semua merchant.
     */
    public function index(): JsonResponse
    {
        // Menentukan field (default semua kolom)
        $fields = ['*'];

        // Mengambil data melalui merchantService
        $merchants = $this->merchantService->getAll($fields ?: ['*']);

        // Mengembalikan koleksi merchant dalam format JSON
        return response()->json(MerchantResource::collection($merchants));
    }

    /**
     * Menampilkan detail merchant berdasarkan ID.
     */
    public function show(int $id): JsonResponse
    {
        try {
            // Field spesifik yang diminta sesuai gambar
            $fields = ['id', 'name', 'photo', 'keeper_id'];
            
            // Mencari merchant melalui service
            $merchant = $this->merchantService->getById($id, $fields);

            // Mengembalikan resource merchant tunggal
            return response()->json(new MerchantResource($merchant));

        } catch (ModelNotFoundException $e) {
            // Response jika data tidak ditemukan
            return response()->json([
                'message' => 'merchant not found',
            ], 404);
        }
    }

    /**
     * Menyimpan data merchant baru.
     */
    public function store(MerchantRequest $request): JsonResponse
    {
        $merchant = $this->merchantService->create($request->validated());
        
        return response()->json(new MerchantResource($merchant), 201);
    }

    /**
     * Memperbarui data merchant yang sudah ada.
     */
    public function update(MerchantRequest $request, int $id): JsonResponse
    {
        try {
            $merchant = $this->merchantService->update($id, $request->validated());
            
            return response()->json(new MerchantResource($merchant));
            
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'message' => 'merchant not found',
            ], 404);
        }
    }

    /**
     * Menghapus data merchant dari sistem.
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $this->merchantService->delete($id);
            
            return response()->json([
                'message' => 'merchant deleted successfully'
            ]);
            
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'message' => 'merchant not found',
            ], 404);
        }
    }

    /**
     * Mendapatkan profil merchant milik pengguna yang sedang login.
     */
    public function getMyMerchantProfile(): JsonResponse
    {
        // Mengambil ID pengguna dari sesi autentikasi
        $userId = Auth::id();

        try {
            // Mencari merchant berdasarkan ID keeper (user)
            $merchant = $this->merchantService->getByKeeperId($userId);

            return response()->json(new MerchantResource($merchant));
        } catch (ModelNotFoundException $e) {
            // Response jika pengguna tersebut tidak memiliki merchant terkait
            return response()->json([
                'message' => 'Merchant not found for this user.',
            ], 404);
        }
    }
}