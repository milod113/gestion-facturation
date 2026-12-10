import { Card, Empty, Flash, Pagination, Progress, Svg, formatNumber, icons, inputSmall, money, selectClass, shortDate, usePermissions } from '@/Components/Facturation';
import PageHeader from '@/Components/PageHeader';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

export default function Index({ marches, filtres, types, statutsMarche, exercices }) {
    const can = usePermissions();
    const [form, setForm] = useState({ recherche: filtres.recherche || '', type: filtres.type || '', statut: filtres.statut || '', exercice_id: filtres.exercice_id || '' });
    const submit = (event) => { event.preventDefault(); router.get(route('marches.index'), Object.fromEntries(Object.entries(form).filter(([, value]) => value !== '')), { preserveState: true, replace: true }); };

    return (
        <AuthenticatedLayout header={<PageHeader eyebrow="Facturation" title="Marchés et bons de commande" description="Conventions, marchés et bons de commande, et ce qui a déjà été facturé."
            actions={can('marches.create') && <Link href={route('marches.create')} className="btn-primary"><Svg>{icons.plus}</Svg>Nouveau</Link>} />}>
            <Head title="Marchés et bons de commande" />
            <div className="space-y-5 px-5 pb-14 pt-7 lg:px-10">
                <Flash />
                <Card>
                    <form onSubmit={submit} className="grid gap-3 md:grid-cols-2 xl:grid-cols-[1fr_180px_160px_140px_auto]">
                        <input type="search" value={form.recherche} onChange={(event) => setForm({ ...form, recherche: event.target.value })} placeholder="Numéro, objet ou fournisseur..." className={inputSmall} data-shortcut-search />
                        <select value={form.type} onChange={(event) => setForm({ ...form, type: event.target.value })} className={selectClass} aria-label="Type"><option value="">Tous types</option>{Object.entries(types).map(([key, label]) => <option key={key} value={key}>{label}</option>)}</select>
                        <select value={form.statut} onChange={(event) => setForm({ ...form, statut: event.target.value })} className={selectClass} aria-label="Statut"><option value="">Tous statuts</option>{Object.entries(statutsMarche).map(([key, label]) => <option key={key} value={key}>{label}</option>)}</select>
                        <select value={form.exercice_id} onChange={(event) => setForm({ ...form, exercice_id: event.target.value })} className={selectClass} aria-label="Exercice"><option value="">Tous exercices</option>{exercices.map((exercice) => <option key={exercice.id} value={exercice.id}>{exercice.annee}</option>)}</select>
                        <button type="submit" className="btn-primary">Rechercher</button>
                    </form>
                </Card>
                <Card padded={false} title={`${formatNumber(marches.total)} élément${marches.total > 1 ? 's' : ''}`}>
                    {marches.data.length === 0 ? <Empty title="Aucun marché ni bon de commande" action={can('marches.create') && <Link href={route('marches.create')} className="btn-primary">Créer</Link>} /> : (
                        <div className="overflow-x-auto">
                            <table className="min-w-full divide-y divide-line text-sm">
                                <thead className="bg-subtle/60 text-left text-xs font-semibold uppercase tracking-wider text-muted"><tr><th className="px-5 py-3">Référence</th><th className="px-4 py-3">Fournisseur</th><th className="px-4 py-3">Signé le</th><th className="px-4 py-3 text-right">Montant</th><th className="w-56 px-4 py-3">Consommation</th></tr></thead>
                                <tbody className="divide-y divide-line">
                                    {marches.data.map((marche) => {
                                        const facture = Number(marche.facture_sum ?? 0);
                                        const taux = Number(marche.montant) > 0 ? (facture / Number(marche.montant)) * 100 : 0;
                                        return (
                                            <tr key={marche.id} className="cursor-pointer transition hover:bg-subtle" onClick={() => router.visit(route('marches.show', marche.id))}>
                                                <td className="max-w-sm px-5 py-3">
                                                    <Link href={route('marches.show', marche.id)} className="font-semibold text-ink hover:text-brand-700 dark:hover:text-brand-300">{types[marche.type]} {marche.numero}</Link>
                                                    <p className="truncate text-xs text-muted">{marche.objet}</p>
                                                    {marche.statut !== 'en_cours' && <span className="mt-1 inline-block rounded bg-subtle px-1.5 text-xs font-semibold text-muted">{statutsMarche[marche.statut]}</span>}
                                                </td>
                                                <td className="px-4 py-3">{marche.fournisseur?.raison_sociale}</td>
                                                <td className="px-4 py-3 text-muted">{shortDate(marche.date_signature)}</td>
                                                <td className="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums">{money(marche.montant)}</td>
                                                <td className="px-4 py-3"><Progress value={taux} /><p className="mt-1 text-xs text-muted">{money(facture)} facturé · {taux.toFixed(0)} %</p></td>
                                            </tr>
                                        );
                                    })}
                                </tbody>
                            </table>
                        </div>
                    )}
                </Card>
                <Pagination page={marches} label="éléments" />
            </div>
        </AuthenticatedLayout>
    );
}
