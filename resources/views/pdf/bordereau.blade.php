@extends('pdf.layout')
@php use App\Support\DocumentPdf; use App\Support\MontantEnLettres; $total = $factures->sum(fn ($f) => (float) $f->montant_ttc); @endphp

@section('title', "Bordereau d'envoi n° ".$bordereau->numero)

@section('content')
    <div class="doc-title">Bordereau d'envoi n° {{ $bordereau->numero }}</div>
    <div class="doc-subtitle">du {{ $bordereau->date_envoi?->format('d/m/Y') }} · à l'attention de {{ $bordereau->destinataire }}</div>

    <p>Nous avons l'honneur de vous transmettre, pour engagement et mandatement, les {{ $factures->count() }} facture(s) suivante(s), vérifiées par le bureau de la facturation et accompagnées de leur attestation de service fait :</p>

    <table class="data">
        <thead><tr><th style="width: 5%">N°</th><th>Fournisseur</th><th>Facture</th><th>Date</th><th>Service fait le</th><th>Imputation</th><th>Montant TTC (DA)</th></tr></thead>
        <tbody>
            @foreach ($factures as $index => $facture)
                <tr>
                    <td class="center">{{ $index + 1 }}</td>
                    <td>{{ $facture->fournisseur?->raison_sociale }}</td>
                    <td class="nowrap">{{ $facture->numero_facture }}</td>
                    <td class="center nowrap">{{ $facture->date_facture?->format('d/m/Y') }}</td>
                    <td class="center nowrap">{{ $facture->service_fait_le?->format('d/m/Y') ?? '—' }}</td>
                    <td class="center nowrap">{{ $facture->imputation?->code ?? '—' }}</td>
                    <td class="num">{{ DocumentPdf::montant($facture->montant_ttc) }}</td>
                </tr>
            @endforeach
            <tr class="total"><td colspan="6">Total</td><td class="num">{{ DocumentPdf::montant($total) }}</td></tr>
        </tbody>
    </table>

    @if ($settings['document']['montant_en_lettres'])
        <div class="lettres">Arrêté le présent bordereau à la somme de : {{ MontantEnLettres::dinars($total) }}.</div>
    @endif
    @if ($bordereau->observation)
        <p><strong>Observation :</strong> {{ $bordereau->observation }}</p>
    @endif
@endsection
