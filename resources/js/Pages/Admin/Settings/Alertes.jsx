import { STATUTS, StatutBadge, money } from '@/Components/Facturation';
import PageHeader from '@/Components/PageHeader';
import { Card, Field, FieldError, SaveBar, SettingsTabs, Toggle, fieldClass, setPath } from '@/Components/SettingsKit';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';

const AIDE = {
    recue: 'Attestation de service fait et vérification (bureau)',
    verifiee: 'Envoi aux finances par bordereau (bureau)',
    transmise: 'Engagement par les finances : relancer',
    engagee: 'Visa du contrôle financier : relancer les finances',
    visee: 'Établissement du mandat : relancer les finances',
    rejetee: 'Correction puis renvoi (bureau)',
    mandatee: 'Paiement par le Trésor',
};

export default function Alertes({ settings, defaults, utilisateurs, enRetard, mailConfigure, lastUpdate }) {
    const { flash = {} } = usePage().props;
    const { data, setData, setDefaults, put, processing, isDirty, reset, errors } = useForm(settings);
    const [envoi, setEnvoi] = useState(false);

    const update = (path, value) => setData((current) => setPath(current, path, value));
    const save = (event) => { event.preventDefault(); put(route('admin.settings.alertes.update'), { preserveScroll: true, onSuccess: () => setDefaults() }); };
    const toggleUser = (id) => update('email.destinataires', data.email.destinataires.includes(id) ? data.email.destinataires.filter((x) => x !== id) : [...data.email.destinataires, id]);
    const test = () => router.post(route('admin.settings.alertes.test'), {}, { preserveScroll: true, onStart: () => setEnvoi(true), onFinish: () => setEnvoi(false) });

    return (
        <AuthenticatedLayout header={<PageHeader eyebrow="Administration" title="Paramètres" description="Seuils de retard du circuit et e-mail d'alerte du matin." />}>
            <Head title="Paramètres des alertes" />
            <form onSubmit={save} data-shortcut-save className="px-5 pb-14 pt-7 lg:px-10">
                <SettingsTabs current="alertes" />
                {flash.success && <div className="mb-5 rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-3.5 text-sm font-semibold text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">{flash.success}</div>}
                {flash.error && <div role="alert" className="mb-5 rounded-2xl border border-red-200 bg-red-50 px-5 py-3.5 text-sm font-semibold text-red-800 dark:border-red-800 dark:bg-red-950 dark:text-red-200">{flash.error}</div>}

                <div className="grid gap-6 xl:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)] xl:items-start">
                    <Card title="Seuils de retard" description="Nombre de jours à la même étape au-delà duquel une facture est signalée en retard (tableau de bord, page Retards, e-mail).">
                        <div className="divide-y divide-line">
                            {Object.keys(data.seuils).map((statut) => (
                                <div key={statut} className="flex items-center justify-between gap-4 py-3 first:pt-0 last:pb-0">
                                    <div className="min-w-0">
                                        <StatutBadge statut={statut} />
                                        <p className="mt-1 text-xs text-muted">En attente : {AIDE[statut]}</p>
                                    </div>
                                    <div className="shrink-0">
                                        <div className="flex items-center gap-2">
                                            <input type="number" min={1} max={365} value={data.seuils[statut]} onChange={(event) => update(`seuils.${statut}`, event.target.value === '' ? '' : Number(event.target.value))}
                                                className={`${fieldClass} w-24 text-right tabular-nums`} aria-label={`Seuil ${STATUTS[statut].label}`} />
                                            <span className="text-sm text-muted">jours</span>
                                        </div>
                                        {data.seuils[statut] !== defaults.seuils[statut] && <p className="mt-1 text-right text-[11px] text-muted">par défaut : {defaults.seuils[statut]} j</p>}
                                        <FieldError message={errors[`seuils.${statut}`]} />
                                    </div>
                                </div>
                            ))}
                        </div>
                        <div className="rounded-2xl bg-subtle px-4 py-3 text-sm">
                            Avec les seuils enregistrés : <strong className={enRetard.total ? 'text-amber-700 dark:text-amber-300' : 'text-ink'}>{enRetard.total} facture{enRetard.total > 1 ? 's' : ''} en retard</strong> ({money(enRetard.montant)}).{' '}
                            <Link href={route('retards.index')} className="font-semibold text-brand-700 hover:underline dark:text-brand-300">Voir la liste</Link>
                        </div>
                    </Card>

                    <Card title="E-mail du matin" description="Un récapitulatif des factures en retard, envoyé chaque jour aux personnes choisies. Rien n'est envoyé s'il n'y a aucun retard.">
                        {!mailConfigure && <p className="rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:bg-amber-950 dark:text-amber-200">L'envoi d'e-mails n'est pas configuré (réglages MAIL_ du fichier .env).</p>}
                        <Toggle label="Envoyer l'e-mail d'alerte chaque jour" checked={data.email.actif} onChange={(value) => update('email.actif', value)} />
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field label="Heure d'envoi" error={errors['email.heure']}>
                                <input type="time" value={data.email.heure} onChange={(event) => update('email.heure', event.target.value)} className={fieldClass} />
                            </Field>
                            <div className="flex items-end pb-2.5">
                                <Toggle label="Jours ouvrés seulement (dim. → jeu.)" checked={data.email.jours_ouvres} onChange={(value) => update('email.jours_ouvres', value)} />
                            </div>
                        </div>

                        <div>
                            <p className="text-sm font-semibold text-ink">Destinataires <span className="font-normal text-muted">({data.email.destinataires.length} choisi{data.email.destinataires.length > 1 ? 's' : ''})</span></p>
                            <ul className="mt-2 max-h-72 divide-y divide-line overflow-y-auto rounded-2xl border border-line">
                                {utilisateurs.map((user) => (
                                    <li key={user.id}>
                                        <label className="flex cursor-pointer items-center gap-3 px-4 py-2.5 hover:bg-subtle">
                                            <input type="checkbox" checked={data.email.destinataires.includes(user.id)} onChange={() => toggleUser(user.id)} className="rounded border-line text-brand-600 focus:ring-brand-500" />
                                            <span className="min-w-0 flex-1"><span className="block truncate text-sm font-semibold text-ink">{user.name}</span><span className="block truncate text-xs text-muted">{user.email}{user.roles ? ` · ${user.roles}` : ''}</span></span>
                                        </label>
                                    </li>
                                ))}
                                {utilisateurs.length === 0 && <li className="px-4 py-3 text-sm text-muted">Aucun utilisateur actif avec une adresse e-mail.</li>}
                            </ul>
                            <FieldError message={errors['email.destinataires']} />
                        </div>

                        <div className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-dashed border-line px-4 py-3">
                            <p className="text-xs text-muted">Recevez l'e-mail tout de suite sur votre adresse pour vérifier qu'il arrive bien.</p>
                            <button type="button" onClick={test} disabled={envoi} className="btn-secondary">{envoi ? 'Envoi…' : "M'envoyer un e-mail de test"}</button>
                        </div>
                        <p className="text-xs text-muted">L'envoi automatique nécessite la tâche planifiée Windows « G-Facturation planificateur » (scripts\installer-tache-planifiee.bat).</p>
                    </Card>
                </div>

                <SaveBar isDirty={isDirty} processing={processing} lastUpdate={lastUpdate} dirtyMessage="Modifications non enregistrées."
                    onReset={() => setData(defaults)} onCancel={() => reset()} />
            </form>
        </AuthenticatedLayout>
    );
}
