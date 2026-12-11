@extends('pdf.layout')
@php
    use App\Enums\StatutFacture; use App\Support\DocumentPdf; use App\Support\MontantEnLettres;
    $total = $factures->sum(fn ($f) => (float) $f->montant_ttc);
    $parFournisseur = $factures->groupBy('fournisseur_id');
@endphp

@section('title', 'Relance n° '.$relance->numero)

@section('content')
    <table style="width: 100%; margin-bottom: 10px;">
        <tr>
            <td style="width: 55%; vertical-align: top;"><strong>N° {{ $relance->numero }}</strong> / Bureau de la facturation</td>
            <td style="vertical-align: top;">À l'attention de<br><strong>{{ $relance->destinataire }}</strong></td>
        </tr>
    </table>

    <p><strong>Objet :</strong> relance au sujet de {{ $factures->count() }} facture(s) transmise(s) restée(s) sans suite.</p>

    <p>Nous avons l'honneur de vous rappeler que les factures ci-après, transmises à vos services par les bordereaux d'envoi cités, n'ont pas encore fait l'objet d'un mandatement à la date du {{ $relance->date_relance->format('d/m/Y') }}.</p>
    <p>Nous vous saurions gré de bien vouloir nous faire connaître la suite réservée à ces dossiers, ou de nous retourner ceux qui seraient incomplets afin que nous puissions les régulariser.</p>

    <table class="data">
        <thead>
            <tr><th style="width: 4%">N°</th><th>Fournisseur</th><th style="width: 16%">Facture</th><th style="width: 17%">Bordereau d'envoi</th><th style="width: 13%">Étape connue</th><th style="width: 8%">Sans suite</th><th style="width: 14%">Montant TTC (DA)</th></tr>
        </thead>
        <tbody>
            @php $rang = 0; @endphp
            @foreach ($parFournisseur as $groupe)
                @foreach ($groupe as $facture)
                    @php $bordereau = $facture->bordereaux->sortByDesc('date_envoi')->first(); @endphp
                    <tr>
                        <td class="center">{{ ++$rang }}</td>
                        <td>{{ $facture->fournisseur?->raison_sociale }}</td>
                        <td>{{ $facture->numero_facture }} <span class="muted">du {{ $facture->date_facture?->format('d/m/Y') }}</span></td>
                        <td class="nowrap">{{ $bordereau ? 'n° '.$bordereau->numero.' du '.$bordereau->date_envoi?->format('d/m/Y') : '—' }}</td>
                        <td>{{ StatutFacture::tryFrom($facture->pivot->etape)?->label() }}</td>
                        <td class="center nowrap">{{ $facture->pivot->jours }} j</td>
                        <td class="num">{{ DocumentPdf::montant($facture->montant_ttc) }}</td>
                    </tr>
                @endforeach
            @endforeach
            <tr class="total"><td colspan="6">Total</td><td class="num">{{ DocumentPdf::montant($total) }}</td></tr>
        </tbody>
    </table>

    @if ($settings['document']['montant_en_lettres'])
        <div class="lettres">Soit un montant total de : {{ MontantEnLettres::dinars($total) }}.</div>
    @endif
    @if ($relance->observation)
        <p><strong>Observation :</strong> {{ $relance->observation }}</p>
    @endif
    <p>Veuillez agréer, Monsieur, l'expression de nos salutations distinguées.</p>
@endsection
