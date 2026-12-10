import { Card, Empty, Flash, Pagination, StatutBadge, formatNumber, money, shortDate } from '@/Components/Facturation';
import PageHeader from '@/Components/PageHeader';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link } from '@inertiajs/react';

const GRAVITES = {
    erreur: { label: 'Erreur', dot: 'bg-red-500', badge: 'bg-red-50 text-red-700 dark:bg-red-500/15 dark:text-red-300' },
    attention: { label: 'À vérifier', dot: 'bg-amber-500', badge: 'bg-amber-50 text-amber-800 dark:bg-amber-500/15 dark:text-amber-200' },
    info: { label: 'Information', dot: 'bg-sky-500', badge: 'bg-sky-50 text-sky-800 dark:bg-sky-500/15 dark:text-sky-200' },
};

export default function Index({ controles, choisi, lignes }) {
    const courant = controles.find((controle) => controle.cle === choisi);
    const erreurs = controles.filter((c) => c.gravite === 'erreur').reduce((sum, c) => sum + c.nombre, 0);
    const attention = controles.filter((c) => c.gravite === 'attention').reduce((sum, c) => sum + c.nombre, 0);

    return (
        <AuthenticatedLayout header={<PageHeader eyebrow="Pilotage" title="Qualité des données" description="Anomalies à corriger dans les factures et les fichiers fournisseurs."
            actions={<><Pill dot="bg-red-500" value={erreurs} label="erreurs" /><Pill dot="bg-amber-500" value={attention} label="à vérifier" /></>} />}>
            <Head title="Qualité des données" />
            <div className="space-y-5 px-5 pb-14 pt-7 lg:px-10">
                <Flash />
                <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    {controles.map((controle) => (
                        <Link key={controle.cle} href={route('qualite.index', { controle: controle.cle })} preserveScroll preserveState
                            className={`rounded-2xl border p-4 shadow-card transition ${controle.cle === choisi ? 'border-brand-400 bg-brand-50/60 dark:bg-brand-500/10' : 'border-line bg-surface hover:border-brand-300'}`}>
                            <div className="flex items-center justify-between gap-2"><span className={`h-2 w-2 rounded-full ${controle.nombre ? GRAVITES[controle.gravite].dot : 'bg-emerald-500'}`} /><span className="text-2xl font-bold tabular-nums text-ink">{formatNumber(controle.nombre)}</span></div>
                            <p className="mt-2 text-sm font-semibold text-ink">{controle.label}</p>
                            <p className="mt-0.5 text-xs text-muted">{controle.description}</p>
                        </Link>
                    ))}
                </div>

                {courant && (
                    <Card padded={false} title={courant.label} subtitle={courant.description} actions={<span className={`rounded-md px-2 py-0.5 text-xs font-semibold ${GRAVITES[courant.gravite].badge}`}>{GRAVITES[courant.gravite].label}</span>}>
                        {lignes.data.length === 0 ? <Empty title="Aucune anomalie">Ce contrôle ne signale rien à corriger.</Empty> : courant.entite === 'facture' ? (
                            <div className="overflow-x-auto">
                                <table className="min-w-full divide-y divide-line text-sm">
                                    <thead className="bg-subtle/60 text-left text-xs font-semibold uppercase tracking-wider text-muted"><tr><th className="px-5 py-3">Facture</th><th className="px-4 py-3">Fournisseur</th><th className="px-4 py-3">Imputation</th><th className="px-4 py-3 text-right">TTC</th><th className="px-4 py-3">Étape</th></tr></thead>
                                    <tbody className="divide-y divide-line">
                                        {lignes.data.map((facture) => (
                                            <tr key={facture.id} className="hover:bg-subtle">
                                                <td className="px-5 py-3"><Link href={route('factures.show', facture.id)} className="font-semibold text-brand-700 hover:underline dark:text-brand-300">{facture.numero_facture}</Link><p className="text-xs text-muted">du {shortDate(facture.date_facture)}</p></td>
                                                <td className="px-4 py-3">{facture.fournisseur}</td>
                                                <td className="px-4 py-3 font-mono text-xs">{facture.imputation || <span className="font-sans font-semibold text-red-600">manquante</span>}</td>
                                                <td className="whitespace-nowrap px-4 py-3 text-right tabular-nums">{money(facture.montant_ttc)}</td>
                                                <td className="px-4 py-3"><StatutBadge statut={facture.statut} />{facture.statut !== 'payee' && <p className="mt-1 text-xs text-muted">depuis {facture.jours} j</p>}</td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        ) : (
                            <ul className="divide-y divide-line">
                                {lignes.data.map((fournisseur) => (
                                    <li key={fournisseur.id} className="flex items-center justify-between gap-3 px-5 py-3">
                                        <div><Link href={route('fournisseurs.show', fournisseur.id)} className="font-semibold text-brand-700 hover:underline dark:text-brand-300">{fournisseur.raison_sociale}</Link><p className="font-mono text-xs text-muted">{fournisseur.code}</p></div>
                                        <span className="text-xs font-semibold text-amber-700 dark:text-amber-300">Manque : {fournisseur.manquants.join(', ')}</span>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Card>
                )}
                <Pagination page={lignes} label="lignes" />
            </div>
        </AuthenticatedLayout>
    );
}

function Pill({ dot, value, label }) {
    return <span className="inline-flex items-center gap-2 rounded-xl border border-line bg-surface px-3.5 py-2 text-sm shadow-sm"><span className={`h-2 w-2 rounded-full ${dot}`} /><span className="font-semibold tabular-nums text-ink">{formatNumber(value)}</span><span className="text-muted">{label}</span></span>;
}
