import PageHeader from '@/Components/PageHeader';
import { Card, ColorPicker, Field, FieldError, IconButton, SaveBar, SettingsTabs, Toggle, fieldClass, setPath } from '@/Components/SettingsKit';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import axios from 'axios';
import { useEffect, useRef, useState } from 'react';

export default function Pdf({ settings, defaults, options, customLogo, logo, lastUpdate }) {
    const { flash = {} } = usePage().props;
    const { data, setData, setDefaults, put, processing, isDirty, reset, errors } = useForm(settings);
    const [documentType, setDocumentType] = useState('engagement');
    const [preview, setPreview] = useState({ url: null, loading: true, error: null });
    const [logoVersion, setLogoVersion] = useState(0);
    const urlRef = useRef(null);

    // Regenere l'apercu peu apres la derniere modification.
    useEffect(() => {
        const controller = new AbortController();
        const timer = window.setTimeout(() => {
            setPreview((current) => ({ ...current, loading: true, error: null }));
            axios.post(route('admin.settings.pdf.preview'), { ...data, document_type: documentType }, { responseType: 'blob', signal: controller.signal })
                .then((response) => {
                    if (urlRef.current) URL.revokeObjectURL(urlRef.current);
                    urlRef.current = URL.createObjectURL(response.data);
                    setPreview({ url: urlRef.current, loading: false, error: null });
                })
                .catch(async (error) => {
                    if (axios.isCancel(error)) return;
                    let message = 'Aperçu indisponible.';
                    try { const body = JSON.parse(await error.response.data.text()); message = Object.values(body.errors || {})[0]?.[0] || body.message || message; } catch { /* message generique */ }
                    setPreview((current) => ({ ...current, loading: false, error: message }));
                });
        }, 600);
        return () => { window.clearTimeout(timer); controller.abort(); };
    }, [data, documentType, logoVersion]);

    useEffect(() => () => { if (urlRef.current) URL.revokeObjectURL(urlRef.current); }, []);

    const update = (path, value) => setData((current) => setPath(current, path, value));
    const list = (path) => path.split('.').reduce((node, key) => node[key], data);
    const updateList = (path, index, value) => update(path, list(path).map((item, i) => (i === index ? value : item)));

    const save = (event) => { event.preventDefault(); put(route('admin.settings.pdf.update'), { preserveScroll: true, onSuccess: () => setDefaults() }); };
    const restoreDefaults = () => {
        if (!window.confirm('Remettre tous les paramètres des documents PDF par défaut ?')) return;
        router.post(route('admin.settings.pdf.reset'), {}, { preserveScroll: true, onSuccess: () => { setData(defaults); setDefaults(defaults); } });
    };
    const uploadLogo = (file) => router.post(route('admin.settings.pdf.logo'), { logo: file }, { forceFormData: true, preserveScroll: true, preserveState: true, only: ['customLogo', 'logo', 'flash', 'errors'], onSuccess: () => setLogoVersion((v) => v + 1) });
    const removeLogo = () => router.delete(route('admin.settings.pdf.logo.delete'), { preserveScroll: true, preserveState: true, only: ['customLogo', 'logo', 'flash'], onSuccess: () => setLogoVersion((v) => v + 1) });

    return (
        <AuthenticatedLayout header={<PageHeader eyebrow="Administration" title="Paramètres" description="Mise en page des documents PDF et de l'export Excel des factures." />}>
            <Head title="Paramètres des documents PDF" />
            <form onSubmit={save} data-shortcut-save className="px-5 pb-14 pt-7 lg:px-10">
                <SettingsTabs current="pdf" />
                {flash.success && <div className="mb-5 rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-3.5 text-sm font-semibold text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">{flash.success}</div>}

                <div className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(0,1.15fr)] xl:items-start">
                    <div className="space-y-5">
                        <Card title="En-tête" description="Logo et lignes de l'établissement, communs à tous les documents.">
                            <div className="flex flex-wrap items-center gap-4">
                                {logo && data.header.show_logo ? <img src={logo} alt="Logo" className="h-16 w-16 rounded-xl border border-line bg-white object-contain p-1" /> : <span className="grid h-16 w-16 place-items-center rounded-xl border border-dashed border-line text-xs text-muted">Sans logo</span>}
                                <div className="space-y-2">
                                    <Toggle label="Afficher le logo" checked={data.header.show_logo} onChange={(value) => update('header.show_logo', value)} />
                                    <div className="flex flex-wrap gap-2">
                                        <label className="btn-secondary cursor-pointer py-1.5 text-xs">Remplacer le logo<input type="file" accept="image/png,image/jpeg" className="hidden" onChange={(event) => event.target.files[0] && uploadLogo(event.target.files[0])} /></label>
                                        {customLogo && <button type="button" onClick={removeLogo} className="btn-secondary py-1.5 text-xs">Revenir au logo du CHU</button>}
                                    </div>
                                    <FieldError message={errors.logo} />
                                </div>
                            </div>
                            <div className="space-y-2">
                                {data.header.lines.map((line, index) => (
                                    <div key={index} className="flex gap-2">
                                        <input value={line} onChange={(event) => updateList('header.lines', index, event.target.value)} placeholder={`Ligne ${index + 1}`} className={`${fieldClass} ${index === 0 ? 'font-bold' : ''}`} />
                                        <IconButton title="Supprimer la ligne" onClick={() => update('header.lines', data.header.lines.filter((_, i) => i !== index))}>×</IconButton>
                                    </div>
                                ))}
                                {data.header.lines.length < 5 && <button type="button" onClick={() => update('header.lines', [...data.header.lines, ''])} className="text-sm font-semibold text-brand-700 hover:underline dark:text-brand-300">+ Ajouter une ligne</button>}
                            </div>
                        </Card>

                        <Card title="Style" description="Police, taille du texte et couleur des titres et tableaux.">
                            <div className="grid gap-4 sm:grid-cols-2">
                                <Field label="Police"><select value={data.page.font} onChange={(event) => update('page.font', event.target.value)} className={`form-select ${fieldClass}`}>{options.fonts.map((font) => <option key={font} value={font}>{font}</option>)}</select></Field>
                                <Field label={`Taille du texte : ${data.page.font_size} px`}><input type="range" min="8" max="13" value={data.page.font_size} onChange={(event) => update('page.font_size', Number(event.target.value))} className="mt-2 w-full accent-brand-600" /></Field>
                            </div>
                            <Field label="Couleur"><ColorPicker value={data.page.accent} onChange={(value) => update('page.accent', value)} /></Field>
                        </Card>

                        <Card title="Mentions" description="Lieu de la mention « Fait à… », montant en lettres et pied de page.">
                            <Field label="Lieu (« Fait à …, le … »)" error={errors['document.lieu']}><input value={data.document.lieu ?? ''} onChange={(event) => update('document.lieu', event.target.value)} placeholder="Laisser vide pour ne pas l'afficher" className={fieldClass} /></Field>
                            <Toggle label="Arrêter les documents en toutes lettres (montant en lettres)" checked={data.document.montant_en_lettres} onChange={(value) => update('document.montant_en_lettres', value)} />
                            <Field label="Texte du pied de page"><input value={data.footer.text ?? ''} onChange={(event) => update('footer.text', event.target.value)} className={fieldClass} /></Field>
                            <Toggle label="Numéroter les pages (Page 1 / 3)" checked={data.footer.page_numbers} onChange={(value) => update('footer.page_numbers', value)} />
                        </Card>

                        <Card title="Signatures" description="Cases de signature en bas de chaque document (4 au plus).">
                            {Object.entries(options.documents).map(([key, label]) => (
                                <div key={key} className="space-y-2 rounded-xl border border-line p-4">
                                    <p className="text-sm font-semibold text-ink">{label}</p>
                                    {data.signatures[key].map((signature, index) => (
                                        <div key={index} className="flex gap-2">
                                            <input value={signature} onChange={(event) => updateList(`signatures.${key}`, index, event.target.value)} placeholder="Ex. L'ordonnateur" className={fieldClass} />
                                            <IconButton title="Supprimer" onClick={() => update(`signatures.${key}`, data.signatures[key].filter((_, i) => i !== index))}>×</IconButton>
                                        </div>
                                    ))}
                                    {data.signatures[key].length === 0 && <p className="text-xs text-muted">Aucune signature sur ce document.</p>}
                                    {data.signatures[key].length < 4 && <button type="button" onClick={() => update(`signatures.${key}`, [...data.signatures[key], ''])} className="text-sm font-semibold text-brand-700 hover:underline dark:text-brand-300">+ Ajouter une signature</button>}
                                </div>
                            ))}
                        </Card>
                    </div>

                    <section className="overflow-hidden rounded-3xl border border-line bg-surface shadow-xl shadow-[#173126]/5 xl:sticky xl:top-6">
                        <header className="flex flex-wrap items-center justify-between gap-3 border-b border-line bg-subtle px-5 py-4">
                            <div>
                                <h2 className="text-base font-bold text-ink">Aperçu</h2>
                                <p className="text-xs text-muted">{preview.loading ? 'Mise à jour…' : 'Données d exemple, mises à jour à chaque modification.'}</p>
                            </div>
                            <select value={documentType} onChange={(event) => setDocumentType(event.target.value)} className={`form-select w-auto ${fieldClass} py-2`} aria-label="Document à prévisualiser">
                                {Object.entries(options.documents).map(([key, label]) => <option key={key} value={key}>{label}</option>)}
                            </select>
                        </header>
                        <div className="relative h-[75vh] min-h-[480px] bg-[#525659]">
                            {preview.url && <iframe title="Aperçu du PDF" src={`${preview.url}#view=FitH`} className={`h-full w-full transition ${preview.loading ? 'opacity-60' : ''}`} />}
                            {preview.error && <div className="absolute inset-x-5 top-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-800">{preview.error}</div>}
                            {!preview.url && !preview.error && <p className="absolute inset-0 grid place-items-center text-sm text-white/80">Génération de l'aperçu…</p>}
                        </div>
                    </section>
                </div>

                <SaveBar isDirty={isDirty} processing={processing} lastUpdate={lastUpdate} onReset={restoreDefaults} onCancel={() => reset()} dirtyMessage="Modifications non enregistrées : l'aperçu les montre déjà, les documents imprimés non." />
            </form>
        </AuthenticatedLayout>
    );
}
