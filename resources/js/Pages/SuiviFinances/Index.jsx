import { Card, Empty, Flash, StatutBadge, Svg, formatNumber, icons, inputSmall, money, selectClass, shortDate, usePermissions } from '@/Components/Facturation';
import InputError from '@/Components/InputError';
import PageHeader from '@/Components/PageHeader';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';

/** Suivi des dossiers envoyés aux finances : sans nouvelle (à relancer) et retournés (à corriger). */
export default function SuiviFinances({ filtres, seuil, sansRetour, retournees, relances, exercices, prochainNumero, destinataire, aujourdhui }) {
    const [onglet, setOnglet] = useState(filtres.onglet);
    const apply = (changes) => router.get(route('suivi-finances.index'),
        Object.fromEntries(Object.entries({ ...filtres, onglet, ...changes }).filter(([, value]) => value !== null && value !== '')), { preserveState: true, preserveScroll: true, replace: true });

    return (
        <AuthenticatedLayout header={<PageHeader eyebrow="Facturation" title="Suivi des finances" description="Factures transmises restées sans nouvelle, lettres de relance, et dossiers retournés à corriger." />}>
            <Head title="Suivi des finances" />
            <div className="space-y-5 px-5 pb-14 pt-7 lg:px-10">
                <Flash />
                <RelanceCreee relances={relances} />

                <section className="grid gap-4 sm:grid-cols-2">
                    <Onglet actif={onglet === 'sans_retour'} onClick={() => setOnglet('sans_retour')} icon={icons.clock} tone="amber"
                        titre="Sans retour des finances" nombre={sansRetour.total} montant={sansRetour.montant} detail={`sans nouvelle depuis ${filtres.jours} jour(s) ou plus`} />
                    <Onglet actif={onglet === 'retournees'} onClick={() => setOnglet('retournees')} icon={icons.alert} tone="red"
                        titre="Retournées à corriger" nombre={retournees.total} montant={retournees.montant} detail="à corriger, revérifier puis renvoyer" />
                </section>

                {onglet === 'sans_retour'
                    ? <SansRetour filtres={filtres} seuil={seuil} donnees={sansRetour} relances={relances} exercices={exercices} apply={apply}
                        prochainNumero={prochainNumero} destinataire={destinataire} aujourdhui={aujourdhui} />
                    : <Retournees donnees={retournees} />}
            </div>
        </AuthenticatedLayout>
    );
}

/** Après l'enregistrement d'une lettre : on l'ouvre et on garde un lien si le navigateur bloque la fenêtre. */
function RelanceCreee({ relances }) {
    const { flash = {} } = usePage().props;
    const relance = flash.relance_id ? relances.find((item) => item.id === flash.relance_id) : null;
    useEffect(() => { if (flash.relance_id) window.open(route('relances.pdf', flash.relance_id), '_blank', 'noopener'); }, [flash.relance_id]);
    if (!relance) return null;
    return (
        <div className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-gold-300 bg-gold-100/60 px-5 py-3 text-sm text-ink dark:border-gold-500/40 dark:bg-gold-500/10">
            <p>La lettre de relance <strong>n° {relance.numero}</strong> est prête à imprimer et à signer.</p>
            <a href={route('relances.pdf', relance.id)} target="_blank" rel="noreferrer" className="btn-gold"><Svg>{icons.printer}</Svg>Imprimer la lettre</a>
        </div>
    );
}

