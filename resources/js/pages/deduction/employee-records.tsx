import { DataTable, type DataTableColumn } from '@/components/data-table';
import { ArchiveStatusFilter, DateFilter, cleanFilters } from '@/components/list-filters';
import { Button } from '@/components/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import AppLayout from '@/layouts/app-layout';
import type { Deduction, Employee, PaginatedData } from '@/types/models';
import { Head, Link, router } from '@inertiajs/react';
import { MoreHorizontal } from 'lucide-react';

type Filters = {
    search: string;
    status: 'active' | 'archived';
    date: string;
};

type Stats = {
    deductions: number;
    total_amount: number;
    last_processed: string | null;
};

type Props = {
    employee: Employee;
    deductions: PaginatedData<Deduction>;
    stats: Stats;
    filters: Filters;
    dateBounds: { min: string; max: string };
};

// Letters, numbers, at spaces lang ang tinatanggap ng search box (pareho ng rule sa server)
const BLOCKED_SEARCH_CHARS = /[^\p{L}\p{N} ]/gu;

const peso = (value: number | string | undefined): string =>
    value === undefined ? '—' : Number(value).toLocaleString('en-PH', { style: 'currency', currency: 'PHP' });

// "2026-11-19" (or "2026-11-19 10:51:00") -> "Nov 19, 2026"
function formatDate(value: string): string {
    return new Date(`${value.slice(0, 10)}T00:00:00`).toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric' });
}

function periodLabel(deduction: Deduction): string {
    const period = deduction.payroll?.payroll_period;

    return period ? `${formatDate(period.start_date)} – ${formatDate(period.end_date)}` : '—';
}

// one label + value in the employee info card
function Detail({ label, value }: { label: string; value: string | null | undefined }) {
    return (
        <div className="space-y-1">
            <dt className="text-muted-foreground text-sm">{label}</dt>
            <dd className="font-medium break-words">{value || '—'}</dd>
        </div>
    );
}

// one summary card above the table
function StatCard({ label, value, hint }: { label: string; value: string; hint: string }) {
    return (
        <div className="rounded-xl border border-emerald-800/10 bg-white p-4 shadow-sm dark:border-emerald-400/15 dark:bg-[#07130f]">
            <p className="text-muted-foreground text-sm">{label}</p>
            <p className="mt-1 text-2xl font-semibold tracking-tight">{value}</p>
            <p className="text-muted-foreground mt-1 text-xs">{hint}</p>
        </div>
    );
}

export default function DeductionEmployeeRecords({ employee, deductions, stats, filters, dateBounds }: Props) {
    const isArchivedView = filters.status === 'archived';
    const employeeName = [employee.first_name, employee.last_name, employee.suffix].filter(Boolean).join(' ');

    // Every filter change goes back to the server (page 1); only the deductions are reloaded
    function applyFilters(next: Partial<Filters>) {
        router.get(route('deductions.employee-records', employee.id), cleanFilters({ ...filters, ...next }), {
            preserveScroll: true,
            preserveState: true,
            replace: true,
            only: ['deductions', 'stats', 'filters'],
        });
    }

    return (
        <AppLayout>
            <Head title={`Deductions - ${employeeName}`} />
            <div className="flex w-full min-w-0 flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">{employeeName}</h1>
                        <p className="text-muted-foreground text-sm">
                            Deductions of this employee. Archive or restore them from the Deductions list.
                        </p>
                    </div>
                    <Button variant="outline" asChild>
                        <Link href={route('deductions.index')}>Back to Deductions</Link>
                    </Button>
                </div>

                {employee.archived_at && (
                    <div
                        role="status"
                        className="rounded-lg border border-amber-600/30 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-400/30 dark:bg-amber-950/30 dark:text-amber-200"
                    >
                        This employee is archived.
                    </div>
                )}

                <section className="rounded-2xl border border-emerald-800/10 bg-white p-5 shadow-sm sm:p-6 dark:border-emerald-400/15 dark:bg-[#07130f]">
                    <h2 className="mb-5 text-lg font-semibold">Employee</h2>
                    <dl className="grid gap-x-6 gap-y-5 sm:grid-cols-2 lg:grid-cols-4">
                        <Detail label="Name" value={employeeName} />
                        <Detail label="Position" value={employee.position?.title} />
                        <Detail label="Department" value={employee.department?.department_name} />
                        <Detail label="Date hired" value={employee.date_hired ? formatDate(employee.date_hired) : null} />
                    </dl>
                </section>

                <div className="grid gap-4 sm:grid-cols-3">
                    <StatCard label="Deductions" value={stats.deductions.toLocaleString()} hint="Matching the filter" />
                    <StatCard label="Total deducted" value={peso(stats.total_amount)} hint="Total of the deductions" />
                    <StatCard
                        label="Last processed"
                        value={stats.last_processed ? formatDate(stats.last_processed) : '—'}
                        hint="Most recent deduction"
                    />
                </div>

                <DataTable
                    data={deductions.data}
                    getRowId={(deduction) => deduction.id}
                    onSearch={(term) => applyFilters({ search: term })}
                    initialSearch={filters.search}
                    searchPlaceholder="Search contribution..."
                    maxSearchLength={30}
                    blockedSearchChars={BLOCKED_SEARCH_CHARS}
                    emptyMessage={isArchivedView ? 'No archived deductions for this employee.' : 'No deductions yet.'}
                    toolbar={
                        <div className="flex w-full flex-wrap gap-2">
                            <DateFilter
                                label="Filter by date processed"
                                min={dateBounds.min}
                                max={dateBounds.max}
                                value={filters.date}
                                onChange={(value) => applyFilters({ date: value })}
                            />
                            <ArchiveStatusFilter
                                label="Filter by archive status"
                                value={filters.status}
                                onChange={(value) => applyFilters({ status: value })}
                            />
                        </div>
                    }
                    columns={
                        [
                            { header: 'Pay period', cell: periodLabel },
                            { header: 'Contribution', cell: (deduction) => deduction.contribution_rate?.contribution_type ?? '—' },
                            { header: 'Amount', className: 'text-right', cell: (deduction) => peso(deduction.amount) },
                            { header: 'Date processed', cell: (deduction) => formatDate(deduction.created_at) },
                            {
                                header: 'Actions',
                                className: 'text-right',
                                cell: (deduction) => (
                                    <DropdownMenu>
                                        <DropdownMenuTrigger asChild>
                                            <Button variant="ghost" size="icon" aria-label={`Actions for deduction ${deduction.id}`}>
                                                <MoreHorizontal className="size-4" />
                                            </Button>
                                        </DropdownMenuTrigger>

                                        <DropdownMenuContent align="end">
                                            <DropdownMenuItem asChild>
                                                <Link href={route('payrolls.show', deduction.payroll_id)}>View payroll</Link>
                                            </DropdownMenuItem>
                                        </DropdownMenuContent>
                                    </DropdownMenu>
                                ),
                            },
                        ] satisfies DataTableColumn<Deduction>[]
                    }
                />

                <nav aria-label="Deductions pagination" className="flex flex-wrap justify-end gap-2">
                    {deductions.links.map((link, index) => {
                        const label = link.label.replace(/&laquo;|&raquo;/g, '').trim();

                        return link.url ? (
                            <Link
                                key={`${link.label}-${index}`}
                                href={link.url}
                                preserveScroll
                                className={`rounded-md border px-3 py-2 text-sm ${link.active ? 'bg-primary text-primary-foreground' : 'bg-background'}`}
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