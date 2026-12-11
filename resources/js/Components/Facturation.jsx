import InputError from '@/Components/InputError';
import Modal from '@/Components/Modal';
import { inputClass } from '@/Components/FormKit';
import { Combobox, ComboboxButton, ComboboxInput, ComboboxOption, ComboboxOptions } from '@headlessui/react';
import { Link, usePage } from '@inertiajs/react';
import { useEffect, useMemo, useRef, useState } from 'react';

// Etapes du circuit, dans l'ordre (miroir de App\Enums\StatutFacture).
export const STATUTS = {
    recue: { label: 'Reçue', tone: 'slate' },
    verifiee: { label: 'Vérifiée', tone: 'sky' },
    transmise: { label: 'Transmise aux finances', tone: 'amber' },
    engagee: { label: 'Engagée', tone: 'violet' },
    visee: { label: 'Visée par le CF', tone: 'teal' },
    rejetee: { label: 'Retournée par les finances', tone: 'red' },
    mandatee: { label: 'Mandatée', tone: 'indigo' },
    payee: { label: 'Payée', tone: 'emerald' },
};

const TONES = {
    slate: 'bg-slate-100 text-slate-700 ring-slate-200 dark:bg-slate-500/15 dark:text-slate-200 dark:ring-slate-500/30',
    sky: 'bg-sky-50 text-sky-800 ring-sky-200 dark:bg-sky-500/15 dark:text-sky-200 dark:ring-sky-500/30',
    violet: 'bg-violet-50 text-violet-800 ring-violet-200 dark:bg-violet-500/15 dark:text-violet-200 dark:ring-violet-500/30',
    amber: 'bg-amber-50 text-amber-800 ring-amber-200 dark:bg-amber-500/15 dark:text-amber-200 dark:ring-amber-500/30',
    teal: 'bg-teal-50 text-teal-800 ring-teal-200 dark:bg-teal-500/15 dark:text-teal-200 dark:ring-teal-500/30',
    red: 'bg-red-50 text-red-700 ring-red-200 dark:bg-red-500/15 dark:text-red-200 dark:ring-red-500/30',
    indigo: 'bg-indigo-50 text-indigo-800 ring-indigo-200 dark:bg-indigo-500/15 dark:text-indigo-200 dark:ring-indigo-500/30',
    emerald: 'bg-emerald-50 text-emerald-800 ring-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-200 dark:ring-emerald-500/30',
};

export const DOTS = { slate: 'bg-slate-400', sky: 'bg-sky-500', violet: 'bg-violet-500', amber: 'bg-amber-500', teal: 'bg-teal-500', red: 'bg-red-500', indigo: 'bg-indigo-500', emerald: 'bg-emerald-500' };

export function StatutBadge({ statut, className = '' }) {
    const info = STATUTS[statut] ?? { label: statut, tone: 'slate' };
    return <span className={`inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset ${TONES[info.tone]} ${className}`}><span className={`h-1.5 w-1.5 rounded-full ${DOTS[info.tone]} shadow-[0_0_0_3px_rgb(255_255_255/.6)] dark:shadow-none`} />{info.label}</span>;
}

const moneyFormat = new Intl.NumberFormat('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const numberFormat = new Intl.NumberFormat('fr-FR');

/** 1 234 567,89 DA */
export function money(value, suffix = ' DA') {
    return value === null || value === undefined || value === '' ? '—' : `${moneyFormat.format(Number(value))}${suffix}`;
}

/** Montant court pour les cartes : 1,2 M DA, 850 k DA. */
export function moneyShort(value) {
    const n = Number(value) || 0;
    if (Math.abs(n) >= 1e9) return `${(n / 1e9).toLocaleString('fr-FR', { maximumFractionDigits: 2 })} Md DA`;
    if (Math.abs(n) >= 1e6) return `${(n / 1e6).toLocaleString('fr-FR', { maximumFractionDigits: 2 })} M DA`;
    if (Math.abs(n) >= 1e4) return `${(n / 1e3).toLocaleString('fr-FR', { maximumFractionDigits: 0 })} k DA`;
    return money(n);
}

export const formatNumber = (value) => numberFormat.format(Number(value) || 0);

/** 31/12/2026 */
export function shortDate(value) {
    if (!value) return '—';
    const match = String(value).match(/^(\d{4})-(\d{2})-(\d{2})/);
    return match ? `${match[3]}/${match[2]}/${match[1]}` : value;
}

export function dateTime(value) {
    if (!value) return '—';
    const date = new Date(value);
    return Number.isNaN(date.getTime()) ? value : new Intl.DateTimeFormat('fr-FR', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }).format(date);
}

