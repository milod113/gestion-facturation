<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

/** Mise en page de l'export Excel des factures (Administration > Parametres > Excel). */
class ExcelSettings
{
    public const KEY = 'excel';

    /** Colonnes exportables : titre par defaut, largeur en caracteres, presente par defaut. */
    public const COLUMNS = [
        'numero_facture' => ['label' => 'N° facture', 'width' => 16, 'enabled' => true],
        'date_facture' => ['label' => 'Date facture', 'width' => 13, 'enabled' => true],
        'date_reception' => ['label' => 'Reçue le', 'width' => 13, 'enabled' => false],
        'fournisseur_code' => ['label' => 'Code fournisseur', 'width' => 14, 'enabled' => true],
        'fournisseur' => ['label' => 'Fournisseur', 'width' => 34, 'enabled' => true],
        'service' => ['label' => 'Service', 'width' => 12, 'enabled' => true],
        'imputation' => ['label' => 'Imputation', 'width' => 14, 'enabled' => true],
        'exercice' => ['label' => 'Exercice', 'width' => 9, 'enabled' => false],
        'marche' => ['label' => 'Marché / BC', 'width' => 20, 'enabled' => false],
        'montant_ht' => ['label' => 'Montant HT', 'width' => 16, 'enabled' => true],
        'montant_tva' => ['label' => 'TVA', 'width' => 14, 'enabled' => true],
        'montant_ttc' => ['label' => 'Montant TTC', 'width' => 16, 'enabled' => true],
        'statut' => ['label' => 'Étape', 'width' => 16, 'enabled' => true],
        'n_bon' => ['label' => 'N° bon', 'width' => 12, 'enabled' => false],
        'n_mandat' => ['label' => 'N° mandat', 'width' => 12, 'enabled' => true],
        'date_mandat' => ['label' => 'Date mandat', 'width' => 13, 'enabled' => true],
        'date_paiement' => ['label' => 'Date paiement', 'width' => 13, 'enabled' => false],
        'observation' => ['label' => 'Observation', 'width' => 40, 'enabled' => false],
    ];

    public const SORTS = ['date_desc', 'date_asc', 'fournisseur', 'numero', 'montant_desc'];

    public const DATE_FORMATS = ['dd/mm/yyyy', 'yyyy-mm-dd', 'dd/mm/yy', 'mm/yyyy'];

    public static function defaults(): array
    {
        return [
            'sheet' => ['name' => 'Factures', 'header_color' => '#213a72', 'freeze_header' => true, 'autofilter' => true, 'zebra' => false],
            'document' => ['title_rows' => false, 'title' => 'État des factures', 'sort' => 'date_desc', 'show_totals' => true, 'date_format' => 'dd/mm/yyyy', 'file_prefix' => 'factures'],
            'columns' => collect(self::COLUMNS)->map(fn (array $column, string $key) => ['key' => $key, 'label' => $column['label'], 'enabled' => $column['enabled']])->values()->all(),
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
        $merged = array_replace_recursive(self::defaults(), Arr::except($settings, ['columns']));

        $columns = collect($settings['columns'] ?? self::defaults()['columns'])
            ->filter(fn ($column) => isset(self::COLUMNS[$column['key'] ?? null]))
            ->unique('key')
            ->map(fn (array $column) => [
                'key' => $column['key'],
                'label' => trim((string) ($column['label'] ?? '')) ?: self::COLUMNS[$column['key']]['label'],
                'enabled' => (bool) ($column['enabled'] ?? false),
            ]);
        foreach (self::defaults()['columns'] as $default) {
            if (! $columns->contains('key', $default['key'])) {
                $columns->push([...$default, 'enabled' => false]);
            }
        }
        $merged['columns'] = $columns->values()->all();

        return array_intersect_key($merged, self::defaults());
    }

    public static function rules(): array
    {
        return [
            'sheet.name' => ['required', 'string', 'max:31', 'regex:/^[^\\\\\/\?\*\[\]:]+$/'],
            'sheet.header_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'sheet.freeze_header' => ['required', 'boolean'],
            'sheet.autofilter' => ['required', 'boolean'],
            'sheet.zebra' => ['required', 'boolean'],
            'document.title_rows' => ['required', 'boolean'],
            'document.title' => ['required', 'string', 'max:120'],
            'document.sort' => ['required', Rule::in(self::SORTS)],
            'document.show_totals' => ['required', 'boolean'],
            'document.date_format' => ['required', Rule::in(self::DATE_FORMATS)],
            'document.file_prefix' => ['required', 'string', 'max:60', 'regex:/^[A-Za-z0-9_-]+$/'],
            'columns' => ['required', 'array'],
            'columns.*.key' => ['required', Rule::in(array_keys(self::COLUMNS))],
            'columns.*.label' => ['nullable', 'string', 'max:40'],
            'columns.*.enabled' => ['required', 'boolean'],
        ];
    }

    public static function hasEnabledColumn(array $settings): bool
    {
        return collect($settings['columns'] ?? [])->contains(fn ($column) => ! empty($column['enabled']));
    }
}
