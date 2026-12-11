import AuditInfo from '@/Components/AuditInfo';
import { Card, Flash, StatutBadge, Svg, icons, money, shortDate } from '@/Components/Facturation';
import PageHeader from '@/Components/PageHeader';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link } from '@inertiajs/react';

export default function Show({ bordereau, factures }) {
    const total = factures.reduce((sum, facture) => sum + Number(facture.montant_ttc), 0);
    return (
        <AuthenticatedLayout header={<PageHeader eyebrow="Bordereaux d'envoi" title={`Bordereau n° ${bordereau.numero}`} description={`Envoyé le ${shortDate(bordereau.date_envoi)} à ${bordereau.destinataire}`}
            actions={<>
                <Link href={route('bordereaux.index')} className="btn-secondary"><Svg>{icons.back}</Svg>Bordereaux</Link>
                <a href={route('bordereaux.pdf', bordereau.id)} target="_blank" rel="noreferrer" className="btn-primary"><Svg>{icons.printer}</Svg>Imprimer le bordereau</a>
            </>} />}>
            <Head title={`Bordereau ${bordereau.numero}`} />
            <div className="space-y-5 px-5 pb-14 pt-7 lg:px-10">
                <Flash />
                <AuditInfo record={bordereau} />
                <Card padded={false} title={`${factures.length} facture(s) · ${money(total)}`} subtitle={bordereau.observation}>
                    <ul className="divide-y divide-line">
                        {factures.map((facture, index) => (
                            <li key={facture.id}>
                                <Link href={route('factures.show', facture.id)} className="flex items-center justify-between gap-3 px-5 py-3 transition hover:bg-subtle">
                                    <div className="flex items-center gap-4">
                                        <span className="w-6 text-right text-sm text-muted">{index + 1}</span>
                                        <div><p className="font-semibold text-ink">{facture.numero_facture} <span className="font-normal text-muted">· {facture.fournisseur}</span></p><p className="text-xs text-muted">du {shortDate(facture.date_facture)} · {facture.imputation}</p></div>
                                    </div>
                                    <div className="flex items-center gap-3"><span className="font-semibold tabular-nums">{money(facture.montant_ttc)}</span><StatutBadge statut={facture.statut} /></div>
                                </Link>
                            </li>
                        ))}
                    </ul>
                </Card>
            </div>
        </AuthenticatedLayout>
    );
}
