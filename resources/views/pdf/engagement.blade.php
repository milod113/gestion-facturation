@extends('pdf.layout')
@php use App\Support\DocumentPdf; use App\Support\MontantEnLettres; @endphp

@section('title', "Fiche d'engagement — facture ".$facture->numero_facture)

@section('content')
    <div class="doc-title">Fiche d'engagement de dépense</div>
    <div class="doc-subtitle">Exercice {{ $facture->exercice?->annee }} · Facture n° {{ $facture->numero_facture }}</div>

    <div class="box">
        <div class="box-title">Fournisseur</div>
        <table class="kv">
            <tr><td class="k">Raison sociale</td><td><strong>{{ $facture->fournisseur?->raison_sociale }}</strong> ({{ $facture->fournisseur?->code }})</td></tr>
            <tr><td class="k">Adresse</td><td>{{ $facture->fournisseur?->adresse ?: '—' }}</td></tr>
            <tr><td class="k">NIF · RC</td><td>{{ $facture->fournisseur?->nif ?: '—' }} · {{ $facture->fournisseur?->rc ?: '—' }}</td></tr>
            <tr><td class="k">RIB</td><td>{{ $facture->fournisseur?->rib ?: '—' }} {{ $facture->fournisseur?->banque ? '('.$facture->fournisseur->banque.')' : '' }}</td></tr>
        </table>
    </div>

    <div class="box">
        <div class="box-title">Facture</div>
        <table class="kv">
            <tr><td class="k">Numéro et date</td><td>{{ $facture->numero_facture }} du {{ $facture->date_facture?->format('d/m/Y') }}</td></tr>
            <tr><td class="k">Reçue le</td><td>{{ $facture->date_reception?->format('d/m/Y') }}</td></tr>
            <tr><td class="k">Service destinataire</td><td>{{ $facture->service?->nom ?: '—' }}</td></tr>
            @if ($facture->marche)
                <tr><td class="k">Rattachée à</td><td>{{ $facture->marche->auditLabel() }} — {{ $facture->marche->objet }}</td></tr>
            @endif
            <tr><td class="k">N° de bon · N° de journal</td><td>{{ $facture->n_bon ?: '—' }} · {{ $facture->n_journal ?: '—' }}</td></tr>
            <tr><td class="k">Montant HT · TVA</td><td>{{ DocumentPdf::montant($facture->montant_ht) }} DA · {{ DocumentPdf::montant($facture->montant_tva) }} DA</td></tr>
            <tr><td class="k">Montant TTC</td><td><strong>{{ DocumentPdf::montant($facture->montant_ttc) }} DA</strong></td></tr>
        </table>
    </div>

    @if ($settings['document']['montant_en_lettres'])
        <div class="lettres">Arrêtée la présente fiche à la somme de : {{ MontantEnLettres::dinars($facture->montant_ttc) }}.</div>
    @endif

    <div class="box">
        <div class="box-title">Situation du crédit — imputation {{ $facture->imputation?->code ?? 'non renseignée' }}</div>
        @if ($facture->imputation)
            <div style="margin-bottom: 4px">{{ $facture->imputation->libelle }}</div>
        @endif
        <table class="data">
            <thead><tr><th>Crédit ouvert</th><th>Engagements antérieurs</th><th>Présent engagement</th><th>Disponible après engagement</th></tr></thead>
            <tbody><tr>
                <td class="num">{{ $budget ? DocumentPdf::montant($budget['ouvert']) : '—' }}</td>
                <td class="num">{{ $budget ? DocumentPdf::montant($budget['anterieur']) : '—' }}</td>
                <td class="num"><strong>{{ DocumentPdf::montant($facture->montant_ttc) }}</strong></td>
                <td class="num">{{ $budget ? DocumentPdf::montant($budget['disponible']) : '—' }}</td>
            </tr></tbody>
        </table>
        @unless ($budget)
            <div>Aucun crédit n'est ouvert sur cette imputation pour l'exercice.</div>
        @endunless
    </div>

    @if ($facture->lignes->isNotEmpty())
        <table class="data">
            <thead><tr><th style="width: 46%">Désignation</th><th>Qté</th><th>Prix unitaire</th><th>TVA</th><th>Montant HT</th></tr></thead>
            <tbody>
                @foreach ($facture->lignes as $ligne)
                    <tr>
                        <td>{{ $ligne->designation }}</td>
                        <td class="num">{{ rtrim(rtrim(number_format((float) $ligne->quantite, 3, ',', ' '), '0'), ',') }}</td>
                        <td class="num">{{ DocumentPdf::montant($ligne->prix_unitaire) }}</td>
                        <td class="center">{{ rtrim(rtrim(number_format((float) $ligne->taux_tva, 2, ',', ''), '0'), ',') }} %</td>
                        <td class="num">{{ DocumentPdf::montant($ligne->montantHt()) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
@endsection
