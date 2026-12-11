import GuestLayout from '@/Layouts/GuestLayout';

// Page shell shared by the login, forgot-password and reset-password screens.
export default function AuthShell({ children }) {
    return (
        <GuestLayout fullWidth>
            <div className="grid min-h-screen lg:grid-cols-[1.05fr_.95fr]">
                <section className="relative hidden overflow-hidden bg-gradient-to-br from-brand-700 via-brand-900 to-brand-950 p-12 text-white lg:flex lg:flex-col lg:justify-between">
                    {/* Decor anime : halos qui derivent, anneau or, trame */}
                    <div aria-hidden="true" className="absolute -left-24 top-1/3 h-96 w-96 animate-drift rounded-full bg-brand-400/30 blur-3xl" />
                    <div aria-hidden="true" className="absolute -bottom-24 right-10 h-80 w-80 animate-drift rounded-full bg-gold-400/20 blur-3xl [animation-delay:-7s]" />
                    <div aria-hidden="true" className="absolute -right-28 -top-24 h-96 w-96 animate-float rounded-full border-[52px] border-gold-400/25" />
                    <div aria-hidden="true" className="absolute inset-0 opacity-[.06] [background-image:linear-gradient(rgb(255_255_255)_1px,transparent_1px),linear-gradient(90deg,rgb(255_255_255)_1px,transparent_1px)] [background-size:40px_40px] [mask-image:radial-gradient(ellipse_at_center,black,transparent_75%)]" />

                    <div className="relative flex animate-fade-up items-center gap-5">
                        <span className="relative">
                            <span className="absolute -inset-1 rounded-[1.35rem] bg-gradient-to-br from-gold-200 to-gold-500 opacity-80 blur-sm" />
                            <img src="/Logo%20CHU.jpg" alt="Logo CHU Tlemcen" className="relative h-20 w-20 rounded-2xl bg-white object-contain p-1 shadow-xl" />
                        </span>
                        <div>
                            <p className="text-lg font-bold">Centre Hospitalo-Universitaire Tlemcen</p>
                            <p className="mt-1 text-sm text-brand-100/75">Direction des moyens matériels</p>
                            <p className="text-sm text-[#e8c96b]">Bureau de la facturation</p>
                        </div>
                    </div>
                    <div className="relative max-w-lg animate-fade-up [animation-delay:.15s]">
                        <p className="flex items-center gap-2 text-xs font-bold uppercase tracking-[.22em] text-gold-300"><span className="h-px w-8 bg-gold-300/70" />Espace sécurisé</p>
                        <h1 className="mt-5 text-5xl font-extrabold leading-[1.08]">Suivi des factures <span className="text-gold-gradient">fournisseurs</span>.</h1>
                        <p className="mt-6 text-base leading-7 text-brand-100/75">De la réception à la transmission aux finances : service fait, vérification, bordereaux et suivi des mandats.</p>
                        {/* Etapes du circuit, en verre depoli */}
                        <div className="mt-9 flex flex-wrap gap-2">
                            {['Réception', 'Service fait', 'Vérification', 'Bordereau', 'Retour des finances', 'Paiement'].map((etape, index) => (
                                <span key={etape} className="inline-flex animate-fade-up items-center gap-2 rounded-full border border-white/10 bg-white/[.07] px-3.5 py-1.5 text-xs font-semibold text-brand-50 backdrop-blur" style={{ animationDelay: `${0.3 + index * 0.08}s` }}>
                                    <span className="grid h-4 w-4 place-items-center rounded-full bg-gold-400 font-display text-[9px] font-extrabold text-brand-950">{index + 1}</span>{etape}
                                </span>
                            ))}
                        </div>
                    </div>
                    <p className="relative text-xs text-brand-100/60">Accès réservé aux utilisateurs autorisés.</p>
                </section>
                <section className="relative flex items-center justify-center overflow-hidden bg-canvas px-5 py-16 sm:px-10">
                    <div aria-hidden="true" className="app-backdrop pointer-events-none absolute inset-0" />
                    <div className="relative w-full max-w-md animate-fade-up rounded-3xl border border-line/70 bg-surface/80 p-7 shadow-lift backdrop-blur-xl sm:p-9">
                        <div className="lg:hidden">
                            <img src="/Logo%20CHU.jpg" alt="Logo CHU Tlemcen" className="mx-auto h-24 w-24 rounded-2xl bg-white object-contain p-1 shadow-lg" />
                            <p className="mt-5 text-center text-sm font-bold text-[#213a72]">CHU Tlemcen</p>
                            <p className="text-center text-xs text-[#626976]">Direction des moyens matériels — Bureau de la facturation</p>
                        </div>

                        {children}

                        <footer className="mt-8 border-t border-[#cdd6e9] pt-6 text-center dark:border-gray-700" aria-label="Informations sur le développeur">
                            <p className="text-xs font-medium uppercase tracking-[.16em] text-[#717681]">Conception et développement</p>
                            <p className="mt-2 text-sm font-semibold text-[#283144]">Embarki Miloud</p>
                            <a href="mailto:embarki1988@gmail.com" className="mt-2 inline-flex max-w-full items-center gap-2 rounded-md text-sm text-[#626976] transition-colors hover:text-[#213a72] hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-600 focus-visible:ring-offset-4 dark:focus-visible:ring-brand-400 dark:focus-visible:ring-offset-[#111318]">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5" className="h-4 w-4 shrink-0" aria-hidden="true">
                                    <rect x="3" y="5" width="18" height="14" rx="2" />
                                    <path strokeLinecap="round" strokeLinejoin="round" d="m3 7 9 6 9-6" />
                                </svg>
                                <span className="break-all">embarki1988@gmail.com</span>
                            </a>
                            <p className="mt-3">
                                <a href="mailto:embarki1988@gmail.com?subject=Assistance%20technique%20-%20Gestion%20facturation" className="rounded text-xs font-semibold text-[#213a72] hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-600 dark:focus-visible:ring-brand-400">Assistance technique</a>
                            </p>
                        </footer>
                    </div>
                </section>
            </div>
        </GuestLayout>
    );
}

