<?php


namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Loan\ReturnLoanRequest;
use App\Http\Requests\Loan\StoreLoanRequest;
use App\Http\Resources\LoanCollection;
use App\Http\Resources\LoanResource;
use App\Services\LoanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LoanController extends Controller
{
    public function __construct(private readonly LoanService $loanService) {}

    /** GET /api/v1/loans */
    public function index(Request $request): JsonResponse
    {
        $loans = $this->loanService->list(
            $request->only(['user_id', 'material_id', 'overdue', 'ongoing', 'returned'])
        );

        return response()->json(new LoanCollection($loans));
    }

    /** GET /api/v1/loans/{id} */
    public function show(string $id): JsonResponse
    {
        $loan = $this->loanService->findOrFail($id);

        return response()->json(['data' => new LoanResource($loan)]);
    }

    /** POST /api/v1/loans */
    public function store(StoreLoanRequest $request): JsonResponse
    {
        $loan = $this->loanService->create($request->validated());

        return response()->json([
            'message' => 'Prêt enregistré avec succès.',
            'data'    => new LoanResource($loan),
        ], 201);
    }

    /** PATCH /api/v1/loans/{id}/return */
    public function return(ReturnLoanRequest $request, string $id): JsonResponse
    {
        $loan = $this->loanService->findOrFail($id);
        $loan = $this->loanService->processReturn($loan, $request->validated());

        return response()->json([
            'message' => 'Retour enregistré avec succès.',
            'data'    => new LoanResource($loan),
        ]);
    }
}
