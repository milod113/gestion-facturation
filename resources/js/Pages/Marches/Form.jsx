import { Field, FormLayout, Section, SummaryHeader, SummaryList, SummaryRow, inputClass } from '@/Components/FormKit';
import { FournisseurPicker, Picker, money } from '@/Components/Facturation';
import { useForm } from '@inertiajs/react';

export default function MarcheForm({ marche, fournisseur, services, imputations, exercices, types, statutsMarche }) {
    const editing = Boolean(marche.id);
    const { data, setData, post, put, processing, errors, isDirty } = useForm({
        type: marche.type, numero: marche.numero, objet: marche.objet, fournisseur_id: marche.fournisseur_id ?? '', exercice_id: marche.exercice_id ?? '',
        imputation_id: marche.imputation_id ?? '', service_id: marche.service_id ?? '', date_signature: marche.date_signature ?? '', date_fin: marche.date_fin ?? '',
        montant: marche.montant ?? '', statut: marche.statut, observation: marche.observation ?? '',
    });
    const submit = (event) => { event.preventDefault(); editing ? put(route('marches.update', marche.id)) : post(route('marches.store')); };

    return (
        <FormLayout onSubmit={submit} errors={errors} processing={processing} isDirty={isDirty} submitLabel={editing ? 'Enregistrer' : 'Créer'} cancelHref={editing ? route('marches.show', marche.id) : route('marches.index')}
            summary={<>
                <SummaryHeader label={types[data.type]}><p className="text-3xl font-bold tabular-nums">{money(data.montant || 0)}</p></SummaryHeader>
                <SummaryList><SummaryRow label="Numéro" value={data.numero} mono /><SummaryRow label="Statut" value={statutsMarche[data.statut]} /></SummaryList>
            </>}>
            <Section number="1" title="Référence" description="Type, numéro, objet et fournisseur.">
                <Field label="Type" name="type" error={errors.type} required>
                    <select id="type" value={data.type} onChange={(event) => setData('type', event.target.value)} className={inputClass(errors.type)}>{Object.entries(types).map(([key, label]) => <option key={key} value={key}>{label}</option>)}</select>
                </Field>
                <Field label="Numéro" name="numero" error={errors.numero} required><input id="numero" value={data.numero} onChange={(event) => setData('numero', event.target.value)} className={inputClass(errors.numero)} autoFocus={!editing} /></Field>
                <Field label="Objet" name="objet" error={errors.objet} required wide><input id="objet" value={data.objet} onChange={(event) => setData('objet', event.target.value)} className={inputClass(errors.objet)} /></Field>
                <Field label="Fournisseur" name="fournisseur_id" error={errors.fournisseur_id} required wide>
                    <FournisseurPicker value={data.fournisseur_id} initial={fournisseur} onChange={(id) => setData('fournisseur_id', id)} error={errors.fournisseur_id} />
                </Field>
            </Section>
            <Section number="2" title="Montant et dates" description="Montant total TTC, signature et échéance.">
                <Field label="Montant TTC (DA)" name="montant" error={errors.montant} required><input id="montant" type="number" step="0.01" min="0" value={data.montant} onChange={(event) => setData('montant', event.target.value)} className={inputClass(errors.montant)} /></Field>
                <Field label="Statut" name="statut" error={errors.statut} required>
                    <select id="statut" value={data.statut} onChange={(event) => setData('statut', event.target.value)} className={inputClass(errors.statut)}>{Object.entries(statutsMarche).map(([key, label]) => <option key={key} value={key}>{label}</option>)}</select>
                </Field>
                <Field label="Date de signature" name="date_signature" error={errors.date_signature} required><input id="date_signature" type="date" value={data.date_signature} onChange={(event) => setData('date_signature', event.target.value)} className={inputClass(errors.date_signature)} /></Field>
                <Field label="Date de fin" name="date_fin" error={errors.date_fin}><input id="date_fin" type="date" value={data.date_fin} onChange={(event) => setData('date_fin', event.target.value)} className={inputClass(errors.date_fin)} /></Field>
            </Section>
            <Section number="3" title="Affectation" description="Reprises par défaut sur les factures rattachées.">
                <Field label="Exercice" name="exercice_id" error={errors.exercice_id} required>
                    <select id="exercice_id" value={data.exercice_id} onChange={(event) => setData('exercice_id', event.target.value)} className={inputClass(errors.exercice_id)}><option value="">Choisir…</option>{exercices.map((exercice) => <option key={exercice.id} value={exercice.id}>{exercice.annee}</option>)}</select>
                </Field>
                <Field label="Imputation" name="imputation_id" error={errors.imputation_id}><Picker id="imputation_id" items={imputations} value={data.imputation_id} onChange={(id) => setData('imputation_id', id)} describe={(item) => [item.code, item.libelle]} /></Field>
                <Field label="Service" name="service_id" error={errors.service_id}><Picker id="service_id" items={services} value={data.service_id} onChange={(id) => setData('service_id', id)} describe={(item) => [item.code, item.nom]} /></Field>
                <Field label="Observation" name="observation" error={errors.observation} wide><textarea id="observation" rows={2} value={data.observation} onChange={(event) => setData('observation', event.target.value)} className={inputClass(errors.observation)} /></Field>
            </Section>
        </FormLayout>
    );
}
