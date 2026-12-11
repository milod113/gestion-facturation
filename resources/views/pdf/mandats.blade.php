@extends('pdf.layout')
@php use App\Support\DocumentPdf; $m = fn ($v) => DocumentPdf::montant($v); @endphp

@section('title', $titre)

@section('content')
    <div class="doc-title">{{ $titre }}</div>
    <div class="doc-subtitle">{{ $sousTitre }} · {{ count($lignes) }} mandat(s)</div>

    @php
        // Un tableau par mois de mandat (et par tranche de 60 lignes) : dompdf met en page beaucoup plus vite plusieurs petits tableaux qu un seul tres long.
        $moisFr = ['01' => 'Janvier', '02' => 'Février', '03' => 'Mars', '04' => 'Avril', '05' => 'Mai', '06' => 'Juin', '07' => 'Juillet', '08' => 'Août', '09' => 'Septembre', '10' => 'Octobre', '11' => 'Novembre', '12' => 'Décembre'];
        $parMois = collect($lignes)->map(fn ($ligne, $index) => [...$ligne, 'rang' => $index + 1])
            ->groupBy(fn ($ligne) => $ligne['date_mandat'] ? substr($ligne['date_mandat'], 6, 4).'-'.substr($ligne['date_mandat'], 3, 2) : 'sans-date');
    @endphp

    @forelse ($parMois as $cle => $groupe)
        <div class="group-heading">{{ $cle === 'sans-date' ? 'Sans date de mandat' : $moisFr[substr($cle, 5, 2)].' '.substr($cle, 0, 4) }} · {{ $groupe->count() }} mandat(s)</div>
        @foreach ($groupe->chunk(60) as $tranche)
            <table class="data">
                <thead>
                    <tr><th style="width: 5%">N°</th><th style="width: 10%">Mandat</th><th style="width: 8%">Date</th><th>Bénéficiaire</th><th style="width: 22%">Facture</th><th style="width: 8%">Imputation</th><th style="width: 13%">Montant TTC</th><th style="width: 9%">Payé le</th></tr>
                </thead>
                <tbody>
                    @foreach ($tranche as $ligne)
                        <tr>
                            <td class="center">{{ $ligne['rang'] }}</td>
                            <td class="nowrap">{{ $ligne['n_mandat'] }}</td>
                            <td class="center nowrap">{{ $ligne['date_mandat'] }}</td>
                            <td>{{ $ligne['fournisseur'] }} <span class="muted">({{ $ligne['fournisseur_code'] }})</span></td>
                            <td>{{ $ligne['facture'] }} <span class="muted">du {{ $ligne['date_facture'] }}</span></td>
                            <td class="center nowrap">{{ $ligne['imputation'] ?? '—' }}</td>
                            <td class="num">{{ $m($ligne['montant']) }}</td>
                            <td class="center nowrap">{{ $ligne['paye_le'] ?? '—' }}</td>
                        </tr>
                    @endforeach
                    @if ($loop->last)
                        <tr class="subtotal"><td colspan="6">Sous-total du mois</td><td class="num">{{ $m($groupe->sum('montant')) }}</td><td></td></tr>
                    @endif
                </tbody>
            </table>
        @endforeach
    @empty
        <table class="data"><tbody><tr><td class="center">Aucun mandat ne correspond aux critères.</td></tr></tbody></table>
    @endforelse

    @if (count($lignes) > 0)
        <table class="data">
            <tbody><tr class="total"><td>Total des factures mandatées · {{ count($lignes) }} mandat(s)</td><td class="num" style="width: 22%">{{ $m($total) }}</td></tr></tbody>
        </table>
    @endif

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
