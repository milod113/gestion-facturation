@extends('pdf.layout')
@php
    use App\Support\DocumentPdf;
    use App\Support\MontantEnLettres;
    // Sans attestation enregistree, le document sort avec des pointilles a remplir a la main par le service.
    $vide = '..............................................';
    $fait = $facture->service_fait_le !== null;
@endphp

@section('title', 'Attestation de service fait — facture '.$facture->numero_facture)

@section('content')
    <div class="doc-title">Attestation de service fait</div>
    <div class="doc-subtitle">Exercice {{ $facture->exercice?->annee }} · Facture n° {{ $facture->numero_facture }} · {{ $facture->fournisseur?->raison_sociale }}</div>

    <div class="box">
        <div class="box-title">Facture concernée</div>
        <table class="kv">
            <tr><td class="k">Fournisseur</td><td><strong>{{ $facture->fournisseur?->raison_sociale }}</strong> ({{ $facture->fournisseur?->code }})</td></tr>
            <tr><td class="k">Facture n° · date</td><td>{{ $facture->numero_facture }} du {{ $facture->date_facture?->format('d/m/Y') }}</td></tr>
            <tr><td class="k">Service destinataire</td><td>{{ $facture->service ? $facture->service->code.' — '.$facture->service->nom : $vide }}</td></tr>
            @if ($facture->marche)
                <tr><td class="k">Rattachée à</td><td>{{ $facture->marche->auditLabel() }} — {{ $facture->marche->objet }}</td></tr>
            @endif
            <tr><td class="k">N° de bon de commande</td><td>{{ $facture->n_bon ?: '—' }}</td></tr>
            <tr><td class="k">Montant TTC</td><td><strong>{{ DocumentPdf::montant($facture->montant_ttc) }} DA</strong></td></tr>
        </table>
    </div>

    @if ($settings['document']['montant_en_lettres'])
        <div class="lettres">Soit la somme de : {{ MontantEnLettres::dinars($facture->montant_ttc) }}.</div>
    @endif

    <p style="margin: 14px 0 8px; line-height: 1.9; text-align: justify">
        Je soussigné(e), <strong>{{ $fait ? $facture->service_fait_signataire : $vide }}</strong>,
        agissant pour le service <strong>{{ $facture->service?->nom ?? $vide }}</strong>,
        atteste que les fournitures, travaux ou prestations objet de la facture ci-dessus
        ont été livrés ou réalisés conformément à la commande, en quantité et en qualité,
        et constatés le <strong>{{ $fait ? $facture->service_fait_le->format('d/m/Y') : '....../....../..........' }}</strong>.
    </p>

    @if ($facture->lignes->isNotEmpty())
        <table class="data">
            <thead><tr><th style="width: 60%">Désignation</th><th>Qté facturée</th><th>Qté reçue</th></tr></thead>
            <tbody>
                @foreach ($facture->lignes as $ligne)
                    <tr>
                        <td>{{ $ligne->designation }}</td>
                        <td class="num">{{ rtrim(rtrim(number_format((float) $ligne->quantite, 3, ',', ' '), '0'), ',') }}</td>
                        <td class="num">{{ $fait ? rtrim(rtrim(number_format((float) $ligne->quantite, 3, ',', ' '), '0'), ',') : '' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="box">
        <div class="box-title">Réserves ou observations du service</div>
        @if ($fait && filled($facture->service_fait_observation))
            <div style="white-space: pre-line">{{ $facture->service_fait_observation }}</div>
        @elseif ($fait)
            <div>Néant.</div>
        @else
            <div style="height: 48px"></div>
        @endif
    </div>
@endsection