export const inputClass = 'mt-2 block w-full rounded-xl border-[#cdd6e9] bg-white px-4 py-3 text-sm focus:border-brand-600 focus:ring-brand-600 dark:focus:border-brand-400 dark:focus:ring-brand-400';
export const buttonClass = 'btn-primary w-full py-3.5 font-bold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-600 focus-visible:ring-offset-2 disabled:cursor-wait disabled:opacity-60 dark:focus-visible:ring-brand-400 dark:focus-visible:ring-offset-[#111318]';

export function AuthIcon({ children }) {
    return (
        <span className="grid h-14 w-14 place-items-center rounded-2xl bg-gradient-to-br from-brand-600 to-brand-900 text-gold-300 shadow-brand ring-1 ring-gold-400/30">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.6" className="h-7 w-7" aria-hidden="true">{children}</svg>
        </span>
    );
}

export function PasswordInput({ id, show, onToggle, error, ...props }) {
    return (
        <div className="relative mt-2">
            <input id={id} name={id} type={show ? 'text' : 'password'} aria-invalid={Boolean(error)} aria-describedby={error ? `${id}-error` : undefined} className="block w-full rounded-xl border-[#cdd6e9] bg-white py-3 pl-4 pr-14 text-sm focus:border-brand-600 focus:ring-brand-600 dark:focus:border-brand-400 dark:focus:ring-brand-400" {...props} />
            <button type="button" onClick={onToggle} aria-label={show ? 'Masquer le mot de passe' : 'Afficher le mot de passe'} aria-pressed={show} title={show ? 'Masquer le mot de passe' : 'Afficher le mot de passe'} className="absolute inset-y-1 right-1 flex w-11 items-center justify-center rounded-lg text-[#626976] transition hover:bg-brand-50 hover:text-[#213a72] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-600 dark:hover:bg-gray-800 dark:focus-visible:ring-brand-400">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5" className="h-5 w-5" aria-hidden="true">
                    {show ? <path strokeLinecap="round" strokeLinejoin="round" d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.9 5.2A11 11 0 0 1 12 5c6 0 9 7 9 7a16 16 0 0 1-3.1 4.2M6.2 6.2C4.1 7.8 3 10 3 12c0 0 3 7 9 7a10 10 0 0 0 4.2-.9" /> : <><path strokeLinecap="round" strokeLinejoin="round" d="M3 12s3-7 9-7 9 7 9 7-3 7-9 7-9-7-9-7Z" /><circle cx="12" cy="12" r="3" /></>}
                </svg>
            </button>
        </div>
    );
}
