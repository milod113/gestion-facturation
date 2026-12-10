import { Card, DOTS, Empty, Flash, FournisseurPicker, Pagination, STATUTS, StatutBadge, Svg, formatNumber, icons, inputSmall, money, selectClass, shortDate, usePermissions } from '@/Components/Facturation';
import PageHeader from '@/Components/PageHeader';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

export default function Index({ factures, filtres, compteurs, total, fournisseur, services, imputations, exercices }) {
    const can = usePermissions();
    const [form, setForm] = useState({
        recherche: filtres.recherche || '', fournisseur_id: filtres.fournisseur_id || '', service_id: filtres.service_id || '',
        imputation_id: filtres.imputation_id || '', exercice_id: filtres.exercice_id ? String(filtres.exercice_id) : 'tous', du: filtres.du || '', au: filtres.au || '',
        service_fait: filtres.service_fait || '',
    });
    const [plus, setPlus] = useState(Boolean(filtres.service_id || filtres.imputation_id || filtres.du || filtres.au || filtres.fournisseur_id || filtres.service_fait));
    const params = (extra = {}) => Object.fromEntries(Object.entries({ ...form, statut: filtres.statut || '', ...extra }).filter(([, value]) => value !== '' && value !== null && value !== undefined));
    const apply = (extra = {}) => router.get(route('factures.index'), params(extra), { preserveState: true, replace: true });
    const submit = (event) => { event.preventDefault(); apply(); };
    const totalCompteurs = Object.values(compteurs).reduce((sum, n) => sum + Number(n), 0);
    const exportParams = params();

    return (
        <AuthenticatedLayout header={<PageHeader eyebrow="Facturation" title="Factures" description="Suivi des factures fournisseurs, de la réception au paiement."
            actions={can('factures.create') && <Link href={route('factures.create')} className="btn-primary"><Svg>{icons.plus}</Svg>Nouvelle facture</Link>} />}>
            <Head title="Factures" />
            <div className="space-y-5 px-5 pb-14 pt-7 lg:px-10">
                <Flash />

                <nav className="flex gap-1 overflow-x-auto rounded-2xl border border-line bg-surface p-1 shadow-card" aria-label="Étapes">
                    <Tab active={!filtres.statut} onClick={() => apply({ statut: '' })} label="Toutes" count={totalCompteurs} />
                    {Object.entries(STATUTS).map(([key, statut]) => (
                        <Tab key={key} active={filtres.statut === key} onClick={() => apply({ statut: key })} label={statut.label} count={compteurs[key] ?? 0} dot={DOTS[statut.tone]} />
                    ))}
                </nav>

                <Card padded>
                    <form onSubmit={submit} className="space-y-3">
                        <div className="grid gap-3 lg:grid-cols-[1fr_160px_auto_auto]">
                            <div className="relative">
                                <span className="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-muted"><Svg>{icons.search}</Svg></span>
                                <input type="search" value={form.recherche} onChange={(event) => setForm({ ...form, recherche: event.target.value })} placeholder="N° facture, n° bon, mandat, fournisseur..." className={`${inputSmall} pl-10`} data-shortcut-search />
                            </div>
                            <select value={form.exercice_id} onChange={(event) => setForm({ ...form, exercice_id: event.target.value })} className={selectClass} aria-label="Exercice">
                                <option value="tous">Tous exercices</option>
                                {exercices.map((exercice) => <option key={exercice.id} value={exercice.id}>{exercice.annee}{exercice.statut === 'clos' ? ' (clos)' : ''}</option>)}
                            </select>
                            <button type="button" onClick={() => setPlus(!plus)} className="btn-secondary">{plus ? 'Moins de filtres' : 'Plus de filtres'}</button>
                            <button type="submit" className="btn-primary">Rechercher</button>
                        </div>
                        {plus && (
                            <div className="grid gap-3 md:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-6">
                                <FournisseurPicker value={form.fournisseur_id} initial={fournisseur} onChange={(id) => setForm({ ...form, fournisseur_id: id })} />
                                <select value={form.service_id} onChange={(event) => setForm({ ...form, service_id: event.target.value })} className={selectClass} aria-label="Service">
                                    <option value="">Tous services</option>
                                    {services.map((service) => <option key={service.id} value={service.id}>{service.code} — {service.nom}</option>)}
                                </select>
                                <select value={form.imputation_id} onChange={(event) => setForm({ ...form, imputation_id: event.target.value })} className={selectClass} aria-label="Imputation">
                                    <option value="">Toutes imputations</option>
                                    {imputations.map((imputation) => <option key={imputation.id} value={imputation.id}>{imputation.code} — {imputation.libelle}</option>)}
                                </select>
                                <select value={form.service_fait} onChange={(event) => setForm({ ...form, service_fait: event.target.value })} className={selectClass} aria-label="Service fait">
                                    <option value="">Attestation : toutes</option>
                                    <option value="non">Sans attestation</option>
                                    <option value="oui">Avec attestation</option>
                                </select>
                                <label className="flex items-center gap-2 text-sm text-muted">Du<input type="date" value={form.du} onChange={(event) => setForm({ ...form, du: event.target.value })} className={inputSmall} /></label>
                                <label className="flex items-center gap-2 text-sm text-muted">au<input type="date" value={form.au} onChange={(event) => setForm({ ...form, au: event.target.value })} className={inputSmall} /></label>
                            </div>
                        )}
                    </form>
                </Card>

                <Card padded={false} title={`${formatNumber(factures.total)} facture${factures.total > 1 ? 's' : ''}`} subtitle={`Total TTC : ${money(total)}`}
                    actions={<>
                        <a href={route('factures.etat', exportParams)} target="_blank" rel="noreferrer" className="btn-secondary"><Svg>{icons.printer}</Svg>État PDF</a>
                        <a href={route('factures.export', exportParams)} className="btn-secondary"><Svg>{icons.download}</Svg>Excel</a>
                    </>}>
                    {factures.data.length === 0 ? <Empty title="Aucune facture" action={can('factures.create') && <Link href={route('factures.create')} className="btn-primary">Saisir une facture</Link>}>Aucune facture ne correspond à ces critères.</Empty> : (
                        <div className="overflow-x-auto">
                            <table className="min-w-full divide-y divide-line text-sm">
                                <thead className="bg-subtle/60 text-left text-xs font-semibold uppercase tracking-wider text-muted">
                                    <tr><th className="px-5 py-3">Facture</th><th className="px-4 py-3">Fournisseur</th><th className="px-4 py-3">Service</th><th className="px-4 py-3">Imputation</th><th className="px-4 py-3 text-right">Montant TTC</th><th className="px-4 py-3">Étape</th></tr>
                                </thead>
                                <tbody className="divide-y divide-line">
                                    {factures.data.map((facture) => (
                                        <tr key={facture.id} className="cursor-pointer transition hover:bg-subtle" onClick={() => router.visit(route('factures.show', facture.id))}>
                                            <td className="px-5 py-3">
                                                <Link href={route('factures.show', facture.id)} className="font-semibold text-ink hover:text-brand-700 dark:hover:text-brand-300">{facture.numero_facture}</Link>
                                                <p className="text-xs text-muted">du {shortDate(facture.date_facture)} · reçue le {shortDate(facture.date_reception)}</p>
                                            </td>
                                            <td className="max-w-xs px-4 py-3"><p className="truncate font-medium text-ink">{facture.fournisseur?.raison_sociale}</p><p className="font-mono text-xs text-muted">{facture.fournisseur?.code}</p></td>
                                            <td className="px-4 py-3 text-muted">{facture.service || '—'}</td>
                                            <td className="px-4 py-3 font-mono text-xs text-muted">{facture.imputation || '—'}</td>
                                            <td className="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums text-ink">{money(facture.montant_ttc)}</td>
                                            <td className="px-4 py-3">
                                                <StatutBadge statut={facture.statut} />
                                                {facture.statut === 'recue' && !facture.service_fait && <p className="mt-1 text-xs font-semibold text-amber-700 dark:text-amber-300">Service fait en attente</p>}
                                                {facture.jours !== null && facture.jours >= 30 && <p className="mt-1 text-xs font-semibold text-amber-700 dark:text-amber-300">depuis {facture.jours} j</p>}
                                            </td>
                                        </tr>
                                    ))}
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

function Tab({ active, onClick, label, count, dot }) {
    return (
        <button type="button" onClick={onClick} aria-pressed={active} className={`flex shrink-0 items-center gap-2 rounded-xl px-3.5 py-2 text-sm font-semibold transition ${active ? 'bg-brand-700 text-white shadow-sm dark:bg-brand-600' : 'text-muted hover:bg-subtle hover:text-ink'}`}>
            {dot && <span className={`h-2 w-2 rounded-full ${dot}`} />}
            {label}
            <span className={`rounded-full px-1.5 text-xs tabular-nums ${active ? 'bg-white/20' : 'bg-subtle'}`}>{formatNumber(count)}</span>
        </button>
    );
}
