<?php

namespace App\Support;

use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdf;

/** Genere un document PDF (resources/views/pdf/{document}.blade.php) avec la mise en page des parametres. */
class DocumentPdf
{
    public static function make(string $document, array $donnees, ?array $settings = null, string $orientation = 'portrait', bool $apercu = false): DomPdf
    {
        $settings = PdfSettings::normalize($settings ?? PdfSettings::current());
        $accent = $settings['page']['accent'];

        $pdf = Pdf::loadView("pdf.{$document}", [
            ...$donnees,
            'settings' => $settings,
            'document' => $document,
            'titreDocument' => PdfSettings::DOCUMENTS[$document] ?? '',
            'signatures' => array_values(array_filter($settings['signatures'][$document] ?? [], fn ($label) => trim((string) $label) !== '')),
            'logo' => $settings['header']['show_logo'] ? PdfSettings::logoDataUri() : null,
            'apercu' => $apercu,
            'genereLe' => now()->timezone(config('backup.timezone', 'Africa/Algiers')),
            'colors' => [
                'accent' => $accent,
                'dark' => self::mix($accent, '#000000', 0.25),
                'tint' => self::mix($accent, '#ffffff', 0.9),
            ],
        ])->setPaper('a4', $orientation);

        if ($settings['footer']['page_numbers']) {
            $pdf->render();
            $dompdf = $pdf->getDomPDF();
            $canvas = $dompdf->getCanvas();
            $font = $dompdf->getFontMetrics()->getFont('DejaVu Sans');
            $width = $dompdf->getFontMetrics()->getTextWidth('Page 00 / 00', $font, 7);
            // Marges de 12 mm a droite et 14 mm en bas, comme dans resources/views/pdf/layout.blade.php.
            $canvas->page_text($canvas->get_width() - 34 - $width, $canvas->get_height() - 28, 'Page {PAGE_NUM} / {PAGE_COUNT}', $font, 7, [0.44, 0.41, 0.39]);
        }

        return $pdf;
    }

    public static function montant(float|string|null $value): string
    {
        return number_format((float) $value, 2, ',', ' ');
    }

    private static function mix(string $from, string $to, float $ratio): string
    {
        [$a, $b] = [sscanf($from, '#%02x%02x%02x'), sscanf($to, '#%02x%02x%02x')];

        return vsprintf('#%02x%02x%02x', array_map(fn ($x, $y) => (int) round($x + ($y - $x) * $ratio), $a, $b));
    }
}
