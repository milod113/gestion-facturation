import { Card, DOTS, Flash, Progress, STATUTS, StatutBadge, Svg, formatNumber, icons, money, moneyShort, selectClass, usePermissions } from '@/Components/Facturation';
import PageHeader from '@/Components/PageHeader';
import { EmptyState, openReminder, PlusIcon, ReminderItem } from '@/Components/Reminders';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router, usePage } from '@inertiajs/react';

const MOIS = ['Janv.', 'Févr.', 'Mars', 'Avr.', 'Mai', 'Juin', 'Juil.', 'Août', 'Sept.', 'Oct.', 'Nov.', 'Déc.'];

export default function Dashboard({ exercice, exercices, indicateurs, circuit, parMois, topFournisseurs, parService, budget, bloquees, nombreEnRetard, rappels }) {
    const can = usePermissions();
    const user = usePage().props.auth.user;
    const exerciceParams = exercice ? { exercice_id: exercice.id } : {};
    const maxMois = Math.max(1, ...parMois.flatMap((mois) => [mois.recu, mois.mandate]));
    const maxCircuit = Math.max(1, ...circuit.map((etape) => etape.nombre));

    return (
        <AuthenticatedLayout header={<PageHeader eyebrow={new Intl.DateTimeFormat('fr-FR', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }).format(new Date())} title={`Bonjour, ${user.name.split(' ')[0]}`} description="Où en sont les factures de l'exercice."
            actions={<>
                {exercices.length > 1 && <select value={exercice?.id ?? ''} onChange={(event) => router.get(route('dashboard'), { exercice_id: event.target.value })} className={`${selectClass} w-auto`} aria-label="Exercice">{exercices.map((item) => <option key={item.id} value={item.id}>Exercice {item.annee}</option>)}</select>}
                {can('factures.create') && <Link href={route('factures.create')} className="btn-primary"><Svg>{icons.plus}</Svg>Nouvelle facture</Link>}
            </>} />}>
            <Head title="Tableau de bord" />
            <div className="space-y-5 px-5 pb-14 pt-7 lg:px-10">
                <Flash />

                <section className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-5">
                    <Kpi label="En cours de traitement" value={moneyShort(indicateurs.en_cours.montant)} detail={`${formatNumber(indicateurs.en_cours.nombre)} facture(s) non payée(s)`} href={route('factures.index', exerciceParams)} />
                    <Kpi label="Service fait en attente" value={formatNumber(indicateurs.service_fait_attente)} detail="Factures reçues sans attestation" tone={indicateurs.service_fait_attente ? 'text-amber-700 dark:text-amber-300' : 'text-ink'} href={route('factures.index', { ...exerciceParams, statut: 'recue', service_fait: 'non' })} />
                    <Kpi label="Rejetées par le CF" value={formatNumber(indicateurs.rejetees.nombre)} detail={money(indicateurs.rejetees.montant)} tone={indicateurs.rejetees.nombre ? 'text-red-600' : 'text-ink'} href={route('factures.index', { ...exerciceParams, statut: 'rejetee' })} />
                    <Kpi label="Mandaté sur l'exercice" value={moneyShort(indicateurs.mandate.montant)} detail={`${formatNumber(indicateurs.mandate.nombre)} facture(s)`} tone="text-emerald-700 dark:text-emerald-300" />
                    <Kpi label="Délai moyen réception → mandat" value={indicateurs.delai_moyen !== null ? `${indicateurs.delai_moyen} j` : '—'} detail="Sur les factures mandatées" />
                </section>

                <Card title="Circuit des factures" subtitle={exercice ? `Exercice ${exercice.annee}` : 'Aucun exercice'}>
                    <div className="grid gap-3 sm:grid-cols-4 xl:grid-cols-8">
                        {circuit.map((etape) => (
                            <Link key={etape.statut} href={route('factures.index', { ...exerciceParams, statut: etape.statut })} className="group rounded-xl border border-line p-3 transition hover:border-brand-300 hover:shadow-sm">
                                <div className="flex items-center gap-2"><span className={`h-2 w-2 rounded-full ${DOTS[STATUTS[etape.statut].tone]}`} /><span className="truncate text-xs font-semibold text-muted group-hover:text-ink">{STATUTS[etape.statut].label}</span></div>
                                <p className="mt-2 text-2xl font-bold tabular-nums text-ink">{formatNumber(etape.nombre)}</p>
                                <p className="truncate text-xs text-muted">{moneyShort(etape.montant)}</p>
                                <div className="mt-2 h-1 overflow-hidden rounded-full bg-subtle"><div className={`h-full ${DOTS[STATUTS[etape.statut].tone]}`} style={{ width: `${(etape.nombre / maxCircuit) * 100}%` }} /></div>
                            </Link>
                        ))}
                    </div>
                </Card>

                <div className="grid gap-5 xl:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)]">
                    <Card title="Montants par mois" subtitle="Reçu (date de réception) et mandaté (date du mandat), TTC">
                        <div className="flex items-center gap-4 text-xs text-muted"><Legend className="bg-brand-300" label="Reçu" /><Legend className="bg-brand-700" label="Mandaté" /></div>
                        <div className="mt-4 grid h-48 grid-cols-12 items-end gap-2">
                            {parMois.map((mois) => (
                                <div key={mois.mois} className="flex h-full flex-col justify-end" title={`${MOIS[mois.mois - 1]} : reçu ${money(mois.recu)}, mandaté ${money(mois.mandate)}`}>
                                    <div className="flex h-full items-end justify-center gap-0.5">
                                        <div className="w-1/2 rounded-t bg-brand-300" style={{ height: `${(mois.recu / maxMois) * 100}%` }} />
                                        <div className="w-1/2 rounded-t bg-brand-700 dark:bg-brand-500" style={{ height: `${(mois.mandate / maxMois) * 100}%` }} />
                                    </div>
                                    <p className="mt-1.5 text-center text-[10px] text-muted">{MOIS[mois.mois - 1]}</p>
                                </div>
                            ))}
                        </div>
                    </Card>

                    <Card title="Crédits les plus consommés" subtitle="Part engagée du crédit ouvert" actions={can('budget.view') && <Link href={route('budget.index', exerciceParams)} className="text-sm font-semibold text-brand-700 hover:underline dark:text-brand-300">Budget</Link>}>
                        {budget.length === 0 ? <p className="text-sm text-muted">Aucun crédit ouvert sur l'exercice.</p> : (
                            <ul className="space-y-3.5">
                                {budget.map((ligne) => (
                                    <li key={ligne.imputation.id}>
                                        <div className="flex items-baseline justify-between gap-3 text-sm"><span className="truncate"><span className="font-mono text-xs font-semibold">{ligne.imputation.code}</span> <span className="text-muted">{ligne.imputation.libelle}</span></span><span className={`shrink-0 font-semibold tabular-nums ${ligne.taux >= 90 ? 'text-red-600' : 'text-ink'}`}>{ligne.taux} %</span></div>
                                        <div className="mt-1.5"><Progress value={ligne.taux} /></div>
                                        <p className="mt-1 text-xs text-muted">Disponible : {money(ligne.disponible)}</p>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Card>
                </div>

                <div className="grid gap-5 xl:grid-cols-3">
                    <Card title="Factures en retard" subtitle={nombreEnRetard ? `${nombreEnRetard} facture${nombreEnRetard > 1 ? 's' : ''} au-delà du seuil de leur étape` : 'Au-delà du seuil fixé pour chaque étape'} padded={false} className="xl:col-span-2"
                        actions={bloquees.length > 0 && <Link href={route('retards.index', exercice ? { exercice_id: exercice.id } : {})} className="text-sm font-semibold text-brand-700 hover:underline dark:text-brand-300">Toutes</Link>}>
                        {bloquees.length === 0 ? <p className="p-5 text-sm text-muted">Aucune facture en retard.</p> : (
                            <ul className="divide-y divide-line">
                                {bloquees.map((facture) => (
                                    <li key={facture.id}><Link href={route('factures.show', facture.id)} className="flex items-center justify-between gap-3 px-5 py-3 transition hover:bg-subtle">
                                        <div className="min-w-0"><p className="font-semibold text-ink">{facture.numero_facture}</p><p className="truncate text-xs text-muted">{facture.fournisseur}</p></div>
                                        <div className="flex shrink-0 items-center gap-3"><span className="text-xs font-semibold text-amber-700 dark:text-amber-300">{facture.jours} j</span><StatutBadge statut={facture.statut} /></div>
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
                            <ul className="divide-y divide-line">{topFournisseurs.map((ligne) => (
                                <li key={ligne.id}><Link href={route('fournisseurs.show', ligne.id)} className="flex items-center justify-between gap-3 px-5 py-3 transition hover:bg-subtle"><span className="truncate font-medium text-ink">{ligne.raison_sociale}</span><span className="shrink-0 text-sm"><span className="font-semibold tabular-nums">{money(ligne.montant)}</span> <span className="text-xs text-muted">· {formatNumber(ligne.nombre)} fact.</span></span></Link></li>
                            ))}</ul>
                        )}
                    </Card>
                    <Card title="Par service destinataire" subtitle="Montant TTC facturé sur l'exercice" padded={false}>
                        {parService.length === 0 ? <p className="p-5 text-sm text-muted">Aucune facture.</p> : (
                            <ul className="divide-y divide-line">{parService.map((ligne) => (
                                <li key={ligne.service} className="flex items-center justify-between gap-3 px-5 py-3"><span className="font-medium text-ink">{ligne.service}</span><span className="text-sm"><span className="font-semibold tabular-nums">{money(ligne.montant)}</span> <span className="text-xs text-muted">· {formatNumber(ligne.nombre)} fact.</span></span></li>
                            ))}</ul>
                        )}
                    </Card>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}

function Kpi({ label, value, detail, tone = 'text-ink', href }) {
    const body = <><p className="text-xs font-semibold uppercase tracking-wider text-muted">{label}</p><p className={`mt-2 text-2xl font-bold tabular-nums ${tone}`}>{value}</p>{detail && <p className="mt-1 text-xs text-muted">{detail}</p>}</>;
    const className = 'block rounded-2xl border border-line bg-surface p-5 shadow-card transition';
    return href ? <Link href={href} className={`${className} hover:border-brand-300 hover:shadow-md`}>{body}</Link> : <div className={className}>{body}</div>;
}

function Legend({ className, label }) {
    return <span className="flex items-center gap-1.5"><span className={`h-2.5 w-2.5 rounded-sm ${className}`} />{label}</span>;
}
