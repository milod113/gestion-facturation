import { AnimatedNumber, Card, DOTS, Flash, Progress, STATUTS, StatutBadge, Svg, formatNumber, icons, money, moneyShort, usePermissions } from '@/Components/Facturation';
import { EmptyState, openReminder, PlusIcon, ReminderItem } from '@/Components/Reminders';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';

const MOIS = ['Janv.', 'Févr.', 'Mars', 'Avr.', 'Mai', 'Juin', 'Juil.', 'Août', 'Sept.', 'Oct.', 'Nov.', 'Déc.'];

/** Couleurs des cartes d'indicateurs : filet du haut, pastille de l'icone, chiffre. */
const KPI_TONES = {
    brand: { bar: 'from-brand-400 to-brand-700', chip: 'from-brand-500 to-brand-800 shadow-brand', value: 'text-ink' },
    amber: { bar: 'from-amber-300 to-amber-500', chip: 'from-amber-400 to-amber-600 shadow-[0_8px_20px_-8px_rgb(245_158_11/.7)]', value: 'text-amber-700 dark:text-amber-300' },
    red: { bar: 'from-red-400 to-red-600', chip: 'from-red-400 to-red-600 shadow-[0_8px_20px_-8px_rgb(239_68_68/.7)]', value: 'text-red-600 dark:text-red-400' },
    emerald: { bar: 'from-emerald-300 to-emerald-600', chip: 'from-emerald-400 to-emerald-600 shadow-[0_8px_20px_-8px_rgb(16_185_129/.7)]', value: 'text-emerald-700 dark:text-emerald-300' },
    gold: { bar: 'from-gold-300 to-gold-500', chip: 'from-gold-300 to-gold-500 shadow-glow', value: 'text-ink' },
};