export function can(permission) {
    return (usePage().props.auth.user.permissions || []).includes(permission);
}

export function usePermissions() {
    const permissions = usePage().props.auth.user.permissions || [];
    return (permission) => permissions.includes(permission);
}

/** Messages de succes et d'erreur renvoyes par le serveur, et erreur du circuit. */
export function Flash() {
    const { flash = {}, errors = {} } = usePage().props;
    const error = flash.error || errors.circuit;
    return <>
        {flash.success && (
            <div className="flex animate-slide-down items-center gap-3 rounded-2xl border border-emerald-200 bg-gradient-to-r from-emerald-50 to-surface px-5 py-3.5 text-sm font-semibold text-emerald-800 shadow-card dark:border-emerald-800/70 dark:from-emerald-950 dark:to-surface dark:text-emerald-200">
                <span className="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-emerald-500 text-white shadow-[0_0_0_4px_rgb(16_185_129/.15)]"><Svg className="h-4 w-4">{icons.check}</Svg></span>{flash.success}
            </div>
        )}
        {error && (
            <div role="alert" className="flex animate-slide-down items-center gap-3 rounded-2xl border border-red-200 bg-gradient-to-r from-red-50 to-surface px-5 py-3.5 text-sm font-semibold text-red-800 shadow-card dark:border-red-800/70 dark:from-red-950 dark:to-surface dark:text-red-200">
                <span className="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-red-500 font-display text-sm font-extrabold text-white shadow-[0_0_0_4px_rgb(239_68_68/.15)]">!</span>{error}
            </div>
        )}
    </>;
}

export function Card({ title, subtitle, actions, children, padded = true, className = '' }) {
    return (
        <section className={`surface-card overflow-hidden ${className}`}>
            {(title || actions) && (
                <header className="flex flex-wrap items-center justify-between gap-3 border-b border-line/80 bg-gradient-to-b from-subtle/50 to-transparent px-5 py-4">
                    <div className="min-w-0">
                        {title && <h2 className="text-base font-bold text-ink">{title}</h2>}
                        {subtitle && <p className="mt-0.5 text-xs text-muted">{subtitle}</p>}
                    </div>
                    {actions && <div className="flex flex-wrap items-center gap-2">{actions}</div>}
                </header>
            )}
            <div className={padded ? 'p-5' : ''}>{children}</div>
        </section>
    );
}

export function Stat({ label, value, detail, tone = 'text-ink', href }) {
    const content = <>
        <p className="text-[11px] font-bold uppercase tracking-[.14em] text-muted">{label}</p>
        <p className={`mt-2 font-display text-2xl font-extrabold tabular-nums ${tone}`}>{value}</p>
        {detail && <p className="mt-1 text-xs text-muted">{detail}</p>}
    </>;
    const className = 'surface-card block p-5';
    return href ? <Link href={href} className={`${className} lift`}>{content}</Link> : <div className={className}>{content}</div>;
}

/** Compte de 0 jusqu'a la valeur (une fois, a l'affichage), avec une fin qui ralentit. */
export function useCountUp(target, duration = 1100) {
    const [value, setValue] = useState(0);
    useEffect(() => {
        const to = Number(target) || 0;
        if (window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) { setValue(to); return undefined; }
        let frame;
        const start = performance.now();
        const tick = (now) => {
            const progress = Math.min(1, (now - start) / duration);
            setValue(to * (1 - (1 - progress) ** 4));
            if (progress < 1) frame = requestAnimationFrame(tick);
        };
        frame = requestAnimationFrame(tick);
        return () => cancelAnimationFrame(frame);
    }, [target, duration]);
    return value;
}

/** Nombre anime : format(valeur) est applique a chaque image (formatNumber, moneyShort...). */
export function AnimatedNumber({ value, format = formatNumber, duration }) {
    const current = useCountUp(value, duration);
    return <>{format(Number.isInteger(Number(value)) && format === formatNumber ? Math.round(current) : current)}</>;
}

