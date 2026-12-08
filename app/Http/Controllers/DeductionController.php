<?php

namespace App\Http\Controllers;

use App\Http\Requests\Deduction\DeductionEmployeeRecordsRequest;
use App\Http\Requests\Deduction\DeductionIndexRequest;
use App\Services\DeductionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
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

    // Archive / restore from the deductions list: every deduction of one employee
    // (within the date filter, if any). The page and filters stay as they were.
    public function archiveEmployee(DeductionEmployeeRecordsRequest $request, int $employeeId): RedirectResponse
    {
        $count = $this->deductionService->archiveEmployeeDeductions($employeeId, $request->filters());

        return back()->with('success', $this->countMessage($count, 'archived'));
    }

    public function restoreEmployee(DeductionEmployeeRecordsRequest $request, int $employeeId): RedirectResponse
    {
        $count = $this->deductionService->restoreEmployeeDeductions($employeeId, $request->filters());

        return back()->with('success', $this->countMessage($count, 'restored'));
    }

    private function countMessage(int $count, string $action): string
    {
        return "{$count} ".Str::plural('deduction', $count)." {$action} successfully.";
    }
}