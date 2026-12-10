<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\User;
use App\Services\AlertesRetard;
use App\Support\AlertesSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class AlertesSettingsController extends Controller
{
    public function edit(AlertesRetard $alertes): Response
    {
        $saved = Setting::query()->with('updatedBy:id,name')->find(AlertesSettings::KEY);
        $recap = $alertes->recapitulatif();

        return Inertia::render('Admin/Settings/Alertes', [
            'settings' => AlertesSettings::current(),
            'defaults' => AlertesSettings::defaults(),
            'utilisateurs' => User::query()->where('is_active', true)->whereNotNull('email')->orderBy('name')->get(['id', 'name', 'email'])
                ->map(fn (User $user) => [...$user->only('id', 'name', 'email'), 'roles' => $user->getRoleNames()->implode(', ')]),
            'enRetard' => ['total' => $recap['total'], 'montant' => $recap['montant']],
            'mailConfigure' => config('mail.default') !== 'log' && filled(config('mail.mailers.smtp.username')),
            'lastUpdate' => $saved ? ['at' => $saved->updated_at, 'by' => $saved->updatedBy?->name] : null,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $settings = $request->validate(AlertesSettings::rules());
        if ($settings['email']['actif'] && $settings['email']['destinataires'] === []) {
            return back()->withErrors(['email.destinataires' => 'Choisissez au moins un destinataire pour activer l\'e-mail.']);
        }
        AlertesSettings::save($settings, $request->user()->id);

        return back()->with('success', 'Paramètres des alertes enregistrés.');
    }

    /** Envoie tout de suite le recapitulatif a l administrateur connecte, pour verifier la reception. */
    public function test(Request $request, AlertesRetard $alertes): RedirectResponse
    {
        $user = $request->user();
        if (blank($user->email)) {
            return back()->with('error', 'Votre compte n\'a pas d\'adresse e-mail.');
        }

        try {
            $resultat = $alertes->envoyer(collect([$user]));
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'L\'envoi a échoué : '.str($e->getMessage())->limit(160).' Vérifiez les réglages MAIL_ du fichier .env.');
        }

        return $resultat['total'] === 0
            ? back()->with('success', 'Aucune facture n\'est en retard : il n\'y a rien à envoyer pour le moment.')
            : back()->with('success', "E-mail de test envoyé à {$user->email} ({$resultat['total']} facture(s) en retard).");
    }
}
