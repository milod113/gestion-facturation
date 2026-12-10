import { AnimatedNumber, Flash, Svg, can, icons, inputSmall, moneyShort, selectClass } from '@/Components/Facturation';
import PageHeader from '@/Components/PageHeader';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head } from '@inertiajs/react';
import { useState } from 'react';

const aujourdhui = () => new Date().toLocaleDateString('en-CA');

/** Ouvre le PDF dans un nouvel onglet, sans les filtres vides. */
function imprimer(nom, filtres) {
    window.open(route(nom, Object.fromEntries(Object.entries(filtres).filter(([, value]) => value !== '' && value !== null))), '_blank', 'noopener');
}

export default function Rapports({ exercice, exercices, imputations, services, apercu }) {
    return (
        <AuthenticatedLayout header={<PageHeader eyebrow="Pilotage" title="Rapports officiels" description="États prêts à imprimer et à signer, avec l'en-tête et les signataires réglés dans les paramètres PDF." />}>
            <Head title="Rapports officiels" />
            <div className="space-y-6 px-5 pb-14 pt-7 lg:px-10">
                <Flash />
                <div className="stagger grid gap-6 xl:grid-cols-3">
                    {can('budget.view') && <RapportCredits exercice={exercice} exercices={exercices} apercu={apercu.credits} />}
                    <RapportMandats exercice={exercice} exercices={exercices} imputations={imputations} services={services} apercu={apercu.mandats} />
                    <RapportDettes exercices={exercices} services={services} apercu={apercu.dettes} />
                </div>
            </div>
        </AuthenticatedLayout>
    );
}

function RapportCredits({ exercice, exercices, apercu }) {
    const [exerciceId, setExerciceId] = useState(exercice?.id ?? exercices[0]?.id ?? '');
    const taux = apercu?.taux ?? 0;

    return (
        <Rapport icon={icons.wallet} tone="from-brand-600 to-brand-800" titre="Situation des crédits"
            description="Par imputation et par chapitre : crédit ouvert, engagé, mandaté, disponible et taux de consommation."
            chiffres={apercu && (
                <>
                    <Chiffre label="Crédits ouverts" value={apercu.ouvert} />
                    <Chiffre label="Disponible" value={apercu.disponible} tone={apercu.disponible < 0 ? 'text-red-600' : 'text-emerald-600 dark:text-emerald-400'} />
                    <div className="col-span-2">
                        <div className="flex justify-between text-xs text-muted"><span>Consommation {exercice && `de ${exercice.annee}`}</span><span className="font-bold text-ink">{taux} %</span></div>
                        <div className="mt-1.5 h-2 overflow-hidden rounded-full bg-subtle"><div className="h-full rounded-full bg-gradient-to-r from-brand-500 to-gold-400 transition-[width] duration-1000" style={{ width: `${Math.min(100, taux)}%` }} /></div>
                    </div>
                </>
            )}
            onPrint={() => imprimer('rapports.credits', { exercice_id: exerciceId })} disabled={!exerciceId}>
            <Champ label="Exercice">
                <select value={exerciceId} onChange={(event) => setExerciceId(event.target.value)} className={selectClass}>
                    {exercices.map((item) => <option key={item.id} value={item.id}>{item.annee}{item.statut === 'clos' ? ' (clos)' : ''}</option>)}
                </select>
            </Champ>
        </Rapport>
    );
}

function RapportMandats({ exercice, exercices, imputations, services, apercu }) {
    const [filtres, setFiltres] = useState({ exercice_id: exercice?.id ?? '', du: '', au: '', imputation_id: '', service_id: '' });
    const set = (cle) => (event) => setFiltres({ ...filtres, [cle]: event.target.value });
    const periodeInvalide = filtres.du && filtres.au && filtres.au < filtres.du;

    return (
        <Rapport icon={icons.stamp} tone="from-indigo-500 to-violet-700" titre="État des mandats émis"
            description="Mandats dans l'ordre chronologique, avec bénéficiaire, facture, imputation, date de paiement et récapitulatif par imputation."
            chiffres={apercu && (
                <>
                    <Chiffre label={`Mandaté ${exercice ? exercice.annee : ''}`} value={apercu.total} detail={`${apercu.nombre} mandat(s)`} />
                    <Chiffre label="Reste à payer" value={apercu.total - apercu.paye} tone="text-amber-600 dark:text-amber-400" />
                </>
            )}
            onPrint={() => imprimer('rapports.mandats', filtres)} disabled={periodeInvalide}>
            <div className="grid grid-cols-2 gap-3">
                <Champ label="Exercice" className="col-span-2">
                    <select value={filtres.exercice_id} onChange={set('exercice_id')} className={selectClass}>
                        <option value="">Tous les exercices</option>
                        {exercices.map((item) => <option key={item.id} value={item.id}>{item.annee}</option>)}
                    </select>
                </Champ>
                <Champ label="Mandats du"><input type="date" value={filtres.du} onChange={set('du')} className={inputSmall} /></Champ>
                <Champ label="au" error={periodeInvalide && 'Date de fin avant le début.'}><input type="date" value={filtres.au} onChange={set('au')} className={inputSmall} /></Champ>
                <Champ label="Imputation">
                    <select value={filtres.imputation_id} onChange={set('imputation_id')} className={selectClass}>
                        <option value="">Toutes</option>
                        {imputations.map((item) => <option key={item.id} value={item.id}>{item.code} — {item.libelle}</option>)}
                    </select>
                </Champ>
                <Champ label="Service">
                    <select value={filtres.service_id} onChange={set('service_id')} className={selectClass}>
                        <option value="">Tous</option>
                        {services.map((item) => <option key={item.id} value={item.id}>{item.code}</option>)}
                    </select>
                </Champ>
            </div>
        </Rapport>
    );
}

