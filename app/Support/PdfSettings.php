<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** Mise en page commune des documents PDF (Administration > Parametres > PDF). */
class PdfSettings
{
    public const KEY = 'pdf';

    public const LOGO_PATH = 'settings/pdf-logo';

    /** Documents produits par l application : cle => libelle. */
    public const DOCUMENTS = [
        'attestation' => 'Attestation de service fait',
        'bordereau' => "Bordereau d'envoi aux finances",
        'relance' => 'Lettre de relance aux finances',
        'etat' => 'État récapitulatif des factures',
        'releve' => 'Relevé fournisseur',
        'mandats' => 'État des factures mandatées',
        'dettes' => 'État des dettes fournisseurs',
    ];

    public const FONTS = ['DejaVu Sans', 'DejaVu Serif', 'Helvetica', 'Times-Roman'];

    public static function defaults(): array
    {
        return [
            'header' => [
                'show_logo' => true,
                'lines' => [
                    'Centre Hospitalo-Universitaire Damerdji Tidjani',
                    'Direction des moyens matériels',
                    'Bureau de la facturation',
                ],
            ],
            'page' => [
                'font' => 'DejaVu Sans',
                'font_size' => 10,
                'accent' => '#213a72',
            ],
            'document' => [
                'lieu' => 'Tlemcen',
                'montant_en_lettres' => true,
            ],
            'footer' => [
                'text' => 'CHU Tlemcen · Bureau de la facturation',
                'page_numbers' => true,
            ],
            'signatures' => [
                'attestation' => ['Le chef du service destinataire', 'Le responsable de la réception'],
                'bordereau' => ['Le chef du bureau de la facturation', 'Le directeur des moyens matériels'],
                'relance' => ['Le directeur des moyens matériels'],
                'etat' => ['Le chef du bureau de la facturation'],
                'releve' => ['Le chef du bureau de la facturation'],
                'mandats' => ['Le chef du bureau de la facturation', 'Le directeur des moyens matériels'],
                'dettes' => ['Le chef du bureau de la facturation', 'Le directeur des moyens matériels'],
            ],
        ];
    }

    public static function current(): array
    {
        return self::normalize(Setting::read(self::KEY));
    }

    public static function save(array $settings, ?int $userId): void
    {
        Setting::write(self::KEY, self::normalize($settings), $userId);
    }

    public static function normalize(array $settings): array
    {
        $merged = array_replace_recursive(self::defaults(), $settings);
        // Les listes sont remplacees en entier, pas fusionnees element par element.
        $merged['header']['lines'] = array_values(array_slice($settings['header']['lines'] ?? $merged['header']['lines'], 0, 5));
        foreach (array_keys(self::DOCUMENTS) as $document) {
            $merged['signatures'][$document] = array_values(array_slice($settings['signatures'][$document] ?? self::defaults()['signatures'][$document], 0, 4));
        }
        // Signataires de documents retires (fiche d engagement, situation des credits) : oublies.
        $merged['signatures'] = array_intersect_key($merged['signatures'], self::DOCUMENTS);

        return array_intersect_key($merged, self::defaults());
    }

    public static function rules(): array
    {
        $rules = [
            'header.show_logo' => ['required', 'boolean'],
            'header.lines' => ['present', 'array', 'max:5'],
            'header.lines.*' => ['nullable', 'string', 'max:120'],
            'page.font' => ['required', Rule::in(self::FONTS)],
            'page.font_size' => ['required', 'integer', 'min:8', 'max:13'],
            'page.accent' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'document.lieu' => ['nullable', 'string', 'max:60'],
            'document.montant_en_lettres' => ['required', 'boolean'],
            'footer.text' => ['nullable', 'string', 'max:150'],
            'footer.page_numbers' => ['required', 'boolean'],
        ];
        foreach (array_keys(self::DOCUMENTS) as $document) {
            $rules["signatures.{$document}"] = ['present', 'array', 'max:4'];
            $rules["signatures.{$document}.*"] = ['nullable', 'string', 'max:80'];
        }

        return $rules;
    }

    public static function logoDataUri(): ?string
    {
        $disk = Storage::disk('local');
        if ($disk->exists(self::LOGO_PATH)) {
            return 'data:'.$disk->mimeType(self::LOGO_PATH).';base64,'.base64_encode($disk->get(self::LOGO_PATH));
        }
        $default = resource_path('images/pdf-logo.jpg');

        return is_file($default) ? 'data:image/jpeg;base64,'.base64_encode(file_get_contents($default)) : null;
    }

    public static function hasCustomLogo(): bool
    {
        return Storage::disk('local')->exists(self::LOGO_PATH);
    }
}
