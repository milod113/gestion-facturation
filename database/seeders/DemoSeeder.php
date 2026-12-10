<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Jeu de donnees de demonstration realiste : 3 exercices (2 clos), ~150 fournisseurs, ~2 600 factures
 * a toutes les etapes du circuit, marches, bordereaux, credits, rejets, retards et quelques doublons.
 *
 * Les identifiants crees sont notes dans le parametre « demo » : « php artisan demo:supprimer »
 * enleve exactement ces donnees (a faire avant l import des vraies factures).
 *
 *   php artisan db:seed --class=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    public const SETTING = 'demo';

    /**
     * Volumes selon la taille demandee (« php artisan demo:remplir --grand »).
     * factures : nombre par exercice, du plus ancien a l exercice en cours.
     */
    public const TAILLES = [
        'normal' => ['factures' => [850, 950, 800], 'fournisseurs' => 150, 'marches' => ['marche' => 4, 'convention' => 6, 'bon_commande' => 6], 'lignes' => 35, 'doublons' => 8],
        'grand' => ['factures' => [1800, 2000, 2150, 2250, 2000], 'fournisseurs' => 400, 'marches' => ['marche' => 8, 'convention' => 12, 'bon_commande' => 18], 'lignes' => 50, 'doublons' => 20],
    ];

    /** Taille utilisee par le prochain run(), fixee par la commande demo:remplir. */
    public static string $taille = 'normal';

    private array $volumes;

    private const AGENTS = ['Amina Benali', 'Karim Mesli', 'Nadia Hadjadj', 'Yacine Bouziane', 'Samira Kherbouche', 'Mourad Belkacem'];

    private const SERVICES = [
        'BLOC' => 'Bloc opératoire central', 'LABO' => 'Laboratoire central', 'RADIO' => 'Radiologie et imagerie médicale',
        'URG' => 'Urgences médico-chirurgicales', 'BIOMED' => 'Maintenance biomédicale', 'INFO' => 'Service informatique',
        'CUISINE' => 'Cuisine centrale', 'BUANDERIE' => 'Buanderie',
    ];

    /** code => [libelle, chapitre, services, montant min, montant max (HT), TVA possibles, designations] */
    private const IMPUTATIONS = [
        '22-01' => ['Produits pharmaceutiques', 'Chapitre 22 — Médicaments', ['PHARMACIE'], 40000, 2500000, [0, 9], ['Paracétamol 500 mg (boîte de 100)', 'Amoxicilline 1 g injectable', 'Sérum physiologique 500 ml', 'Héparine 5000 UI', 'Insuline rapide (flacon)', 'Ceftriaxone 1 g']],
        '22-02' => ['Consommables médicaux', 'Chapitre 22 — Médicaments', ['PHARMACIE', 'BLOC', 'URG'], 20000, 1200000, [19], ['Gants d\'examen nitrile (boîte de 100)', 'Seringues 5 ml', 'Compresses stériles 10x10', 'Cathéters IV 20G', 'Sondes urinaires', 'Masques chirurgicaux']],
        '22-03' => ['Réactifs de laboratoire', 'Chapitre 22 — Médicaments', ['LABO'], 50000, 1800000, [19], ['Réactif glycémie (coffret)', 'Kit NFS automate', 'Tubes EDTA (x100)', 'Réactif CRP', 'Contrôles qualité biochimie']],
        '22-04' => ['Films et produits de radiologie', 'Chapitre 22 — Médicaments', ['RADIO'], 30000, 900000, [19], ['Films radiographiques 35x43', 'Produit de contraste iodé', 'Gel échographique 5 l', 'Cassettes numériques']],
        '22-05' => ['Gaz médicaux', 'Chapitre 22 — Médicaments', ['BLOC', 'URG'], 60000, 800000, [19], ['Oxygène médical (bouteille B50)', 'Protoxyde d\'azote', 'Location de bouteilles']],
        '23-01' => ['Alimentation', 'Chapitre 23 — Fonctionnement', ['CUISINE', 'ECONOMAT'], 30000, 1500000, [0, 9, 19], ['Viande bovine (kg)', 'Lait pasteurisé (l)', 'Pain (unité)', 'Légumes frais (kg)', 'Huile de table (bidon 5 l)', 'Semoule (sac 25 kg)']],
        '23-02' => ['Produits d\'entretien et d\'hygiène', 'Chapitre 23 — Fonctionnement', ['ECONOMAT', 'BUANDERIE'], 15000, 600000, [19], ['Eau de javel (bidon 20 l)', 'Détergent désinfectant', 'Sacs poubelle DASRI', 'Savon liquide (5 l)', 'Papier essuie-mains']],
        '23-03' => ['Linge et habillement', 'Chapitre 23 — Fonctionnement', ['BUANDERIE', 'ECONOMAT'], 20000, 700000, [19], ['Draps de lit', 'Blouses médicales', 'Tenues de bloc', 'Couvertures']],
        '24-01' => ['Fournitures de bureau', 'Chapitre 24 — Moyens généraux', ['ECONOMAT', 'DMM'], 5000, 250000, [19], ['Ramettes papier A4', 'Classeurs', 'Stylos (boîte)', 'Registres', 'Enveloppes kraft']],
        '24-02' => ['Consommables informatiques', 'Chapitre 24 — Moyens généraux', ['INFO'], 10000, 450000, [19], ['Cartouches d\'encre', 'Toner laser', 'Câbles réseau', 'Claviers et souris', 'Disques durs externes']],
        '25-01' => ['Entretien des équipements médicaux', 'Chapitre 25 — Entretien', ['BIOMED', 'RADIO', 'LABO'], 40000, 1600000, [19], ['Maintenance préventive scanner', 'Réparation échographe', 'Contrat d\'entretien automate', 'Pièces de rechange moniteur']],
        '25-02' => ['Entretien des bâtiments', 'Chapitre 25 — Entretien', ['DIE'], 30000, 2000000, [19], ['Travaux de peinture', 'Réparation de plomberie', 'Étanchéité des terrasses', 'Remplacement de vitrage']],
        '25-03' => ['Entretien des véhicules', 'Chapitre 25 — Entretien', ['DMM'], 10000, 350000, [19], ['Vidange et filtres', 'Pneumatiques', 'Réparation ambulance', 'Plaquettes de frein']],
        '26-01' => ['Équipements médicaux', 'Chapitre 26 — Équipement', ['BIOMED', 'BLOC', 'DIE'], 200000, 6000000, [19], ['Moniteur multiparamétrique', 'Pousse-seringue électrique', 'Table d\'opération', 'Défibrillateur', 'Lit de réanimation']],
    ];

    private const FORMES = ['SARL', 'EURL', 'SPA', 'ETS', 'SNC'];

    private const RACINES = ['Médi', 'Pharma', 'Bio', 'Labo', 'Hygiène', 'Tech', 'Clinic', 'Santé', 'Chifa', 'Nour', 'El Amel', 'Atlas', 'Sahara', 'Tafna', 'Zianide', 'Mansourah', 'El Feth', 'Numidia', 'Cirta', 'Hodna'];

    private const SUFFIXES = ['Distribution', 'Équipement', 'Services', 'Import', 'Plus', 'Maghreb', 'Ouest', 'Algérie', 'Fournitures', 'Négoce', 'Médical', 'Industrie'];

    private const VILLES = ['Tlemcen', 'Oran', 'Sidi Bel Abbès', 'Alger', 'Maghnia', 'Remchi', 'Aïn Témouchent', 'Mascara', 'Blida', 'Sétif'];

    private const BANQUES = ['BNA', 'BEA', 'CPA', 'BADR', 'BDL', 'CNEP-Banque', 'AGB'];

    private const MOTIFS_REJET = [
        'Attestation de service fait non signée par le chef de service.',
        'Discordance entre le montant de la facture et le bon de commande.',
        'RIB du fournisseur absent du dossier.',
        'Imputation budgétaire erronée.',
        'Facture non visée par la DMM : pièces justificatives manquantes.',
    ];

    private CarbonImmutable $aujourdhui;

    private int $adminId;

    /** @var array<string, list<int>> identifiants crees, par table */
    private array $crees = [];

    public function run(): void
    {
        if (Setting::query()->find(self::SETTING)) {
            throw new RuntimeException('Les données de démonstration sont déjà présentes. Lancez « php artisan demo:supprimer » avant de recommencer.');
        }
        mt_srand(20261210);
        $this->volumes = self::TAILLES[self::$taille] ?? throw new RuntimeException('Taille inconnue : '.self::$taille);
        $this->aujourdhui = CarbonImmutable::today();
        $this->adminId = (int) (User::query()->role('Administrateur')->value('id') ?? User::query()->value('id'));

        DB::transaction(function () {
            $exercices = $this->exercices();
            $services = $this->services();
            $imputations = $this->imputations();
            $fournisseurs = $this->fournisseurs(array_keys(self::IMPUTATIONS));
            $marches = $this->marches($exercices, $fournisseurs, $imputations, $services);
            $this->factures($exercices, $fournisseurs, $imputations, $services, $marches);
            $this->rappels();
            Setting::write(self::SETTING, $this->crees, $this->adminId);
        });
    }

    /** @return array<int, array{id: int, clos: bool}> annee => exercice */
    private function exercices(): array
    {
        $exercices = [];
        $nombre = count($this->volumes['factures']);
        foreach (range($this->aujourdhui->year - $nombre + 1, $this->aujourdhui->year) as $annee) {
            $existant = DB::table('exercices')->where('annee', $annee)->first();
            $clos = $annee < $this->aujourdhui->year;
            if ($existant) {
                $exercices[$annee] = ['id' => $existant->id, 'clos' => $existant->statut === 'clos'];

                continue;
            }
            $id = DB::table('exercices')->insertGetId([
                'annee' => $annee, 'statut' => $clos ? 'clos' : 'ouvert',
                'cloture_at' => $clos ? CarbonImmutable::create($annee + 1, 1, 20, 10) : null, 'cloture_par' => $clos ? $this->adminId : null,
                'created_at' => CarbonImmutable::create($annee, 1, 2, 9), 'updated_at' => now(),
            ]);
            $this->crees['exercices'][] = $id;
            $exercices[$annee] = ['id' => $id, 'clos' => $clos];
        }

        return $exercices;
    }

    /** @return array<string, int> code => id */
    private function services(): array
    {
        foreach (self::SERVICES as $code => $nom) {
            if (! DB::table('services')->where('code', $code)->exists()) {
                $this->crees['services'][] = DB::table('services')->insertGetId(['code' => $code, 'nom' => $nom, 'actif' => true, 'created_by' => $this->adminId, 'created_at' => now(), 'updated_at' => now()]);
            }
        }

        return DB::table('services')->pluck('id', 'code')->all();
    }

    /** @return array<string, int> code => id */
    private function imputations(): array
    {
        foreach (self::IMPUTATIONS as $code => [$libelle, $chapitre]) {
            if (! DB::table('imputations')->where('code', $code)->exists()) {
                $this->crees['imputations'][] = DB::table('imputations')->insertGetId(['code' => $code, 'libelle' => $libelle, 'chapitre' => $chapitre, 'actif' => true, 'created_by' => $this->adminId, 'created_at' => now(), 'updated_at' => now()]);
            }
        }

        return DB::table('imputations')->whereIn('code', array_keys(self::IMPUTATIONS))->pluck('id', 'code')->all();
    }

    /** @return list<array{id: int, imputations: list<string>, format: int}> */
    private function fournisseurs(array $codesImputation): array
    {
        $fournisseurs = [];
        $noms = [];
        for ($i = 1; count($fournisseurs) < $this->volumes['fournisseurs']; $i++) {
            $nom = $this->choisir(self::FORMES).' '.$this->choisir(self::RACINES).' '.$this->choisir(self::SUFFIXES);
            if (isset($noms[$nom])) {
                continue;
            }
            $noms[$nom] = true;
            $code = sprintf('F%04d', 800 + $i);
            if (DB::table('fournisseurs')->where('code', $code)->exists()) {
                continue;
            }
            $incomplet = mt_rand(1, 100) <= 12;
            $ville = $this->choisir(self::VILLES);
            $id = DB::table('fournisseurs')->insertGetId([
                'code' => $code, 'raison_sociale' => $nom,
                'adresse' => mt_rand(1, 60).', '.$this->choisir(['rue', 'boulevard', 'cité', 'zone d\'activité']).' '.$this->choisir(['de l\'ALN', 'Larbi Ben M\'hidi', 'des Martyrs', 'Emir Abdelkader', 'Kiffane', 'Imama']).', '.$ville,
                'telephone' => '0'.$this->choisir(['43', '41', '48', '5', '6', '7']).mt_rand(1000000, 9999999),
                'email' => mt_rand(1, 3) === 1 ? null : str($nom)->ascii()->lower()->replaceMatches('/[^a-z]+/', '.')->trim('.').'@gmail.com',
                'nif' => $incomplet && mt_rand(0, 1) ? null : '0002'.mt_rand(10000000000, 99999999999),
                'nis' => '0'.mt_rand(10000000000000, 99999999999999),
                'rc' => $incomplet && mt_rand(0, 1) ? null : sprintf('%02d/00-%07d B %02d', mt_rand(1, 48), mt_rand(1000000, 9999999), mt_rand(5, 24)),
                'article_imposition' => (string) mt_rand(13000000000, 13999999999),
                'rib' => $incomplet ? null : '00'.mt_rand(100, 999).mt_rand(10000, 99999).mt_rand(1000000000, 9999999999),
                'banque' => $incomplet ? null : $this->choisir(self::BANQUES).' — agence '.$ville,
                'actif' => mt_rand(1, 100) > 4,
                'created_by' => $this->adminId, 'created_at' => CarbonImmutable::create($this->aujourdhui->year - count($this->volumes['factures']) + 1, 1, mt_rand(2, 28)), 'updated_at' => now(),
            ]);
            $this->crees['fournisseurs'][] = $id;
            // Chaque fournisseur a une ou deux specialites ; quelques gros fournisseurs reviennent souvent.
            $fournisseurs[] = ['id' => $id, 'imputations' => array_values(array_unique([$this->choisir($codesImputation), $this->choisir($codesImputation)])), 'format' => mt_rand(0, 3), 'poids' => mt_rand(1, 100) <= 15 ? 6 : 1];
        }

        return $fournisseurs;
    }

    /** @return array<int, list<array>> annee => marches */
    private function marches(array $exercices, array $fournisseurs, array $imputations, array $services): array
    {
        $marches = [];
        foreach ($exercices as $annee => $exercice) {
            foreach ($this->volumes['marches'] as $type => $nombre) {
                for ($n = 1; $n <= $nombre; $n++) {
                    $fournisseur = $this->choisir($fournisseurs);
                    $code = $fournisseur['imputations'][0];
                    $prefixe = ['marche' => 'M', 'convention' => 'C', 'bon_commande' => 'BC'][$type];
                    $numero = sprintf('%s-%02d/%d', $prefixe, $n, $annee);
                    if (DB::table('marches')->where('type', $type)->where('numero', $numero)->exists()) {
                        continue;
                    }
                    $signature = CarbonImmutable::create($annee, mt_rand(1, 4), mt_rand(1, 28));
                    $id = DB::table('marches')->insertGetId([
                        'type' => $type, 'numero' => $numero,
                        'objet' => ['marche' => 'Fourniture de ', 'convention' => 'Convention annuelle — ', 'bon_commande' => 'Commande de '][$type].mb_strtolower(self::IMPUTATIONS[$code][0]),
                        'fournisseur_id' => $fournisseur['id'], 'exercice_id' => $exercice['id'], 'imputation_id' => $imputations[$code],
                        'service_id' => $services[$this->choisir(self::IMPUTATIONS[$code][2])] ?? null,
                        'date_signature' => $signature, 'date_fin' => CarbonImmutable::create($annee, 12, 31), 'montant' => 0,
                        'statut' => $exercice['clos'] ? 'solde' : 'en_cours',
                        'created_by' => $this->adminId, 'created_at' => $signature, 'updated_at' => now(),
                    ]);
                    $this->crees['marches'][] = $id;
                    $marches[$annee][] = ['id' => $id, 'fournisseur_id' => $fournisseur['id'], 'code' => $code, 'debut' => $signature];
                }
            }
        }

        return $marches;
    }

    private function factures(array $exercices, array $fournisseurs, array $imputations, array $services, array $marches): void
    {
        $tirage = [];
        foreach ($fournisseurs as $index => $fournisseur) {
            array_push($tirage, ...array_fill(0, $fournisseur['poids'], $index));
        }
        $id = (int) DB::table('factures')->max('id');
        $factures = $lignes = $etapes = $transmissions = [];
        $sequences = [];
        $volumes = array_combine(array_keys($exercices), $this->volumes['factures']);

        foreach ($exercices as $annee => $exercice) {
            $finSaisie = $exercice['clos'] ? CarbonImmutable::create($annee, 12, 20) : $this->aujourdhui->subDays(1);
            $debut = CarbonImmutable::create($annee, 1, 3);
            $plage = max(1, $debut->diffInDays($finSaisie));

            for ($i = 0; $i < $volumes[$annee]; $i++) {
                $fournisseur = $fournisseurs[$this->choisir($tirage)];
                $code = $this->choisir($fournisseur['imputations']);
                [$libelle, , $servicesImputation, $min, $max, $taux, $designations] = self::IMPUTATIONS[$code];
                $dateFacture = $debut->addDays(mt_rand(0, $plage));
                $reception = $dateFacture->addDays(mt_rand(1, 12));
                if ($reception->gt($exercice['clos'] ? CarbonImmutable::create($annee, 12, 31) : $this->aujourdhui)) {
                    $reception = $exercice['clos'] ? CarbonImmutable::create($annee, 12, 31) : $this->aujourdhui;
                }
                $sequences[$fournisseur['id']][$annee] = ($sequences[$fournisseur['id']][$annee] ?? mt_rand(10, 300)) + mt_rand(1, 9);

                $id++;
                $avecLignes = mt_rand(1, 100) <= $this->volumes['lignes'];
                $tva = $this->choisir($taux);
                if ($avecLignes) {
                    $ht = 0;
                    $totalTva = 0;
                    foreach (array_slice($this->melanger($designations), 0, mt_rand(1, min(5, count($designations)))) as $position => $designation) {
                        $quantite = mt_rand(1, 200);
                        $prix = round(mt_rand((int) ($min / 20), (int) ($max / 40)) / max(1, $quantite / 10), 2);
                        $montantLigne = round($quantite * $prix, 2);
                        $ht += $montantLigne;
                        $totalTva += round($montantLigne * $tva / 100, 2);
                        $lignes[] = ['facture_id' => $id, 'position' => $position, 'designation' => $designation, 'quantite' => $quantite, 'prix_unitaire' => $prix, 'taux_tva' => $tva, 'created_at' => $reception, 'updated_at' => $reception];
                    }
                } else {
                    $ht = round(exp(log($min) + (log($max) - log($min)) * (mt_rand() / mt_getrandmax()) ** 1.6), -2) + mt_rand(0, 99) * 10;
                    $totalTva = round($ht * $tva / 100, 2);
                }
                $ht = round($ht, 2);

                $marche = null;
                if (mt_rand(1, 100) <= 22) {
                    $candidats = array_values(array_filter($marches[$annee] ?? [], fn ($m) => $m['fournisseur_id'] === $fournisseur['id'] && $m['debut']->lte($dateFacture)));
                    $marche = $candidats ? $this->choisir($candidats) : null;
                    if ($marche) {
                        $code = $marche['code'];
                    }
                }

                $facture = [
                    'id' => $id,
                    'numero_facture' => $this->numero($fournisseur['format'], $sequences[$fournisseur['id']][$annee], $annee),
                    'fournisseur_id' => $fournisseur['id'], 'exercice_id' => $exercice['id'],
                    'service_id' => mt_rand(1, 100) <= 3 ? null : ($services[$this->choisir($servicesImputation)] ?? null),
                    'imputation_id' => $imputations[$code], 'marche_id' => $marche['id'] ?? null,
                    'date_facture' => $dateFacture->toDateString(), 'date_reception' => $reception->toDateString(),
                    'n_bon' => mt_rand(1, 100) <= 70 ? 'BC-'.mt_rand(100, 999).'/'.$annee : null,
                    'n_journal' => mt_rand(1, 100) <= 40 ? (string) mt_rand(1000, 9999) : null,
                    'n_inventaire' => $code === '26-01' ? (string) mt_rand(170000, 179999) : null,
                    'cfac' => null, 'n_mandat' => null, 'date_mandat' => null, 'date_paiement' => null,
                    'montant_ht' => $ht, 'montant_tva' => round($totalTva, 2), 'montant_ttc' => round($ht + $totalTva, 2),
                    'motif_rejet' => null, 'observation' => mt_rand(1, 100) <= 6 ? $this->choisir(['Livraison partielle.', 'Facture rectificative.', 'Urgence — commande hors marché.', 'Relance du fournisseur reçue.']) : null,
                    'service_fait_le' => null, 'service_fait_signataire' => null, 'service_fait_observation' => null, 'service_fait_par' => null, 'service_fait_at' => null,
                    'created_by' => $this->adminId, 'updated_by' => $this->adminId,
                    'created_at' => $reception->setTime(mt_rand(8, 15), mt_rand(0, 59)), 'updated_at' => now(),
                ];

                // Exercice clos : les dossiers de fin d annee sont mandates et payes jusqu a mi-janvier, avant la cloture du 20.
                $this->circuit($facture, $etapes, $transmissions, $exercice['clos'] ? CarbonImmutable::create($annee + 1, 1, 15) : $this->aujourdhui, $exercice['clos']);
                // Une facture sans imputation ne peut pas etre engagee : seulement a l etape « reçue ».
                if ($facture['statut'] === 'recue' && mt_rand(1, 100) <= 15) {
                    $facture['imputation_id'] = null;
                }
                $factures[] = $facture;
            }
        }

        $this->doublons($factures, $etapes, $id);
        $this->mandats($factures);

        foreach (array_chunk($factures, 400) as $lot) {
            DB::table('factures')->insert($lot);
        }
        foreach (array_chunk($lignes, 800) as $lot) {
            DB::table('facture_lignes')->insert($lot);
        }
        foreach (array_chunk($etapes, 1000) as $lot) {
            DB::table('facture_etapes')->insert($lot);
        }
        $this->crees['factures'] = array_column($factures, 'id');

        $this->bordereaux($transmissions, $exercices);
        $this->credits($factures, $exercices, $imputations);
        $this->montantsMarches();
    }

    /** Fait avancer la facture d etape en etape, avec des delais realistes, sans depasser la date limite. */
    private function circuit(array &$facture, array &$etapes, array &$transmissions, CarbonImmutable $limite, bool $clos = false): void
    {
        // Quelques dossiers qui trainent : ils apparaitront en retard. Sur un exercice clos, presque tous ont abouti.
        $lente = mt_rand(1, 100) <= ($clos ? 2 : 9) ? 4 : 1;
        $agent = fn () => $this->choisir(self::AGENTS);
        $date = CarbonImmutable::parse($facture['date_reception'])->setTime(9, mt_rand(0, 59));
        $ajouter = function (?string $de, string $vers, CarbonImmutable $quand, ?string $commentaire = null) use (&$etapes, &$facture, $agent) {
            $etapes[] = ['facture_id' => $facture['id'], 'de' => $de, 'vers' => $vers, 'commentaire' => $commentaire, 'user_id' => null, 'user_name' => $agent(), 'created_at' => $quand];
            $facture['statut'] = $vers;
            $facture['statut_at'] = $quand;
        };
        $suivante = fn (CarbonImmutable $depuis, int $min, int $max) => $depuis->addDays(mt_rand($min, $max) * $lente)->setTime(mt_rand(8, 15), mt_rand(0, 59));

        $ajouter(null, 'recue', $date);

        // Attestation de service fait : quelques jours apres la reception.
        $attestation = $suivante($date, 0, 6);
        // Les dossiers anciens ont presque tous leur attestation ; les recents l attendent parfois encore.
        $ancien = $date->diffInDays($limite) > 45;
        if ($attestation->lte($limite) && mt_rand(1, 1000) <= ($ancien ? 995 : 850)) {
            $facture['service_fait_le'] = $attestation->toDateString();
            $facture['service_fait_signataire'] = $this->choisir(['Dr ', 'M. ', 'Mme ']).$this->choisir(['Benmansour', 'Bekkouche', 'Hamidi', 'Taleb', 'Ghouali', 'Bensaid']).', chef de service';
            $facture['service_fait_observation'] = mt_rand(1, 100) <= 8 ? 'Livraison conforme, avec un léger retard.' : null;
            $facture['service_fait_par'] = $this->adminId;
            $facture['service_fait_at'] = $attestation;
        } else {
            return;
        }

        $verifiee = $suivante($attestation, 1, 6);
        if ($verifiee->gt($limite)) {
            return;
        }
        $ajouter('recue', 'verifiee', $verifiee);

        $engagee = $suivante($verifiee, 1, 7);
        if ($engagee->gt($limite)) {
            return;
        }
        $ajouter('verifiee', 'engagee', $engagee);

        for ($passage = 0; $passage < 2; $passage++) {
            // Les envois au CF partent le dimanche et le mercredi, par bordereau.
            $transmise = $suivante($engagee, 1, 5);
            while (! in_array($transmise->dayOfWeek, [0, 3], true)) {
                $transmise = $transmise->addDay();
            }
            if ($transmise->gt($limite)) {
                return;
            }
            $ajouter('engagee', 'transmise_cf', $transmise);
            $transmissions[$transmise->toDateString()][] = $facture['id'];

            $reponse = $suivante($transmise, 3, 14);
            if ($reponse->gt($limite)) {
                return;
            }
            if ($passage === 0 && mt_rand(1, 100) <= 6) {
                $motif = $this->choisir(self::MOTIFS_REJET);
                $facture['motif_rejet'] = $motif;
                $ajouter('transmise_cf', 'rejetee', $reponse, $motif);
                $engagee = $suivante($reponse, 4, 15);
                if (mt_rand(1, 100) > ($clos ? 95 : 70) || $engagee->gt($limite)) {
                    return;
                }
                $ajouter('rejetee', 'engagee', $engagee, 'Dossier complété.');

                continue;
            }
            $ajouter('transmise_cf', 'visee', $reponse);
            break;
        }
        if ($facture['statut'] !== 'visee') {
            return;
        }

        $mandatee = $suivante($facture['statut_at'], 2, 12);
        if ($mandatee->gt($limite)) {
            return;
        }
        $ajouter('visee', 'mandatee', $mandatee);
        $facture['date_mandat'] = $mandatee->toDateString();

        $payee = $suivante($mandatee, 5, 35);
        if ($payee->gt($limite)) {
            return;
        }
        $ajouter('mandatee', 'payee', $payee);
        $facture['date_paiement'] = $payee->toDateString();
    }

    /** Quelques doubles saisies, pour la detection des doublons et la page Qualite. */
    private function doublons(array &$factures, array &$etapes, int &$id): void
    {
        $recentes = array_values(array_filter($factures, fn ($f) => in_array($f['statut'], ['recue', 'verifiee', 'engagee'], true) && $f['montant_ttc'] > 0));
        foreach (array_slice($this->melanger($recentes), 0, $this->volumes['doublons']) as $index => $original) {
            $id++;
            $quand = CarbonImmutable::parse($original['date_reception'])->addDays(mt_rand(1, 10));
            // Reste dans l annee de l original (son exercice) et jamais dans le futur.
            $finAnnee = CarbonImmutable::parse($original['date_reception'])->endOfYear()->startOfDay();
            $quand = $quand->min($finAnnee)->min($this->aujourdhui);
            $copie = [...$original, 'id' => $id, 'numero_facture' => $index % 2 ? $original['numero_facture'].'-B' : str_replace('-', ' ', mb_strtolower($original['numero_facture'])).' bis',
                'date_facture' => CarbonImmutable::parse($original['date_facture'])->addDays(mt_rand(0, 6))->toDateString(), 'date_reception' => $quand->toDateString(),
                'statut' => 'recue', 'statut_at' => $quand->setTime(10, 0), 'service_fait_le' => null, 'service_fait_signataire' => null, 'service_fait_observation' => null, 'service_fait_par' => null, 'service_fait_at' => null,
                'date_mandat' => null, 'date_paiement' => null, 'motif_rejet' => null, 'marche_id' => null, 'created_at' => $quand->setTime(10, 0)];
            $factures[] = $copie;
            $etapes[] = ['facture_id' => $id, 'de' => null, 'vers' => 'recue', 'commentaire' => null, 'user_id' => null, 'user_name' => $this->choisir(self::AGENTS), 'created_at' => $quand->setTime(10, 0)];
        }
    }

    /** Numeros de mandat dans l ordre chronologique, par exercice. */
    private function mandats(array &$factures): void
    {
        $ordre = array_keys(array_filter($factures, fn ($f) => $f['date_mandat'] !== null));
        usort($ordre, fn ($a, $b) => [$factures[$a]['date_mandat'], $factures[$a]['id']] <=> [$factures[$b]['date_mandat'], $factures[$b]['id']]);
        $compteurs = [];
        foreach ($ordre as $index) {
            $annee = substr($factures[$index]['date_mandat'], 0, 4);
            $compteurs[$annee] = ($compteurs[$annee] ?? 0) + 1;
            $factures[$index]['n_mandat'] = sprintf('%04d/%s', $compteurs[$annee], $annee);
        }
    }

    /** Un bordereau par jour d envoi au controle financier. */
    private function bordereaux(array $transmissions, array $exercices): void
    {
        ksort($transmissions);
        $numeros = [];
        $exercicesParId = DB::table('factures')->whereIn('id', array_merge(...array_values($transmissions)))->pluck('exercice_id', 'id');
        $anneesParExercice = array_flip(array_map(fn ($e) => $e['id'], $exercices));
        foreach ($transmissions as $date => $ids) {
            foreach (collect($ids)->groupBy(fn ($id) => $exercicesParId[$id]) as $exerciceId => $groupe) {
                $annee = $anneesParExercice[$exerciceId] ?? (int) substr($date, 0, 4);
                $numeros[$annee] = ($numeros[$annee] ?? (int) DB::table('bordereaux')->where('numero', 'like', $annee.'/%')->count()) + 1;
                $numero = sprintf('%d/%03d', $annee, $numeros[$annee]);
                if (DB::table('bordereaux')->where('numero', $numero)->exists()) {
                    continue;
                }
                $bordereauId = DB::table('bordereaux')->insertGetId([
                    'numero' => $numero, 'exercice_id' => $exerciceId, 'date_envoi' => $date, 'destinataire' => 'Monsieur le Contrôleur financier',
                    'created_by' => $this->adminId, 'updated_by' => $this->adminId, 'created_at' => $date.' 11:00:00', 'updated_at' => $date.' 11:00:00',
                ]);
                $this->crees['bordereaux'][] = $bordereauId;
                DB::table('bordereau_facture')->insert($groupe->map(fn ($id) => ['bordereau_id' => $bordereauId, 'facture_id' => $id])->all());
            }
        }
    }

    /** Credits ouverts un peu au-dessus de ce qui est engage ; deux lignes presque epuisees sur l exercice en cours. */
    private function credits(array $factures, array $exercices, array $imputations): void
    {
        $consommateurs = ['engagee', 'transmise_cf', 'visee', 'rejetee', 'mandatee', 'payee'];
        $engage = [];
        foreach ($factures as $facture) {
            if ($facture['imputation_id'] && in_array($facture['statut'], $consommateurs, true)) {
                $engage[$facture['exercice_id']][$facture['imputation_id']] = ($engage[$facture['exercice_id']][$facture['imputation_id']] ?? 0) + $facture['montant_ttc'];
            }
        }
        foreach ($exercices as $exercice) {
            foreach (array_values($imputations) as $rang => $imputationId) {
                if (DB::table('credits')->where('exercice_id', $exercice['id'])->where('imputation_id', $imputationId)->exists()) {
                    continue;
                }
                $deja = $engage[$exercice['id']][$imputationId] ?? 0;
                $marge = $exercice['clos'] ? mt_rand(102, 115) / 100 : ($rang < 2 ? mt_rand(101, 104) / 100 : mt_rand(125, 180) / 100);
                $this->crees['credits'][] = DB::table('credits')->insertGetId([
                    'exercice_id' => $exercice['id'], 'imputation_id' => $imputationId,
                    'montant' => max(500000, round($deja * $marge, -4)),
                    'observation' => $exercice['clos'] ? null : 'Budget primitif',
                    'created_by' => $this->adminId, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    /** Montant de chaque marche : ce qui y est facture, plus une marge (certains sont presque consommes). */
    private function montantsMarches(): void
    {
        foreach ($this->crees['marches'] ?? [] as $id) {
            $facture = (float) DB::table('factures')->where('marche_id', $id)->sum('montant_ttc');
            DB::table('marches')->where('id', $id)->update(['montant' => max(300000, round($facture * mt_rand(105, 170) / 100, -3))]);
        }
    }

    private function rappels(): void
    {
        $factures = DB::table('factures')->whereIn('id', $this->crees['factures'] ?? [])->whereIn('statut', ['rejetee', 'visee', 'recue'])->inRandomOrder()->limit(5)->get(['id', 'numero_facture', 'statut']);
        foreach ($factures as $rang => $facture) {
            $this->crees['rappels'][] = DB::table('rappels')->insertGetId([
                'user_id' => $this->adminId, 'assigne_a' => $this->adminId,
                'texte' => ['rejetee' => 'Relancer le fournisseur pour les pièces manquantes', 'visee' => 'Préparer le mandat', 'recue' => 'Demander l\'attestation de service fait'][$facture->statut].' — facture '.$facture->numero_facture,
                'echeance' => $this->aujourdhui->addDays($rang - 1)->toDateString(),
                'rappelable_type' => 'facture', 'rappelable_id' => $facture->id,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    private function numero(int $format, int $sequence, int $annee): string
    {
        return match ($format) {
            0 => sprintf('FA-%d-%04d', $annee, $sequence),
            1 => sprintf('%d/%d', $sequence, $annee),
            2 => sprintf('F%02d%05d', $annee % 100, $sequence),
            default => sprintf('FACT N°%d-%02d', $sequence, $annee % 100),
        };
    }

    private function choisir(array $valeurs): mixed
    {
        return $valeurs[array_keys($valeurs)[mt_rand(0, count($valeurs) - 1)]];
    }

    private function melanger(array $valeurs): array
    {
        for ($i = count($valeurs) - 1; $i > 0; $i--) {
            $j = mt_rand(0, $i);
            [$valeurs[$i], $valeurs[$j]] = [$valeurs[$j], $valeurs[$i]];
        }

        return $valeurs;
    }
}
