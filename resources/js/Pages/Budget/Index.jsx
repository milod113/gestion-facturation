import { Card, Empty, Flash, Picker, Progress, Svg, icons, inputSmall, money, selectClass, usePermissions } from '@/Components/Facturation';
import InputError from '@/Components/InputError';
import PageHeader from '@/Components/PageHeader';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';

export default function Index({ exercice, exercices, lignes, imputations }) {
    const can = usePermissions();
    const { flash = {} } = usePage().props;
    const gerer = can('budget.manage') && exercice?.statut === 'ouvert';
    const [edition, setEdition] = useState(null);
    const totaux = lignes.reduce((t, ligne) => ({ ouvert: t.ouvert + ligne.ouvert, engage: t.engage + ligne.engage, mandate: t.mandate + ligne.mandate, disponible: t.disponible + ligne.disponible }), { ouvert: 0, engage: 0, mandate: 0, disponible: 0 });
    const sansCredit = imputations.filter((imputation) => !lignes.some((ligne) => ligne.credit_id && ligne.imputation.id === imputation.id));

    const toggleExercice = () => {
        const clore = exercice.statut === 'ouvert';
        if (!window.confirm(clore ? `Clôturer l'exercice ${exercice.annee} ? Ses factures et crédits ne pourront plus être modifiés.` : `Rouvrir l'exercice ${exercice.annee} ?`)) return;
        router.patch(route('budget.exercices.statut', exercice.id), {}, { preserveScroll: true });
    };
    const forcerCloture = () => { if (window.confirm('Clôturer malgré les factures non payées ?')) router.patch(route('budget.exercices.statut', exercice.id), { forcer: true }, { preserveScroll: true }); };
    const removeCredit = (ligne) => { if (window.confirm(`Supprimer le crédit de ${ligne.imputation.code} ?`)) router.delete(route('budget.credits.destroy', ligne.credit_id), { preserveScroll: true }); };

    return (
        <AuthenticatedLayout header={<PageHeader eyebrow="Budget" title="Crédits et exercices" description="Crédits ouverts par imputation, ce qui est engagé, mandaté et encore disponible."
            actions={exercices.length > 0 && <select value={exercice?.id ?? ''} onChange={(event) => router.get(route('budget.index'), { exercice_id: event.target.value })} className={`${selectClass} w-auto`} aria-label="Exercice">
                {exercices.map((item) => <option key={item.id} value={item.id}>Exercice {item.annee}{item.statut === 'clos' ? ' (clos)' : ''}</option>)}
            </select>} />}>
            <Head title="Budget" />
            <div className="space-y-5 px-5 pb-14 pt-7 lg:px-10">
                <Flash />
                {flash.error?.includes('Confirmez la clôture') && can('budget.manage') && <button type="button" onClick={forcerCloture} className="btn-secondary text-red-700">Clôturer quand même</button>}

                {!exercice ? <Card><Empty title="Aucun exercice">Ouvrez l'exercice de l'année pour commencer.</Empty></Card> : <>
                    <section className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        <Tile label="Crédits ouverts" value={money(totaux.ouvert)} />
                        <Tile label="Engagé" value={money(totaux.engage)} detail={totaux.ouvert > 0 ? `${((totaux.engage / totaux.ouvert) * 100).toFixed(1)} % des crédits` : null} />
                        <Tile label="Mandaté" value={money(totaux.mandate)} />
                        <Tile label="Disponible" value={money(totaux.disponible)} tone={totaux.disponible < 0 ? 'text-red-600' : 'text-emerald-700 dark:text-emerald-300'} />
                    </section>

                    <Card padded={false} title={`Exercice ${exercice.annee}`} subtitle={exercice.statut === 'clos' ? 'Exercice clos : crédits et factures en lecture seule.' : 'Exercice ouvert.'}
                        actions={can('budget.manage') && <button type="button" onClick={toggleExercice} className="btn-secondary">{exercice.statut === 'ouvert' ? 'Clôturer l\'exercice' : 'Rouvrir l\'exercice'}</button>}>
                        {lignes.length === 0 ? <Empty title="Aucun crédit ouvert">{gerer ? 'Ouvrez les crédits par imputation ci-dessous.' : 'Aucun crédit pour cet exercice.'}</Empty> : (
                            <div className="overflow-x-auto">
                                <table className="min-w-full divide-y divide-line text-sm">
                                    <thead className="bg-subtle/60 text-left text-xs font-semibold uppercase tracking-wider text-muted">
                                        <tr><th className="px-5 py-3">Imputation</th><th className="px-4 py-3 text-right">Ouvert</th><th className="px-4 py-3 text-right">Engagé</th><th className="px-4 py-3 text-right">Mandaté</th><th className="px-4 py-3 text-right">Disponible</th><th className="w-44 px-4 py-3">Consommation</th>{gerer && <th className="px-4 py-3" />}</tr>
                                    </thead>
                                    <tbody className="divide-y divide-line">
                                        {lignes.map((ligne) => (
                                            <tr key={ligne.imputation.id}>
                                                <td className="px-5 py-3">
                                                    <Link href={route('factures.index', { imputation_id: ligne.imputation.id, exercice_id: exercice.id })} className="font-mono text-xs font-semibold text-ink hover:text-brand-700">{ligne.imputation.code}</Link>
                                                    <p className="text-sm text-ink">{ligne.imputation.libelle}</p>
                                                    {ligne.en_attente > 0 && <p className="text-xs text-muted">{money(ligne.en_attente)} en attente d'engagement</p>}
                                                    {!ligne.credit_id && <p className="text-xs font-semibold text-amber-700 dark:text-amber-300">Factures sans crédit ouvert</p>}
                                                </td>
                                                <td className="whitespace-nowrap px-4 py-3 text-right tabular-nums">{money(ligne.ouvert)}</td>
                                                <td className="whitespace-nowrap px-4 py-3 text-right tabular-nums">{money(ligne.engage)}</td>
                                                <td className="whitespace-nowrap px-4 py-3 text-right tabular-nums">{money(ligne.mandate)}</td>
                                                <td className={`whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums ${ligne.disponible < 0 ? 'text-red-600' : ''}`}>{money(ligne.disponible)}</td>
                                                <td className="px-4 py-3">{ligne.taux !== null ? <><Progress value={ligne.taux} /><p className="mt-1 text-xs text-muted">{ligne.taux} %</p></> : <span className="text-xs text-muted">—</span>}</td>
                                                {gerer && <td className="whitespace-nowrap px-4 py-3 text-right">{ligne.credit_id && <>
                                                    <button type="button" onClick={() => setEdition(ligne)} className="rounded-lg p-1.5 text-brand-700 hover:bg-brand-50 dark:text-brand-300" aria-label="Modifier le crédit"><Svg>{icons.pencil}</Svg></button>
                                                    {ligne.engage === 0 && <button type="button" onClick={() => removeCredit(ligne)} className="rounded-lg p-1.5 text-red-600 hover:bg-red-50" aria-label="Supprimer le crédit"><Svg>{icons.trash}</Svg></button>}
                                                </>}</td>}
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                    </Card>

                    {gerer && <div className="grid gap-5 lg:grid-cols-2">
                        {edition ? <EditCredit ligne={edition} onDone={() => setEdition(null)} /> : <NewCredit exercice={exercice} imputations={sansCredit} />}
                        <NewExercice />
                    </div>}
                    {!gerer && can('budget.manage') && <NewExercice />}
                </>}
                {!exercice && can('budget.manage') && <NewExercice />}
            </div>
        </AuthenticatedLayout>
    );
}

function NewCredit({ exercice, imputations }) {
    const { data, setData, post, processing, errors, reset } = useForm({ exercice_id: exercice.id, imputation_id: '', montant: '', observation: '' });
    const submit = (event) => { event.preventDefault(); post(route('budget.credits.store'), { preserveScroll: true, onSuccess: () => reset('imputation_id', 'montant', 'observation') }); };
    return (
        <Card title="Ouvrir un crédit" subtitle={imputations.length ? `Exercice ${exercice.annee}` : 'Toutes les imputations actives ont déjà un crédit.'}>
            <form onSubmit={submit} className="space-y-3">
                <Picker id="imputation_id" items={imputations} value={data.imputation_id} onChange={(id) => setData('imputation_id', id)} error={errors.imputation_id} describe={(item) => [item.code, item.libelle]} placeholder="Imputation..." emptyLabel="Créez les imputations dans Référentiels." />
                <InputError message={errors.imputation_id} />
                <input type="number" step="0.01" min="0" value={data.montant} onChange={(event) => setData('montant', event.target.value)} placeholder="Montant du crédit (DA)" className={inputSmall} />
                <InputError message={errors.montant} />
                <input value={data.observation} onChange={(event) => setData('observation', event.target.value)} placeholder="Observation (facultatif)" className={inputSmall} />
                <button type="submit" disabled={processing} className="btn-primary">Ouvrir le crédit</button>
            </form>
        </Card>
    );
}

function EditCredit({ ligne, onDone }) {
    const { data, setData, put, processing, errors } = useForm({ montant: ligne.ouvert, observation: ligne.observation ?? '' });
    const submit = (event) => { event.preventDefault(); put(route('budget.credits.update', ligne.credit_id), { preserveScroll: true, onSuccess: onDone }); };
    return (
        <Card title={`Modifier le crédit ${ligne.imputation.code}`} subtitle={`Déjà engagé : ${money(ligne.engage)}`}>
            <form onSubmit={submit} className="space-y-3">
                <input type="number" step="0.01" min="0" value={data.montant} onChange={(event) => setData('montant', event.target.value)} className={inputSmall} autoFocus />
                <InputError message={errors.montant} />
                <input value={data.observation} onChange={(event) => setData('observation', event.target.value)} placeholder="Observation" className={inputSmall} />
                <div className="flex gap-2"><button type="submit" disabled={processing} className="btn-primary">Enregistrer</button><button type="button" onClick={onDone} className="btn-secondary">Annuler</button></div>
            </form>
        </Card>
    );
}

function NewExercice() {
    const { data, setData, post, processing, errors } = useForm({ annee: new Date().getFullYear() + 1 });
    const submit = (event) => { event.preventDefault(); post(route('budget.exercices.store')); };
    return (
        <Card title="Ouvrir un exercice" subtitle="Par exemple l'exercice suivant, avant le 1er janvier.">
            <form onSubmit={submit} className="flex flex-wrap items-start gap-2">
                <div><input type="number" min="2000" max="2100" value={data.annee} onChange={(event) => setData('annee', event.target.value)} className={`${inputSmall} w-32`} /><InputError message={errors.annee} className="mt-1" /></div>
                <button type="submit" disabled={processing} className="btn-secondary">Ouvrir</button>
            </form>
        </Card>
    );
}

function Tile({ label, value, detail, tone = 'text-ink' }) {
    return <div className="rounded-2xl border border-line bg-surface p-5 shadow-card"><p className="text-xs font-semibold uppercase tracking-wider text-muted">{label}</p><p className={`mt-2 text-xl font-bold tabular-nums ${tone}`}>{value}</p>{detail && <p className="mt-1 text-xs text-muted">{detail}</p>}</div>;
}
