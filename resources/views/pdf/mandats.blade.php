@extends('pdf.layout')
@php use App\Support\DocumentPdf; $m = fn ($v) => DocumentPdf::montant($v); @endphp

@section('title', $titre)

@section('content')
    <div class="doc-title">{{ $titre }}</div>
    <div class="doc-subtitle">{{ $sousTitre }} · {{ count($lignes) }} mandat(s)</div>

    <table class="data">
        <thead>
            <tr><th style="width: 4%">N°</th><th style="width: 10%">Mandat</th><th style="width: 8%">Date</th><th>Bénéficiaire</th><th style="width: 22%">Facture</th><th style="width: 8%">Imputation</th><th style="width: 13%">Montant TTC</th><th style="width: 9%">Payé le</th></tr>
        </thead>
        <tbody>
            @forelse ($lignes as $index => $ligne)
                <tr>
                    <td class="center">{{ $index + 1 }}</td>
                    <td class="nowrap">{{ $ligne['n_mandat'] }}</td>
                    <td class="center nowrap">{{ $ligne['date_mandat'] }}</td>
                    <td>{{ $ligne['fournisseur'] }} <span class="muted">({{ $ligne['fournisseur_code'] }})</span></td>
                    <td>{{ $ligne['facture'] }} <span class="muted">du {{ $ligne['date_facture'] }}</span></td>
                    <td class="center nowrap">{{ $ligne['imputation'] ?? '—' }}</td>
                    <td class="num">{{ $m($ligne['montant']) }}</td>
                    <td class="center nowrap">{{ $ligne['paye_le'] ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="center">Aucun mandat ne correspond aux critères.</td></tr>
            @endforelse
            @if (count($lignes) > 0)
                <tr class="total"><td colspan="6">Total des mandats émis</td><td class="num">{{ $m($total) }}</td><td></td></tr>
            @endif
        </tbody>
    </table>

    @if (count($recapitulatif) > 0)
        <div class="group-heading">Récapitulatif par imputation</div>
        <table class="data">
            <thead><tr><th style="width: 10%">Imputation</th><th>Libellé</th><th style="width: 9%">Mandats</th><th style="width: 15%">Montant mandaté</th><th style="width: 15%">Dont payé</th><th style="width: 15%">Reste à payer</th></tr></thead>
            <tbody>
                @foreach ($recapitulatif as $ligne)
                    <tr>
                        <td class="center nowrap">{{ $ligne['code'] }}</td><td>{{ $ligne['libelle'] }}</td><td class="center">{{ $ligne['nombre'] }}</td>
                        <td class="num">{{ $m($ligne['montant']) }}</td><td class="num">{{ $m($ligne['paye']) }}</td><td class="num">{{ $m($ligne['montant'] - $ligne['paye']) }}</td>
                    </tr>
                @endforeach
                <tr class="total"><td colspan="2">Total</td><td class="center">{{ count($lignes) }}</td><td class="num">{{ $m($total) }}</td><td class="num">{{ $m($paye) }}</td><td class="num">{{ $m($total - $paye) }}</td></tr>
            </tbody>
        </table>
    @endif

    @if ($settings['document']['montant_en_lettres'] && count($lignes) > 0)
        <div class="lettres">Arrêté le présent état à la somme de : {{ App\Support\MontantEnLettres::dinars($total) }}.</div>
    @endif
@endsection
