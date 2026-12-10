{{-- Espaces insecables : un montant ne doit pas etre coupe en fin de ligne. --}}
@php($dzd = fn ($valeur) => number_format((float) $valeur, 2, ',', "\u{00A0}")."\u{00A0}DA")
<x-mail::message>
# Bonjour {{ $nom }},

**{{ $total }} facture{{ $total > 1 ? 's sont' : ' est' }} en retard** dans le circuit, pour un montant total de **{{ $dzd($montant) }}**.

<x-mail::table>
| Étape | Seuil | Factures | Montant TTC |
|:------|:-----:|:--------:|------------:|
@foreach ($etapes as $etape)
| {{ $etape['label'] }} | {{ $etape['seuil'] }} j | {{ $etape['nombre'] }} | {{ $dzd($etape['montant']) }} |
@endforeach
</x-mail::table>

@if ($factures->isNotEmpty())
## Les plus anciennes

<x-mail::table>
| Facture | Fournisseur | Étape | Depuis |
|:--------|:------------|:------|-------:|
@foreach ($factures as $facture)
| {{ $facture['numero'] }} | {{ $facture['fournisseur'] }} | {{ $facture['label'] }} | {{ $facture['jours'] }} j |
@endforeach
</x-mail::table>
@endif

<x-mail::button :url="$url">
Voir toutes les factures en retard
</x-mail::button>

Cordialement,<br>
Le Bureau de la facturation — CHU Tlemcen

<x-slot:subcopy>
Vous recevez cet e-mail car vous êtes inscrit aux alertes de retard de G-Facturation (Administration › Paramètres › Alertes).
</x-slot:subcopy>
</x-mail::message>
