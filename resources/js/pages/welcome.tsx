import AppLogoIcon from '@/components/app-logo-icon';
import AppearanceToggleDropdown from '@/components/appearance-dropdown';
import { Button } from '@/components/ui/button';
import { type SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';
import { cn } from '@/lib/utils';
import { ArrowRight, CalendarCheck, FileText, MessageSquarePlus, ShieldCheck, Star, Users } from 'lucide-react';

const GREEN = 'text-emerald-700 dark:text-[#1fe0a0]';

const highlights = [
    { icon: 'peso', title: 'Philippine Peso', text: 'Accurate & reliable payroll' },
    { icon: 'shield', title: 'SSS • PhilHealth • Pag-IBIG', text: 'Government contributions' },
    { icon: 'file', title: 'Payslips', text: 'Secure & accessible' },
];

const features = [
    { icon: Users, title: 'Employee Records', text: 'Keep your team’s information organized and up to date, all in one place.' },
    { icon: CalendarCheck, title: 'Attendance & Overtime', text: 'Log time in, time out and overtime for every work day.' },
    { icon: FileText, title: 'Payroll & Payslips', text: 'Process payroll, calculate deductions, and generate payslips with ease.' },
];

// Wala pa sa system: planado sa second semester
const comingSoon = ['Leave management', 'Holiday pay rules', 'Loans & cash advances', 'Income tax withholding', 'Exportable reports', 'Audit log', 'Roles & permissions'];

type ReviewItem = {
    id: number;
    name: string;
    rating: number;
    comment: string;
    created_at: string;
};

type WelcomeProps = {
    summary: {
        average: number;
        total: number;
        breakdown: { rating: number; total: number }[];
    };
    latest: ReviewItem[];
};

function Stars({ value, className }: { value: number; className?: string }) {
    return (
        <div className="flex items-center gap-0.5" aria-label={`${value} out of 5 stars`}>
            {[1, 2, 3, 4, 5].map((star) => (
                <Star key={star} className={cn('size-4', star <= Math.round(value) ? 'fill-amber-400 text-amber-400' : 'text-slate-300 dark:text-white/25', className)} />
            ))}
        </div>
    );
}

const formatDate = (value: string): string => new Date(value).toLocaleDateString('en-PH', { year: 'numeric', month: 'short', day: 'numeric' });

function HighlightIcon({ type }: { type: string }) {
    if (type === 'shield') return <ShieldCheck className="size-9 stroke-[1.5]" />;
    if (type === 'file') return <FileText className="size-9 stroke-[1.5]" />;
    return <span className="flex size-9 items-center justify-center rounded-full border-2 border-current text-lg leading-none font-semibold">₱</span>;
}

export default function Welcome({ summary, latest }: WelcomeProps) {
    const { auth, name } = usePage<SharedData>().props;
    const brand = name || 'BAYAN PAY';
    const [first, ...rest] = brand.split(' ');

    return (
        <div className="relative min-h-dvh overflow-hidden bg-white text-slate-950 dark:bg-[#03100c] dark:text-white">
            <Head title="Welcome" />

            {}
            <header className="relative z-20 border-b border-slate-200 bg-white/90 backdrop-blur dark:border-white/5 dark:bg-[#03100c]/80">
                <div className="mx-auto flex min-h-[78px] max-w-6xl flex-wrap items-center justify-between gap-x-4 gap-y-2 px-3 py-3 sm:px-6 md:flex-nowrap md:py-0">
                    <Link href="/" className="flex min-w-0 items-center gap-2 sm:gap-3">
                        <div className="flex size-9 shrink-0 items-center justify-center rounded-xl bg-[#1fe0a0] text-[#03100c] sm:size-10">
                            <AppLogoIcon className="size-6 fill-current" />
                        </div>
                        <span className="text-lg font-bold tracking-tight whitespace-nowrap sm:text-2xl">
                            {first} <span className={GREEN}>{rest.join(' ')}</span>
                        </span>
                    </Link>

                    <nav className="hidden h-full items-center gap-2 text-sm md:flex">
                        <a href="#platform" className="text-foreground relative flex h-full items-center px-5 font-medium">
                            Platform
                            <span className="absolute inset-x-0 bottom-0 h-[3px] rounded-full bg-[#1fe0a0]" />
                        </a>
                        <Link href="/time-clock" className="text-muted-foreground hover:text-foreground flex h-full items-center px-5">
                            Employee Clock-In
                        </Link>
                        <a href="#reviews" className="text-muted-foreground hover:text-foreground flex h-full items-center px-5">
                            Reviews
                        </a>
                        <Link href="/about" className="text-muted-foreground hover:text-foreground flex h-full items-center px-5">
                            About
                        </Link>
                    </nav>

                    <div className="flex w-full items-center justify-end gap-2 sm:gap-3 md:w-auto">
                        {auth.user ? (
                            <Button
                                className="h-9 rounded-full bg-gradient-to-r from-[#0fb582] to-[#16d79b] px-4 text-sm font-semibold text-white md:h-10 md:px-6"
                                asChild
                            >
                                <Link href="/dashboard">
                                    Dashboard <ArrowRight />
                                </Link>
                            </Button>
                        ) : (
                            <>
                                <Button
                                    className="h-9 rounded-full bg-gradient-to-r from-[#0fb582] to-[#16d79b] px-4 text-sm font-semibold whitespace-nowrap text-white md:h-10 md:px-6"
                                    asChild
                                >
                                    <Link href="/login">
                                        Log In <ArrowRight />
                                    </Link>
                                </Button>
                            </>
                        )}
                        <AppearanceToggleDropdown className="shrink-0" />
                    </div>
                </div>
            </header>

            {}
            <section className="relative">
                {}
                <div
                    aria-hidden
                    className="pointer-events-none absolute inset-0 bg-gradient-to-br from-emerald-50 via-white to-emerald-100 dark:hidden"
                />
                <div
                    aria-hidden
                    className="pointer-events-none absolute inset-0 hidden dark:block"
                    style={{
                        backgroundImage:
                            'radial-gradient(700px circle at 0% 45%, rgba(16,185,129,0.28), transparent 60%), radial-gradient(900px circle at 85% 40%, rgba(6,95,70,0.55), transparent 65%), linear-gradient(180deg, #03140f 0%, #02221a 100%)',
                    }}
                />

                {}
                <svg
                    aria-hidden
                    viewBox="0 0 700 560"
                    className="pointer-events-none absolute top-0 right-0 hidden h-full w-[58%] dark:lg:block"
                    preserveAspectRatio="xMaxYMid slice"
                >
                    <defs>
                        <linearGradient id="blob" x1="0" y1="0" x2="1" y2="1">
                            <stop offset="0%" stopColor="#0b7a56" stopOpacity="0.85" />
                            <stop offset="100%" stopColor="#03281d" stopOpacity="0.2" />
                        </linearGradient>
                        <linearGradient id="arc" x1="0" y1="1" x2="1" y2="0">
                            <stop offset="0%" stopColor="#1fe0a0" stopOpacity="0" />
                            <stop offset="60%" stopColor="#1fe0a0" stopOpacity="0.7" />
                            <stop offset="100%" stopColor="#1fe0a0" stopOpacity="0.2" />
                        </linearGradient>
                    </defs>
                    <path d="M470 150 C560 130 640 140 650 210 C660 270 600 300 540 300 L480 300 Z" fill="url(#blob)" />
                    <path d="M330 300 C420 270 560 270 610 330 C660 400 600 470 520 480 L400 480 Z" fill="url(#blob)" />
                    <path d="M380 130 C250 190 180 330 200 480" fill="none" stroke="url(#arc)" strokeWidth="1.4" />
                    <path d="M520 20 C380 80 260 230 240 420 C236 470 250 520 270 560" fill="none" stroke="url(#arc)" strokeWidth="1.4" />
                    <path d="M390 150 C480 190 560 230 610 260" fill="none" stroke="url(#arc)" strokeWidth="1.2" />
                    <path d="M700 330 C650 420 600 500 520 560" fill="none" stroke="url(#arc)" strokeWidth="1.4" />
                </svg>

                <div id="platform" className="relative mx-auto max-w-6xl px-6 pt-14 pb-16">
                    <span className="inline-flex items-center gap-2.5 rounded-full border border-emerald-700/25 bg-emerald-700/5 px-4 py-1.5 text-sm text-emerald-800 dark:border-[#1fe0a0]/40 dark:bg-[#04130e]/60 dark:text-[#5af0bd]">
                        <span className="size-2 rounded-full bg-[#1fe0a0]" />
                        Payroll System
                    </span>

                    <h1 className="mt-7 text-5xl leading-[1.08] font-bold tracking-tight sm:text-7xl">
                        Payroll made simple,
                        <br />
                        <span className={GREEN}>for a stronger team.</span>
                    </h1>

                    <p className="mt-7 max-w-xl text-lg leading-relaxed text-slate-600 dark:text-white/85">
                        {brand} is made for small workplaces and facilities. It keeps employee records, attendance, and payroll in one simple, easy-to-use place.
                    </p>

                    <div className="mt-8 flex flex-wrap gap-4">
                        {auth.user ? (
                            <Button
                                size="lg"
                                className="h-12 rounded-full bg-gradient-to-r from-[#0fb582] to-[#16d79b] px-8 font-semibold text-white"
                                asChild
                            >
                                <Link href="/dashboard">
                                    Go to Dashboard <ArrowRight />
                                </Link>
                            </Button>
                        ) : (
                            <Button
                                size="lg"
                                className="h-12 rounded-full bg-gradient-to-r from-[#0fb582] to-[#16d79b] px-8 font-semibold text-white"
                                asChild
                            >
                                <Link href="/register">
                                    Get Started <ArrowRight />
                                </Link>
                            </Button>
                        )}
                    </div>

                    <div className="mt-12 flex flex-wrap items-center gap-y-6">
                        {highlights.map((item, i) => (
                            <div
                                key={item.title}
                                className={`flex items-center gap-3 pr-8 ${i > 0 ? 'border-l border-slate-300 pl-8 dark:border-white/15' : ''}`}
                            >
                                <span className={GREEN}>
                                    <HighlightIcon type={item.icon} />
                                </span>
                                <div>
                                    <p className="text-sm font-medium">{item.title}</p>
                                    <p className="text-xs text-slate-500 dark:text-white/60">{item.text}</p>
                                </div>
                            </div>
                        ))}
                    </div>
                </div>
            </section>

            {}
            <section id="features" className="relative mx-auto max-w-6xl px-6 py-16">
                <div className="flex items-center justify-center gap-4 text-xs font-medium tracking-[0.2em] text-slate-600 dark:text-white/80">
                    <span className="h-px w-8 bg-[#1fe0a0]" />
                    OUR FEATURES
                    <span className="h-px w-8 bg-[#1fe0a0]" />
                </div>
                <h2 className="mt-5 text-center text-3xl leading-tight font-bold sm:text-4xl">
                    Simple on purpose,
                    <br />
                    <span className={GREEN}>easy for small teams.</span>
                </h2>

                <div className="mt-12 grid gap-5 md:grid-cols-3">
                    {features.map((feature) => (
                        <div
                            key={feature.title}
                            className="flex items-center gap-5 rounded-xl border border-emerald-800/15 bg-emerald-50/70 p-5 dark:border-[#1fe0a0]/30 dark:bg-[#041a13]/60"
                        >
                            <div className="flex size-[70px] shrink-0 items-center justify-center rounded-2xl bg-[#0a3b2c] text-[#1fe0a0]">
                                <feature.icon className="size-8" />
                            </div>
                            <div className="min-w-0 flex-1">
                                <h3 className="text-lg font-semibold">{feature.title}</h3>
                                <p className="text-muted-foreground mt-1 text-sm leading-relaxed">{feature.text}</p>
                            </div>
                        </div>
                    ))}
                </div>
            </section>

            {}
            <section id="clock-in" className="relative mx-auto max-w-6xl px-6 pb-20">
                <div className="flex items-center justify-center gap-4 text-xs font-medium tracking-[0.2em] text-slate-600 dark:text-white/80">
                    <span className="h-px w-8 bg-[#1fe0a0]" />
                    EMPLOYEE CLOCK-IN
                    <span className="h-px w-8 bg-[#1fe0a0]" />
                </div>
                <h2 className="mt-5 text-center text-3xl font-bold sm:text-4xl">
                    Record your workday with <span className={GREEN}>Employee Clock-In.</span>
                </h2>
                <p className="text-muted-foreground mx-auto mt-4 max-w-xl text-center text-sm leading-relaxed">
                    Clock in and out using your full name and six-digit PIN. Each employee can record one time-in and one time-out per workday.
                </p>
            </section>

            {}
            <section className="relative mx-auto max-w-6xl px-6 pb-20">
                <div className="flex items-center justify-center gap-4 text-xs font-medium tracking-[0.2em] text-slate-600 dark:text-white/80">
                    <span className="h-px w-8 bg-[#1fe0a0]" />
                    COMING SOON
                    <span className="h-px w-8 bg-[#1fe0a0]" />
                </div>
                <h2 className="mt-5 text-center text-3xl font-bold sm:text-4xl">
                    More features, <span className={GREEN}>coming next semester.</span>
                </h2>
                <p className="text-muted-foreground mx-auto mt-4 max-w-2xl text-center text-sm leading-relaxed">
                    We kept the system simple on purpose, so small teams can start using it right away. These features are not available yet, and we plan to add them in
                    the second semester.
                </p>
                <ul className="mt-8 flex flex-wrap justify-center gap-3">
                    {comingSoon.map((item) => (
                        <li
                            key={item}
                            className="rounded-full border border-emerald-800/15 bg-emerald-50/70 px-4 py-2 text-sm dark:border-[#1fe0a0]/30 dark:bg-[#041a13]/60"
                        >
                            {item}
                        </li>
                    ))}
                </ul>
            </section>

            {}
            <section id="reviews" className="relative mx-auto max-w-6xl px-6 pb-20">
                <div className="flex items-center justify-center gap-4 text-xs font-medium tracking-[0.2em] text-slate-600 dark:text-white/80">
                    <span className="h-px w-8 bg-[#1fe0a0]" />
                    REVIEWS
                    <span className="h-px w-8 bg-[#1fe0a0]" />
                </div>
                <h2 className="mt-5 text-center text-3xl font-bold sm:text-4xl">
                    What our users <span className={GREEN}>say.</span>
                </h2>

                <div className="mt-10 grid gap-6 md:grid-cols-[320px_1fr]">
                    <div className="flex flex-col gap-5 rounded-xl border border-emerald-800/15 bg-emerald-50/70 p-6 dark:border-[#1fe0a0]/30 dark:bg-[#041a13]/60">
                        <div className="flex items-end gap-3">
                            <span className="text-5xl leading-none font-bold">{summary.total > 0 ? summary.average.toFixed(1) : '–'}</span>
                            <span className="text-muted-foreground pb-1 text-sm">out of 5</span>
                        </div>
                        <Stars value={summary.average} className="size-5" />
                        <p className="text-muted-foreground text-sm">
                            {summary.total} {summary.total === 1 ? 'review' : 'reviews'}
                        </p>

                        <div className="space-y-2">
                            {summary.breakdown.map((row) => (
                                <div key={row.rating} className="flex items-center gap-3 text-xs">
                                    <span className="w-6 shrink-0">{row.rating} ★</span>
                                    <div className="h-2 flex-1 overflow-hidden rounded-full bg-slate-200 dark:bg-white/10">
                                        <div className="h-full rounded-full bg-amber-400" style={{ width: `${summary.total > 0 ? (row.total / summary.total) * 100 : 0}%` }} />
                                    </div>
                                    <span className="text-muted-foreground w-6 shrink-0 text-right">{row.total}</span>
                                </div>
                            ))}
                        </div>

                        <Button className="mt-1 h-10 w-full rounded-full bg-emerald-700 font-semibold text-white hover:bg-emerald-800 dark:bg-emerald-600 dark:hover:bg-emerald-500" asChild>
                            <Link href="/reviews/create">
                                <MessageSquarePlus /> Write a review
                            </Link>
                        </Button>
                    </div>

                    {latest.length > 0 ? (
                        <div className="grid content-start gap-4 sm:grid-cols-2">
                            {latest.map((review) => (
                                <article
                                    key={review.id}
                                    className="flex flex-col gap-3 rounded-xl border border-emerald-800/15 bg-white p-5 dark:border-[#1fe0a0]/20 dark:bg-[#07130f]"
                                >
                                    <div className="flex items-center justify-between gap-3">
                                        <Stars value={review.rating} />
                                        <time className="text-muted-foreground text-xs">{formatDate(review.created_at)}</time>
                                    </div>
                                    <p className="text-sm leading-relaxed break-words">{review.comment}</p>
                                    <p className={cn('mt-auto text-sm font-semibold', GREEN)}>{review.name}</p>
                                </article>
                            ))}
                        </div>
                    ) : (
                        <div className="text-muted-foreground flex items-center justify-center rounded-xl border border-dashed border-emerald-800/20 p-10 text-center text-sm dark:border-[#1fe0a0]/20">
                            No reviews yet. Be the first to share your thoughts!
                        </div>
                    )}
                </div>
            </section>

            {}
            <section className="relative mx-auto max-w-6xl px-6 pb-20">
                <div className="flex flex-col items-center gap-5 rounded-3xl border border-emerald-800/20 bg-gradient-to-br from-emerald-50 via-emerald-100 to-emerald-200 px-6 py-14 text-center dark:border-[#1fe0a0]/30 dark:from-[#04281d] dark:via-[#06553d] dark:to-[#0a8f69]">
                    <h2 className="max-w-xl text-3xl font-bold">Ready for a calmer pay cycle?</h2>

                    <Button
                        size="lg"
                        className="h-12 rounded-full bg-emerald-700 px-8 font-semibold text-white hover:bg-emerald-800 dark:bg-white dark:text-emerald-900 dark:hover:bg-white/90"
                        asChild
                    >
                        <Link href={auth.user ? '/dashboard' : '/register'}>{auth.user ? 'Open Dashboard' : 'Create Your Account'}</Link>
                    </Button>
                </div>
            </section>

            <footer className="text-muted-foreground relative border-t border-slate-200 py-6 text-center text-xs dark:border-white/5">
                © {new Date().getFullYear()} {brand}
            </footer>
        </div>
    );
}