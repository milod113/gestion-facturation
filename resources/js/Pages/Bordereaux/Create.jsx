import { Card, Empty, Flash, Svg, icons, inputSmall, money, shortDate } from '@/Components/Facturation';
import InputError from '@/Components/InputError';
import PageHeader from '@/Components/PageHeader';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, useForm } from '@inertiajs/react';

export default function Create({ factures, numero, aujourdhui }) {
    const { data, setData, post, processing, errors } = useForm({ date_envoi: aujourdhui, destinataire: 'Monsieur le Sous-directeur des finances', observation: '', factures: factures.map((facture) => facture.id) });
    const selected = factures.filter((facture) => data.factures.includes(facture.id));
    const total = selected.reduce((sum, facture) => sum + Number(facture.montant_ttc), 0);
    const toggle = (id) => setData('factures', data.factures.includes(id) ? data.factures.filter((value) => value !== id) : [...data.factures, id]);
    const allSelected = factures.length > 0 && data.factures.length === factures.length;
    const submit = (event) => { event.preventDefault(); post(route('bordereaux.store')); };

    return (
        <AuthenticatedLayout header={<PageHeader eyebrow="Bordereaux d'envoi" title="Nouveau bordereau d'envoi" description={numero ? `Il portera le n° ${numero}.` : 'Ouvrez d abord un exercice.'}
            actions={<Link href={route('bordereaux.index')} className="btn-secondary"><Svg>{icons.back}</Svg>Bordereaux</Link>} />}>
            <Head title="Nouveau bordereau" />
            <form onSubmit={submit} className="space-y-5 px-5 pb-14 pt-7 lg:px-10">
                <Flash />
                <div className="grid gap-5 xl:grid-cols-[minmax(0,1fr)_340px] xl:items-start">
                    <Card padded={false} title="Factures vérifiées à transmettre" subtitle="Cochez celles qui partent avec ce bordereau : elles passeront à « Transmise aux finances »."
                        actions={factures.length > 0 && <button type="button" onClick={() => setData('factures', allSelected ? [] : factures.map((facture) => facture.id))} className="btn-secondary !py-1.5 text-xs">{allSelected ? 'Tout décocher' : 'Tout cocher'}</button>}>
                        {errors.factures && <p className="px-5 pt-4 text-sm font-semibold text-red-600">{errors.factures}</p>}
                        {factures.length === 0 ? <Empty title="Aucune facture vérifiée">Une facture est transmise aux finances une fois son service fait attesté et sa vérification faite.</Empty> : (
                            <ul className="divide-y divide-line">
                                {factures.map((facture) => (
                                    <li key={facture.id}>
                                        <label className="flex cursor-pointer items-center gap-4 px-5 py-3 transition hover:bg-subtle">
                                            <input type="checkbox" checked={data.factures.includes(facture.id)} onChange={() => toggle(facture.id)} className="h-4 w-4 rounded border-line text-brand-700 focus:ring-brand-500" />
                                            <div className="min-w-0 flex-1">
                                                <p className="font-semibold text-ink">{facture.numero_facture} <span className="font-normal text-muted">· {facture.fournisseur?.raison_sociale}</span></p>
                                                <p className="text-xs text-muted">du {shortDate(facture.date_facture)} · {facture.imputation?.code} · exercice {facture.exercice?.annee}</p>
                                            </div>
                                            <span className="shrink-0 font-semibold tabular-nums">{money(facture.montant_ttc)}</span>
                                        </label>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Card>
                    <Card title="Envoi" className="xl:sticky xl:top-6">
                        <div className="space-y-4">
                            <label className="block text-sm font-medium text-ink">Date d'envoi<input type="date" value={data.date_envoi} onChange={(event) => setData('date_envoi', event.target.value)} className={`mt-1.5 ${inputSmall}`} /><InputError message={errors.date_envoi} className="mt-1" /></label>
                            <label className="block text-sm font-medium text-ink">Destinataire<input value={data.destinataire} onChange={(event) => setData('destinataire', event.target.value)} className={`mt-1.5 ${inputSmall}`} /><InputError message={errors.destinataire} className="mt-1" /></label>
                            <label className="block text-sm font-medium text-ink">Observation<textarea rows={2} value={data.observation} onChange={(event) => setData('observation', event.target.value)} className={`mt-1.5 ${inputSmall}`} /></label>
                            <div className="rounded-xl bg-subtle px-4 py-3 text-sm"><p>{selected.length} facture(s)</p><p className="text-lg font-bold tabular-nums">{money(total)}</p></div>
                            <button type="submit" disabled={processing || selected.length === 0} className="btn-primary w-full">{processing ? 'Création…' : 'Créer le bordereau et transmettre'}</button>
                        </div>
                    </Card>
                </div>
            </form>
        </AuthenticatedLayout>
    );
}
