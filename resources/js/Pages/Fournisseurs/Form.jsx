import { Field, FormLayout, Section, SummaryHeader, SummaryList, SummaryRow, inputClass } from '@/Components/FormKit';
import { useForm } from '@inertiajs/react';

const vide = { code: '', raison_sociale: '', adresse: '', telephone: '', email: '', nif: '', nis: '', rc: '', article_imposition: '', rib: '', banque: '', observation: '', actif: true };

export default function FournisseurForm({ fournisseur = null }) {
    const editing = Boolean(fournisseur?.id);
    const { data, setData, post, put, processing, errors, isDirty } = useForm({ ...vide, ...Object.fromEntries(Object.entries(fournisseur ?? {}).filter(([key]) => key in vide).map(([key, value]) => [key, value ?? vide[key]])) });
    const submit = (event) => { event.preventDefault(); editing ? put(route('fournisseurs.update', fournisseur.id)) : post(route('fournisseurs.store')); };
    const text = (name, label, props = {}) => (
        <Field label={label} name={name} error={errors[name]} required={props.required} hint={props.hint} wide={props.wide}>
            <input id={name} value={data[name] ?? ''} onChange={(event) => setData(name, event.target.value)} className={inputClass(errors[name])} {...props.input} />
        </Field>
    );

    return (
        <FormLayout onSubmit={submit} errors={errors} processing={processing} isDirty={isDirty} submitLabel={editing ? 'Enregistrer' : 'Créer le fournisseur'} cancelHref={editing ? route('fournisseurs.show', fournisseur.id) : route('fournisseurs.index')}
            summary={<>
                <SummaryHeader label="Fournisseur"><p className="truncate text-xl font-bold">{data.raison_sociale || 'Nouveau fournisseur'}</p><p className="font-mono text-sm text-brand-100/80">{data.code}</p></SummaryHeader>
                <SummaryList>
                    <SummaryRow label="NIF" value={data.nif} mono />
                    <SummaryRow label="RIB" value={data.rib} mono />
                    <SummaryRow label="État" value={data.actif ? 'Actif' : 'Inactif'} />
                </SummaryList>
            </>}>
            <Section number="1" title="Identification" description="Code interne et raison sociale.">
                {text('code', 'Code', { required: true, input: { autoFocus: !editing } })}
                {text('raison_sociale', 'Raison sociale', { required: true })}
                {text('adresse', 'Adresse', { wide: true })}
                {text('telephone', 'Téléphone')}
                {text('email', 'E-mail', { input: { type: 'email' } })}
            </Section>
            <Section number="2" title="Informations fiscales" description="Exigées par les finances pour le mandatement.">
                {text('nif', 'NIF')}
                {text('nis', 'NIS')}
                {text('rc', 'Registre du commerce')}
                {text('article_imposition', "Article d'imposition")}
            </Section>
            <Section number="3" title="Coordonnées bancaires" description="Nécessaires au mandatement.">
                {text('rib', 'RIB', { input: { className: `${inputClass(errors.rib)} font-mono` } })}
                {text('banque', 'Banque')}
            </Section>
            <Section number="4" title="Divers" description="Observation et état.">
                <Field label="Observation" name="observation" error={errors.observation} wide>
                    <textarea id="observation" rows={3} value={data.observation ?? ''} onChange={(event) => setData('observation', event.target.value)} className={inputClass(errors.observation)} />
                </Field>
                <label className="flex items-center gap-3 text-sm text-ink md:col-span-2">
                    <input type="checkbox" checked={data.actif} onChange={(event) => setData('actif', event.target.checked)} className="h-4 w-4 rounded border-line text-brand-700 focus:ring-brand-500" />
                    Fournisseur actif (proposé lors de la saisie des factures)
                </label>
            </Section>
        </FormLayout>
    );
}
