@php
    use App\Support\DocumentPdf;
    $lines = array_values(array_filter($settings['header']['lines'], fn ($line) => trim((string) $line) !== ''));
    $size = (int) $settings['page']['font_size'];
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>@yield('title', $titreDocument)</title>
    <style>
        @page { margin: 12mm 12mm 16mm; }
        body { color: #1f232a; font-family: '{{ $settings['page']['font'] }}', sans-serif; font-size: {{ $size }}px; }
        .masthead { width: 100%; border-bottom: 2px solid {{ $colors['accent'] }}; margin-bottom: 12px; padding-bottom: 8px; }
        .masthead td { vertical-align: middle; }
        .logo { width: 56px; height: 56px; }
        .institution { text-align: center; line-height: 1.5; }
        .institution .line-0 { color: {{ $colors['dark'] }}; font-size: 13px; font-weight: bold; text-transform: uppercase; }
        .institution .line-1, .institution .line-2 { font-size: 9.5px; font-weight: bold; text-transform: uppercase; }
        .institution .line-3, .institution .line-4 { font-size: 9px; }
        .doc-title { margin: 14px 0 4px; color: {{ $colors['dark'] }}; text-align: center; font-size: 15px; font-weight: bold; text-transform: uppercase; letter-spacing: .5px; }
        .doc-subtitle { margin: 0 0 14px; color: #585d67; text-align: center; font-size: 9px; }
        table.data { width: 100%; border-collapse: collapse; margin: 6px 0 10px; }
        .data th, .data td { border: 1px solid #9da1a9; padding: 5px 6px; vertical-align: top; }
        .data th { background: {{ $colors['tint'] }}; color: {{ $colors['dark'] }}; font-size: {{ $size - 1 }}px; text-align: center; }
        .data tr { page-break-inside: avoid; }
        .num { text-align: right; white-space: nowrap; }
        .center { text-align: center; }
        .nowrap { white-space: nowrap; }
        .subtotal td { background: #f4f5f7; font-weight: bold; }
        .chapitre { background: {{ $colors['accent'] }}; color: #ffffff; font-weight: bold; text-transform: uppercase; font-size: {{ $size - 1 }}px; }
        .muted { color: #6b7079; font-size: {{ $size - 1.5 }}px; }
        .note { margin: 2px 0 8px; color: #6b7079; font-size: {{ $size - 2 }}px; }
        .total td { background: {{ $colors['tint'] }}; color: {{ $colors['dark'] }}; font-weight: bold; }
        .box { border: 1px solid {{ $colors['accent'] }}; padding: 8px 10px; margin: 8px 0; }
        .box-title { color: {{ $colors['dark'] }}; font-weight: bold; text-transform: uppercase; font-size: {{ $size - 1 }}px; margin-bottom: 4px; }
        table.kv { width: 100%; border-collapse: collapse; }
        .kv td { padding: 3px 4px; vertical-align: top; }
        .kv .k { color: #585d67; width: 34%; }
        .lettres { margin: 8px 0; padding: 7px 10px; background: {{ $colors['tint'] }}; border-left: 3px solid {{ $colors['accent'] }}; font-style: italic; }
        .group-heading { margin: 12px 0 0; padding: 5px 8px; background: {{ $colors['tint'] }}; color: {{ $colors['dark'] }}; font-weight: bold; border: 1px solid {{ $colors['accent'] }}; page-break-after: avoid; }
        .fait { margin-top: 18px; text-align: right; }
        .signatures { width: 100%; margin-top: 12px; page-break-inside: avoid; }
        .signatures td { text-align: center; vertical-align: top; font-weight: bold; padding: 0 8px; }
        .signatures .space { height: 64px; }
        thead { display: table-header-group; }
        .footer { position: fixed; bottom: -10mm; left: 0; right: 0; color: #636871; font-size: 7px; }
        .apercu { position: fixed; top: -8mm; right: 0; color: {{ $colors['accent'] }}; font-size: 7px; font-weight: bold; }
    </style>
</head>
<body>
    @if ($apercu)
        <div class="apercu">APERÇU — données d'exemple</div>
    @endif

    @if ($logo || $lines)
        <table class="masthead">
            <tr>
                <td style="width: 66px">@if ($logo)<img class="logo" src="{{ $logo }}" alt="Logo">@endif</td>
                <td class="institution">
                    @foreach ($lines as $index => $line)
                        <div class="line-{{ $index }}">{{ $line }}</div>
                    @endforeach
                </td>
                <td style="width: 66px"></td>
            </tr>
        </table>
    @endif

    @yield('content')

    @if (trim($settings['document']['lieu'] ?? '') !== '')
        <div class="fait">Fait à {{ $settings['document']['lieu'] }}, le {{ $genereLe->format('d/m/Y') }}</div>
    @endif

    @if ($signatures)
        <table class="signatures">
            <tr>
                @foreach ($signatures as $label)
                    <td style="width: {{ round(100 / count($signatures), 2) }}%">{{ $label }}<div class="space"></div></td>
                @endforeach
            </tr>
        </table>
    @endif

    {{-- Les numeros de page sont ajoutes par App\Support\DocumentPdf une fois le nombre de pages connu. --}}
    <div class="footer">{{ $settings['footer']['text'] }}</div>
</body>
</html>
