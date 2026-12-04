# Reporting — espace utilisateur (IONOS)

Application **séparée** de l'application interne (serveur 10.10.10.25).
Elle contient seulement l'espace utilisateur, **en lecture seule** : connexion, accueil (choix de la
société) et dashboards Kyntus / Tisseo.

Ce qu'elle ne contient **pas** : administration, import de fichiers, suivi mensuel, lignes détaillées
(`export_rows`), fichiers importés.

```
 Serveur interne (10.10.10.25)                       IONOS
 ┌──────────────────────────────┐                   ┌──────────────────────────────┐
 │ Application complète          │  script (sortant) │ Cette application             │
 │ export_batches, users, …      │ ────────────────► │ export_batches, users (copie) │
 └──────────────────────────────┘                   └──────────────────────────────┘
```

Le serveur interne n'est pas joignable depuis IONOS : c'est donc **le serveur interne qui envoie**
les données (script lancé en arrière-plan). Cette application ne fait que lire sa base.

## Tables remplies par le script

| Table | Contenu | Clé |
|---|---|---|
| `export_batches` | totaux de chaque export (copie de `export_batches` interne, **sans** `stored_path` ni `imported_by`) | `id` (même id que l'interne) |
| `users` | comptes (copie de `users` interne, mot de passe **déjà hashé**) | `id` (même id que l'interne) |

Colonnes de `export_batches` : `id, societe, type, original_filename, row_count, total, total_brut,
materiel, cq, mt_facture, period_totals, created_at, updated_at`.

Colonnes de `users` : `id, name, email, password, role, is_active, can_kyntus, can_tesseo,
created_at, updated_at`.

Règles pour le script :
- **Upsert par `id`** (insérer ou mettre à jour) : relancer le script ne crée jamais de doublon.
- Supprimer côté IONOS les `id` qui n'existent plus côté interne (export ou compte supprimé).
- Copier `password` tel quel (hash bcrypt) : ne jamais l'envoyer en clair.
- `period_totals` est copié tel quel (JSON `{"2026-11": {"total": …, "total_brut": …}}`).

Les autres tables (`sessions`, `cache`, `jobs`, `migrations`…) appartiennent à cette application :
le script n'y touche pas.

## Installation locale

```bash
composer install
cp .env.example .env    # puis DB_CONNECTION=sqlite et supprimer les lignes DB_HOST…
php artisan key:generate
php artisan migrate
php artisan db:seed     # compte de test : utilisateur@reporting.local / User@2026
npm install && npm run build
php artisan serve
```

## Mise en ligne sur IONOS

1. Créer la base MySQL dans IONOS et remplir `DB_*` dans `.env` (avec `APP_KEY`, `APP_URL`).
2. `composer install --no-dev --optimize-autoloader`
3. `npm ci && npm run build` (en local si l'hébergement n'a pas Node), puis envoyer `public/build/`.
4. `php artisan migrate --force`
5. `php artisan config:cache && php artisan route:cache && php artisan view:cache`
6. Le domaine doit pointer sur le dossier **`public/`**.

Ne pas lancer `db:seed` en production : les comptes viennent du serveur interne.

## Tests

```bash
php artisan test
```
