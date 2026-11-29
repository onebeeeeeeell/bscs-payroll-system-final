import AppearanceToggleDropdown from '@/components/appearance-dropdown';
import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { useState } from 'react';

const GREEN = 'text-emerald-700 dark:text-[#1fe0a0]';

const tools = ['Laravel', 'React', 'Inertia', 'TypeScript', 'PostgreSQL', 'Tailwind CSS'];

type Member = {
    name: string;
    photo: string;
    role: string;
    details: string;
};

type Props = {
    course: string;
    members: Member[];
};

// Unang letra ng una at huling pangalan, para sa kapag wala pa o hindi ma-load ang photo
const initials = (name: string): string => {
    const words = name.split(' ').filter(Boolean);

    return `${words[0]?.[0] ?? ''}${words.length > 1 ? words[words.length - 1][0] : ''}`.toUpperCase();
};

function MemberPhoto({ member }: { member: Member }) {
    const [failed, setFailed] = useState(false);

    return failed ? (
        <div
            aria-hidden="true"
            className="flex size-28 items-center justify-center rounded-full bg-emerald-100 text-3xl font-bold text-emerald-800 dark:bg-[#0b2a20] dark:text-[#1fe0a0]"
        >
            {initials(member.name)}
        </div>
    ) : (
        <img
            src={`/imgs/team/${member.photo}`}
            alt={member.name}
            width={112}
            height={112}
            loading="lazy"
            onError={() => setFailed(true)}
            className="size-28 rounded-full border-2 border-[#1fe0a0]/60 object-cover"
        />
    );
}

export default function About({ course, members }: Props) {
    return (
        <div className="min-h-dvh bg-gradient-to-br from-emerald-50 via-white to-emerald-100 text-slate-950 dark:from-[#03140f] dark:via-[#02221a] dark:to-[#03100c] dark:text-white">
            <Head title="About" />

            <header className="mx-auto flex max-w-6xl items-center justify-between gap-3 px-6 py-5">
                <Link href="/" className="text-muted-foreground hover:text-foreground inline-flex items-center gap-2 text-sm">
                    <ArrowLeft className="size-4" />
                    Back to home
                </Link>
                <AppearanceToggleDropdown className="shrink-0" />
            </header>

            <main className="mx-auto max-w-6xl px-6 pb-20">
                <div className="flex items-center justify-center gap-4 text-xs font-medium tracking-[0.2em] text-slate-600 dark:text-white/80">
                    <span className="h-px w-8 bg-[#1fe0a0]" />
                    ABOUT US
                    <span className="h-px w-8 bg-[#1fe0a0]" />
                </div>
                <h1 className="mt-5 text-center text-3xl font-bold sm:text-5xl">
                    Meet the <span className={GREEN}>team.</span>
                </h1>
                <p className="text-muted-foreground mx-auto mt-4 max-w-2xl text-center text-sm leading-relaxed sm:text-base">
                    Four {course} students who built this payroll system as a Software Engineering project.
                </p>

                <ul className="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                    {members.map((member) => (
                        <li
                            key={member.name}
                            className="flex flex-col items-center gap-4 rounded-2xl border border-emerald-800/15 bg-white p-6 text-center shadow-sm dark:border-[#1fe0a0]/25 dark:bg-[#07130f]"
                        >
                            <MemberPhoto member={member} />
                            <div>
                                <h2 className="text-lg font-semibold">{member.name}</h2>
                                <p className="text-muted-foreground text-xs">{course}</p>
                            </div>
                            <p className={`text-sm font-medium ${GREEN}`}>{member.role}</p>
                            <p className="text-muted-foreground text-sm leading-relaxed">{member.details}</p>
                        </li>
                    ))}
                </ul>

                <section className="mx-auto mt-16 max-w-3xl text-center">
                    <h2 className="text-2xl font-bold">
                        About the <span className={GREEN}>project.</span>
                    </h2>
                    <p className="text-muted-foreground mt-4 text-sm leading-relaxed sm:text-base">
                        This system is made for small workplaces and facilities. We kept it simple on purpose, so it is easy to learn and friendly to use. More features are
                        planned for the second semester.
                    </p>
                    <ul className="mt-6 flex flex-wrap justify-center gap-3" aria-label="Tools we used">
                        {tools.map((tool) => (
                            <li
                                key={tool}
                                className="rounded-full border border-emerald-800/15 bg-emerald-50/70 px-4 py-2 text-sm dark:border-[#1fe0a0]/30 dark:bg-[#041a13]/60"
                            >
                                {tool}
                            </li>
                        ))}
                    </ul>
                </section>
            </main>
        </div>
    );
}