<?php
// app/Services/LoanService.php

namespace App\Services;

use App\Enums\MaterialStatus;
use App\Enums\ReturnStatus;
use App\Mail\DamagedMaterialMail;
use App\Models\Loan;
use App\Models\Material;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class LoanService
{
    public function list(array $filters): LengthAwarePaginator
    {
        return Loan::query()
            ->with(['user', 'material.category', 'reservation'])
            ->when($filters['user_id']     ?? null, fn($q, $v) => $q->where('user_id', $v))
            ->when($filters['material_id'] ?? null, fn($q, $v) => $q->where('material_id', $v))
            ->when(isset($filters['overdue']) && $filters['overdue'], fn($q) => $q->overdue())
            ->when(isset($filters['ongoing']) && $filters['ongoing'], fn($q) => $q->ongoing())
            ->when(isset($filters['returned']) && $filters['returned'], fn($q) => $q->returned())
            ->latest()
            ->paginate(15);
    }

    public function findOrFail(string $id): Loan
    {
        return Loan::with(['user', 'material.category', 'reservation'])->findOrFail($id);
    }

    public function create(array $data): Loan
    {
        $material = Material::findOrFail($data['material_id']);

        // Material must be available
        if ($material->status !== MaterialStatus::Available) {
            throw ValidationException::withMessages([
                'material_id' => [
                    "Ce matériel n'est pas disponible (statut actuel : {$material->status->label()})."
                ],
            ]);
        }

        // Create loan record
        $loan = Loan::create([
            'reservation_id'       => $data['reservation_id'] ?? null,
            'user_id'              => $data['user_id'],
            'material_id'          => $data['material_id'],
            'loan_date'            => $data['loan_date'],
            'expected_return_date' => $data['expected_return_date'],
            'notes'                => $data['notes'] ?? null,
        ]);

        // Update material status to in_use
        $material->update(['status' => MaterialStatus::InUse]);

        return $loan->load(['user', 'material.category', 'reservation']);
    }

    public function processReturn(Loan $loan, array $data): Loan
    {
        // Already returned
        if ($loan->isReturned()) {
            throw ValidationException::withMessages([
                'loan' => ['Ce prêt a déjà été retourné.'],
            ]);
        }

        $returnStatus = ReturnStatus::from($data['return_status']);

        // Update loan record
        $loan->update([
            'actual_return_date' => today()->format('Y-m-d'),
            'return_status'      => $returnStatus->value,
            'notes'              => $data['notes'] ?? $loan->notes,
        ]);

        // Update material status based on return condition
        $newMaterialStatus = match($returnStatus) {
            ReturnStatus::Good    => MaterialStatus::Available,
            ReturnStatus::Damaged => MaterialStatus::Broken,
            ReturnStatus::Lost    => MaterialStatus::Broken,
        };

        $loan->material->update(['status' => $newMaterialStatus]);

        // Alert admin if damaged or lost
        if ($returnStatus !== ReturnStatus::Good) {
            $this->alertAdmin($loan->load(['user', 'material']));
        }

        return $loan->fresh(['user', 'material.category', 'reservation']);
    }

    private function alertAdmin(Loan $loan): void
    {
        $adminEmail = config('services.admin.email');

        if (! $adminEmail) {
            Log::warning('LoanService: ADMIN_EMAIL not configured for damage alert.');
            return;
        }

        try {
            Mail::to($adminEmail)->queue(new DamagedMaterialMail($loan));
        } catch (\Exception $e) {
            Log::error('LoanService damage alert email failed: ' . $e->getMessage());
        }
    }
}
