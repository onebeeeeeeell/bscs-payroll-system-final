import { DataTable, type DataTableColumn } from '@/components/data-table';
import { DateFilter, FilterSelect, cleanFilters } from '@/components/list-filters';
import { Button } from '@/components/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import AppLayout from '@/layouts/app-layout';
import type { DeductionEmployeeSummary, Department, PaginatedData, Position } from '@/types/models';
import { Head, Link, router } from '@inertiajs/react';
import { MoreHorizontal } from 'lucide-react';

type Filters = {
    search: string;
    date: string;
    department_id: string;
    position_id: string;
};

type Props = {
    deductions: PaginatedData<DeductionEmployeeSummary>;
    departments: Pick<Department, 'id' | 'department_name'>[];
    positions: Pick<Position, 'id' | 'title'>[];
    filters: Filters;
    dateBounds: { min: string; max: string };
};

function formatCurrency(value: string): string {
    return Number(value).toLocaleString('en-PH', { style: 'currency', currency: 'PHP' });
}

function formatDate(value: string): string {
    return new Date(`${value.slice(0, 10)}T00:00:00`).toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric' });
}

function employeeName(summary: DeductionEmployeeSummary): string {
    const employee = summary.employee;

    return employee ? [employee.first_name, employee.last_name, employee.suffix].filter(Boolean).join(' ') : `Employee #${summary.employee_id}`;
}

export default function DeductionIndex({ deductions, departments, positions, filters, dateBounds }: Props) {
    // Every filter change goes back to the server (page 1); only the deductions are reloaded
    function applyFilters(next: Partial<Filters>) {
        router.get(route('deductions.index'), cleanFilters({ ...filters, ...next }), {
            preserveScroll: true,
            preserveState: true,
            replace: true,
            only: ['deductions', 'filters'],
        });
    }

    // View opens all the deductions of that employee, keeping the date filter
    function deductionsUrl(summary: DeductionEmployeeSummary): string {
        return route('deductions.employee-records', {
            employee: summary.employee_id,
            ...(filters.date !== '' && { date: filters.date }),
        });
    }

    return (
        <AppLayout>
            <Head title="Deductions" />
            <div className="flex w-full min-w-0 flex-col gap-6 p-4 md:p-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">Deductions</h1>
                    <p className="text-muted-foreground text-sm">
                        Deductions of each employee. They are created automatically when a payroll is processed, so they are view-only. Use View to
                        see all of their deductions.
                    </p>
                </div>

                <DataTable
                    data={deductions.data}
                    onSearch={(term) => applyFilters({ search: term })}
                    initialSearch={filters.search}
                    toolbar={
                        <div className="flex w-full flex-wrap gap-2">
                            <DateFilter
                                label="Filter by date processed"
                                min={dateBounds.min}
                                max={dateBounds.max}
                                value={filters.date}
                                onChange={(value) => applyFilters({ date: value })}
                            />
                            <FilterSelect
                                label="Filter by department"
                                value={filters.department_id}
                                onChange={(value) => applyFilters({ department_id: value })}
                                className="min-w-36"
                            >
                                <option value="">All departments</option>
                                {departments.map((department) => (
                                    <option key={department.id} value={department.id}>
                                        {department.department_name}
                                    </option>
                                ))}
                            </FilterSelect>
                            <FilterSelect
                                label="Filter by position"
                                value={filters.position_id}
                                onChange={(value) => applyFilters({ position_id: value })}
                                className="min-w-36"
                            >
                                <option value="">All positions</option>
                                {positions.map((position) => (
                                    <option key={position.id} value={position.id}>
                                        {position.title}
                                    </option>
                                ))}
                            </FilterSelect>
                        </div>
                    }
                    getRowId={(summary) => summary.employee_id}
                    getSearchValue={employeeName}
                    searchPlaceholder="Search employee..."
                    maxSearchLength={30}
                    lettersOnly
                    emptyMessage="No deductions found."
                    columns={
                        [
                            { header: 'Employee', cell: employeeName },
                            { header: 'Deductions', className: 'text-right', cell: (summary) => summary.deductions_count.toLocaleString() },
                            { header: 'Total deducted', className: 'text-right', cell: (summary) => formatCurrency(summary.total_amount) },
                            { header: 'Last processed', cell: (summary) => formatDate(summary.last_processed) },
                            {
                                header: 'Actions',
                                className: 'text-right',
                                cell: (summary) => (
                                    <DropdownMenu>
                                        <DropdownMenuTrigger asChild>
                                            <Button variant="ghost" size="icon" aria-label={`Actions for ${employeeName(summary)}`}>
                                                <MoreHorizontal className="size-4" />
                                            </Button>
                                        </DropdownMenuTrigger>

                                        <DropdownMenuContent align="end">
                                            <DropdownMenuItem asChild>
                                                <Link href={deductionsUrl(summary)}>View</Link>
                                            </DropdownMenuItem>
                                        </DropdownMenuContent>
                                    </DropdownMenu>
                                ),
                            },
                        ] satisfies DataTableColumn<DeductionEmployeeSummary>[]
                    }
                />

                <nav aria-label="Deduction pagination" className="flex flex-wrap justify-end gap-2">
                    {deductions.links.map((link, index) => {
                        const label = link.label.replace(/&laquo;|&raquo;/g, '').trim();

                        return link.url ? (
                            <Link
                                key={`${link.label}-${index}`}
                                href={link.url}
                                preserveScroll
                                className={`rounded-md border px-3 py-2 text-sm ${
                                    link.active ? 'bg-primary text-primary-foreground' : 'bg-background'
                                }`}
                                aria-current={link.active ? 'page' : undefined}
                            >
                                {label}
                            </Link>
                        ) : (
                            <span key={`${link.label}-${index}`} className="text-muted-foreground rounded-md border px-3 py-2 text-sm">
                                {label}
                            </span>
                        );
                    })}
                </nav>
            </div>
        </AppLayout>
    );
}
