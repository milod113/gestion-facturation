import PageHeader from '@/Components/PageHeader';
import { Card, SettingsTabs } from '@/Components/SettingsKit';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, usePage } from '@inertiajs/react';

const number = new Intl.NumberFormat('fr-FR');
const dateTime = new Intl.DateTimeFormat('fr-FR', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });

export default function Backup({ backup, heure }) {
    const { flash = {} } = usePage().props;
    return (
        <AuthenticatedLayout header={<PageHeader eyebrow="Administration" title="Paramètres" description="Mise en page des documents PDF, export Excel et sauvegarde de la base." />}>
            <Head title="Sauvegarde de la base" />
            <div className="space-y-5 px-5 pb-14 pt-7 lg:px-10">
                <SettingsTabs current="backup" />
                {flash.error && <div role="alert" className="rounded-2xl border border-red-200 bg-red-50 px-5 py-3.5 text-sm font-semibold text-red-800 dark:border-red-800 dark:bg-red-950 dark:text-red-200">{flash.error}</div>}
                <BackupStatus backup={backup} />
                <Card title="Sauvegarde automatique" description={`Chaque nuit à ${heure} : la base est exportée, vérifiée, compressée, copiée dans le second dossier, puis les anciennes sauvegardes sont supprimées (14 jours et 12 mois conservés).`}>
                    <p className="text-sm text-muted">La sauvegarde de nuit nécessite la tâche planifiée Windows : lancez une fois <span className="font-mono text-ink">scripts\installer-tache-planifiee.bat</span> en administrateur sur le serveur.</p>
                    <a href={route('backups.database')} className="btn-primary w-fit" title="Faire une sauvegarde maintenant et la télécharger">Sauvegarder maintenant</a>
                </Card>
            </div>
        </AuthenticatedLayout>
    );
}

function BackupStatus({ backup }) {
    const success = backup.last_success;
    const failed = backup.last_run && !backup.last_run.ok;
    const warnings = backup.last_run?.ok ? backup.last_run.warnings || [] : [];
    const tone = backup.stale || failed
        ? 'border-red-200 bg-red-50 text-red-800 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-200'
        : warnings.length
            ? 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200'
            : 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-200';

    return (
        <section className={`rounded-2xl border px-5 py-4 text-sm ${tone}`}>
            <div className="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1">
                <p className="font-semibold">
                    {success
                        ? <>Dernière sauvegarde réussie : {dateTime.format(new Date(success.at))} · {(success.size / 1024 / 1024).toFixed(1)} Mo</>
                        : 'Aucune sauvegarde réussie pour le moment.'}
                </p>
                <p className="text-xs opacity-80">
                    {number.format(backup.daily_count)} quotidienne{backup.daily_count > 1 ? 's' : ''} · {number.format(backup.monthly_count)} mensuelle{backup.monthly_count > 1 ? 's' : ''}
                    {success?.secondary && <> · copie dans {success.secondary}</>}
                </p>
            </div>
            {failed && <p className="mt-1.5">La dernière tentative a échoué ({dateTime.format(new Date(backup.last_run.at))}) : {backup.last_run.error}</p>}
            {!failed && backup.stale && success && <p className="mt-1.5">Plus de 48 h sans sauvegarde : vérifiez que la tâche planifiée Windows fonctionne.</p>}
            {warnings.map((warning) => <p key={warning} className="mt-1.5">{warning}</p>)}
        </section>
    );
}
