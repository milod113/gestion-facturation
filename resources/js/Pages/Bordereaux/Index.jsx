import { Card, Empty, Flash, Pagination, Svg, formatNumber, icons, money, shortDate, usePermissions } from '@/Components/Facturation';
import PageHeader from '@/Components/PageHeader';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';

export default function Index({ bordereaux, aTransmettre }) {
    const can = usePermissions();
    return (
        <AuthenticatedLayout header={<PageHeader eyebrow="Facturation" title="Bordereaux d'envoi aux finances" description="Lots de factures vérifiées transmis à la sous-direction des finances."
            actions={can('bordereaux.create') && <Link href={route('bordereaux.create')} className="btn-primary"><Svg>{icons.plus}</Svg>Nouveau bordereau</Link>} />}>
            <Head title="Bordereaux d'envoi" />
            <div className="space-y-5 px-5 pb-14 pt-7 lg:px-10">
                <Flash />
                {aTransmettre > 0 && (
                    <div className="rounded-2xl border border-violet-200 bg-violet-50 px-5 py-3.5 text-sm font-semibold text-violet-800 dark:border-violet-800 dark:bg-violet-950 dark:text-violet-200">
                        {formatNumber(aTransmettre)} facture(s) vérifiée(s) attendent d'être transmises aux finances.
                        {can('bordereaux.create') && <Link href={route('bordereaux.create')} className="ml-2 underline">Préparer un bordereau</Link>}
                    </div>
                )}
                <Card padded={false}>
                    {bordereaux.data.length === 0 ? <Empty title="Aucun bordereau">Les factures vérifiées s'envoient aux finances par bordereau.</Empty> : (
                        <div className="overflow-x-auto">
                            <table className="min-w-full divide-y divide-line text-sm">
                                <thead className="bg-subtle/60 text-left text-xs font-semibold uppercase tracking-wider text-muted"><tr><th className="px-5 py-3">Bordereau</th><th className="px-4 py-3">Envoyé le</th><th className="px-4 py-3">Par</th><th className="px-4 py-3 text-right">Factures</th><th className="px-4 py-3 text-right">Total TTC</th><th className="px-4 py-3" /></tr></thead>
                                <tbody className="divide-y divide-line">
                                    {bordereaux.data.map((bordereau) => (
                                        <tr key={bordereau.id} className="cursor-pointer transition hover:bg-subtle" onClick={() => router.visit(route('bordereaux.show', bordereau.id))}>
                                            <td className="px-5 py-3 font-semibold text-ink">n° {bordereau.numero}</td>
                                            <td className="px-4 py-3">{shortDate(bordereau.date_envoi)}</td>
                                            <td className="px-4 py-3 text-muted">{bordereau.creator?.name || '—'}</td>
                                            <td className="px-4 py-3 text-right tabular-nums">{formatNumber(bordereau.factures_count)}</td>
                                            <td className="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums">{money(bordereau.factures_sum_montant_ttc ?? 0)}</td>
                                            <td className="px-4 py-3 text-right"><a href={route('bordereaux.pdf', bordereau.id)} target="_blank" rel="noreferrer" onClick={(event) => event.stopPropagation()} className="btn-secondary !py-1.5 text-xs"><Svg>{icons.printer}</Svg>PDF</a></td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </Card>
                <Pagination page={bordereaux} label="bordereaux" />
            </div>
        </AuthenticatedLayout>
    );
}