function RapportDettes({ exercices, services, apercu }) {
    const [filtres, setFiltres] = useState({ arrete_au: aujourdhui(), exercice_id: '', service_id: '' });
    const set = (cle) => (event) => setFiltres({ ...filtres, [cle]: event.target.value });
    const max = Math.max(1, ...apercu.anciennete.map((tranche) => tranche.montant));
    const couleurs = ['bg-emerald-500', 'bg-gold-400', 'bg-orange-500', 'bg-red-500'];

    return (
        <Rapport icon={icons.receipt} tone="from-gold-400 to-gold-600" titre="État des dettes fournisseurs"
            description="Factures reçues et non payées à une date donnée, par fournisseur, avec leur ancienneté. Une date passée reconstitue la situation de ce jour-là."
            chiffres={
                <>
                    <Chiffre label="Dettes à ce jour" value={apercu.total} detail={`${apercu.nombre} facture(s), ${apercu.fournisseurs} fournisseur(s)`} />
                    <Chiffre label="Dont mandaté" value={apercu.mandate} tone="text-indigo-600 dark:text-indigo-300" />
                    <div className="col-span-2 space-y-1.5">
                        {apercu.anciennete.map((tranche, index) => (
                            <div key={tranche.libelle} className="flex items-center gap-2 text-xs">
                                <span className="w-[5.5rem] shrink-0 whitespace-nowrap text-muted">{tranche.libelle}</span>
                                <div className="h-1.5 flex-1 overflow-hidden rounded-full bg-subtle"><div className={`h-full rounded-full ${couleurs[index]} transition-[width] duration-1000`} style={{ width: `${(tranche.montant / max) * 100}%` }} /></div>
                                <span className="w-[4.75rem] shrink-0 whitespace-nowrap text-right font-semibold tabular-nums text-ink">{moneyShort(tranche.montant)}</span>
                            </div>
                        ))}
                    </div>
                </>
            }
            onPrint={() => imprimer('rapports.dettes', filtres)} disabled={!filtres.arrete_au || filtres.arrete_au > aujourdhui()}>
            <div className="grid grid-cols-2 gap-3">
                <Champ label="Arrêté au" className="col-span-2"><input type="date" value={filtres.arrete_au} max={aujourdhui()} onChange={set('arrete_au')} className={inputSmall} /></Champ>
                <Champ label="Exercice">
                    <select value={filtres.exercice_id} onChange={set('exercice_id')} className={selectClass}>
                        <option value="">Tous</option>
                        {exercices.map((item) => <option key={item.id} value={item.id}>{item.annee}</option>)}
                    </select>
                </Champ>
                <Champ label="Service">
                    <select value={filtres.service_id} onChange={set('service_id')} className={selectClass}>
                        <option value="">Tous</option>
                        {services.map((item) => <option key={item.id} value={item.id}>{item.code}</option>)}
                    </select>
                </Champ>
            </div>
        </Rapport>
    );
}

function Rapport({ icon, tone, titre, description, chiffres, children, onPrint, disabled }) {
    return (
        <section className="surface-card lift group relative flex flex-col overflow-hidden">
            <div aria-hidden="true" className={`pointer-events-none absolute -right-16 -top-16 h-40 w-40 rounded-full bg-gradient-to-br ${tone} opacity-10 blur-2xl transition group-hover:opacity-20`} />
            <header className="relative flex items-start gap-4 px-6 pt-6">
                <span className={`grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-gradient-to-br ${tone} text-white shadow-lg`}><Svg className="h-6 w-6">{icon}</Svg></span>
                <div className="min-w-0">
                    <h2 className="font-display text-lg font-extrabold text-ink">{titre}</h2>
                    <p className="mt-1 text-sm leading-relaxed text-muted">{description}</p>
                </div>
            </header>
            {chiffres && <div className="relative mx-6 mt-5 grid grid-cols-2 gap-4 rounded-2xl border border-line bg-subtle/50 p-4">{chiffres}</div>}
            <div className="relative flex-1 px-6 pt-5">{children}</div>
            <footer className="relative px-6 pb-6 pt-5">
                <button type="button" onClick={onPrint} disabled={disabled} className="btn-primary w-full justify-center py-3 disabled:cursor-not-allowed disabled:opacity-50">
                    <Svg className="h-4 w-4">{icons.printer}</Svg>Imprimer le rapport (PDF)
                </button>
            </footer>
        </section>
    );
}

function Chiffre({ label, value, detail, tone = 'text-ink' }) {
    return (
        <div className="min-w-0">
            <p className="text-[11px] font-bold uppercase tracking-wider text-muted">{label}</p>
            <p className={`mt-1 truncate font-display text-xl font-extrabold tabular-nums ${tone}`}><AnimatedNumber value={value} format={moneyShort} /></p>
            {detail && <p className="text-xs leading-snug text-muted">{detail}</p>}
        </div>
    );
}

function Champ({ label, error, className = '', children }) {
    return (
        <label className={`block ${className}`}>
            <span className="mb-1.5 block text-xs font-semibold text-ink">{label}</span>
            {children}
            {error && <span className="mt-1 block text-xs text-red-600">{error}</span>}
        </label>
    );
}