export function Empty({ title, children, action }) {
    return (
        <div className="px-6 py-14 text-center">
            <span className="relative mx-auto grid h-16 w-16 animate-float place-items-center rounded-3xl bg-gradient-to-br from-brand-50 to-subtle text-brand-600 shadow-card ring-1 ring-line dark:from-brand-500/15 dark:to-subtle dark:text-brand-300">
                <span className="absolute -right-1 -top-1 h-3 w-3 rounded-full bg-gold-400 shadow-glow" />
                <svg className="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" strokeWidth="1.7"><path strokeLinecap="round" strokeLinejoin="round" d="M6 3h12v18l-3-2-3 2-3-2-3 2V3Z M9 8h6M9 12h6" /></svg>
            </span>
            <p className="mt-5 font-display text-base font-bold text-ink">{title}</p>
            {children && <p className="mt-1 text-sm text-muted">{children}</p>}
            {action && <div className="mt-5 flex justify-center">{action}</div>}
        </div>
    );
}

export function Pagination({ page, label = 'éléments' }) {
    if (!page || page.last_page <= 1) return null;
    return (
        <div className="flex flex-col items-center justify-between gap-3 sm:flex-row">
            <p className="text-sm text-muted">{formatNumber(page.from)} à {formatNumber(page.to)} sur {formatNumber(page.total)} {label}</p>
            <div className="flex flex-wrap gap-1.5">
                {page.links.map((link, index) => (
                    <Link key={`${link.label}-${index}`} href={link.url || '#'} preserveScroll preserveState
                        className={`rounded-lg px-3 py-1.5 text-sm font-semibold transition ${link.active ? 'bg-gradient-to-b from-brand-600 to-brand-800 text-white shadow-brand' : link.url ? 'bg-surface text-ink ring-1 ring-line hover:-translate-y-px hover:ring-brand-300' : 'pointer-events-none text-muted/50'}`}
                        dangerouslySetInnerHTML={{ __html: link.label }} />
                ))}
            </div>
        </div>
    );
}

export const selectClass = 'form-select w-full rounded-xl border-line bg-canvas py-2.5 text-sm text-ink focus:border-brand-500 focus:ring-brand-500';
export const inputSmall = 'w-full rounded-xl border-line bg-canvas px-3 py-2.5 text-sm text-ink placeholder:text-muted/70 focus:border-brand-500 focus:ring-brand-500';

/**
 * Liste deroulante avec recherche pour une liste deja chargee (services, imputations, marches...).
 * describe(item) -> [code, libelle].
 */
export function Picker({ id, items, value, onChange, error, placeholder = 'Rechercher...', describe, emptyLabel = 'Aucun résultat.' }) {
    const [query, setQuery] = useState('');
    const selected = items.find((item) => String(item.id) === String(value)) || null;
    const filtered = useMemo(() => {
        const term = query.trim().toLowerCase();
        return (term ? items.filter((item) => describe(item).join(' ').toLowerCase().includes(term)) : items).slice(0, 60);
    }, [query, items, describe]);

    return (
        <Combobox value={selected} onChange={(item) => onChange(item?.id ?? '')} onClose={() => setQuery('')} immediate>
            <div className="relative">
                <ComboboxInput id={id} className={`${inputClass(error)} pr-16`} placeholder={placeholder} autoComplete="off"
                    displayValue={(item) => (item ? describe(item).filter(Boolean).join(' · ') : '')} onChange={(event) => setQuery(event.target.value)} />
                <div className="absolute inset-y-0 right-0 flex items-center gap-0.5 pr-2">
                    {selected && <button type="button" onClick={() => onChange('')} className="grid h-7 w-7 place-items-center rounded-lg text-muted hover:bg-subtle hover:text-ink" aria-label="Retirer"><svg className="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" strokeWidth="2"><path strokeLinecap="round" d="m6 6 12 12M18 6 6 18" /></svg></button>}
                    <ComboboxButton className="grid h-7 w-7 place-items-center rounded-lg text-muted hover:bg-subtle hover:text-ink"><svg className="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" strokeWidth="2"><path strokeLinecap="round" strokeLinejoin="round" d="m8 9 4-4 4 4M16 15l-4 4-4-4" /></svg></ComboboxButton>
                </div>
            </div>
            <ComboboxOptions anchor="bottom start" className="z-50 mt-1 max-h-72 w-[var(--input-width)] overflow-y-auto rounded-xl border border-line bg-surface p-1 shadow-xl empty:invisible">
                {filtered.length === 0 ? <div className="px-3 py-2.5 text-sm text-muted">{emptyLabel}</div> : filtered.map((item) => {
                    const [code, libelle] = describe(item);
                    return (
                        <ComboboxOption key={item.id} value={item} className="flex cursor-pointer items-center gap-3 rounded-lg px-3 py-2 text-sm text-ink data-[focus]:bg-subtle">
                            {code && <span className="shrink-0 font-mono text-xs text-muted">{code}</span>}
                            <span className="flex-1 truncate">{libelle}</span>
                        </ComboboxOption>
                    );
                })}
            </ComboboxOptions>
        </Combobox>
    );
}

