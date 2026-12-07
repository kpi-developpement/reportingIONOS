# Reporting — espace utilisateur (IONOS)

Application **séparée** de l'application interne (serveur 10.10.10.25).
Elle contient seulement l'espace utilisateur, **en lecture seule** : connexion, accueil (choix de la
société) et dashboards Kyntus / Tisseo.

Ce qu'elle ne contient **pas** : administration, import de fichiers, suivi mensuel, lignes détaillées
(`export_rows`), fichiers importés.

```
 Serveur interne (10.10.10.25)                         IONOS
 ┌──────────────────────────────┐   HTTPS (sortant)   ┌──────────────────────────────┐
 │ Application complète          │ ──────────────────► │ Cette application             │
 │ après chaque import / CQ /    │  POST /api/sync     │ copie dans MySQL :            │
 │ MT facturé / suivi / compte   │  signé (HMAC)       │ export_batches, users,        │
 │                               │                     │ suivi_validations             │
 └──────────────────────────────┘                     └──────────────────────────────┘
```

IONOS ne peut pas joindre le serveur interne : c'est **le serveur interne qui envoie** les données.
Cette application les reçoit sur `/api/sync`, les enregistre dans sa base MySQL, puis les affiche.

---

## Mise en ligne sur IONOS (pas à pas)

### 1. Télécharger le paquet

GitHub → ce dépôt → **Releases** → **latest** → télécharger **`reporting-ionos.zip`**.
Le paquet est prêt : librairies PHP (`vendor/`) et styles compilés (`public/build/`) sont inclus,
pas besoin de Composer ni de Node sur IONOS. Il est reconstruit automatiquement à chaque push sur `main`.

### 2. Créer la base MySQL

IONOS → **Hébergement** → **Bases de données** → **Créer une base MySQL** (MySQL 8).
Noter : hôte, nom de la base, utilisateur, mot de passe.

### 3. Importer la structure

IONOS → la base → **phpMyAdmin** → onglet **Importer** → choisir **`database/ionos.sql`**
(dans le zip) → **Exécuter**. Les tables sont créées vides.

### 4. Envoyer les fichiers

Dézipper sur votre PC, puis envoyer **tout le contenu** par SFTP (ou le gestionnaire de fichiers
IONOS) dans un dossier, par exemple `/reporting`.

### 5. Créer le fichier `.env`

Dans `/reporting`, copier `.env.example` en **`.env`** et remplir :

| Variable | Valeur |
|---|---|
| `APP_KEY` | une clé : `php -r "echo 'base64:'.base64_encode(random_bytes(32)), PHP_EOL;"` |
| `APP_URL` | l'adresse du site, ex. `https://reporting.mondomaine.fr` |
| `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | ceux de l'étape 2 |
| `SYNC_SECRET` | un secret : `php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"` — **le même** sera mis sur le serveur interne |

(Les deux commandes `php -r` se lancent sur n'importe quel PC ou serveur qui a PHP.)

### 6. Brancher le domaine

IONOS → **Domaines** → le domaine (ou sous-domaine) → **Destination** → dossier
**`/reporting/public`**. Activer le **certificat SSL** (HTTPS obligatoire).
Si le domaine ne peut pointer que sur `/reporting`, le fichier `.htaccess` à la racine redirige déjà
vers `public/`.

IONOS → **PHP** : choisir **PHP 8.2 ou plus**.

### 7. Vérifier

- `https://…/up` → page verte « Application up ».
- `https://…/login` → page de connexion (aucun compte tant que la première synchronisation n'a pas eu lieu).

### 8. Côté serveur interne (application `reporting`)

Ajouter dans l'environnement de l'application interne :

```
IONOS_SYNC_URL=https://reporting.mondomaine.fr
IONOS_SYNC_SECRET=<la même valeur que SYNC_SECRET>
```

Puis lancer une première synchronisation complète :

```bash
docker compose exec app php artisan ionos:sync
```

Réponse attendue : `IONOS à jour : N export(s), N compte(s).`
Ensuite c'est automatique : chaque import, chaque « Enregistrer » (CQ / MT facturé) et chaque
modification de compte envoie la mise à jour.

### Mettre à jour le site plus tard

> Mise à jour « MT validé VF » : réimporter `database/ionos.sql` dans phpMyAdmin (ajoute seulement la
> table `suivi_validations`, ne touche pas aux données), puis relancer `php artisan ionos:sync` côté interne.


Télécharger le nouveau `reporting-ionos.zip` et remplacer les fichiers **sauf `.env`**.
Si la mise à jour change la structure de la base, lancer `php artisan migrate --force` (accès SSH
IONOS) ; sans SSH, réimporter `database/ionos.sql` dans phpMyAdmin (il ne crée que les tables manquantes).

---

## Synchronisation (contrat)

`POST /api/sync` — corps JSON :

```json
{
  "export_batches": [ { "id": 1, "societe": "kyntus", "type": "RACC", "original_filename": "…",
                        "row_count": 0, "total": "0.00", "total_brut": "0.00", "materiel": null,
                        "cq": "100.00", "mt_facture": null, "period_totals": "{\"2026-11\":{…}}",
                        "created_at": "…", "updated_at": "…" } ],
  "suivi_validations": [ { "id": 1, "societe": "kyntus", "type": "RACC", "annee": 2026, "mois": 11,
                           "mt_attachement": 1003545.8, "montant_facture": 802836.64, "delta_vf": 104522.11,
                           "delta_lie": null, "delta_wsf": null, "mt_valide_vf": 907358.75, "etat": "Clos" } ],
  "users": [ { "id": 1, "name": "…", "email": "…", "password": "$2y$…", "role": "viewer",
               "is_active": true, "can_kyntus": true, "can_tesseo": false,
               "created_at": "…", "updated_at": "…" } ]
}
```

En-têtes : `X-Sync-Timestamp` (timestamp Unix) et
`X-Sync-Signature = hash_hmac('sha256', "{timestamp}.{corps brut}", SYNC_SECRET)`.
Une requête plus vieille de 5 minutes ou mal signée est refusée (401).

Règles :
- l'envoi contient **toutes** les lignes : IONOS insère / met à jour par `id` et **supprime** les `id`
  absents — la base IONOS est une copie exacte. Renvoyer deux fois ne change rien ;
- tout se fait dans une transaction : soit tout passe, soit rien ne change ;
- `suivi_validations` (MT validé VF du suivi mensuel : RACC, SAV, B2B RACC, B2B SAV) est facultatif :
  absent = table laissée telle quelle ; présent = copie exacte. Les montants arrivent déjà en nombres
  et `mt_valide_vf` déjà calculé (Montant facturé + DELTA VF, ou DELTA LIE + DELTA WSF en B2B) ;
- `users` ne peut pas être vide (protection contre un envoi qui supprimerait tous les comptes) ;
- les mots de passe arrivent déjà hashés (bcrypt) : jamais en clair.

## Développement local

```bash
composer install
cp .env.example .env    # puis DB_CONNECTION=sqlite et supprimer les lignes DB_HOST…
php artisan key:generate
php artisan migrate
php artisan db:seed     # compte de test : utilisateur@reporting.local / User@2026
npm install && npm run build
php artisan serve
php artisan test
```
