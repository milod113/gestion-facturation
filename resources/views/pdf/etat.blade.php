@extends('pdf.layout')
@php use App\Support\DocumentPdf; use App\Support\MontantEnLettres; $total = $groupes->sum('total'); @endphp

@section('title', $titre)

@section('content')
    <div class="doc-title">{{ $titre }}</div>
    <div class="doc-subtitle">{{ $sousTitre }} · {{ $nombre }} facture(s)</div>

    @forelse ($groupes as $groupe)
        <div class="group-heading">{{ $groupe['libelle'] }} — {{ $groupe['factures']->count() }} facture(s)</div>
        <table class="data">
            <thead><tr><th>Facture</th><th>Date</th><th>Service</th><th>Imputation</th><th>Étape</th><th>Mandat</th><th>HT</th><th>TVA</th><th>TTC</th></tr></thead>
            <tbody>
                @foreach ($groupe['factures'] as $facture)
                    <tr>
                        <td class="nowrap">{{ $facture->numero_facture }}</td>
                        <td class="center nowrap">{{ $facture->date_facture?->format('d/m/Y') }}</td>
                        <td class="center">{{ $facture->service?->code ?? '—' }}</td>
                        <td class="center nowrap">{{ $facture->imputation?->code ?? '—' }}</td>
                        <td>{{ $facture->statut->label() }}</td>
                        <td class="nowrap">{{ $facture->n_mandat ? $facture->n_mandat.' du '.$facture->date_mandat?->format('d/m/Y') : '—' }}</td>
                        <td class="num">{{ DocumentPdf::montant($facture->montant_ht) }}</td>
                        <td class="num">{{ DocumentPdf::montant($facture->montant_tva) }}</td>
                        <td class="num">{{ DocumentPdf::montant($facture->montant_ttc) }}</td>
                    </tr>
                @endforeach
                <tr class="total"><td colspan="8">Sous-total</td><td class="num">{{ DocumentPdf::montant($groupe['total']) }}</td></tr>
            </tbody>
        </table>
    @empty
        <p style="text-align: center">Aucune facture ne correspond aux critères.</p>
    @endforelse

    @if ($groupes->count() > 1)
        <table class="data"><tr class="total"><td>Total général</td><td class="num" style="width: 22%">{{ DocumentPdf::montant($total) }} DA</td></tr></table>
    @endif
    @if ($settings['document']['montant_en_lettres'] && $nombre > 0)
        <div class="lettres">Arrêté le présent état à la somme de : {{ MontantEnLettres::dinars($total) }}.</div>
    @endif
@endsection
