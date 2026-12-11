<?php

namespace App\Http\Middleware;

use App\Models\Rappel;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user' => fn () => $request->user() ? [
                    ...$request->user()->only('id', 'name', 'email'),
                    'roles' => $request->user()->getRoleNames()->values(),
                    'permissions' => $request->user()->getAllPermissions()->pluck('name')->values(),
                ] : null,
            ],
            // Pastille de la cloche : rappels assignes a l'utilisateur, du jour ou en retard.
            'rappels_a_echeance' => fn () => $request->user() ? Rappel::aEcheancePour($request->user())->count() : 0,
            // Pastille du menu « Retards » : factures restees trop longtemps a la meme etape.
            'factures_en_retard' => fn () => $request->user()?->can('factures.view') ? \App\Support\AlertesSettings::requeteRetards()->count() : 0,
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                // Lettre de relance tout juste enregistree : la page l ouvre pour l imprimer.
                'relance_id' => fn () => $request->session()->get('relance_id'),
            ],
        ];
    }
}
