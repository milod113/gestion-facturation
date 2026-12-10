import { Field, FormLayout, Section, SummaryHeader, SummaryList, SummaryRow, inputClass } from '@/Components/FormKit';
import { FournisseurPicker, Picker, Svg, icons, money, usePermissions } from '@/Components/Facturation';
import { useForm } from '@inertiajs/react';
import { useMemo, useState } from 'react';

const TAUX = [19, 9, 0];
const round2 = (value) => Math.round((Number(value) || 0) * 100) / 100;
const emptyLine = () => ({ designation: '', quantite: 1, prix_unitaire: '', taux_tva: 19 });

export default function FactureForm({ facture, fournisseur, services, imputations, exercices, marches, editing = false }) {
    const can = usePermissions();
    const { data, setData, post, put, processing, errors, isDirty } = useForm({ ...facture, lignes: facture.lignes ?? [] });
    const [detail, setDetail] = useState((facture.lignes ?? []).length > 0);
    const set = (key) => (value) => setData(key, value);

    const totals = useMemo(() => {
        if (detail) {
            const ht = data.lignes.reduce((sum, ligne) => sum + round2((Number(ligne.quantite) || 0) * (Number(ligne.prix_unitaire) || 0)), 0);
            const tva = data.lignes.reduce((sum, ligne) => sum + round2(round2((Number(ligne.quantite) || 0) * (Number(ligne.prix_unitaire) || 0)) * (Number(ligne.taux_tva) || 0) / 100), 0);
            return { ht: round2(ht), tva: round2(tva), ttc: round2(ht + tva) };
        }
        const ht = round2(data.montant_ht);
        const tva = round2(data.montant_tva);
        return { ht, tva, ttc: round2(ht + tva) };
    }, [detail, data.lignes, data.montant_ht, data.montant_tva]);

    const marchesDuFournisseur = marches.filter((marche) => !data.fournisseur_id || String(marche.fournisseur_id) === String(data.fournisseur_id));
    const chooseMarche = (id) => {
        const marche = marches.find((item) => String(item.id) === String(id));
        setData((current) => ({ ...current, marche_id: id, imputation_id: current.imputation_id || marche?.imputation_id || '', service_id: current.service_id || marche?.service_id || '' }));
    };
    const toggleDetail = (value) => {
        setDetail(value);
        setData((current) => ({ ...current, lignes: value ? (current.lignes.length ? current.lignes : [emptyLine()]) : [] }));
    };
    const setLine = (index, key, value) => setData('lignes', data.lignes.map((ligne, i) => (i === index ? { ...ligne, [key]: value } : ligne)));

    const submit = (event) => {
        event.preventDefault();
        const options = { preserveScroll: true };
        editing ? put(route('factures.update', facture.id), options) : post(route('factures.store'), options);
    };

    return (
        <FormLayout onSubmit={submit} errors={errors} processing={processing} isDirty={isDirty} submitLabel={editing ? 'Enregistrer' : 'Enregistrer la facture'} cancelHref={editing ? route('factures.show', facture.id) : route('factures.index')}
            summary={<>
                <SummaryHeader label="Montant TTC"><p className="text-3xl font-bold tabular-nums">{money(totals.ttc)}</p></SummaryHeader>
                <SummaryList>
                    <SummaryRow label="Montant HT" value={money(totals.ht)} />
                    <SummaryRow label="TVA" value={money(totals.tva)} />
                    <SummaryRow label="N° facture" value={data.numero_facture} mono />
                    <SummaryRow label="Saisie" value={detail ? `${data.lignes.length} ligne(s)` : 'Montant global'} />
                </SummaryList>
            </>}>
            <Section number="1" title="Facture et fournisseur" description="Références portées sur la facture reçue.">
                <Field label="Fournisseur" name="fournisseur_id" error={errors.fournisseur_id} required wide>
                    <FournisseurPicker value={data.fournisseur_id} initial={fournisseur} onChange={(id) => setData((current) => ({ ...current, fournisseur_id: id, marche_id: '' }))} error={errors.fournisseur_id} canCreate={can('fournisseurs.create')} />
                </Field>
                <Field label="N° de facture" name="numero_facture" error={errors.numero_facture} required>
                    <input id="numero_facture" value={data.numero_facture} onChange={(event) => setData('numero_facture', event.target.value)} className={inputClass(errors.numero_facture)} autoFocus={!editing} />
                </Field>
                <Field label="Date de la facture" name="date_facture" error={errors.date_facture} required>
                    <input id="date_facture" type="date" value={data.date_facture} onChange={(event) => setData('date_facture', event.target.value)} className={inputClass(errors.date_facture)} />
                </Field>
                <Field label="Reçue le" name="date_reception" error={errors.date_reception} required>
                    <input id="date_reception" type="date" value={data.date_reception} onChange={(event) => setData('date_reception', event.target.value)} className={inputClass(errors.date_reception)} />
                </Field>
                <Field label="N° de bon" name="n_bon" error={errors.n_bon}>
                    <input id="n_bon" value={data.n_bon ?? ''} onChange={(event) => setData('n_bon', event.target.value)} className={inputClass(errors.n_bon)} />
                </Field>
                <Field label="N° de journal" name="n_journal" error={errors.n_journal}>
                    <input id="n_journal" value={data.n_journal ?? ''} onChange={(event) => setData('n_journal', event.target.value)} className={inputClass(errors.n_journal)} />
                </Field>
                <Field label="CFAC" name="cfac" error={errors.cfac}>
                    <input id="cfac" value={data.cfac ?? ''} onChange={(event) => setData('cfac', event.target.value)} className={inputClass(errors.cfac)} />
                </Field>
                <Field label="N° d'inventaire" name="n_inventaire" error={errors.n_inventaire} hint="Pour les équipements inventoriés.">
                    <input id="n_inventaire" value={data.n_inventaire ?? ''} onChange={(event) => setData('n_inventaire', event.target.value)} className={inputClass(errors.n_inventaire)} />
                </Field>
            </Section>

            <Section number="2" title="Affectation budgétaire" description="Exercice, service destinataire, imputation et marché éventuel.">
                <Field label="Exercice" name="exercice_id" error={errors.exercice_id} required>
                    <select id="exercice_id" value={data.exercice_id ?? ''} onChange={(event) => setData('exercice_id', event.target.value)} className={inputClass(errors.exercice_id)}>
                        <option value="">Choisir…</option>
                        {exercices.map((exercice) => <option key={exercice.id} value={exercice.id}>{exercice.annee}</option>)}
                    </select>
                </Field>
                <Field label="Service destinataire" name="service_id" error={errors.service_id}>
                    <Picker id="service_id" items={services} value={data.service_id} onChange={set('service_id')} error={errors.service_id} describe={(service) => [service.code, service.nom]} />
                </Field>
                <Field label="Imputation budgétaire" name="imputation_id" error={errors.imputation_id} hint="Obligatoire pour engager la facture.">
                    <Picker id="imputation_id" items={imputations} value={data.imputation_id} onChange={set('imputation_id')} error={errors.imputation_id} describe={(imputation) => [imputation.code, imputation.libelle]} emptyLabel="Aucune imputation : créez-les dans Référentiels." />
                </Field>
                <Field label="Marché / bon de commande" name="marche_id" error={errors.marche_id} hint={data.fournisseur_id ? `${marchesDuFournisseur.length} en cours pour ce fournisseur.` : 'Choisissez d abord le fournisseur.'}>
                    <Picker id="marche_id" items={marchesDuFournisseur} value={data.marche_id} onChange={chooseMarche} error={errors.marche_id} describe={(marche) => [marche.numero, `${marche.type} — ${marche.objet}`]} emptyLabel="Aucun marché en cours pour ce fournisseur." />
                </Field>
            </Section>

            <section className="rounded-2xl border border-line bg-surface shadow-card">
                <header className="flex flex-wrap items-center justify-between gap-3 border-b border-line px-6 py-4">
                    <div className="flex items-center gap-3">
                        <span className="grid h-7 w-7 shrink-0 place-items-center rounded-lg bg-brand-50 text-xs font-semibold text-brand-700 dark:bg-brand-500/15 dark:text-brand-200">3</span>
                        <div><h2 className="text-sm font-semibold text-ink">Montants</h2><p className="text-xs text-muted">Montant global, ou détail ligne par ligne.</p></div>
                    </div>
                    <div className="flex rounded-xl border border-line p-0.5 text-sm font-semibold">
                        <button type="button" onClick={() => toggleDetail(false)} className={`rounded-lg px-3 py-1.5 ${!detail ? 'bg-brand-700 text-white dark:bg-brand-600' : 'text-muted'}`}>Montant global</button>
                        <button type="button" onClick={() => toggleDetail(true)} className={`rounded-lg px-3 py-1.5 ${detail ? 'bg-brand-700 text-white dark:bg-brand-600' : 'text-muted'}`}>Détail des lignes</button>
                    </div>
                </header>
                <div className="p-6">
                    {!detail ? (
                        <div className="grid gap-5 md:grid-cols-2">
                            <Field label="Montant HT (DA)" name="montant_ht" error={errors.montant_ht} required>
                                <input id="montant_ht" type="number" step="0.01" min="0" value={data.montant_ht ?? ''} onChange={(event) => setData('montant_ht', event.target.value)} className={inputClass(errors.montant_ht)} />
                            </Field>
                            <Field label="TVA (DA)" name="montant_tva" error={errors.montant_tva}>
                                <div className="flex gap-2">
                                    <input id="montant_tva" type="number" step="0.01" min="0" value={data.montant_tva ?? ''} onChange={(event) => setData('montant_tva', event.target.value)} className={inputClass(errors.montant_tva)} />
                                    {TAUX.map((taux) => <button key={taux} type="button" onClick={() => setData('montant_tva', round2(Number(data.montant_ht) * taux / 100))} className="btn-secondary shrink-0 px-2.5 text-xs" title={`Calculer ${taux} % du HT`}>{taux} %</button>)}
                                </div>
                            </Field>
                        </div>
                    ) : (
                        <div className="space-y-3">
                            {errors.lignes && <p className="text-sm text-red-600">{errors.lignes}</p>}
                            <div className="hidden grid-cols-[1fr_90px_140px_90px_130px_40px] gap-2 px-1 text-xs font-semibold uppercase tracking-wider text-muted md:grid">
                                <span>Désignation</span><span>Qté</span><span>Prix unitaire</span><span>TVA</span><span className="text-right">Montant HT</span><span />
                            </div>
                            {data.lignes.map((ligne, index) => (
                                <div key={index} className="grid gap-2 rounded-xl border border-line p-2 md:grid-cols-[1fr_90px_140px_90px_130px_40px] md:items-center md:border-0 md:p-0">
                                    <input value={ligne.designation} onChange={(event) => setLine(index, 'designation', event.target.value)} placeholder="Désignation" className={inputClass(errors[`lignes.${index}.designation`])} aria-label="Désignation" />
                                    <input type="number" step="0.001" min="0" value={ligne.quantite} onChange={(event) => setLine(index, 'quantite', event.target.value)} className={inputClass(errors[`lignes.${index}.quantite`])} aria-label="Quantité" />
                                    <input type="number" step="0.01" min="0" value={ligne.prix_unitaire} onChange={(event) => setLine(index, 'prix_unitaire', event.target.value)} placeholder="0,00" className={inputClass(errors[`lignes.${index}.prix_unitaire`])} aria-label="Prix unitaire" />
                                    <select value={ligne.taux_tva} onChange={(event) => setLine(index, 'taux_tva', event.target.value)} className={inputClass()} aria-label="Taux de TVA">{TAUX.map((taux) => <option key={taux} value={taux}>{taux} %</option>)}</select>
                                    <span className="text-right font-semibold tabular-nums text-ink">{money(round2((Number(ligne.quantite) || 0) * (Number(ligne.prix_unitaire) || 0)))}</span>
                                    <button type="button" onClick={() => setData('lignes', data.lignes.filter((_, i) => i !== index))} className="grid h-9 w-9 place-items-center rounded-lg text-red-600 hover:bg-red-50 dark:hover:bg-red-950" aria-label="Supprimer la ligne"><Svg>{icons.trash}</Svg></button>
                                </div>
                            ))}
                            <button type="button" onClick={() => setData('lignes', [...data.lignes, emptyLine()])} className="btn-secondary"><Svg>{icons.plus}</Svg>Ajouter une ligne</button>
                        </div>
                    )}
                </div>
            </section>

            <Section number="4" title="Observation" description="Remarque interne, visible sur la fiche et dans les exports.">
                <Field label="Observation" name="observation" error={errors.observation} wide>
                    <textarea id="observation" rows={3} value={data.observation ?? ''} onChange={(event) => setData('observation', event.target.value)} className={inputClass(errors.observation)} />
                </Field>
            </Section>
        </FormLayout>
    );
}
