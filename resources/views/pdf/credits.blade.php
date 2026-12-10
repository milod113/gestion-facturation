@extends('pdf.layout')
@php use App\Support\DocumentPdf; $m = fn ($v) => DocumentPdf::montant($v); $taux = fn ($t) => $t === null ? '—' : number_format($t, 1, ',', ' ').' %';
    // Le libelle du chapitre peut deja commencer par « Chapitre » (ex. « Chapitre 22 — Médicaments »).
    $chapitre = fn (string $libelle) => str_starts_with(mb_strtolower($libelle), 'chapitre') || $libelle === 'Sans chapitre' ? $libelle : 'Chapitre '.$libelle; @endphp

@section('title', $titre)

@section('content')
    <div class="doc-title">{{ $titre }}</div>
    <div class="doc-subtitle">{{ $sousTitre }}</div>

    <table class="data">
        <thead>
            <tr><th style="width: 9%">Imputation</th><th>Libellé</th><th style="width: 12%">Crédit ouvert</th><th style="width: 12%">Engagé</th><th style="width: 12%">Mandaté</th><th style="width: 12%">Disponible</th><th style="width: 7%">Taux</th><th style="width: 12%">En attente d'engagement</th></tr>
        </thead>
        <tbody>
            @forelse ($chapitres as $groupe)
                <tr><td colspan="8" class="chapitre">{{ $chapitre($groupe['libelle']) }}</td></tr>
                @foreach ($groupe['lignes'] as $ligne)
                    <tr>
                        <td class="center nowrap">{{ $ligne['imputation']['code'] }}</td>
                        <td>{{ $ligne['imputation']['libelle'] }}</td>
                        <td class="num">{{ $m($ligne['ouvert']) }}</td>
                        <td class="num">{{ $m($ligne['engage']) }}</td>
                        <td class="num">{{ $m($ligne['mandate']) }}</td>
                        <td class="num" @if ($ligne['disponible'] < 0) style="color: #b42318; font-weight: bold" @endif>{{ $m($ligne['disponible']) }}</td>
                        <td class="center">{{ $taux($ligne['taux']) }}</td>
                        <td class="num">{{ $m($ligne['en_attente']) }}</td>
                    </tr>
                @endforeach
                @if (count($chapitres) > 1)
                    <tr class="subtotal">
                        <td colspan="2">Sous-total — {{ $chapitre($groupe['libelle']) }}</td>
                        <td class="num">{{ $m($groupe['totaux']['ouvert']) }}</td><td class="num">{{ $m($groupe['totaux']['engage']) }}</td>
                        <td class="num">{{ $m($groupe['totaux']['mandate']) }}</td><td class="num">{{ $m($groupe['totaux']['disponible']) }}</td>
                        <td class="center">{{ $taux($groupe['totaux']['taux']) }}</td><td class="num">{{ $m($groupe['totaux']['en_attente']) }}</td>
                    </tr>
                @endif
            @empty
                <tr><td colspan="8" class="center">Aucun crédit ouvert sur cet exercice.</td></tr>
            @endforelse
            <tr class="total">
                <td colspan="2">Total général</td>
                <td class="num">{{ $m($totaux['ouvert']) }}</td><td class="num">{{ $m($totaux['engage']) }}</td>
                <td class="num">{{ $m($totaux['mandate']) }}</td><td class="num">{{ $m($totaux['disponible']) }}</td>
                <td class="center">{{ $taux($totaux['taux']) }}</td><td class="num">{{ $m($totaux['en_attente']) }}</td>
            </tr>
        </tbody>
    </table>
    <p class="note">Engagé : factures engagées, transmises, visées, mandatées ou payées. En attente d'engagement : factures reçues ou vérifiées, non encore imputées sur le crédit. Montants TTC en dinars algériens.</p>

    @if ($settings['document']['montant_en_lettres'] && $totaux['ouvert'] > 0)
        <div class="lettres">Arrêtée la présente situation à un crédit disponible de : {{ App\Support\MontantEnLettres::dinars(max(0, $totaux['disponible'])) }}.</div>
    @endif
@endsection
