<?php

namespace App\Http\Controllers;

use App\Http\Requests\TransactionRequest;
use App\Http\Requests\UpdateTransactionRequest;
use App\Http\Resources\TransactionResource;
use App\Services\TransactionService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TransactionController extends Controller
{
    private TransactionService $transactionService;

    public function __construct(TransactionService $transactionService)
    {
        $this->transactionService = $transactionService;
    }

    public function index(Request $request)
    {
        $fields  = ['*'];
        $perPage = (int) $request->query('per_page', 15);

        $transactions = $this->transactionService->getAll($fields, $perPage);

        return response()->json(TransactionResource::collection($transactions));
    }

    public function store(TransactionRequest $request)
    {
        $transaction = $this->transactionService->createTransaction($request->validated());

        return response()->json(['message' => 'Transaction created successfully', 'data' => $transaction], 201);
    }

    public function summary(Request $request)
    {
        return response()->json($this->transactionService->getDashboardSummary($request->user()));
    }

    public function show(int $id)
    {
        try {
            $fields = ['*'];
            $transaction = $this->transactionService->getTransactionById($id, $fields);
            Gate::authorize('view', $transaction);
            return response()->json(new TransactionResource($transaction));
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Transaction not found',
            ], 404);
        }
    }

    public function getTransactionsByMerchant()
    {
        $user = auth()->user();

        if (!$user || !$user->merchant) {
            return response()->json(['message' => 'No merchant assigned'], 403);
        }

        $merchantId = $user->merchant->id;

        $transactions = $this->transactionService->getTransactionsByMerchant($merchantId);

        return response()->json($transactions);
    }

    public function update(UpdateTransactionRequest $request, int $id)
    {
        $transaction = $this->transactionService->update($id, $request->validated());
        return response()->json(['message' => 'Transaction updated successfully', 'data' => $transaction]);
    }

    public function destroy(int $id)
    {
        $this->transactionService->delete($id);
        return response()->json(['message' => 'Transaction deleted successfully'], 204);
    }
}