/**
 * Recherche d'un fournisseur (code, nom, NIF) avec creation rapide sans quitter le formulaire.
 * Sans saisie, la liste propose les fournisseurs des dernieres factures.
 */
export function FournisseurPicker({ value, initial = null, onChange, error, canCreate }) {
    const [selected, setSelected] = useState(initial);
    const [query, setQuery] = useState('');
    const [results, setResults] = useState([]);
    const [recents, setRecents] = useState(null);
    const [loading, setLoading] = useState(false);
    const [creating, setCreating] = useState(null);
    const request = useRef(0);

    useEffect(() => { if (!value) setSelected(null); }, [value]);
    useEffect(() => {
        const term = query.trim();
        if (term === '') { setResults([]); setLoading(false); return undefined; }
        const id = ++request.current;
        setLoading(true);
        const timer = setTimeout(() => {
            window.axios.get(route('fournisseurs.search'), { params: { q: term } })
                .then(({ data }) => { if (id === request.current) setResults(data); })
                .finally(() => { if (id === request.current) setLoading(false); });
        }, 250);
        return () => clearTimeout(timer);
    }, [query]);
    const chargerRecents = () => {
        if (recents !== null) return;
        setRecents([]);
        window.axios.get(route('fournisseurs.search')).then(({ data }) => setRecents(data)).catch(() => setRecents(null));
    };

    const choose = (fournisseur) => {
        if (fournisseur === 'creer') { setCreating({ code: '', raison_sociale: query.trim(), nif: '', telephone: '' }); return; }
        setSelected(fournisseur);
        onChange(fournisseur?.id ?? '');
    };
    const vide = query.trim() === '';
    const liste = vide ? (recents ?? []) : results;

    return (
        <>
            <div className="flex gap-2">
                <div className="min-w-0 flex-1">
                    <Combobox value={selected} onChange={choose} onClose={() => setQuery('')} immediate by={(a, b) => (a && b && typeof a === 'object' && typeof b === 'object' ? a.id === b.id : a === b)}>
                        <div className="relative">
                            <ComboboxInput id="fournisseur_id" className={`${inputClass(error)} pr-10`} placeholder="Rechercher par nom, code ou NIF..." autoComplete="off" onFocus={chargerRecents}
                                displayValue={(fournisseur) => (fournisseur ? `${fournisseur.raison_sociale} · ${fournisseur.code}` : '')} onChange={(event) => setQuery(event.target.value)} />
                            {loading && <span className="absolute inset-y-0 right-3 flex items-center"><svg className="h-4 w-4 animate-spin text-muted" fill="none" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="3" className="opacity-25" /><path fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4Z" /></svg></span>}
                        </div>
                        <ComboboxOptions anchor="bottom start" className="z-50 mt-1 max-h-80 w-[var(--input-width)] overflow-y-auto rounded-xl border border-line bg-surface p-1 shadow-xl empty:invisible">
                            {vide && liste.length > 0 && <div className="px-3 pb-1 pt-2 text-[11px] font-semibold uppercase tracking-wider text-muted">Récemment utilisés</div>}
                            {liste.map((fournisseur) => (
                                <ComboboxOption key={fournisseur.id} value={fournisseur} className="flex cursor-pointer items-center gap-3 rounded-lg px-3 py-2 text-sm text-ink data-[focus]:bg-subtle">
                                    <span className="w-16 shrink-0 font-mono text-xs text-muted">{fournisseur.code}</span>
                                    <span className="flex-1 truncate">{fournisseur.raison_sociale}</span>
                                    {fournisseur.nif && <span className="shrink-0 text-xs text-muted">NIF {fournisseur.nif}</span>}
                                </ComboboxOption>
                            ))}
                            {!vide && !loading && results.length === 0 && <div className="px-3 py-2.5 text-sm text-muted">Aucun fournisseur trouvé.</div>}
                            {canCreate && !vide && !loading && (
                                <ComboboxOption value="creer" className="mt-1 flex cursor-pointer items-center gap-2 rounded-lg border-t border-line px-3 py-2.5 text-sm font-semibold text-brand-700 data-[focus]:bg-brand-50 dark:text-brand-300 dark:data-[focus]:bg-brand-500/10">
                                    + Créer le fournisseur « {query.trim()} »
                                </ComboboxOption>
                            )}
                        </ComboboxOptions>
                    </Combobox>
                </div>
                {canCreate && (
                    <button type="button" onClick={() => setCreating({ code: '', raison_sociale: '', nif: '', telephone: '' })} className="btn-secondary shrink-0" title="Ajouter un nouveau fournisseur sans quitter la facture">
                        <svg className="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" strokeWidth="2"><path strokeLinecap="round" d="M12 5v14M5 12h14" /></svg>
                        <span className="hidden sm:inline">Nouveau</span>
                    </button>
                )}
            </div>
            {creating && <QuickFournisseur initial={creating} onClose={() => setCreating(null)} onCreated={(fournisseur) => { setCreating(null); setRecents(null); choose(fournisseur); }} />}
        </>
    );
}

function QuickFournisseur({ initial, onClose, onCreated }) {
    const [data, setData] = useState(initial);
    const [errors, setErrors] = useState({});
    const [processing, setProcessing] = useState(false);
    const [codePropose, setCodePropose] = useState('');
    const [proches, setProches] = useState([]);

    useEffect(() => {
        window.axios.get(route('fournisseurs.prochain-code')).then(({ data: reponse }) => setCodePropose(reponse.code)).catch(() => {});
    }, []);
    // Avant de creer, signale les fournisseurs qui existent deja sous un nom ou un NIF proche.
    useEffect(() => {
        const terme = data.nif.trim().length >= 4 ? data.nif.trim() : data.raison_sociale.trim();
        if (terme.length < 3) { setProches([]); return undefined; }
        const timer = setTimeout(() => {
            window.axios.get(route('fournisseurs.search'), { params: { q: terme } }).then(({ data: liste }) => setProches(liste.slice(0, 4))).catch(() => {});
        }, 300);
        return () => clearTimeout(timer);
    }, [data.raison_sociale, data.nif]);

    const submit = (event) => {
        event.preventDefault();
        event.stopPropagation();
        setProcessing(true);
        window.axios.post(route('fournisseurs.quick'), data)
            .then(({ data: fournisseur }) => onCreated(fournisseur))
            .catch((error) => setErrors(Object.fromEntries(Object.entries(error.response?.data?.errors || { code: ['Création impossible.'] }).map(([key, messages]) => [key, messages[0]]))))
            .finally(() => setProcessing(false));
    };
    const field = (name, label, props = {}, hint = null) => (
        <label className="block text-sm font-medium text-ink">
            {label}
            <input value={data[name]} onChange={(event) => setData({ ...data, [name]: event.target.value })} className={`mt-1.5 ${inputClass(errors[name])}`} {...props} />
            {hint && !errors[name] && <span className="mt-1 block text-xs font-normal text-muted">{hint}</span>}
            <InputError message={errors[name]} className="mt-1" />
        </label>
    );

    return (
        <Modal show onClose={onClose} maxWidth="lg">
            <form onSubmit={submit} className="space-y-4 p-6">
                <div>
                    <h2 className="text-lg font-semibold text-ink">Nouveau fournisseur</h2>
                    <p className="mt-1 text-sm text-muted">Seule la raison sociale est obligatoire. Le RIB, le RC et l'adresse se complètent ensuite sur sa fiche.</p>
                </div>
                <div className="grid gap-4 sm:grid-cols-[1fr_140px]">
                    {field('raison_sociale', 'Raison sociale', { autoFocus: true, required: true })}
                    {field('code', 'Code', { placeholder: codePropose || 'Automatique' }, 'Vide : code automatique.')}
                    {field('nif', 'NIF')}
                    {field('telephone', 'Téléphone')}
                </div>
                {proches.length > 0 && (
                    <div className="rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm dark:border-amber-500/30 dark:bg-amber-500/10">
                        <p className="font-semibold text-amber-800 dark:text-amber-200">Existe-t-il déjà ?</p>
                        <ul className="mt-2 space-y-1">
                            {proches.map((fournisseur) => (
                                <li key={fournisseur.id} className="flex items-center gap-3">
                                    <span className="w-14 shrink-0 font-mono text-xs text-muted">{fournisseur.code}</span>
                                    <span className="flex-1 truncate text-ink">{fournisseur.raison_sociale}{fournisseur.nif ? <span className="text-xs text-muted"> · NIF {fournisseur.nif}</span> : null}</span>
                                    <button type="button" onClick={() => onCreated(fournisseur)} className="shrink-0 text-xs font-semibold text-brand-700 hover:underline dark:text-brand-300">Choisir celui-ci</button>
                                </li>
                            ))}
                        </ul>
                    </div>
                )}
                <div className="flex justify-end gap-2">
                    <button type="button" onClick={onClose} className="btn-secondary">Annuler</button>
                    <button type="submit" disabled={processing} className="btn-primary">{processing ? 'Création…' : 'Créer et choisir'}</button>
                </div>
            </form>
        </Modal>
    );
}

/** Barre de progression d'un credit ou d'un marche (rouge au-dela de 90 %). */
/** Barre de progression qui se remplit a l'affichage. */
export function Progress({ value }) {
    const percent = Math.max(0, Math.min(Number(value) || 0, 100));
    const tone = value >= 100 ? 'from-red-400 to-red-600' : value >= 90 ? 'from-amber-300 to-amber-500' : 'from-brand-400 to-brand-700 dark:from-brand-400 dark:to-brand-500';
    const [shown, setShown] = useState(0);
    useEffect(() => { const frame = requestAnimationFrame(() => setShown(percent)); return () => cancelAnimationFrame(frame); }, [percent]);
    return (
        <div className="h-2 w-full overflow-hidden rounded-full bg-subtle ring-1 ring-inset ring-line/60">
            <div className={`relative h-full overflow-hidden rounded-full bg-gradient-to-r ${tone} transition-[width] duration-[1100ms] ease-out`} style={{ width: `${shown}%` }}>
                <span className="absolute inset-0 animate-shimmer bg-[linear-gradient(90deg,transparent,rgb(255_255_255/.35),transparent)] bg-[length:200%_100%]" />
            </div>
        </div>
    );
}

export function Svg({ className = 'h-4 w-4', children }) {
    return <svg className={className} fill="none" stroke="currentColor" viewBox="0 0 24 24" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">{children}</svg>;
}

export const icons = {
    printer: <><path d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2" /><path d="M6 14h12v7H6z" /></>,
    download: <path d="M12 3v12M7 10l5 5 5-5M4 21h16" />,
    plus: <path d="M12 5v14M5 12h14" />,
    search: <><circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" /></>,
    pencil: <><path d="M12 20h9" /><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z" /></>,
    trash: <path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v6M14 11v6" />,
    paperclip: <path d="m21 11-9 9a5 5 0 0 1-7-7l9-9a3.5 3.5 0 0 1 5 5l-9 9a2 2 0 0 1-3-3l8-8" />,
    back: <path d="m15 18-6-6 6-6" />,
    check: <path d="m5 12 5 5 9-10" />,
    clock: <><circle cx="12" cy="12" r="9" /><path d="M12 7v5l3 2" /></>,
    wallet: <><path d="M3 7a2 2 0 0 1 2-2h13v4" /><path d="M3 7v11a2 2 0 0 0 2 2h15V9H5a2 2 0 0 1-2-2Z" /><circle cx="16" cy="14.5" r="1.2" /></>,
    alert: <><path d="M12 3 2 20h20L12 3Z" /><path d="M12 10v4M12 17h.01" /></>,
    stamp: <><path d="M9 3h6l-1 7h-4L9 3Z" /><path d="M5 14h14v4H5zM7 21h10" /></>,
    send: <><path d="m22 2-7 20-4-9-9-4 20-7Z" /><path d="M22 2 11 13" /></>,
    receipt: <><path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3Z" /><path d="M9 8h6M9 12h6" /></>,
    sparkle: <path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8L12 3Z" />,
    arrow: <path d="M5 12h14m-5-5 5 5-5 5" />,
};