export default function Dashboard({ exercice, exercices, indicateurs, circuit, parMois, topFournisseurs, parService, marches, bloquees, nombreEnRetard, rappels }) {
    const can = usePermissions();
    const user = usePage().props.auth.user;
    const exerciceParams = exercice ? { exercice_id: exercice.id } : {};
    const totalRecu = parMois.reduce((somme, mois) => somme + Number(mois.recu), 0);
    const totalMandate = parMois.reduce((somme, mois) => somme + Number(mois.mandate), 0);
    const maxMois = Math.max(1, ...parMois.flatMap((mois) => [mois.recu, mois.mandate]));
    const maxCircuit = Math.max(1, ...circuit.map((etape) => etape.nombre));
    const totalMontant = circuit.reduce((sum, etape) => sum + etape.montant, 0);
    const paye = circuit.find((etape) => etape.statut === 'payee')?.montant ?? 0;
    const maxFournisseur = Math.max(1, ...topFournisseurs.map((ligne) => Number(ligne.montant)));
    const maxService = Math.max(1, ...parService.map((ligne) => Number(ligne.montant)));

    return (
        <AuthenticatedLayout>
            <Head title="Tableau de bord" />
            <div className="space-y-6 px-5 pb-14 pt-7 lg:px-10">
                <Hero user={user} exercice={exercice} exercices={exercices} indicateurs={indicateurs} nombreEnRetard={nombreEnRetard}
                    taux={totalMontant > 0 ? (paye / totalMontant) * 100 : 0} paye={paye} total={totalMontant} canCreate={can('factures.create')} exerciceParams={exerciceParams} />
                <Flash />

                <section className="stagger grid gap-4 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-5">
                    <Kpi icon={icons.receipt} tone="brand" label="Au bureau" value={indicateurs.au_bureau.montant} format={moneyShort} detail={`${formatNumber(indicateurs.au_bureau.nombre)} facture(s) à traiter`} href={route('factures.index', exerciceParams)} />
                    <Kpi icon={icons.stamp} tone={indicateurs.service_fait_attente ? 'amber' : 'brand'} label="Service fait en attente" value={indicateurs.service_fait_attente} detail="Factures reçues sans attestation" href={route('factures.index', { ...exerciceParams, statut: 'recue', service_fait: 'non' })} />
                    <Kpi icon={icons.send} tone={indicateurs.a_transmettre.nombre ? 'gold' : 'brand'} label="À transmettre aux finances" value={indicateurs.a_transmettre.nombre} detail={`${money(indicateurs.a_transmettre.montant)} vérifiés`} href={can('bordereaux.create') ? route('bordereaux.create') : route('factures.index', { ...exerciceParams, statut: 'verifiee' })} />
                    <Kpi icon={icons.alert} tone={indicateurs.rejetees.nombre ? 'red' : 'brand'} label="Retournées par les finances" value={indicateurs.rejetees.nombre} detail={money(indicateurs.rejetees.montant)} href={route('factures.index', { ...exerciceParams, statut: 'rejetee' })} />
                    <Kpi icon={icons.clock} tone="emerald" label="Délai réception → transmission" value={indicateurs.delai_moyen ?? 0} format={(v) => (indicateurs.delai_moyen === null ? '—' : `${v.toLocaleString('fr-FR', { maximumFractionDigits: 1 })} j`)} detail="Délai moyen du bureau" />
                </section>

                <Card title="Circuit des factures" subtitle={exercice ? `Exercice ${exercice.annee} · de la réception au paiement` : 'Aucun exercice'}>
                    <div className="stagger grid gap-3 sm:grid-cols-4 xl:grid-cols-8">
                        {circuit.map((etape, index) => (
                            <Link key={etape.statut} href={route('factures.index', { ...exerciceParams, statut: etape.statut })} className="lift group relative overflow-hidden rounded-xl border border-line bg-surface p-3.5">
                                <span className="absolute right-2 top-2 font-display text-[10px] font-bold text-muted/40">{String(index + 1).padStart(2, '0')}</span>
                                <div className="flex items-center gap-2 pr-5"><span className={`h-2 w-2 shrink-0 rounded-full ${DOTS[STATUTS[etape.statut].tone]} ring-4 ring-subtle`} /><span className="truncate text-xs font-semibold text-muted group-hover:text-ink">{STATUTS[etape.statut].label}</span></div>
                                <p className="mt-2.5 font-display text-2xl font-extrabold tabular-nums text-ink"><AnimatedNumber value={etape.nombre} /></p>
                                <p className="truncate text-xs text-muted">{moneyShort(etape.montant)}</p>
                                <GrowBar percent={(etape.nombre / maxCircuit) * 100} className={DOTS[STATUTS[etape.statut].tone]} delay={index * 60} />
                            </Link>
                        ))}
                    </div>
                </Card>

                <div className="grid gap-5 xl:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)]">
                    <Card title="Montants par mois" subtitle="Reçu (date de réception) et mandaté (date du mandat), TTC"
                        actions={<div className="flex items-center gap-4 text-xs text-muted"><Legend className="bg-gradient-to-t from-brand-300 to-brand-200" label="Reçu" /><Legend className="bg-gradient-to-t from-brand-800 to-brand-500" label="Mandaté" /></div>}>
                        <div className="relative mt-2 h-72">
                            {/* Lignes de repere */}
                            <div aria-hidden="true" className="absolute inset-x-0 bottom-6 top-0 flex flex-col justify-between">
                                {[0, 1, 2, 3].map((ligne) => <div key={ligne} className="border-t border-dashed border-line/80" />)}
                            </div>
                            <div className="relative grid h-full grid-cols-12 items-end gap-2">
                                {parMois.map((mois, index) => (
                                    <div key={mois.mois} className="group relative flex h-full flex-col justify-end">
                                        <div className="flex h-[calc(100%-1.5rem)] items-end justify-center gap-1">
                                            <div className="w-1/2 origin-bottom animate-grow-y rounded-t-md bg-gradient-to-t from-brand-300 to-brand-200 transition group-hover:from-brand-400 group-hover:to-brand-300 dark:from-brand-400/60 dark:to-brand-300/60" style={{ height: `${(mois.recu / maxMois) * 100}%`, animationDelay: `${index * 45}ms` }} />
                                            <div className="w-1/2 origin-bottom animate-grow-y rounded-t-md bg-gradient-to-t from-brand-800 to-brand-500 transition group-hover:to-gold-400" style={{ height: `${(mois.mandate / maxMois) * 100}%`, animationDelay: `${index * 45 + 120}ms` }} />
                                        </div>
                                        <p className="mt-1.5 h-4 text-center text-[10px] font-medium text-muted group-hover:text-ink">{MOIS[mois.mois - 1]}</p>
                                        {/* Info-bulle */}
                                        <div className="pointer-events-none absolute bottom-full left-1/2 z-10 mb-1 w-40 -translate-x-1/2 translate-y-1 rounded-xl bg-brand-950/95 px-3 py-2 text-[11px] text-white opacity-0 shadow-lift ring-1 ring-white/10 backdrop-blur transition group-hover:translate-y-0 group-hover:opacity-100">
                                            <p className="font-display font-bold text-gold-300">{MOIS[mois.mois - 1]}</p>
                                            <p className="mt-0.5 flex justify-between"><span className="text-brand-200">Reçu</span><span className="tabular-nums">{moneyShort(mois.recu)}</span></p>
                                            <p className="flex justify-between"><span className="text-brand-200">Mandaté</span><span className="tabular-nums">{moneyShort(mois.mandate)}</span></p>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        </div>
                        <div className="mt-5 grid grid-cols-3 divide-x divide-line rounded-xl border border-line bg-subtle/60">
                            <Total label="Reçu sur l'année" value={totalRecu} />
                            <Total label="Mandaté sur l'année" value={totalMandate} />
                            <Total label="Taux de mandatement" value={totalRecu ? Math.round((totalMandate / totalRecu) * 1000) / 10 : 0} suffix=" %" raw />
                        </div>
                    </Card>

                    <Card title="Marchés les plus consommés" subtitle="Part déjà facturée des marchés et bons de commande en cours" actions={can('marches.view') && <Link href={route('marches.index', { statut: 'en_cours' })} className="group inline-flex items-center gap-1 text-sm font-semibold text-brand-700 dark:text-brand-300">Marchés<Svg className="h-3.5 w-3.5 transition group-hover:translate-x-0.5">{icons.arrow}</Svg></Link>}>
                        {marches.length === 0 ? <p className="text-sm text-muted">Aucun marché en cours.</p> : (
                            <ul className="stagger space-y-4">
                                {marches.map((marche) => (
                                    <li key={marche.id}>
                                        <div className="flex items-baseline justify-between gap-3 text-sm"><Link href={route('marches.show', marche.id)} className="min-w-0 truncate font-semibold text-ink hover:text-brand-700 dark:hover:text-brand-300">{marche.libelle} <span className="font-normal text-muted">{marche.fournisseur}</span></Link><span className={`shrink-0 font-display font-extrabold tabular-nums ${marche.taux >= 90 ? 'text-red-600' : 'text-ink'}`}>{marche.taux} %</span></div>
                                        <div className="mt-2"><Progress value={marche.taux} /></div>
                                        <p className="mt-1 text-xs text-muted">Reste à facturer : <span className={marche.montant - marche.facture < 0 ? 'font-semibold text-red-600' : ''}>{money(marche.montant - marche.facture)}</span></p>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Card>
                </div>

                <div className="grid gap-5 xl:grid-cols-3">
                    <Card title="Factures en retard" subtitle={nombreEnRetard ? `${nombreEnRetard} facture${nombreEnRetard > 1 ? 's' : ''} au-delà du seuil de leur étape` : 'Au-delà du seuil fixé pour chaque étape'} padded={false} className="xl:col-span-2"
                        actions={bloquees.length > 0 && <Link href={route('retards.index', exercice ? { exercice_id: exercice.id } : {})} className="group inline-flex items-center gap-1 text-sm font-semibold text-brand-700 dark:text-brand-300">Toutes<Svg className="h-3.5 w-3.5 transition group-hover:translate-x-0.5">{icons.arrow}</Svg></Link>}>
                        {bloquees.length === 0 ? <p className="p-5 text-sm text-muted">Aucune facture en retard. Tout avance dans les délais.</p> : (
                            <ul className="stagger divide-y divide-line">
                                {bloquees.map((facture) => (
                                    <li key={facture.id}><Link href={route('factures.show', facture.id)} className="group flex items-center justify-between gap-3 px-5 py-3 transition hover:bg-subtle/70">
                                        <div className="flex min-w-0 items-center gap-3">
                                            <span className="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-amber-50 text-amber-600 ring-1 ring-amber-200 transition group-hover:scale-105 dark:bg-amber-500/10 dark:ring-amber-500/30"><Svg>{icons.clock}</Svg></span>
                                            <div className="min-w-0"><p className="font-semibold text-ink">{facture.numero_facture}</p><p className="truncate text-xs text-muted">{facture.fournisseur}</p></div>
                                        </div>
                                        <div className="flex shrink-0 items-center gap-3"><span className="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-bold tabular-nums text-amber-800 dark:bg-amber-500/15 dark:text-amber-200">{facture.jours} j</span><StatutBadge statut={facture.statut} /></div>
                                    </Link></li>
                                ))}
                            </ul>
                        )}
                    </Card>

                    <Card title="Mes rappels" padded={false} actions={<button type="button" onClick={() => openReminder()} className="btn-secondary !py-1.5 text-xs"><PlusIcon />Ajouter</button>}>
                        {rappels.length === 0 ? <EmptyState compact title="Aucun rappel en cours" text="Notez un travail à faire plus tard, ou confiez-le à un collègue." /> : <div className="space-y-1 p-2">{rappels.map((rappel) => <ReminderItem key={rappel.id} rappel={rappel} compact />)}</div>}
                        <Link href={route('rappels.index')} className="block border-t border-line px-5 py-2.5 text-center text-xs font-semibold text-brand-700 hover:bg-subtle dark:text-brand-300">Voir tous mes rappels</Link>
                    </Card>
                </div>

                <div className="grid gap-5 lg:grid-cols-2">
                    <Card title="Principaux fournisseurs" subtitle="Montant TTC facturé sur l'exercice" padded={false}>
                        {topFournisseurs.length === 0 ? <p className="p-5 text-sm text-muted">Aucune facture.</p> : (
                            <ul className="stagger divide-y divide-line">{topFournisseurs.map((ligne, index) => (
                                <li key={ligne.id}><Link href={route('fournisseurs.show', ligne.id)} className="group block px-5 py-3 transition hover:bg-subtle/70">
                                    <div className="flex items-center justify-between gap-3">
                                        <span className="flex min-w-0 items-center gap-3">
                                            <span className={`grid h-7 w-7 shrink-0 place-items-center rounded-lg font-display text-xs font-extrabold ${index === 0 ? 'bg-gradient-to-br from-gold-300 to-gold-500 text-brand-950 shadow-glow' : 'bg-subtle text-muted'}`}>{index + 1}</span>
                                            <span className="truncate font-medium text-ink group-hover:text-brand-700 dark:group-hover:text-brand-300">{ligne.raison_sociale}</span>
                                        </span>
                                        <span className="shrink-0 text-sm"><span className="font-semibold tabular-nums">{moneyShort(ligne.montant)}</span> <span className="text-xs text-muted">· {formatNumber(ligne.nombre)} fact.</span></span>
                                    </div>
                                    <GrowBar percent={(Number(ligne.montant) / maxFournisseur) * 100} className="bg-gradient-to-r from-brand-400 to-brand-700" delay={index * 80} thin />
                                </Link></li>
                            ))}</ul>
                        )}
                    </Card>
                    <Card title="Par service destinataire" subtitle="Montant TTC facturé sur l'exercice" padded={false}>
                        {parService.length === 0 ? <p className="p-5 text-sm text-muted">Aucune facture.</p> : (
                            <ul className="stagger divide-y divide-line">{parService.map((ligne, index) => (
                                <li key={ligne.service} className="px-5 py-3">
                                    <div className="flex items-center justify-between gap-3"><span className="font-medium text-ink">{ligne.service}</span><span className="text-sm"><span className="font-semibold tabular-nums">{moneyShort(ligne.montant)}</span> <span className="text-xs text-muted">· {formatNumber(ligne.nombre)} fact.</span></span></div>
                                    <GrowBar percent={(Number(ligne.montant) / maxService) * 100} className="bg-gradient-to-r from-gold-300 to-gold-500" delay={index * 60} thin />
                                </li>
                            ))}</ul>
                        )}
                    </Card>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}

/** Bandeau d'accueil bleu nuit : salutation, resume du jour, actions rapides et anneau « payé ». */
function Hero({ user, exercice, exercices, indicateurs, nombreEnRetard, taux, paye, total, canCreate, exerciceParams }) {
    const heure = new Date().getHours();
    const salut = heure < 12 ? 'Bonjour' : heure < 18 ? 'Bon après-midi' : 'Bonsoir';
    const date = new Intl.DateTimeFormat('fr-FR', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }).format(new Date());

    return (
        <section className="relative animate-scale-in overflow-hidden rounded-3xl bg-gradient-to-br from-brand-700 via-brand-900 to-brand-950 p-6 text-white shadow-lift ring-1 ring-white/10 sm:p-8">
            {/* Decor : halos, anneau or et trame fine */}
            <div aria-hidden="true" className="pointer-events-none absolute -right-16 -top-24 h-80 w-80 animate-drift rounded-full bg-brand-400/30 blur-3xl" />
            <div aria-hidden="true" className="pointer-events-none absolute -bottom-32 left-1/3 h-72 w-72 animate-drift rounded-full bg-gold-400/20 blur-3xl [animation-delay:-6s]" />
            <div aria-hidden="true" className="pointer-events-none absolute -right-10 bottom-[-7rem] h-72 w-72 rounded-full border-[36px] border-gold-400/15" />
            <div aria-hidden="true" className="pointer-events-none absolute inset-0 opacity-[.07] [background-image:linear-gradient(rgb(255_255_255)_1px,transparent_1px),linear-gradient(90deg,rgb(255_255_255)_1px,transparent_1px)] [background-size:32px_32px] [mask-image:radial-gradient(ellipse_at_top_left,black,transparent_70%)]" />

            <div className="relative grid gap-8 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-center">
                <div className="min-w-0">
                    <p className="flex items-center gap-2 text-[11px] font-bold uppercase tracking-[.2em] text-gold-300"><span className="h-px w-6 bg-gold-300/70" />{date}</p>
                    <h1 className="mt-3 text-3xl font-extrabold leading-tight sm:text-4xl">{salut}, <span className="text-gold-gradient">{user.name.split(' ')[0]}</span></h1>
                    <p className="mt-3 max-w-xl text-sm leading-6 text-brand-100/80 sm:text-base">
                        <strong className="font-semibold text-white">{formatNumber(indicateurs.au_bureau.nombre)} factures</strong> sont au bureau pour <strong className="font-semibold text-white">{moneyShort(indicateurs.au_bureau.montant)}</strong>, et <strong className="font-semibold text-white">{formatNumber(indicateurs.chez_finances.nombre)}</strong> attendent le retour des finances
                        {exercice ? <> sur l'exercice {exercice.annee}</> : null}.
                    </p>
                    <div className="mt-6 flex flex-wrap items-center gap-2.5">
                        {canCreate && <Link href={route('factures.create')} className="btn-gold"><Svg>{icons.plus}</Svg>Nouvelle facture</Link>}
                        <Link href={route('retards.index', exerciceParams)} className="btn border border-white/15 bg-white/10 text-white backdrop-blur hover:-translate-y-px hover:bg-white/15">
                            <Svg>{icons.clock}</Svg>Retards
                            {nombreEnRetard > 0 && <span className="rounded-full bg-red-500 px-1.5 text-[11px] font-bold">{nombreEnRetard}</span>}
                        </Link>
                        {exercices.length > 1 && (
                            <select value={exercice?.id ?? ''} onChange={(event) => router.get(route('dashboard'), { exercice_id: event.target.value })} aria-label="Exercice"
                                className="input-glass rounded-xl border-white/15 bg-white/10 py-2.5 pl-3 pr-9 text-sm font-semibold text-white backdrop-blur focus:border-gold-300 focus:ring-gold-300 [&>option]:text-ink">
                                {exercices.map((item) => <option key={item.id} value={item.id}>Exercice {item.annee}</option>)}
                            </select>
                        )}
                    </div>
                </div>

                <div className="flex items-center gap-5 rounded-2xl border border-white/10 bg-white/[.06] p-5 backdrop-blur-md">
                    <Ring percent={taux} />
                    <div>
                        <p className="text-[11px] font-bold uppercase tracking-[.16em] text-brand-200">Payé sur l'exercice</p>
                        <p className="mt-1 font-display text-3xl font-extrabold text-gold-gradient"><AnimatedNumber value={paye} format={moneyShort} /></p>
                        <p className="mt-0.5 text-xs text-brand-100/70">sur {moneyShort(total)} facturés</p>
                    </div>
                </div>
            </div>
        </section>
    );
}

/** Anneau de progression en or, qui se trace a l'affichage. */
function Ring({ percent }) {
    const rayon = 34;
    const perimetre = 2 * Math.PI * rayon;
    const [shown, setShown] = useState(0);
    useEffect(() => { const frame = requestAnimationFrame(() => setShown(Math.max(0, Math.min(100, percent)))); return () => cancelAnimationFrame(frame); }, [percent]);
    return (
        <div className="relative h-24 w-24 shrink-0">
            <svg viewBox="0 0 80 80" className="h-full w-full -rotate-90">
                <defs>
                    <linearGradient id="ring-or" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stopColor="#f3e0a3" /><stop offset="100%" stopColor="#d4a72c" /></linearGradient>
                </defs>
                <circle cx="40" cy="40" r={rayon} fill="none" stroke="rgb(255 255 255 / .12)" strokeWidth="8" />
                <circle cx="40" cy="40" r={rayon} fill="none" stroke="url(#ring-or)" strokeWidth="8" strokeLinecap="round" strokeDasharray={perimetre}
                    strokeDashoffset={perimetre * (1 - shown / 100)} className="drop-shadow-[0_0_6px_rgb(212_167_44/.6)] transition-[stroke-dashoffset] duration-[1400ms] ease-out" />
            </svg>
            <span className="absolute inset-0 grid place-items-center font-display text-lg font-extrabold"><AnimatedNumber value={percent} format={(v) => `${Math.round(v)} %`} duration={1400} /></span>
        </div>
    );
}

function Kpi({ icon, tone = 'brand', label, value, format, detail, href }) {
    const colors = KPI_TONES[tone];
    const body = (
        <>
            <span aria-hidden="true" className={`absolute inset-x-0 top-0 h-1 bg-gradient-to-r ${colors.bar} opacity-80`} />
            <div className="flex items-start justify-between gap-3">
                <p className="text-[11px] font-bold uppercase tracking-[.14em] text-muted">{label}</p>
                <span className={`grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-gradient-to-br text-white transition duration-300 group-hover:rotate-[-6deg] group-hover:scale-110 ${colors.chip}`}><Svg className="h-5 w-5">{icon}</Svg></span>
            </div>
            <p className={`-mt-1 font-display text-[1.7rem] font-extrabold leading-tight tabular-nums ${colors.value}`}><AnimatedNumber value={value} format={format} /></p>
            {detail && <p className="mt-1 truncate text-xs text-muted">{detail}</p>}
        </>
    );
    const className = 'surface-card group relative block overflow-hidden p-5';
    return href ? <Link href={href} className={`${className} lift`}>{body}</Link> : <div className={className}>{body}</div>;
}

/** Barre horizontale qui s'allonge a l'affichage. */
function GrowBar({ percent, className, delay = 0, thin = false }) {
    const [shown, setShown] = useState(0);
    useEffect(() => { const timer = setTimeout(() => setShown(Math.max(2, Math.min(100, percent))), 80 + delay); return () => clearTimeout(timer); }, [percent, delay]);
    return (
        <div className={`mt-2.5 overflow-hidden rounded-full bg-subtle ${thin ? 'h-1' : 'h-1.5'}`}>
            <div className={`h-full rounded-full transition-[width] duration-1000 ease-out ${className}`} style={{ width: `${shown}%` }} />
        </div>
    );
}

function Total({ label, value, suffix = '', raw = false }) {
    return (
        <div className="px-4 py-3">
            <p className="text-[11px] font-semibold uppercase tracking-wider text-muted">{label}</p>
            <p className="mt-1 font-display text-lg font-extrabold tabular-nums text-ink">{raw ? `${formatNumber(value)}${suffix}` : moneyShort(value)}</p>
        </div>
    );
}

function Legend({ className, label }) {
    return <span className="flex items-center gap-1.5"><span className={`h-2.5 w-2.5 rounded-sm ${className}`} />{label}</span>;
}
