@extends('pdf.layout')
@php use App\Support\DocumentPdf; $m = fn ($v) => DocumentPdf::montant($v); @endphp

@section('title', $titre)

@section('content')
    <div class="doc-title">{{ $titre }}</div>
    <div class="doc-subtitle">{{ $sousTitre }} · {{ $nombre }} facture(s) · {{ count($fournisseurs) }} fournisseur(s)</div>

    <table class="data">
        <thead><tr><th>Ancienneté (depuis la réception)</th><th style="width: 14%">Factures</th><th style="width: 20%">Montant TTC</th><th style="width: 12%">Part</th></tr></thead>
        <tbody>
            @foreach ($anciennete as $tranche)
                <tr><td>{{ $tranche['libelle'] }}</td><td class="center">{{ $tranche['nombre'] }}</td><td class="num">{{ $m($tranche['montant']) }}</td>
                    <td class="center">{{ $total > 0 ? number_format($tranche['montant'] / $total * 100, 1, ',', ' ') : '0,0' }} %</td></tr>
            @endforeach
            <tr><td>Dont mandaté, en attente de paiement</td><td></td><td class="num">{{ $m($mandate) }}</td><td></td></tr>
            <tr class="total"><td>Total des dettes</td><td class="center">{{ $nombre }}</td><td class="num">{{ $m($total) }}</td><td class="center">100 %</td></tr>
        </tbody>
    </table>

    @foreach ($fournisseurs as $fournisseur)
        <div class="group-heading">{{ $fournisseur['libelle'] }} ({{ $fournisseur['code'] }}) — {{ count($fournisseur['lignes']) }} facture(s)</div>
        <table class="data">
            <thead><tr><th>Facture</th><th style="width: 9%">Date</th><th style="width: 9%">Reçue le</th><th style="width: 7%">Exercice</th><th style="width: 9%">Ancienneté</th><th style="width: 15%">Étape</th><th style="width: 11%">Mandat</th><th style="width: 14%">Montant TTC</th></tr></thead>
            <tbody>
                @foreach ($fournisseur['lignes'] as $ligne)
                    <tr>
                        <td class="nowrap">{{ $ligne['facture'] }}</td>
                        <td class="center nowrap">{{ $ligne['date_facture'] }}</td>
                        <td class="center nowrap">{{ $ligne['recue_le'] }}</td>
                        <td class="center">{{ $ligne['exercice'] }}</td>
                        <td class="center nowrap" @if ($ligne['jours'] > 90) style="color: #b42318; font-weight: bold" @endif>{{ $ligne['jours'] }} j</td>
                        <td>{{ $ligne['etape'] }}</td>
                        <td class="nowrap">{{ $ligne['mandat'] ?? '—' }}</td>
                        <td class="num">{{ $m($ligne['montant']) }}</td>
                    </tr>
                @endforeach
                <tr class="subtotal"><td colspan="7">Total dû à {{ $fournisseur['libelle'] }}</td><td class="num">{{ $m($fournisseur['total']) }}</td></tr>
            </tbody>
        </table>
    @endforeach

    @if (count($fournisseurs) === 0)
        <p style="text-align: center">Aucune dette fournisseur à cette date.</p>
    @endif
    <p class="note">Étape : situation de la facture à la date d'arrêté, d'après l'historique du circuit. Montants TTC en dinars algériens.</p>

    @if ($settings['document']['montant_en_lettres'] && $nombre > 0)
        <div class="lettres">Arrêté le présent état à la somme de : {{ App\Support\MontantEnLettres::dinars($total) }}.</div>
    @endif
@endsection
