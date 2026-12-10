import { Card, Empty, Flash, Pagination, Svg, formatNumber, icons, inputSmall, money, selectClass, usePermissions } from '@/Components/Facturation';
import PageHeader from '@/Components/PageHeader';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

export default function Index({ fournisseurs, filtres }) {
    const can = usePermissions();
    const [form, setForm] = useState({ recherche: filtres.recherche || '', etat: filtres.etat || '' });
    const submit = (event) => { event.preventDefault(); router.get(route('fournisseurs.index'), form, { preserveState: true, replace: true }); };

    return (
        <AuthenticatedLayout header={<PageHeader eyebrow="Facturation" title="Fournisseurs" description="Fiches, informations fiscales et bancaires, relevés."
            actions={can('fournisseurs.create') && <Link href={route('fournisseurs.create')} className="btn-primary"><Svg>{icons.plus}</Svg>Nouveau fournisseur</Link>} />}>
            <Head title="Fournisseurs" />
            <div className="space-y-5 px-5 pb-14 pt-7 lg:px-10">
                <Flash />
                <Card>
                    <form onSubmit={submit} className="grid gap-3 md:grid-cols-[1fr_200px_auto]">
                        <div className="relative">
                            <span className="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-muted"><Svg>{icons.search}</Svg></span>
                            <input type="search" value={form.recherche} onChange={(event) => setForm({ ...form, recherche: event.target.value })} placeholder="Nom, code, NIF ou téléphone..." className={`${inputSmall} pl-10`} data-shortcut-search />
                        </div>
                        <select value={form.etat} onChange={(event) => setForm({ ...form, etat: event.target.value })} className={selectClass} aria-label="État">
                            <option value="">Tous</option><option value="actifs">Actifs</option><option value="inactifs">Inactifs</option>
                        </select>
                        <button type="submit" className="btn-primary">Rechercher</button>
                    </form>
                </Card>
                <Card padded={false} title={`${formatNumber(fournisseurs.total)} fournisseur${fournisseurs.total > 1 ? 's' : ''}`}>
                    {fournisseurs.data.length === 0 ? <Empty title="Aucun fournisseur">Créez un fournisseur, ou ajustez la recherche.</Empty> : (
                        <div className="overflow-x-auto">
                            <table className="min-w-full divide-y divide-line text-sm">
                                <thead className="bg-subtle/60 text-left text-xs font-semibold uppercase tracking-wider text-muted"><tr><th className="px-5 py-3">Fournisseur</th><th className="px-4 py-3">NIF</th><th className="px-4 py-3">Téléphone</th><th className="px-4 py-3 text-right">Factures</th><th className="px-4 py-3 text-right">Total facturé</th></tr></thead>
                                <tbody className="divide-y divide-line">
                                    {fournisseurs.data.map((fournisseur) => (
                                        <tr key={fournisseur.id} className="cursor-pointer transition hover:bg-subtle" onClick={() => router.visit(route('fournisseurs.show', fournisseur.id))}>
                                            <td className="px-5 py-3">
                                                <Link href={route('fournisseurs.show', fournisseur.id)} className="font-semibold text-ink hover:text-brand-700 dark:hover:text-brand-300">{fournisseur.raison_sociale}</Link>
                                                <p className="font-mono text-xs text-muted">{fournisseur.code}{!fournisseur.actif && <span className="ml-2 rounded bg-subtle px-1.5 font-sans font-semibold">inactif</span>}</p>
                                            </td>
                                            <td className="px-4 py-3 font-mono text-xs text-muted">{fournisseur.nif || '—'}</td>
                                            <td className="px-4 py-3 text-muted">{fournisseur.telephone || '—'}</td>
                                            <td className="px-4 py-3 text-right tabular-nums">{formatNumber(fournisseur.factures_count)}</td>
                                            <td className="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums">{money(fournisseur.factures_sum_montant_ttc ?? 0)}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </Card>
                <Pagination page={fournisseurs} label="fournisseurs" />
            </div>
        </AuthenticatedLayout>
    );
}
