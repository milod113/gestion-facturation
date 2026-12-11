import { Card, Empty, Flash, Svg, formatNumber, icons, inputSmall, moneyShort, shortDate } from '@/Components/Facturation';
import InputError from '@/Components/InputError';
import PageHeader from '@/Components/PageHeader';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';

/** Exercices du bureau : ouverture de l'année, clôture quand toutes ses factures sont parties aux finances. */
export default function Index({ exercices, suivante }) {
    const { flash = {} } = usePage().props;
    const [aForcer, setAForcer] = useState(null);

    const basculer = (exercice, forcer = false) => {
        const clore = exercice.statut === 'ouvert';
        if (!forcer && !window.confirm(clore
            ? `Clôturer l'exercice ${exercice.annee} ? Ses factures ne pourront plus être modifiées ni avancer au bureau. Les retours des finances (mandats, paiements) pourront toujours être notés.`
            : `Rouvrir l'exercice ${exercice.annee} ?`)) return;
        setAForcer(exercice);
        router.patch(route('exercices.statut', exercice.id), forcer ? { forcer: true } : {}, { preserveScroll: true });
    };

    return (
        <AuthenticatedLayout header={<PageHeader eyebrow="Paramétrage" title="Exercices" description="Une année de factures du bureau. Clôturez-la quand toutes ses factures ont été transmises aux finances." />}>
            <Head title="Exercices" />
            <div className="space-y-5 px-5 pb-14 pt-7 lg:px-10">
                <Flash />
                {flash.error?.includes('Confirmez la clôture') && aForcer && (
                    <button type="button" onClick={() => window.confirm('Clôturer malgré les factures encore au bureau ?') && basculer(aForcer, true)} className="btn-secondary text-red-700 dark:text-red-300">Clôturer quand même</button>
                )}

                <div className="grid gap-5 xl:grid-cols-[minmax(0,1fr)_320px] xl:items-start">
                    <Card padded={false} title="Exercices" subtitle={`${exercices.length} exercice(s)`}>
                        {exercices.length === 0 ? <Empty title="Aucun exercice">Ouvrez l'exercice de l'année pour enregistrer des factures.</Empty> : (
                            <div className="overflow-x-auto">
                                <table className="min-w-full divide-y divide-line text-sm">
                                    <thead className="bg-subtle/60 text-left text-xs font-semibold uppercase tracking-wider text-muted">
                                        <tr><th className="px-5 py-3">Exercice</th><th className="px-4 py-3 text-right">Factures</th><th className="px-4 py-3 text-right">Montant TTC</th><th className="px-4 py-3 text-right">Au bureau</th><th className="px-4 py-3 text-right">Chez les finances</th><th className="px-4 py-3 text-right">Mandatées</th><th className="px-4 py-3" /></tr>
                                    </thead>
                                    <tbody className="divide-y divide-line">
                                        {exercices.map((exercice) => (
                                            <tr key={exercice.id} className="transition hover:bg-subtle/50">
                                                <td className="px-5 py-3">
                                                    <Link href={route('factures.index', { exercice_id: exercice.id })} className="font-display text-base font-extrabold text-ink hover:text-brand-700 dark:hover:text-brand-300">{exercice.annee}</Link>
                                                    <p className="mt-0.5 text-xs">
                                                        {exercice.statut === 'ouvert'
                                                            ? <span className="font-semibold text-emerald-700 dark:text-emerald-300">Ouvert</span>
                                                            : <span className="text-muted">Clos le {shortDate(exercice.cloture_at)}{exercice.cloture_par?.name && ` par ${exercice.cloture_par.name}`}</span>}
                                                    </p>
                                                </td>
                                                <td className="px-4 py-3 text-right tabular-nums">{formatNumber(exercice.factures_count)}</td>
                                                <td className="whitespace-nowrap px-4 py-3 text-right tabular-nums">{moneyShort(exercice.factures_sum_montant_ttc ?? 0)}</td>
                                                <td className={`px-4 py-3 text-right font-semibold tabular-nums ${exercice.au_bureau_count > 0 ? 'text-amber-700 dark:text-amber-300' : 'text-muted'}`}>{formatNumber(exercice.au_bureau_count)}</td>
                                                <td className="px-4 py-3 text-right tabular-nums">{formatNumber(exercice.chez_finances_count)}</td>
                                                <td className="px-4 py-3 text-right tabular-nums">{formatNumber(exercice.mandatees_count)}</td>
                                                <td className="whitespace-nowrap px-4 py-3 text-right">
                                                    <button type="button" onClick={() => basculer(exercice)} className="btn-secondary !py-1.5 text-xs">{exercice.statut === 'ouvert' ? 'Clôturer' : 'Rouvrir'}</button>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                    </Card>

                    <div className="space-y-5">
                        <NouvelExercice suivante={suivante} />
                        <Card title="Au bureau, chez les finances">
                            <ul className="space-y-2 text-sm text-muted">
                                <li><strong className="text-ink">Au bureau</strong> : reçues, vérifiées ou retournées par les finances. À traiter avant de clôturer.</li>
                                <li><strong className="text-ink">Chez les finances</strong> : transmises par bordereau, engagées ou visées, en attente du mandat.</li>
                                <li>Les crédits budgétaires sont suivis par la sous-direction des finances, pas dans cette application.</li>
                            </ul>
                        </Card>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}

function NouvelExercice({ suivante }) {
    const { data, setData, post, processing, errors } = useForm({ annee: suivante });
    const submit = (event) => { event.preventDefault(); post(route('exercices.store'), { preserveScroll: true, onSuccess: () => setData('annee', Number(data.annee) + 1) }); };
    return (
        <Card title="Ouvrir un exercice" subtitle="Par exemple l'exercice suivant, avant le 1er janvier.">
            <form onSubmit={submit} className="flex flex-wrap items-start gap-2">
                <div><input type="number" min="2000" max="2100" value={data.annee} onChange={(event) => setData('annee', event.target.value)} className={`${inputSmall} w-32`} aria-label="Année" /><InputError message={errors.annee} className="mt-1" /></div>
                <button type="submit" disabled={processing} className="btn-primary"><Svg>{icons.plus}</Svg>Ouvrir</button>
            </form>
        </Card>
    );
}
