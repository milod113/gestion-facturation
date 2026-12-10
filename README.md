# G-Facturation — CHU Tlemcen

Suivi des factures fournisseurs, de la réception au paiement : saisie, vérification, engagement sur le
budget, envoi au contrôle financier, visa ou rejet, mandatement et paiement.

Application indépendante de G-Inventaire : base de données, comptes et sauvegardes séparés.

## Fonctions

- **Factures** : saisie en montant global ou ligne par ligne (HT, TVA, TTC), pièces jointes (scans),
  numéro unique par fournisseur, historique complet.
- **Circuit** : Reçue → Vérifiée → Engagée → Transmise au CF → Visée / Rejetée → Mandatée → Payée.
  Chaque passage est contrôlé (rôle, exercice ouvert, crédit disponible, reste du marché, mandat) et tracé.
- **Budget** : exercices annuels, crédits par imputation, engagé / mandaté / disponible, clôture d'exercice.
- **Marchés, conventions, bons de commande** : montant, factures rattachées, reste à facturer.
- **Bordereaux d'envoi au CF** : numérotation par exercice, passage des factures à « Transmise au CF ».
- **Documents PDF** : fiche d'engagement, bordereau, état récapitulatif, relevé fournisseur, avec montant
  en lettres et signatures. **Export Excel** paramétrable.
- **Tableau de bord**, qualité des données, rappels, recherche Ctrl+K, journal d'audit, sauvegarde de nuit.

## Rôles

| Rôle | Peut |
|---|---|
| Agent de saisie | saisir et modifier les factures et les fournisseurs |
| Contrôleur | vérifier les factures |
| Comptable | engager, transmettre au CF (bordereaux), enregistrer visa ou rejet, mandater, payer |
| Consultation | tout consulter, sans rien modifier |
| Administrateur | tout, plus utilisateurs, budget, référentiels, paramètres, sauvegarde |

## Installation sur un poste

1. Créer la base MySQL `gestion_facturation` (utf8mb4).
2. Copier `.env.example` en `.env`, régler `DB_*`, `APP_URL`, `MAIL_*`, `BACKUP_SECONDARY_PATH`,
   puis `php artisan key:generate`.
3. `composer install`, `npm install`, `npm run build`.
4. `php artisan migrate --seed` (rôles, exercice de l'année, services DIE, DMM, Pharmacie, Économat).
5. Créer le premier administrateur (voir ci-dessous), puis lancer `demarrer-facturation.bat` (port 8001).
6. Une fois, en administrateur : `scripts\installer-tache-planifiee.bat` pour la sauvegarde de nuit.

Créer un administrateur :

```
php artisan tinker --execute="App\Models\User::create(['name' => 'Nom', 'email' => 'nom@exemple.dz', 'password' => 'mot-de-passe'])->assignRole('Administrateur');"
```

## Développement

`php artisan test` lance les tests (base SQLite en mémoire). `npm run dev` pour le rechargement à chaud.
