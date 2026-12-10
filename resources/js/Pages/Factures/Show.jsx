import AuditInfo from '@/Components/AuditInfo';
import { Card, Flash, Progress, STATUTS, StatutBadge, Svg, dateTime, icons, inputSmall, money, shortDate, usePermissions } from '@/Components/Facturation';
import InputError from '@/Components/InputError';
import Modal from '@/Components/Modal';
import PageHeader from '@/Components/PageHeader';
import { RecordReminders } from '@/Components/Reminders';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { useRef, useState } from 'react';

// Chemin normal du circuit ; le rejet est une branche affichee a part.
const ETAPES = ['recue', 'verifiee', 'engagee', 'transmise_cf', 'visee', 'mandatee', 'payee'];

export default function Show({ facture, actions, budget, historique, rappels }) {
    const can = usePermissions();
    const [action, setAction] = useState(null);
    const [attestation, setAttestation] = useState(false);
    const destroy = () => { if (window.confirm(`Supprimer la facture ${facture.numero_facture} ? Cette action est définitive.`)) router.delete(route('factures.destroy', facture.id)); };

    return (
        <AuthenticatedLayout header={<PageHeader eyebrow={facture.fournisseur?.raison_sociale} title={`Facture ${facture.numero_facture}`} description={`du ${shortDate(facture.date_facture)} · exercice ${facture.exercice?.annee}`}
            actions={<>
                <Link href={route('factures.index')} className="btn-secondary"><Svg>{icons.back}</Svg>Factures</Link>
                <a href={route('factures.fiche-engagement', facture.id)} target="_blank" rel="noreferrer" className="btn-secondary"><Svg>{icons.printer}</Svg>Fiche d'engagement</a>
                {facture.modifiable && can('factures.update') && <Link href={route('factures.edit', facture.id)} className="btn-secondary"><Svg>{icons.pencil}</Svg>Modifier</Link>}
                {facture.supprimable && can('factures.delete') && <button type="button" onClick={destroy} className="btn-secondary text-red-700 dark:text-red-300"><Svg>{icons.trash}</Svg>Supprimer</button>}
            </>} />}>
            <Head title={`Facture ${facture.numero_facture}`} />
            <div className="space-y-5 px-5 pb-14 pt-7 lg:px-10">
                <Flash />
                <AuditInfo record={facture} />

                <Circuit facture={facture} actions={actions} onAction={setAction} />
                <ServiceFait facture={facture} canAttest={can('factures.attester')} onEdit={() => setAttestation(true)} />

                <div className="grid gap-5 xl:grid-cols-[minmax(0,1fr)_360px] xl:items-start">
                    <div className="space-y-5">
                        <Card title="Montants" subtitle={facture.lignes.length ? `${facture.lignes.length} ligne(s) détaillée(s)` : 'Montant global'}>
                            <div className="grid gap-3 sm:grid-cols-3">
                                <Amount label="Montant HT" value={facture.montant_ht} />
                                <Amount label="TVA" value={facture.montant_tva} />
                                <Amount label="Montant TTC" value={facture.montant_ttc} strong />
                            </div>
                            <p className="mt-4 rounded-xl border-l-4 border-brand-500 bg-brand-50/60 px-4 py-2.5 text-sm italic text-ink dark:bg-brand-500/10">{facture.montant_lettres}</p>
                            {facture.lignes.length > 0 && (
                                <div className="mt-4 overflow-x-auto rounded-xl border border-line">
                                    <table className="min-w-full divide-y divide-line text-sm">
                                        <thead className="bg-subtle/60 text-left text-xs font-semibold uppercase tracking-wider text-muted"><tr><th className="px-4 py-2.5">Désignation</th><th className="px-4 py-2.5 text-right">Qté</th><th className="px-4 py-2.5 text-right">Prix unitaire</th><th className="px-4 py-2.5 text-right">TVA</th><th className="px-4 py-2.5 text-right">Montant HT</th></tr></thead>
                                        <tbody className="divide-y divide-line">
                                            {facture.lignes.map((ligne) => (
                                                <tr key={ligne.id}><td className="px-4 py-2.5 text-ink">{ligne.designation}</td><td className="px-4 py-2.5 text-right tabular-nums">{Number(ligne.quantite).toLocaleString('fr-FR')}</td><td className="px-4 py-2.5 text-right tabular-nums">{money(ligne.prix_unitaire, '')}</td><td className="px-4 py-2.5 text-right">{Number(ligne.taux_tva)} %</td><td className="px-4 py-2.5 text-right font-semibold tabular-nums">{money(ligne.montant_ht, '')}</td></tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            )}
                        </Card>

                        <Card title="Informations">
                            <dl className="grid gap-x-8 gap-y-4 sm:grid-cols-2">
                                <Info label="Fournisseur" value={facture.fournisseur && <Link href={route('fournisseurs.show', facture.fournisseur.id)} className="font-semibold text-brand-700 hover:underline dark:text-brand-300">{facture.fournisseur.raison_sociale} <span className="font-mono text-xs text-muted">{facture.fournisseur.code}</span></Link>} />
                                <Info label="Service destinataire" value={facture.service && `${facture.service.code} — ${facture.service.nom}`} />
                                <Info label="Imputation" value={facture.imputation && `${facture.imputation.code} — ${facture.imputation.libelle}`} />
                                <Info label="Marché / bon de commande" value={facture.marche && <Link href={route('marches.show', facture.marche.id)} className="font-semibold text-brand-700 hover:underline dark:text-brand-300">{facture.marche.libelle}</Link>} />
                                <Info label="Reçue le" value={shortDate(facture.date_reception)} />
                                <Info label="N° de bon · journal" value={[facture.n_bon, facture.n_journal].filter(Boolean).join(' · ')} />
                                <Info label="CFAC" value={facture.cfac} />
                                <Info label="N° d'inventaire" value={facture.n_inventaire} />
                                <Info label="Mandat" value={facture.n_mandat && `N° ${facture.n_mandat} du ${shortDate(facture.date_mandat)}`} />
                                <Info label="Payée le" value={facture.date_paiement && shortDate(facture.date_paiement)} />
                                <Info label="Bordereau CF" value={facture.bordereaux?.map((bordereau) => <Link key={bordereau.id} href={route('bordereaux.show', bordereau.id)} className="mr-2 font-semibold text-brand-700 hover:underline dark:text-brand-300">n° {bordereau.numero}</Link>)} />
                                <Info label="Observation" value={facture.observation} wide />
                            </dl>
                        </Card>

                        <Attachments facture={facture} canUpload={can('factures.update')} />
                        <History etapes={facture.etapes} historique={historique} />
                    </div>

                    <div className="space-y-5 xl:sticky xl:top-6">
                        <Budget budget={budget} facture={facture} />
                        {facture.marche && <MarcheCard facture={facture} />}
                        <RecordReminders rappels={rappels} fiche={{ type: 'facture', id: facture.id, label: `Facture ${facture.numero_facture}` }} />
                    </div>
                </div>
            </div>
            {attestation && <ServiceFaitModal facture={facture} onClose={() => setAttestation(false)} />}
            {action && <ActionModal facture={facture} action={action} budget={budget} onClose={() => setAction(null)} />}
        </AuthenticatedLayout>
    );
}

function Circuit({ facture, actions, onAction }) {
    const rejetee = facture.statut === 'rejetee';
    const position = ETAPES.indexOf(rejetee ? 'transmise_cf' : facture.statut);

    return (
        <section className="rounded-2xl border border-line bg-surface p-5 shadow-card">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <div className="flex items-center gap-3">
                    <StatutBadge statut={facture.statut} className="text-sm" />
                    {facture.statut !== 'payee' && <span className="text-sm text-muted">depuis {facture.jours} jour{facture.jours > 1 ? 's' : ''}</span>}
                    {facture.en_retard && <span className="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800 dark:bg-amber-900/60 dark:text-amber-200">En retard · seuil {facture.seuil} j</span>}
                </div>
                <div className="flex flex-wrap gap-2">
                    {actions.map((item) => {
                        const back = ETAPES.indexOf(item.statut) < ETAPES.indexOf(facture.statut) && item.statut !== 'rejetee';
                        const tone = item.statut === 'rejetee' ? 'btn-secondary text-red-700 dark:text-red-300' : back ? 'btn-secondary' : 'btn-primary';
                        return <button key={item.statut} type="button" onClick={() => onAction(item)} className={tone}>{item.label}</button>;
                    })}
                    {actions.length === 0 && facture.statut !== 'payee' && <span className="text-sm text-muted">Aucune action disponible pour votre rôle à cette étape.</span>}
                </div>
            </div>

            <ol className="mt-5 grid grid-cols-7 gap-1">
                {ETAPES.map((etape, index) => {
                    const done = index < position || facture.statut === 'payee';
                    const current = index === position && facture.statut !== 'payee';
                    return (
                        <li key={etape} className="min-w-0">
                            <div className={`h-1.5 rounded-full ${done ? 'bg-brand-500' : current ? (rejetee ? 'bg-red-500' : 'bg-brand-300') : 'bg-subtle'}`} />
                            <p className={`mt-2 truncate text-[11px] font-semibold sm:text-xs ${current ? 'text-ink' : done ? 'text-brand-700 dark:text-brand-300' : 'text-muted'}`} title={STATUTS[etape].label}>{STATUTS[etape].label}</p>
                        </li>
                    );
                })}
            </ol>

            {rejetee && facture.motif_rejet && (
                <div className="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-800 dark:bg-red-950 dark:text-red-200">
                    <p className="font-semibold">Motif du rejet du contrôle financier</p>
                    <p className="mt-1 whitespace-pre-line">{facture.motif_rejet}</p>
                    <p className="mt-2 text-xs">Corrigez la facture si besoin (« Modifier »), puis réengagez-la.</p>
                </div>
            )}
        </section>
    );
}

function ServiceFait({ facture, canAttest, onEdit }) {
    const { fait, modifiable, par } = facture.service_fait;
    const cancel = () => { if (window.confirm("Annuler l'attestation de service fait ?")) router.delete(route('factures.service-fait.destroy', facture.id), { preserveScroll: true }); };
    const pdf = <a href={route('factures.service-fait.pdf', facture.id)} target="_blank" rel="noreferrer" className="btn-secondary"><Svg>{icons.printer}</Svg>{fait ? "Imprimer l'attestation" : 'Imprimer à faire signer'}</a>;

    return (
        <section className={`rounded-2xl border p-5 shadow-card ${fait ? 'border-emerald-200 bg-emerald-50/70 dark:border-emerald-800 dark:bg-emerald-950/40' : 'border-amber-200 bg-amber-50/70 dark:border-amber-800 dark:bg-amber-950/40'}`}>
            <div className="flex flex-wrap items-start justify-between gap-3">
                <div className="flex items-start gap-3">
                    <span className={`grid h-10 w-10 shrink-0 place-items-center rounded-xl text-lg font-bold ${fait ? 'bg-emerald-600 text-white' : 'bg-amber-500 text-white'}`}>{fait ? '✓' : '!'}</span>
                    <div>
                        <h2 className="font-semibold text-ink">Attestation de service fait</h2>
                        {fait ? (
                            <p className="mt-0.5 text-sm text-ink">
                                Constaté le <strong>{shortDate(facture.service_fait_le)}</strong> par <strong>{facture.service_fait_signataire}</strong>
                                <span className="text-muted">{facture.service?.code ? ` · ${facture.service.code}` : ''} · saisie par {par || '—'} le {dateTime(facture.service_fait_at)}</span>
                            </p>
                        ) : (
                            <p className="mt-0.5 text-sm text-amber-900 dark:text-amber-200">
                                En attente : le service {facture.service?.code ?? 'destinataire'} doit confirmer la livraison ou la prestation. Elle est exigée pour marquer la facture vérifiée.
                            </p>
                        )}
                        {fait && facture.service_fait_observation && <p className="mt-1 whitespace-pre-line text-sm italic text-muted">Observations : {facture.service_fait_observation}</p>}
                    </div>
                </div>
                <div className="flex flex-wrap gap-2">
                    {pdf}
                    {canAttest && !fait && <button type="button" onClick={onEdit} className="btn-primary">Enregistrer l'attestation</button>}
                    {canAttest && fait && modifiable && <button type="button" onClick={onEdit} className="btn-secondary"><Svg>{icons.pencil}</Svg>Modifier</button>}
                    {canAttest && fait && modifiable && <button type="button" onClick={cancel} className="btn-secondary text-red-700 dark:text-red-300">Annuler</button>}
                </div>
            </div>
        </section>
    );
}

function ServiceFaitModal({ facture, onClose }) {
    const { data, setData, post, processing, errors } = useForm({
        service_fait_le: facture.service_fait_le ?? new Date().toISOString().slice(0, 10),
        service_fait_signataire: facture.service_fait_signataire ?? '',
        service_fait_observation: facture.service_fait_observation ?? '',
    });
    const submit = (event) => { event.preventDefault(); post(route('factures.service-fait.store', facture.id), { preserveScroll: true, onSuccess: onClose }); };

    return (
        <Modal show onClose={onClose} maxWidth="lg">
            <form onSubmit={submit} className="space-y-4 p-6">
                <div>
                    <h2 className="text-lg font-semibold text-ink">Attestation de service fait</h2>
                    <p className="mt-1 text-sm text-muted">Facture {facture.numero_facture} · {facture.service ? `${facture.service.code} — ${facture.service.nom}` : 'service non renseigné'}</p>
                </div>
                {errors.service_fait && <p role="alert" className="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-800 dark:border-red-800 dark:bg-red-950 dark:text-red-200">{errors.service_fait}</p>}
                <div className="grid gap-4 sm:grid-cols-[160px_minmax(0,1fr)]">
                    <label className="block text-sm font-medium text-ink">Constaté le <span className="text-red-500">*</span>
                        <input type="date" value={data.service_fait_le} max={new Date().toISOString().slice(0, 10)} onChange={(event) => setData('service_fait_le', event.target.value)} className={`mt-1.5 ${inputSmall}`} required />
                        <InputError message={errors.service_fait_le} className="mt-1" />
                    </label>
                    <label className="block text-sm font-medium text-ink">Attesté par (nom et fonction) <span className="text-red-500">*</span>
                        <input value={data.service_fait_signataire} onChange={(event) => setData('service_fait_signataire', event.target.value)} placeholder="Ex. M. Benali, chef du service" className={`mt-1.5 ${inputSmall}`} autoFocus required />
                        <InputError message={errors.service_fait_signataire} className="mt-1" />
                    </label>
                </div>
                <label className="block text-sm font-medium text-ink">Réserves ou observations <span className="font-normal text-muted">(facultatif)</span>
                    <textarea rows={3} value={data.service_fait_observation} onChange={(event) => setData('service_fait_observation', event.target.value)} className={`mt-1.5 ${inputSmall}`} />
                    <InputError message={errors.service_fait_observation} className="mt-1" />
                </label>
                <p className="text-xs text-muted">Pensez à joindre l'attestation signée par le service (scan) dans les pièces jointes.</p>
                <div className="flex justify-end gap-2">
                    <button type="button" onClick={onClose} className="btn-secondary">Annuler</button>
                    <button type="submit" disabled={processing} className="btn-primary">{processing ? 'Enregistrement…' : 'Enregistrer'}</button>
                </div>
            </form>
        </Modal>
    );
}

function ActionModal({ facture, action, budget, onClose }) {
    const { data, setData, post, processing, errors } = useForm({ statut: action.statut, commentaire: '', motif_rejet: '', n_mandat: facture.n_mandat ?? '', date_mandat: new Date().toISOString().slice(0, 10), date_paiement: new Date().toISOString().slice(0, 10) });
    const submit = (event) => { event.preventDefault(); post(route('factures.circuit', facture.id), { preserveScroll: true, onSuccess: onClose }); };
    const engagement = action.statut === 'engagee' && budget;

    return (
        <Modal show onClose={onClose} maxWidth="lg">
            <form onSubmit={submit} className="space-y-4 p-6">
                <div>
                    <h2 className="text-lg font-semibold text-ink">{action.label}</h2>
                    <p className="mt-1 text-sm text-muted">Facture {facture.numero_facture} · {money(facture.montant_ttc)}</p>
                </div>

                {errors.circuit && <p role="alert" className="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-800 dark:border-red-800 dark:bg-red-950 dark:text-red-200">{errors.circuit}</p>}

                {engagement && (
                    budget.credit === null
                        ? <p className="rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:bg-amber-950 dark:text-amber-200">Aucun crédit n'est ouvert sur cette imputation : l'engagement sera refusé.</p>
                        : <div className="rounded-xl bg-subtle px-4 py-3 text-sm">
                            <p>Crédit ouvert : <strong>{money(budget.credit)}</strong></p>
                            <p>Disponible après engagement : <strong className={budget.disponible_si_engagee < 0 ? 'text-red-600' : 'text-emerald-700 dark:text-emerald-300'}>{money(budget.disponible_si_engagee)}</strong></p>
                        </div>
                )}

                {action.statut === 'rejetee' && (
                    <label className="block text-sm font-medium text-ink">Motif du rejet <span className="text-red-500">*</span>
                        <textarea rows={3} value={data.motif_rejet} onChange={(event) => setData('motif_rejet', event.target.value)} className={`mt-1.5 ${inputSmall}`} autoFocus required />
                        <InputError message={errors.motif_rejet} className="mt-1" />
                    </label>
                )}
                {action.statut === 'mandatee' && (
                    <div className="grid gap-4 sm:grid-cols-2">
                        <label className="block text-sm font-medium text-ink">N° de mandat <span className="text-red-500">*</span>
                            <input value={data.n_mandat} onChange={(event) => setData('n_mandat', event.target.value)} className={`mt-1.5 ${inputSmall}`} autoFocus required />
                            <InputError message={errors.n_mandat} className="mt-1" />
                        </label>
                        <label className="block text-sm font-medium text-ink">Date du mandat <span className="text-red-500">*</span>
                            <input type="date" value={data.date_mandat} onChange={(event) => setData('date_mandat', event.target.value)} className={`mt-1.5 ${inputSmall}`} required />
                            <InputError message={errors.date_mandat} className="mt-1" />
                        </label>
                    </div>
                )}
                {action.statut === 'payee' && (
                    <label className="block text-sm font-medium text-ink">Date de paiement <span className="text-red-500">*</span>
                        <input type="date" value={data.date_paiement} onChange={(event) => setData('date_paiement', event.target.value)} className={`mt-1.5 ${inputSmall}`} required />
                        <InputError message={errors.date_paiement} className="mt-1" />
                    </label>
                )}
                {action.statut !== 'rejetee' && (
                    <label className="block text-sm font-medium text-ink">Commentaire <span className="font-normal text-muted">(facultatif)</span>
                        <textarea rows={2} value={data.commentaire} onChange={(event) => setData('commentaire', event.target.value)} className={`mt-1.5 ${inputSmall}`} />
                    </label>
                )}

                <div className="flex justify-end gap-2">
                    <button type="button" onClick={onClose} className="btn-secondary">Annuler</button>
                    <button type="submit" disabled={processing} className={action.statut === 'rejetee' ? 'btn-primary !bg-red-700 hover:!bg-red-800' : 'btn-primary'}>{processing ? 'Enregistrement…' : 'Confirmer'}</button>
                </div>
            </form>
        </Modal>
    );
}

function Budget({ budget, facture }) {
    if (!budget) {
        return <Card title="Crédit budgétaire"><p className="text-sm text-muted">Choisissez une imputation pour voir le crédit disponible.</p></Card>;
    }
    if (budget.credit === null) {
        return <Card title="Crédit budgétaire"><p className="text-sm text-amber-700 dark:text-amber-300">Aucun crédit ouvert sur {facture.imputation?.code} pour {facture.exercice?.annee}.</p></Card>;
    }
    const engageTotal = budget.credit - budget.disponible;
    const taux = budget.credit > 0 ? (engageTotal / budget.credit) * 100 : 0;
    return (
        <Card title="Crédit budgétaire" subtitle={`${facture.imputation?.code} · ${facture.exercice?.annee}`}>
            <Progress value={taux} />
            <dl className="mt-4 space-y-2 text-sm">
                <Row label="Crédit ouvert" value={money(budget.credit)} />
                <Row label="Engagé (autres factures)" value={money(budget.engage_autres)} />
                <Row label="Cette facture" value={money(budget.cette_facture)} />
                <Row label="Disponible" value={money(budget.disponible)} strong tone={budget.disponible < 0 ? 'text-red-600' : 'text-emerald-700 dark:text-emerald-300'} />
            </dl>
        </Card>
    );
}

function MarcheCard({ facture }) {
    const { marche } = facture;
    const reste = Number(marche.montant) - Number(marche.deja_facture);
    return (
        <Card title={marche.libelle} subtitle={marche.objet}>
            <Progress value={(Number(marche.deja_facture) / Number(marche.montant)) * 100} />
            <dl className="mt-4 space-y-2 text-sm">
                <Row label="Montant" value={money(marche.montant)} />
                <Row label="Déjà facturé (autres)" value={money(marche.deja_facture)} />
                <Row label="Reste à facturer" value={money(reste)} strong />
            </dl>
        </Card>
    );
}

function Attachments({ facture, canUpload }) {
    const input = useRef(null);
    const { setData, post, processing, errors, reset } = useForm({ fichiers: [] });
    const upload = (files) => {
        setData('fichiers', files);
        post(route('factures.pieces.store', facture.id), { forceFormData: true, preserveScroll: true, onSuccess: () => reset(), onFinish: () => { if (input.current) input.current.value = ''; } });
    };
    const remove = (piece) => { if (window.confirm(`Supprimer « ${piece.nom_original} » ?`)) router.delete(route('pieces.destroy', piece.id), { preserveScroll: true }); };

    return (
        <Card title="Pièces jointes" subtitle="Scan de la facture, bon de livraison, PV de réception… (PDF, JPG, PNG · 10 Mo max.)"
            actions={canUpload && <>
                <input ref={input} type="file" multiple accept=".pdf,.jpg,.jpeg,.png" className="hidden" onChange={(event) => event.target.files.length && upload([...event.target.files])} />
                <button type="button" onClick={() => input.current?.click()} disabled={processing} className="btn-secondary"><Svg>{icons.paperclip}</Svg>{processing ? 'Envoi…' : 'Joindre'}</button>
            </>}>
            {Object.entries(errors).filter(([key]) => key.startsWith('fichiers')).map(([key, message]) => <p key={key} className="mb-2 text-sm text-red-600">{message}</p>)}
            {facture.pieces_jointes.length === 0 ? <p className="text-sm text-muted">Aucune pièce jointe.</p> : (
                <ul className="divide-y divide-line">
                    {facture.pieces_jointes.map((piece) => (
                        <li key={piece.id} className="flex items-center justify-between gap-3 py-2.5">
                            <a href={route('pieces.show', piece.id)} target="_blank" rel="noreferrer" className="flex min-w-0 items-center gap-3 text-sm font-semibold text-ink hover:text-brand-700 dark:hover:text-brand-300">
                                <span className="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-subtle text-xs font-bold uppercase text-muted">{piece.nom_original.split('.').pop()}</span>
                                <span className="truncate">{piece.nom_original}</span>
                            </a>
                            <div className="flex shrink-0 items-center gap-3 text-xs text-muted">
                                <span>{(piece.taille / 1024 / 1024).toFixed(1)} Mo · {piece.user?.name}</span>
                                {canUpload && <button type="button" onClick={() => remove(piece)} className="rounded-lg p-1.5 text-red-600 hover:bg-red-50 dark:hover:bg-red-950" aria-label="Supprimer"><Svg>{icons.trash}</Svg></button>}
                            </div>
                        </li>
                    ))}
                </ul>
            )}
        </Card>
    );
}

const EVENTS = { created: 'Création', updated: 'Modification', deleted: 'Suppression', circuit: "Changement d'étape", doublon: 'Doublon possible confirmé' };

function History({ etapes, historique }) {
    const [onglet, setOnglet] = useState('circuit');
    return (
        <Card title="Historique" actions={
            <div className="flex rounded-xl border border-line p-0.5 text-xs font-semibold">
                {[['circuit', 'Circuit'], ['journal', 'Journal des modifications']].map(([key, label]) => <button key={key} type="button" onClick={() => setOnglet(key)} className={`rounded-lg px-3 py-1.5 ${onglet === key ? 'bg-brand-700 text-white dark:bg-brand-600' : 'text-muted'}`}>{label}</button>)}
            </div>}>
            {onglet === 'circuit' ? (
                <ol className="relative space-y-4 border-l border-line pl-5">
                    {etapes.map((etape) => (
                        <li key={etape.id} className="relative">
                            <span className="absolute -left-[26px] top-1 h-3 w-3 rounded-full border-2 border-surface bg-brand-500" />
                            <div className="flex flex-wrap items-center gap-2"><StatutBadge statut={etape.vers} /><span className="text-xs text-muted">{dateTime(etape.created_at)} · {etape.user_name || 'Système'}</span></div>
                            {etape.commentaire && <p className="mt-1 text-sm text-ink">{etape.commentaire}</p>}
                        </li>
                    ))}
                </ol>
            ) : historique.length === 0 ? <p className="text-sm text-muted">Aucune modification enregistrée.</p> : (
                <ul className="divide-y divide-line">
                    {historique.map((log) => (
                        <li key={log.id} className="py-2.5 text-sm">
                            <p><span className="font-semibold text-ink">{EVENTS[log.event] ?? log.event}</span> <span className="text-xs text-muted">· {dateTime(log.created_at)} · {log.user_name || 'Système'}</span></p>
                            {log.event === 'updated' && log.new_values && (
                                <ul className="mt-1 space-y-0.5 text-xs text-muted">
                                    {Object.entries(log.new_values).map(([field, value]) => <li key={field}><span className="font-semibold">{field}</span> : {String(log.old_values?.[field] ?? '—')} → <span className="text-ink">{String(value)}</span></li>)}
                                </ul>
                            )}
                            {log.motif && <p className="mt-1 text-xs italic text-muted">{log.motif}</p>}
                        </li>
                    ))}
                </ul>
            )}
        </Card>
    );
}

function Amount({ label, value, strong = false }) {
    return <div className={`rounded-xl border border-line p-4 ${strong ? 'bg-brand-50/60 dark:bg-brand-500/10' : ''}`}><p className="text-xs font-semibold uppercase tracking-wider text-muted">{label}</p><p className={`mt-1 tabular-nums ${strong ? 'text-xl font-bold text-ink' : 'text-lg font-semibold text-ink'}`}>{money(value)}</p></div>;
}

function Info({ label, value, wide = false }) {
    const empty = value === null || value === undefined || value === '' || (Array.isArray(value) && value.length === 0);
    return <div className={wide ? 'sm:col-span-2' : ''}><dt className="text-xs font-semibold uppercase tracking-wider text-muted">{label}</dt><dd className={`mt-1 whitespace-pre-line text-sm ${empty ? 'text-muted/60' : 'text-ink'}`}>{empty ? '—' : value}</dd></div>;
}

function Row({ label, value, strong = false, tone = 'text-ink' }) {
    return <div className="flex justify-between gap-4"><dt className="text-muted">{label}</dt><dd className={`tabular-nums ${strong ? `font-bold ${tone}` : 'font-medium text-ink'}`}>{value}</dd></div>;
}