function SansRetour({ filtres, seuil, donnees, relances, exercices, apply, prochainNumero, destinataire, aujourdhui }) {
    const can = usePermissions();
    const peutRelancer = can('factures.suivi_finances');
    const [jours, setJours] = useState(filtres.jours);
    const { data, setData, post, processing, errors, reset } = useForm({ date_relance: aujourdhui, destinataire, observation: '', factures: [] });
    const factures = donnees.factures;
    // Les factures cochées qui ne sont plus dans la liste (filtre changé) sont oubliées.
    useEffect(() => { setData('factures', data.factures.filter((id) => factures.some((facture) => facture.id === id))); }, [factures]); // eslint-disable-line react-hooks/exhaustive-deps

    const selection = factures.filter((facture) => data.factures.includes(facture.id));
    const total = selection.reduce((somme, facture) => somme + Number(facture.montant_ttc), 0);
    const tout = factures.length > 0 && selection.length === factures.length;
    const basculer = (id) => setData('factures', data.factures.includes(id) ? data.factures.filter((value) => value !== id) : [...data.factures, id]);
    const appliquerJours = () => { if (Number(jours) !== Number(filtres.jours)) apply({ jours }); };
    const submit = (event) => { event.preventDefault(); post(route('relances.store'), { preserveScroll: true, onSuccess: () => reset('observation', 'factures') }); };
    const erreurFactures = errors.factures || Object.entries(errors).find(([cle]) => cle.startsWith('factures.'))?.[1];

    return (
        <div className="grid gap-5 2xl:grid-cols-[minmax(0,1fr)_320px] 2xl:items-start">
            <Card padded={false} title={`${formatNumber(donnees.total)} facture(s) chez les finances sans nouvelle`}
                subtitle={donnees.tronque ? `Les ${formatNumber(factures.length)} plus anciennes sont affichées.` : 'Les plus anciennes en premier · seule la dernière étape notée compte'}
                actions={
                    <div className="flex flex-wrap items-center gap-2 text-sm">
                        <label className="flex items-center gap-2 text-muted">Depuis
                            <input type="number" min="0" max="999" value={jours} onChange={(event) => setJours(event.target.value)} onBlur={appliquerJours}
                                onKeyDown={(event) => event.key === 'Enter' && appliquerJours()} className={`${inputSmall} !w-20 !py-1.5 text-right`} aria-label="Nombre de jours" />
                            jours</label>
                        {Number(filtres.jours) !== Number(seuil) && <button type="button" onClick={() => { setJours(seuil); apply({ jours: seuil }); }} className="text-xs font-semibold text-brand-700 hover:underline dark:text-brand-300">seuil des alertes ({seuil} j)</button>}
                        <select value={filtres.exercice_id ?? ''} onChange={(event) => apply({ exercice_id: event.target.value })} className={`${selectClass} !w-auto !py-1.5`} aria-label="Exercice">
                            <option value="">Tous les exercices</option>
                            {exercices.map((exercice) => <option key={exercice.id} value={exercice.id}>Exercice {exercice.annee}</option>)}
                        </select>
                    </div>
                }>
                {factures.length === 0 ? <Empty title="Rien à relancer">Aucune facture transmise n'est restée sans nouvelle aussi longtemps.</Empty> : (
                    <div className="overflow-x-auto">
                        <table className="min-w-full divide-y divide-line text-sm">
                            <thead className="bg-subtle/60 text-left text-xs font-semibold uppercase tracking-wider text-muted">
                                <tr>
                                    {peutRelancer && <th className="w-10 px-4 py-3"><input type="checkbox" checked={tout} onChange={() => setData('factures', tout ? [] : factures.map((facture) => facture.id))} className="rounded border-line text-brand-600 focus:ring-brand-500" aria-label="Tout cocher" /></th>}
                                    <th className="px-4 py-3">Facture</th><th className="px-4 py-3">Fournisseur</th><th className="px-4 py-3">Bordereau</th><th className="px-4 py-3">Étape connue</th><th className="px-4 py-3 text-right">Sans nouvelle</th><th className="px-4 py-3">Relances</th><th className="px-4 py-3 text-right">Montant TTC</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-line">
                                {factures.map((facture) => (
                                    <tr key={facture.id} className={`transition hover:bg-subtle/60 ${data.factures.includes(facture.id) ? 'bg-brand-50/50 dark:bg-brand-500/5' : ''}`}>
                                        {peutRelancer && <td className="px-4 py-3"><input type="checkbox" checked={data.factures.includes(facture.id)} onChange={() => basculer(facture.id)} className="rounded border-line text-brand-600 focus:ring-brand-500" aria-label={`Relancer ${facture.numero_facture}`} /></td>}
                                        <td className="whitespace-nowrap px-4 py-3">
                                            <Link href={route('factures.show', facture.id)} className="font-semibold text-ink hover:text-brand-700 dark:hover:text-brand-300">{facture.numero_facture}</Link>
                                            <p className="text-xs text-muted">du {shortDate(facture.date_facture)} · ex. {facture.exercice}</p>
                                        </td>
                                        <td className="max-w-[14rem] px-4 py-3"><p className="truncate font-medium text-ink">{facture.fournisseur?.raison_sociale}</p><p className="font-mono text-xs text-muted">{facture.fournisseur?.code}</p></td>
                                        <td className="whitespace-nowrap px-4 py-3">{facture.bordereau ? <Link href={route('bordereaux.show', facture.bordereau.id)} className="text-brand-700 hover:underline dark:text-brand-300">n° {facture.bordereau.numero}</Link> : '—'}{facture.bordereau && <p className="text-xs text-muted">du {shortDate(facture.bordereau.date_envoi)}</p>}</td>
                                        <td className="px-4 py-3"><StatutBadge statut={facture.statut} /></td>
                                        <td className={`whitespace-nowrap px-4 py-3 text-right font-bold tabular-nums ${facture.jours >= 2 * filtres.jours && filtres.jours > 0 ? 'text-red-600 dark:text-red-400' : 'text-amber-700 dark:text-amber-300'}`}>{facture.jours} j</td>
                                        <td className="whitespace-nowrap px-4 py-3 text-xs text-muted">{facture.relances > 0 ? <><span className="font-semibold text-ink">{facture.relances}×</span> · {shortDate(facture.derniere_relance)}</> : 'jamais'}</td>
                                        <td className="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums text-ink">{money(facture.montant_ttc)}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </Card>

            <div className="grid gap-5 lg:grid-cols-2 2xl:sticky 2xl:top-6 2xl:block 2xl:space-y-5">
                {peutRelancer && (
                    <Card title="Lettre de relance" subtitle={`Elle portera le n° ${prochainNumero}.`}>
                        <form onSubmit={submit} className="space-y-3">
                            <label className="block text-sm font-medium text-ink">Date
                                <input type="date" value={data.date_relance} max={aujourdhui} onChange={(event) => setData('date_relance', event.target.value)} className={`mt-1.5 ${inputSmall}`} />
                                <InputError message={errors.date_relance} className="mt-1" />
                            </label>
                            <label className="block text-sm font-medium text-ink">Destinataire
                                <input value={data.destinataire} onChange={(event) => setData('destinataire', event.target.value)} className={`mt-1.5 ${inputSmall}`} />
                                <InputError message={errors.destinataire} className="mt-1" />
                            </label>
                            <label className="block text-sm font-medium text-ink">Observation <span className="font-normal text-muted">(facultatif)</span>
                                <textarea rows={2} value={data.observation} onChange={(event) => setData('observation', event.target.value)} className={`mt-1.5 ${inputSmall}`} />
                            </label>
                            <div className="rounded-xl bg-subtle px-4 py-3">
                                <p className="text-xs text-muted">{selection.length} facture(s) cochée(s)</p>
                                <p className="font-display text-lg font-extrabold tabular-nums text-ink">{money(total)}</p>
                            </div>
                            <InputError message={erreurFactures} />
                            <button type="submit" disabled={processing || selection.length === 0} className="btn-primary w-full justify-center"><Svg>{icons.printer}</Svg>Enregistrer et imprimer</button>
                        </form>
                    </Card>
                )}
                <Card padded={false} title="Relances envoyées" subtitle={relances.length ? 'Les plus récentes' : null}>
                    {relances.length === 0 ? <p className="p-5 text-sm text-muted">Aucune relance pour le moment.</p> : (
                        <ul className="divide-y divide-line">
                            {relances.map((relance) => (
                                <li key={relance.id} className="flex items-center justify-between gap-3 px-5 py-3 text-sm">
                                    <div className="min-w-0"><p className="font-semibold text-ink">n° {relance.numero}</p><p className="truncate text-xs text-muted">{shortDate(relance.date_relance)} · {relance.factures_count} facture(s){relance.creator?.name && ` · ${relance.creator.name}`}</p></div>
                                    <a href={route('relances.pdf', relance.id)} target="_blank" rel="noreferrer" className="rounded-lg p-1.5 text-brand-700 hover:bg-brand-50 dark:text-brand-300 dark:hover:bg-brand-500/10" aria-label={`Imprimer la relance ${relance.numero}`}><Svg>{icons.printer}</Svg></a>
                                </li>
                            ))}
                        </ul>
                    )}
                </Card>
            </div>
        </div>
    );
}

function Retournees({ donnees }) {
    const can = usePermissions();
    return (
        <Card padded={false} title={`${formatNumber(donnees.total)} facture(s) retournée(s) par les finances`} subtitle="À corriger si besoin, à marquer vérifiée, puis à renvoyer par un nouveau bordereau">
            {donnees.factures.length === 0 ? <Empty title="Aucun dossier retourné">Les finances n'ont retourné aucune facture.</Empty> : (
                <div className="overflow-x-auto">
                    <table className="min-w-full divide-y divide-line text-sm">
                        <thead className="bg-subtle/60 text-left text-xs font-semibold uppercase tracking-wider text-muted">
                            <tr><th className="px-5 py-3">Facture</th><th className="px-4 py-3">Fournisseur</th><th className="px-4 py-3">Motif du retour</th><th className="px-4 py-3 text-right">Retournée depuis</th><th className="px-4 py-3 text-right">Montant TTC</th><th className="px-4 py-3" /></tr>
                        </thead>
                        <tbody className="divide-y divide-line">
                            {donnees.factures.map((facture) => (
                                <tr key={facture.id} className="align-top transition hover:bg-subtle/60">
                                    <td className="px-5 py-3">
                                        <Link href={route('factures.show', facture.id)} className="font-semibold text-ink hover:text-brand-700 dark:hover:text-brand-300">{facture.numero_facture}</Link>
                                        <p className="text-xs text-muted">du {shortDate(facture.date_facture)} · ex. {facture.exercice}</p>
                                        {facture.bordereau && <p className="text-xs text-muted">envoyée par le bordereau n° {facture.bordereau.numero}</p>}
                                    </td>
                                    <td className="max-w-[14rem] px-4 py-3"><p className="truncate font-medium text-ink">{facture.fournisseur?.raison_sociale}</p><p className="font-mono text-xs text-muted">{facture.fournisseur?.code}</p></td>
                                    <td className="max-w-md px-4 py-3"><p className="whitespace-pre-line rounded-lg bg-red-50 px-3 py-2 text-red-800 dark:bg-red-500/10 dark:text-red-200">{facture.motif_rejet || 'Motif non précisé'}</p></td>
                                    <td className={`whitespace-nowrap px-4 py-3 text-right font-bold tabular-nums ${facture.jours > 15 ? 'text-red-600 dark:text-red-400' : 'text-ink'}`}>{facture.jours} j</td>
                                    <td className="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums text-ink">{money(facture.montant_ttc)}</td>
                                    <td className="whitespace-nowrap px-4 py-3 text-right">
                                        {facture.modifiable && can('factures.update') && <Link href={route('factures.edit', facture.id)} className="btn-secondary !py-1.5 text-xs"><Svg>{icons.pencil}</Svg>Corriger</Link>}
                                        <Link href={route('factures.show', facture.id)} className="btn-secondary ml-2 !py-1.5 text-xs">Ouvrir</Link>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}
        </Card>
    );
}

const TONS = {
    amber: 'from-amber-400 to-amber-600',
    red: 'from-red-500 to-red-700',
};

function Onglet({ actif, onClick, icon, tone, titre, nombre, montant, detail }) {
    return (
        <button type="button" onClick={onClick} aria-pressed={actif}
            className={`lift flex items-center gap-4 rounded-2xl border p-5 text-left shadow-card transition ${actif ? 'border-brand-600 bg-brand-50 ring-1 ring-brand-600 dark:bg-brand-500/10' : 'border-line bg-surface hover:border-brand-300'}`}>
            <span className={`grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-gradient-to-br text-white shadow-lg ${TONS[tone]}`}><Svg className="h-6 w-6">{icon}</Svg></span>
            <span className="min-w-0">
                <span className="block text-xs font-bold uppercase tracking-wider text-muted">{titre}</span>
                <span className="mt-1 block font-display text-2xl font-extrabold tabular-nums text-ink">{formatNumber(nombre)} <span className="text-base font-semibold text-muted">· {money(montant)}</span></span>
                <span className="block text-xs text-muted">{detail}</span>
            </span>
        </button>
    );
}
