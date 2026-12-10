import { Card, DOTS, Empty, Flash, Pagination, STATUTS, StatutBadge, formatNumber, money, selectClass, shortDate } from '@/Components/Facturation';
import PageHeader from '@/Components/PageHeader';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router, usePage } from '@inertiajs/react';

export default function Retards({ etapes, factures, filtres, exercices }) {
    const { auth } = usePage().props;
    const admin = auth?.user?.roles?.includes('Administrateur');
    const apply = (changes) => router.get(route('retards.index'), Object.fromEntries(Object.entries({ ...filtres, ...changes }).filter(([, value]) => value !== null && value !== '' && value !== 'tous')), { preserveState: true, replace: true });
    const total = etapes.reduce((sum, etape) => sum + etape.nombre, 0);
    const montant = etapes.reduce((sum, etape) => sum + etape.montant, 0);

    return (
        <AuthenticatedLayout header={<PageHeader eyebrow="Pilotage" title="Factures en retard" description="Factures restées à la même étape plus longtemps que le seuil fixé pour cette étape."
            actions={admin && <Link href={route('admin.settings.alertes')} className="btn-secondary">Régler les seuils</Link>} />}>
            <Head title="Factures en retard" />
            <div className="space-y-5 px-5 pb-14 pt-7 lg:px-10">
                <Flash />

                <section className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4 2xl:grid-cols-8">
                    <EtapeCard active={!filtres.statut} onClick={() => apply({ statut: null })} label="Toutes les étapes" nombre={total} montant={montant} />
                    {etapes.map((etape) => (
                        <EtapeCard key={etape.statut} active={filtres.statut === etape.statut} onClick={() => apply({ statut: etape.statut })}
                            label={STATUTS[etape.statut].label} dot={DOTS[STATUTS[etape.statut].tone]} detail={`seuil ${etape.seuil} j`} nombre={etape.nombre} montant={etape.montant} />
                    ))}
                </section>

                <Card padded={false} title={`${formatNumber(factures.total)} facture${factures.total > 1 ? 's' : ''} en retard`} subtitle="Les plus anciennes en premier"
                    actions={
                        <select value={filtres.exercice_id} onChange={(event) => apply({ exercice_id: event.target.value })} className={`${selectClass} w-auto`} aria-label="Exercice">
                            <option value="tous">Exercices ouverts</option>
                            {exercices.map((exercice) => <option key={exercice.id} value={exercice.id}>Exercice {exercice.annee}</option>)}
                        </select>
                    }>
                    {factures.data.length === 0 ? <Empty title="Aucun retard">Toutes les factures avancent dans les délais fixés. Bravo !</Empty> : (
                        <div className="overflow-x-auto">
                            <table className="min-w-full divide-y divide-line text-sm">
                                <thead className="bg-subtle/60 text-left text-xs font-semibold uppercase tracking-wider text-muted">
                                    <tr><th className="px-5 py-3">Facture</th><th className="px-4 py-3">Fournisseur</th><th className="px-4 py-3">Service</th><th className="px-4 py-3">Étape</th><th className="px-4 py-3 text-right">Retard</th><th className="px-4 py-3 text-right">Montant TTC</th></tr>
                                </thead>
                                <tbody className="divide-y divide-line">
                                    {factures.data.map((facture) => {
                                        const depassement = facture.jours - facture.seuil;
                                        return (
                                            <tr key={facture.id} className="cursor-pointer transition hover:bg-subtle" onClick={() => router.visit(route('factures.show', facture.id))}>
                                                <td className="px-5 py-3">
                                                    <Link href={route('factures.show', facture.id)} className="font-semibold text-ink hover:text-brand-700 dark:hover:text-brand-300">{facture.numero_facture}</Link>
                                                    <p className="text-xs text-muted">du {shortDate(facture.date_facture)}</p>
                                                </td>
                                                <td className="max-w-xs px-4 py-3"><p className="truncate font-medium text-ink">{facture.fournisseur?.raison_sociale}</p><p className="font-mono text-xs text-muted">{facture.fournisseur?.code}</p></td>
                                                <td className="px-4 py-3 text-muted">{facture.service || '—'}</td>
                                                <td className="px-4 py-3">
                                                    <StatutBadge statut={facture.statut} />
                                                    {facture.statut === 'recue' && !facture.service_fait && <p className="mt-1 text-xs text-muted">Service fait en attente</p>}
                                                </td>
                                                <td className="whitespace-nowrap px-4 py-3 text-right">
                                                    <p className={`font-bold tabular-nums ${depassement >= facture.seuil ? 'text-red-600 dark:text-red-400' : 'text-amber-700 dark:text-amber-300'}`}>{facture.jours} j</p>
                                                    <p className="text-xs text-muted">seuil {facture.seuil} j</p>
                                                </td>
                                                <td className="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums text-ink">{money(facture.montant_ttc)}</td>
                                            </tr>
                                        );
                                    })}
                                </tbody>
                            </table>
                        </div>
                    )}
                </Card>
                <Pagination page={factures} label="factures" />
            </div>
        </AuthenticatedLayout>
    );
}

function EtapeCard({ active, onClick, label, dot, detail, nombre, montant }) {
    return (
        <button type="button" onClick={onClick} aria-pressed={active}
            className={`rounded-2xl border p-4 text-left shadow-card transition ${active ? 'border-brand-600 bg-brand-50 ring-1 ring-brand-600 dark:bg-brand-500/10' : 'border-line bg-surface hover:border-brand-300'}`}>
            <p className="flex items-center gap-2 truncate text-xs font-semibold text-muted">{dot && <span className={`h-2 w-2 shrink-0 rounded-full ${dot}`} />}{label}</p>
            <p className={`mt-1.5 text-2xl font-bold tabular-nums ${nombre ? 'text-ink' : 'text-muted/60'}`}>{formatNumber(nombre)}</p>
            <p className="mt-0.5 truncate text-xs text-muted">{nombre ? money(montant) : 'aucun retard'}</p>
            {detail && <p className="mt-0.5 text-[11px] font-medium text-muted/80">{detail}</p>}
        </button>
    );
}
