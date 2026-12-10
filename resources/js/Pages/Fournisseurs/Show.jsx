import AuditInfo from '@/Components/AuditInfo';
import { Card, Flash, StatutBadge, Svg, formatNumber, icons, money, shortDate, usePermissions } from '@/Components/Facturation';
import PageHeader from '@/Components/PageHeader';
import { RecordReminders } from '@/Components/Reminders';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';

const TYPES = { bon_commande: 'Bon de commande', convention: 'Convention', marche: 'Marché' };

export default function Show({ fournisseur, parAnnee, factures, marches, enAttente, rappels }) {
    const can = usePermissions();
    const destroy = () => { if (window.confirm(`Supprimer ${fournisseur.raison_sociale} ?`)) router.delete(route('fournisseurs.destroy', fournisseur.id)); };

    return (
        <AuthenticatedLayout header={<PageHeader eyebrow={`Fournisseur ${fournisseur.code}`} title={fournisseur.raison_sociale} description={fournisseur.actif ? 'Actif' : 'Inactif'}
            actions={<>
                <Link href={route('fournisseurs.index')} className="btn-secondary"><Svg>{icons.back}</Svg>Fournisseurs</Link>
                <a href={route('fournisseurs.releve', fournisseur.id)} target="_blank" rel="noreferrer" className="btn-secondary"><Svg>{icons.printer}</Svg>Relevé PDF</a>
                {can('factures.create') && <Link href={route('factures.create', { fournisseur_id: fournisseur.id })} className="btn-secondary"><Svg>{icons.plus}</Svg>Facture</Link>}
                {can('fournisseurs.update') && <Link href={route('fournisseurs.edit', fournisseur.id)} className="btn-primary"><Svg>{icons.pencil}</Svg>Modifier</Link>}
                {can('fournisseurs.delete') && <button type="button" onClick={destroy} className="btn-secondary text-red-700 dark:text-red-300"><Svg>{icons.trash}</Svg></button>}
            </>} />}>
            <Head title={fournisseur.raison_sociale} />
            <div className="space-y-5 px-5 pb-14 pt-7 lg:px-10">
                <Flash />
                <AuditInfo record={fournisseur} />
                {fournisseur.champs_manquants.length > 0 && <div className="rounded-2xl border border-amber-200 bg-amber-50 px-5 py-3.5 text-sm font-semibold text-amber-800 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-200">Fiche incomplète : {fournisseur.champs_manquants.join(', ')} manquant(s), nécessaire(s) au mandatement.</div>}

                <div className="grid gap-5 xl:grid-cols-[minmax(0,1fr)_360px] xl:items-start">
                    <div className="space-y-5">
                        <Card title="Facturation par exercice" subtitle={`En attente de paiement : ${money(enAttente)}`} padded={false}>
                            {parAnnee.length === 0 ? <p className="p-5 text-sm text-muted">Aucune facture pour ce fournisseur.</p> : (
                                <table className="min-w-full divide-y divide-line text-sm">
                                    <thead className="bg-subtle/60 text-left text-xs font-semibold uppercase tracking-wider text-muted"><tr><th className="px-5 py-3">Exercice</th><th className="px-4 py-3 text-right">Factures</th><th className="px-4 py-3 text-right">Facturé TTC</th><th className="px-4 py-3 text-right">Mandaté</th></tr></thead>
                                    <tbody className="divide-y divide-line">{parAnnee.map((ligne) => <tr key={ligne.annee}><td className="px-5 py-3 font-semibold">{ligne.annee}</td><td className="px-4 py-3 text-right tabular-nums">{formatNumber(ligne.nombre)}</td><td className="px-4 py-3 text-right font-semibold tabular-nums">{money(ligne.montant)}</td><td className="px-4 py-3 text-right tabular-nums">{money(ligne.mandate)}</td></tr>)}</tbody>
                                </table>
                            )}
                        </Card>

                        <Card title="Dernières factures" padded={false} actions={<Link href={route('factures.index', { fournisseur_id: fournisseur.id, exercice_id: 'tous' })} className="text-sm font-semibold text-brand-700 hover:underline dark:text-brand-300">Toutes ses factures</Link>}>
                            {factures.length === 0 ? <p className="p-5 text-sm text-muted">Aucune facture.</p> : (
                                <ul className="divide-y divide-line">
                                    {factures.map((facture) => (
                                        <li key={facture.id}><Link href={route('factures.show', facture.id)} className="flex items-center justify-between gap-3 px-5 py-3 transition hover:bg-subtle">
                                            <div><p className="font-semibold text-ink">{facture.numero_facture}</p><p className="text-xs text-muted">du {shortDate(facture.date_facture)}</p></div>
                                            <div className="flex items-center gap-3"><span className="font-semibold tabular-nums">{money(facture.montant_ttc)}</span><StatutBadge statut={facture.statut} /></div>
                                        </Link></li>
                                    ))}
                                </ul>
                            )}
                        </Card>

                        <Card title="Marchés et bons de commande" padded={false} actions={can('marches.create') && <Link href={route('marches.create', { fournisseur_id: fournisseur.id })} className="btn-secondary"><Svg>{icons.plus}</Svg>Ajouter</Link>}>
                            {marches.length === 0 ? <p className="p-5 text-sm text-muted">Aucun marché ni bon de commande.</p> : (
                                <ul className="divide-y divide-line">
                                    {marches.map((marche) => (
                                        <li key={marche.id}><Link href={route('marches.show', marche.id)} className="flex items-center justify-between gap-3 px-5 py-3 transition hover:bg-subtle">
                                            <div className="min-w-0"><p className="font-semibold text-ink">{TYPES[marche.type]} {marche.numero}</p><p className="truncate text-xs text-muted">{marche.objet}</p></div>
                                            <span className="shrink-0 font-semibold tabular-nums">{money(marche.montant)}</span>
                                        </Link></li>
                                    ))}
                                </ul>
                            )}
                        </Card>
                    </div>

                    <div className="space-y-5">
                        <Card title="Coordonnées">
                            <dl className="space-y-3 text-sm">
                                {[['Adresse', fournisseur.adresse], ['Téléphone', fournisseur.telephone], ['E-mail', fournisseur.email], ['NIF', fournisseur.nif], ['NIS', fournisseur.nis], ['RC', fournisseur.rc], ["Article d'imposition", fournisseur.article_imposition], ['RIB', fournisseur.rib], ['Banque', fournisseur.banque], ['Observation', fournisseur.observation]].map(([label, value]) => (
                                    <div key={label}><dt className="text-xs font-semibold uppercase tracking-wider text-muted">{label}</dt><dd className={`mt-0.5 break-words ${value ? 'text-ink' : 'text-muted/60'} ${['NIF', 'RIB', 'NIS'].includes(label) ? 'font-mono' : ''}`}>{value || '—'}</dd></div>
                                ))}
                            </dl>
                        </Card>
                        <RecordReminders rappels={rappels} fiche={{ type: 'fournisseur', id: fournisseur.id, label: fournisseur.raison_sociale }} />
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
