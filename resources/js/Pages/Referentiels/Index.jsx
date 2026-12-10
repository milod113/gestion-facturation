import { Card, Flash, Svg, formatNumber, icons, inputSmall } from '@/Components/Facturation';
import InputError from '@/Components/InputError';
import PageHeader from '@/Components/PageHeader';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';

const CONFIG = {
    services: { titre: 'Services destinataires', aide: 'Services auxquels les factures sont adressées.', champs: [['code', 'Code', 'w-32'], ['nom', 'Nom', 'flex-1']] },
    imputations: { titre: 'Imputations budgétaires', aide: 'Chapitres et articles sur lesquels les dépenses sont engagées.', champs: [['code', 'Code', 'w-32'], ['libelle', 'Libellé', 'flex-1'], ['chapitre', 'Chapitre', 'w-40']] },
};

export default function Index({ services, imputations }) {
    const [onglet, setOnglet] = useState('imputations');
    const lignes = onglet === 'services' ? services : imputations;

    return (
        <AuthenticatedLayout header={<PageHeader eyebrow="Budget" title="Référentiels" description="Services destinataires et imputations budgétaires utilisés par les factures et les crédits." />}>
            <Head title="Référentiels" />
            <div className="space-y-5 px-5 pb-14 pt-7 lg:px-10">
                <Flash />
                <nav className="flex w-fit gap-1 rounded-2xl border border-line bg-surface p-1 shadow-card">
                    {[['imputations', `Imputations (${imputations.length})`], ['services', `Services (${services.length})`]].map(([key, label]) => (
                        <button key={key} type="button" onClick={() => setOnglet(key)} className={`rounded-xl px-4 py-2 text-sm font-semibold ${onglet === key ? 'bg-brand-700 text-white dark:bg-brand-600' : 'text-muted hover:bg-subtle'}`}>{label}</button>
                    ))}
                </nav>
                <Card padded={false} title={CONFIG[onglet].titre} subtitle={CONFIG[onglet].aide}>
                    <NewRow key={`new-${onglet}`} type={onglet} />
                    <ul className="divide-y divide-line border-t border-line">
                        {lignes.map((ligne) => <Row key={`${onglet}-${ligne.id}`} type={onglet} ligne={ligne} />)}
                        {lignes.length === 0 && <li className="px-5 py-8 text-center text-sm text-muted">Rien pour l'instant : ajoutez la première ligne ci-dessus.</li>}
                    </ul>
                </Card>
            </div>
        </AuthenticatedLayout>
    );
}

function NewRow({ type }) {
    const vide = Object.fromEntries(CONFIG[type].champs.map(([name]) => [name, '']));
    const { data, setData, post, processing, errors, reset } = useForm({ ...vide, actif: true });
    const submit = (event) => { event.preventDefault(); post(route('referentiels.store', type), { preserveScroll: true, onSuccess: () => reset() }); };
    return (
        <form onSubmit={submit} className="flex flex-wrap items-start gap-2 bg-subtle/40 px-5 py-4">
            {CONFIG[type].champs.map(([name, label, width]) => (
                <div key={name} className={width}>
                    <input value={data[name]} onChange={(event) => setData(name, event.target.value)} placeholder={label} className={inputSmall} aria-label={label} />
                    <InputError message={errors[name]} className="mt-1" />
                </div>
            ))}
            <button type="submit" disabled={processing} className="btn-primary"><Svg>{icons.plus}</Svg>Ajouter</button>
        </form>
    );
}

function Row({ type, ligne }) {
    const [edition, setEdition] = useState(false);
    const champs = CONFIG[type].champs;
    const { data, setData, put, processing, errors } = useForm({ ...Object.fromEntries(champs.map(([name]) => [name, ligne[name] ?? ''])), actif: ligne.actif });
    const utilise = (ligne.factures_count ?? 0) + (ligne.credits_count ?? 0);
    const save = (event) => { event.preventDefault(); put(route('referentiels.update', [type, ligne.id]), { preserveScroll: true, onSuccess: () => setEdition(false) }); };
    const toggle = () => router.put(route('referentiels.update', [type, ligne.id]), { ...Object.fromEntries(champs.map(([name]) => [name, ligne[name] ?? ''])), actif: !ligne.actif }, { preserveScroll: true });
    const remove = () => { if (window.confirm(`Supprimer ${ligne.code} ?`)) router.delete(route('referentiels.destroy', [type, ligne.id]), { preserveScroll: true }); };

    if (edition) {
        return (
            <li className="px-5 py-3">
                <form onSubmit={save} className="flex flex-wrap items-start gap-2">
                    {champs.map(([name, label, width]) => <div key={name} className={width}><input value={data[name]} onChange={(event) => setData(name, event.target.value)} placeholder={label} className={inputSmall} aria-label={label} /><InputError message={errors[name]} className="mt-1" /></div>)}
                    <button type="submit" disabled={processing} className="btn-primary">Enregistrer</button>
                    <button type="button" onClick={() => setEdition(false)} className="btn-secondary">Annuler</button>
                </form>
            </li>
        );
    }
    return (
        <li className={`flex flex-wrap items-center gap-3 px-5 py-3 ${ligne.actif ? '' : 'opacity-60'}`}>
            <span className="w-32 font-mono text-sm font-semibold text-ink">{ligne.code}</span>
            <span className="min-w-0 flex-1 text-sm text-ink">{ligne.nom ?? ligne.libelle}{ligne.chapitre && <span className="ml-2 text-xs text-muted">· {ligne.chapitre}</span>}</span>
            <span className="text-xs text-muted">{formatNumber(ligne.factures_count ?? 0)} facture(s){type === 'imputations' && ` · ${formatNumber(ligne.credits_count ?? 0)} crédit(s)`}</span>
            <button type="button" onClick={toggle} className={`rounded-full px-2.5 py-1 text-xs font-semibold ${ligne.actif ? 'bg-emerald-50 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200' : 'bg-subtle text-muted'}`} title="Activer ou désactiver">{ligne.actif ? 'Actif' : 'Inactif'}</button>
            <button type="button" onClick={() => setEdition(true)} className="rounded-lg p-1.5 text-brand-700 hover:bg-brand-50 dark:text-brand-300" aria-label="Modifier"><Svg>{icons.pencil}</Svg></button>
            {utilise === 0 && <button type="button" onClick={remove} className="rounded-lg p-1.5 text-red-600 hover:bg-red-50" aria-label="Supprimer"><Svg>{icons.trash}</Svg></button>}
        </li>
    );
}
