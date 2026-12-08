<?php

namespace App\Http\Controllers;

use App\Http\Requests\Deduction\DeductionEmployeeRecordsRequest;
use App\Http\Requests\Deduction\DeductionIndexRequest;
use App\Services\DeductionService;
use Inertia\Inertia;
use Inertia\Response;

class DeductionController extends Controller
{
    public function __construct(
        private DeductionService $deductionService,
    ) {}

    public function index(DeductionIndexRequest $request): Response
    {
        return Inertia::render('deduction/index', $this->deductionService->indexData($request->filters()));
    }

    // View in the deductions list: all deductions of one employee
    public function employeeRecords(DeductionEmployeeRecordsRequest $request, int $employeeId): Response
    {
        return Inertia::render('deduction/employee-records', $this->deductionService->employeeData(
            $employeeId,
            $request->filters(),
        ));
    }
}