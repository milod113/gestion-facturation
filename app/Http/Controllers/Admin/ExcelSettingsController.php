<?php

namespace App\Http\Controllers\Admin;

use App\Exports\FacturesSpreadsheet;
use App\Http\Controllers\Controller;
use App\Models\Exercice;
use App\Models\Facture;
use App\Models\Setting;
use App\Support\ExcelSettings;
use App\Support\PdfSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExcelSettingsController extends Controller
{
    private const PREVIEW_ROWS = 15;

    private const SAMPLE_ROWS = 50;

    public function edit(): Response
    {
        $saved = Setting::query()->with('updatedBy:id,name')->find(ExcelSettings::KEY);

        return Inertia::render('Admin/Settings/Excel', [
            'settings' => ExcelSettings::current(),
            'defaults' => ExcelSettings::defaults(),
            'options' => [
                'columns' => collect(ExcelSettings::COLUMNS)->map(fn (array $column) => $column['label']),
                'dateFormats' => ExcelSettings::DATE_FORMATS,
            ],
            'exercices' => Exercice::query()->withCount('factures')->orderByDesc('annee')->get(['id', 'annee']),
            'establishment' => PdfSettings::current()['header']['lines'][0] ?? '',
            'lastUpdate' => $saved ? ['at' => $saved->updated_at, 'by' => $saved->updatedBy?->name] : null,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        ExcelSettings::save($this->validated($request), $request->user()->id);

        return back()->with('success', 'Paramètres de l\'export Excel enregistrés.');
    }

    public function reset(Request $request): RedirectResponse
    {
        ExcelSettings::save(ExcelSettings::defaults(), $request->user()->id);

        return back()->with('success', 'Paramètres de l\'export Excel remis par défaut.');
    }

    public function preview(Request $request): JsonResponse
    {
        $settings = $this->validated($request);
        $factures = $this->factures($request);

        return response()->json([...FacturesSpreadsheet::previewRows($factures, $settings, self::PREVIEW_ROWS), 'total' => (clone $factures)->count()]);
    }

    public function sample(Request $request): StreamedResponse
    {
        return FacturesSpreadsheet::download($this->factures($request), 'Exemple', $this->validated($request), self::SAMPLE_ROWS);
    }

    private function factures(Request $request)
    {
        return Facture::query()->when($request->filled('exercice_id'), fn ($query) => $query->where('exercice_id', $request->integer('exercice_id')));
    }

    private function validated(Request $request): array
    {
        $settings = $request->validate([...ExcelSettings::rules(), 'exercice_id' => ['nullable', 'integer']]);
        unset($settings['exercice_id']);
        if (! ExcelSettings::hasEnabledColumn($settings)) {
            throw ValidationException::withMessages(['columns' => 'Cochez au moins une colonne.']);
        }

        return $settings;
    }
}
