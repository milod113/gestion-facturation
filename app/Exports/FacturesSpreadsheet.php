<?php

namespace App\Exports;

use App\Models\Facture;
use App\Models\Marche;
use App\Support\ExcelSettings;
use App\Support\PdfSettings;
use DateTimeImmutable;
use Illuminate\Database\Eloquent\Builder;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\AutoFilter;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Export Excel des factures, mis en page selon les parametres Excel. */
class FacturesSpreadsheet
{
    private const MONEY = ['montant_ht', 'montant_tva', 'montant_ttc'];

    private const RELATIONS = ['fournisseur:id,code,raison_sociale', 'service:id,code', 'imputation:id,code', 'exercice:id,annee', 'marche:id,type,numero'];

    public static function download(Builder $factures, string $description = '', ?array $settings = null, ?int $limit = null): StreamedResponse
    {
        $settings = ExcelSettings::normalize($settings ?? ExcelSettings::current());
        $filename = sprintf('%s-%s.xlsx', $settings['document']['file_prefix'], now()->format('Y-m-d'));

        return response()->streamDownload(
            fn () => self::write(self::sorted($factures, $settings['document']['sort']), $settings, $description, $limit),
            $filename,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    /** Premieres lignes telles qu elles apparaitront dans le fichier (apercu des parametres). */
    public static function previewRows(Builder $factures, array $settings, int $limit): array
    {
        $settings = ExcelSettings::normalize($settings);
        $columns = self::columns($settings);

        $rows = self::sorted($factures, $settings['document']['sort'])->with(self::RELATIONS)->limit($limit)->get()
            ->map(fn (Facture $facture) => collect($columns)->map(function (array $column) use ($facture, $settings) {
                $value = self::value($facture, $column['key']);

                return $value instanceof DateTimeImmutable ? $value->format(strtr($settings['document']['date_format'], ['yyyy' => 'Y', 'yy' => 'y', 'mm' => 'm', 'dd' => 'd'])) : $value;
            })->all());

        return ['columns' => $columns, 'rows' => $rows->all()];
    }

    private static function write(Builder $factures, array $settings, string $description, ?int $limit): void
    {
        $columns = self::columns($settings);
        $last = max(count($columns) - 1, 0);
        $writer = new Writer();
        foreach ($columns as $index => $column) {
            $writer->getOptions()->setColumnWidth(ExcelSettings::COLUMNS[$column['key']]['width'], $index + 1);
        }

        $count = (clone $factures)->reorder()->when($limit, fn ($query) => $query->limit($limit))->count();
        $count = $limit ? min($count, $limit) : $count;
        $color = strtoupper(ltrim($settings['sheet']['header_color'], '#'));
        $titleRows = $settings['document']['title_rows'] ? array_values(array_filter([
            ($line = PdfSettings::current()['header']['lines'][0] ?? '') !== '' ? Row::fromValues([$line], (new Style())->setFontBold()) : null,
            Row::fromValues([$settings['document']['title']], (new Style())->setFontBold()->setFontSize(14)->setFontColor($color)),
            Row::fromValues(['Généré le '.now()->timezone(config('backup.timezone', 'Africa/Algiers'))->format('d/m/Y H:i').' · '.$count.' facture(s)'.($description !== '' ? ' · '.$description : '')], (new Style())->setFontItalic()),
            Row::fromValues(['']),
        ])) : [];
        foreach (array_keys($titleRows) as $index) {
            $writer->getOptions()->mergeCells(0, $index + 1, $last, $index + 1);
        }
        $headerRow = count($titleRows) + 1;

        $writer->openToFile('php://output');
        $sheet = $writer->getCurrentSheet();
        $sheet->setName($settings['sheet']['name']);
        if ($settings['sheet']['freeze_header']) {
            $sheet->setSheetView((new SheetView())->setFreezeRow($headerRow + 1));
        }
        foreach ($titleRows as $row) {
            $writer->addRow($row);
        }
        $writer->addRow(Row::fromValues(array_column($columns, 'label'), (new Style())->setFontBold()->setFontColor(Color::WHITE)->setBackgroundColor($color)->setCellAlignment(CellAlignment::CENTER)->setShouldWrapText()));

        $dateStyle = (new Style())->setFormat($settings['document']['date_format']);
        $moneyStyle = (new Style())->setFormat('#,##0.00');
        $zebra = (new Style())->setBackgroundColor(self::tint($color, 0.92));
        $zebraDate = (clone $zebra)->setFormat($settings['document']['date_format']);
        $zebraMoney = (clone $zebra)->setFormat('#,##0.00');
        $totals = array_fill_keys(self::MONEY, 0.0);
        $written = 0;

        foreach ($factures->with(self::RELATIONS)->when($limit, fn ($query) => $query->limit($limit))->lazy(500) as $facture) {
            $striped = $settings['sheet']['zebra'] && $written % 2 === 1;
            $cells = [];
            foreach ($columns as $column) {
                $value = self::value($facture, $column['key']);
                $cells[] = Cell::fromValue($value, match (true) {
                    $value instanceof DateTimeImmutable => $striped ? $zebraDate : $dateStyle,
                    in_array($column['key'], self::MONEY, true) => $striped ? $zebraMoney : $moneyStyle,
                    $striped => $zebra,
                    default => null,
                });
                if (in_array($column['key'], self::MONEY, true)) {
                    $totals[$column['key']] += (float) $value;
                }
            }
            $writer->addRow(new Row($cells));
            $written++;
        }

        if ($settings['document']['show_totals'] && collect($columns)->whereIn('key', self::MONEY)->isNotEmpty()) {
            $totalStyle = (new Style())->setFontBold()->setBackgroundColor(self::tint($color, 0.85));
            $writer->addRow(new Row(collect($columns)->map(fn (array $column, int $index) => match (true) {
                in_array($column['key'], self::MONEY, true) => Cell::fromValue($totals[$column['key']], (clone $totalStyle)->setFormat('#,##0.00')),
                $index === 0 => Cell::fromValue('Total', $totalStyle),
                default => Cell::fromValue(null, $totalStyle),
            })->all()));
        }

        if ($settings['sheet']['autofilter'] && $written > 0) {
            $sheet->setAutoFilter(new AutoFilter(0, $headerRow, $last, $headerRow + $written));
        }
        $writer->close();
    }

    private static function columns(array $settings): array
    {
        return collect($settings['columns'])->where('enabled', true)->values()->all();
    }

    private static function sorted(Builder $factures, string $sort): Builder
    {
        $query = (clone $factures)->reorder();
        match ($sort) {
            'date_asc' => $query->orderBy('factures.date_facture'),
            'fournisseur' => $query->orderBy(\App\Models\Fournisseur::select('raison_sociale')->whereColumn('fournisseurs.id', 'factures.fournisseur_id'))->orderByDesc('factures.date_facture'),
            'numero' => $query->orderBy('factures.numero_facture'),
            'montant_desc' => $query->orderByDesc('factures.montant_ttc'),
            default => $query->orderByDesc('factures.date_facture'),
        };

        // Ordre complet et stable : lazy() pagine par OFFSET et ne doit ni sauter ni repeter de lignes.
        return $query->orderBy('factures.id');
    }

    private static function value(Facture $facture, string $key): string|float|DateTimeImmutable|null
    {
        $date = fn ($value) => $value?->toDateTimeImmutable();

        return match ($key) {
            'numero_facture' => $facture->numero_facture,
            'date_facture' => $date($facture->date_facture),
            'date_reception' => $date($facture->date_reception),
            'fournisseur_code' => $facture->fournisseur?->code,
            'fournisseur' => $facture->fournisseur?->raison_sociale,
            'service' => $facture->service?->code,
            'imputation' => $facture->imputation?->code,
            'exercice' => $facture->exercice ? (string) $facture->exercice->annee : null,
            'marche' => $facture->marche ? (Marche::TYPES[$facture->marche->type] ?? '').' '.$facture->marche->numero : null,
            'montant_ht' => (float) $facture->montant_ht,
            'montant_tva' => (float) $facture->montant_tva,
            'montant_ttc' => (float) $facture->montant_ttc,
            'statut' => $facture->statut->label(),
            'n_bon' => $facture->n_bon,
            'n_mandat' => $facture->n_mandat,
            'date_mandat' => $date($facture->date_mandat),
            'date_paiement' => $date($facture->date_paiement),
            'observation' => $facture->observation,
            default => null,
        };
    }

    private static function tint(string $hex, float $ratio): string
    {
        return vsprintf('%02X%02X%02X', array_map(fn ($c) => (int) round($c + (255 - $c) * $ratio), sscanf($hex, '%02x%02x%02x')));
    }
}
