export default function PageHeader({ eyebrow, title, description, actions }) {
    return (
        <div className="relative flex animate-fade-up flex-col gap-4 pb-6 sm:flex-row sm:items-end sm:justify-between">
            <div className="min-w-0">
                {eyebrow && (
                    <p className="flex items-center gap-2 text-[11px] font-bold uppercase tracking-[.18em] text-gold-500 dark:text-gold-300">
                        <span className="h-px w-6 bg-gradient-to-r from-gold-400 to-transparent" />{eyebrow}
                    </p>
                )}
                <h1 className="mt-2 break-words text-[1.7rem] font-extrabold leading-tight text-ink sm:text-[2rem]">{title}</h1>
                {description && <p className="mt-1.5 max-w-2xl text-sm text-muted">{description}</p>}
            </div>
            {actions && <div className="flex shrink-0 flex-wrap items-center gap-2">{actions}</div>}
            {/* Filet bleu nuit vers or sous l'en-tete */}
            <span aria-hidden="true" className="absolute inset-x-0 bottom-0 h-px bg-gradient-to-r from-brand-500/40 via-gold-400/50 to-transparent" />
        </div>
    );
}

export function HeaderStat({ value, label }) {
    return (
        <span className="inline-flex items-baseline gap-1.5 rounded-xl border border-line bg-surface px-3.5 py-2 text-sm shadow-sm">
            <span className="font-semibold text-ink">{value}</span>
            <span className="text-muted">{label}</span>
        </span>
    );
}

export function BackIcon() {
    return <svg className="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" strokeWidth="2"><path strokeLinecap="round" strokeLinejoin="round" d="m15 18-6-6 6-6" /></svg>;
}

export function PlusIcon() {
    return <svg className="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" strokeWidth="2.2"><path strokeLinecap="round" d="M12 5v14M5 12h14" /></svg>;
}
