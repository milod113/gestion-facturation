import AuditInfo from '@/Components/AuditInfo';
import { Card, Flash, Progress, StatutBadge, Svg, icons, money, shortDate, usePermissions } from '@/Components/Facturation';
import PageHeader from '@/Components/PageHeader';
import { RecordReminders } from '@/Components/Reminders';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';

export default function Show({ marche, facture, factures, rappels }) {
    const can = usePermissions();
    const reste = Number(marche.montant) - facture;
    const taux = Number(marche.montant) > 0 ? (facture / Number(marche.montant)) * 100 : 0;
    const destroy = () => { if (window.confirm(`Supprimer ${marche.libelle} ?`)) router.delete(route('marches.destroy', marche.id)); };
    const infos = [
        ['Fournisseur', marche.fournisseur && <Link href={route('fournisseurs.show', marche.fournisseur.id)} className="font-semibold text-brand-700 hover:underline dark:text-brand-300">{marche.fournisseur.raison_sociale}</Link>],
        ['Exercice', marche.exercice?.annee],
        ['Imputation', marche.imputation && `${marche.imputation.code} — ${marche.imputation.libelle}`],
        ['Service', marche.service && `${marche.service.code} — ${marche.service.nom}`],
        ['Signé le', shortDate(marche.date_signature)],
        ['Fin', marche.date_fin && shortDate(marche.date_fin)],
        ['Observation', marche.observation],
    ];

    return (
        <AuthenticatedLayout header={<PageHeader eyebrow={marche.fournisseur?.raison_sociale} title={marche.libelle} description={marche.objet}
            actions={<>
                <Link href={route('marches.index')} className="btn-secondary"><Svg>{icons.back}</Svg>Liste</Link>
                {can('factures.create') && marche.statut === 'en_cours' && <Link href={route('factures.create', { marche_id: marche.id })} className="btn-secondary"><Svg>{icons.plus}</Svg>Facture</Link>}
                {can('marches.update') && <Link href={route('marches.edit', marche.id)} className="btn-primary"><Svg>{icons.pencil}</Svg>Modifier</Link>}
                {can('marches.delete') && factures.length === 0 && <button type="button" onClick={destroy} className="btn-secondary text-red-700 dark:text-red-300" aria-label="Supprimer"><Svg>{icons.trash}</Svg></button>}
            </>} />}>
            <Head title={marche.libelle} />
            <div className="space-y-5 px-5 pb-14 pt-7 lg:px-10">
                <Flash />
                <AuditInfo record={marche} />
                <div className="grid gap-5 xl:grid-cols-[minmax(0,1fr)_360px] xl:items-start">
                    <Card title="Factures rattachées" padded={false}>
                        {factures.length === 0 ? <p className="p-5 text-sm text-muted">Aucune facture rattachée pour l'instant.</p> : (
                            <ul className="divide-y divide-line">
                                {factures.map((item) => (
                                    <li key={item.id}>
                                        <Link href={route('factures.show', item.id)} className="flex items-center justify-between gap-3 px-5 py-3 transition hover:bg-subtle">
                                            <div><p className="font-semibold text-ink">{item.numero_facture}</p><p className="text-xs text-muted">du {shortDate(item.date_facture)}</p></div>
                                            <div className="flex items-center gap-3"><span className="font-semibold tabular-nums">{money(item.montant_ttc)}</span><StatutBadge statut={item.statut} /></div>
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Card>
                    <div className="space-y-5">
                        <Card title="Consommation" subtitle={marche.statut_label}>
                            <Progress value={taux} />
                            <dl className="mt-4 space-y-2 text-sm">
                                <div className="flex justify-between gap-4"><dt className="text-muted">Montant</dt><dd className="font-medium tabular-nums">{money(marche.montant)}</dd></div>
                                <div className="flex justify-between gap-4"><dt className="text-muted">Facturé (factures vérifiées)</dt><dd className="font-medium tabular-nums">{money(facture)}</dd></div>
                                <div className="flex justify-between gap-4"><dt className="text-muted">Reste à facturer</dt><dd className="font-bold tabular-nums">{money(reste)}</dd></div>
                            </dl>
                        </Card>
                        <Card title="Informations">
                            <dl className="space-y-3 text-sm">
                                {infos.map(([label, value]) => <div key={label}><dt className="text-xs font-semibold uppercase tracking-wider text-muted">{label}</dt><dd className={`mt-0.5 ${value ? 'text-ink' : 'text-muted/60'}`}>{value || '—'}</dd></div>)}
                            </dl>
                        </Card>
                        <RecordReminders rappels={rappels} fiche={{ type: 'marche', id: marche.id, label: marche.libelle }} />
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
