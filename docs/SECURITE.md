# Revue de sécurité (US-81)

**Date :** vendredi 11 décembre 2026 · **Périmètre :** `starter-kit/` (src, templates, routes, public, config, database) et historique Git
**Méthode :** relecture du code, `composer audit`, `git ls-files` et `git log --all`, preuve de concept sur les vrais services (base SQLite en mémoire), recette HTTP sur MySQL (`docs/RECETTE.md`).

## Points vérifiés

| Point | Résultat | Preuve |
|---|---|---|
| Injection SQL | ✅ | Requêtes préparées ou Medoo avec valeurs liées. Les seules concaténations portent sur des constantes ou des entiers castés (`LIMIT`). Aucun `Medoo::raw`. |
| XSS | ✅ | Toute valeur affichée passe par `e()` (`htmlspecialchars`, `ENT_QUOTES`, UTF-8) ; le reste est entier ou constant. Aucun script ni style inline. Recette T22 : `<script>` affiché en texte. |
| CSRF (HTML) | ✅ | `CsrfMiddleware` global, jeton `random_bytes(32)` comparé par `hash_equals`, présent dans les 22 formulaires POST. Aucune route GET n'écrit. |
| CSRF (API) | ✅ | `Content-Type: application/json` exigé (415 sinon), cookie `SameSite=Lax`, aucun en-tête CORS. Les écritures publiques passent par un jeton secret de 128 bits. |
| Droits | ✅ | `Authorization::denyUnless…` dans chaque service d'écriture (aussi appelé par l'API). Recette T07, T11, T17, T20, T21. |
| Réservations par jeton | ✅ | `bin2hex(random_bytes(16))`, route limitée à 32 caractères hexadécimaux. |
| « Mes réservations » | ✅ corrigé | Voir défaut 1. |
| Secrets dans Git | ✅ | Seul `starter-kit/.env.example` est versionné, jamais d'autre `.env` dans l'historique ; `backups/` ignoré. |
| Mots de passe | ✅ | `password_hash` (bcrypt, coût 12), `password_verify`, message identique pour un e-mail inconnu. |
| Session | ✅ | `session_regenerate_id(true)` à chaque connexion, cookie `HttpOnly`, `SameSite=Lax`, `Secure` sous HTTPS, `use_strict_mode`. |
| Open redirect, upload, `eval` | ✅ | Redirections vers des chemins fixes ; aucun upload ni exécution de code. |
| `APP_DEBUG` | ✅ | `false` par défaut (`config/settings.php`). |
| Dépendances | ✅ | `composer audit` : aucune faille connue (Slim 4.15.3, slim/psr7 1.8.1, Medoo 2.6.1). |
| En-têtes HTTP | ✅ corrigé | Voir défaut 2. |

## Défauts corrigés

### 1. Élevé — « Mes réservations » montrait toutes les réservations d'un contact
**Attaque :** le contact n'est jamais vérifié. Il suffisait de poser une option avec l'e-mail de la victime, de recevoir son propre code, puis d'entrer « e-mail de la victime + ce code » : la page listait toutes les réservations de la victime avec leurs liens secrets (consulter, confirmer, annuler).
**Correctif :** la session retient les codes réellement saisis (`ClientAccess::codes()`), et la page ne montre que les réservations de ce contact dont le code a été saisi (`ReservationRepository::forContactAndCodes`). Un formulaire « Ajouter une autre réservation » permet au client de saisir un autre de ses codes sans se reconnecter.
**Preuve :** `tests/client-access.php` — « US-81 : il ne voit que sa propre réservation, ni les groupes ni les liens de la victime » ; « un seul code saisi, une seule réservation montrée » ; « second code ajouté : 2 réservations ». Recette T25.
**Effet sur US-101/US-102 :** l'historique d'un client regroupe désormais les réservations dont il a saisi le code, et non plus toutes celles faites avec son contact.

### 2. Faible — Aucun en-tête de sécurité HTTP
**Correctif :** `src/Middleware/SecurityHeadersMiddleware.php`, ajouté en dernier dans `public/index.php` (il couvre aussi les pages d'erreur) : `Content-Security-Policy` stricte (`default-src 'self'`, `frame-ancestors 'none'`, `form-action 'self'`), `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: same-origin` (les pages à jeton gardent `no-referrer`). Vérifié avec `curl -I` sur une page 200 et une page 404.

## Risques acceptés (documentés, hors périmètre de la v1.0)

| Gravité | Risque | Pourquoi accepté | Parade prévue |
|---|---|---|---|
| Moyen | La limite de 5 essais de « Mes réservations » est comptée par session PHP : un script sans cookie repart de zéro. | Code de 8 caractères parmi 31 (31⁸ ≈ 8,5 × 10¹¹ combinaisons) ; depuis le défaut 1, un code trouvé ne montre qu'une réservation. | Table `tentative_acces` : compteur en base par contact et par adresse IP. |
| Moyen | Connexion du personnel sans limite d'essais, mot de passe de démonstration commun publié. | Comptes fictifs d'un environnement de développement ; bcrypt de coût 12 ralentit les essais. | Même compteur en base ; en production, ne jamais charger `seed.sql`, créer l'administrateur avec un mot de passe unique. |
| Faible | Pose d'options sans limite de débit : un script peut bloquer les créneaux libres 15 minutes, en boucle. | Pas d'exposition publique prévue pour la v1.0. | 10 options par heure et par adresse IP au plus (429). |
| Faible | `POST /api/incidents` s'authentifie par cookie sans jeton CSRF. | Protégé aujourd'hui par le `Content-Type` JSON strict et `SameSite=Lax`. | Refuser les requêtes `Sec-Fetch-Site: cross-site` sur `/api`. |
| Faible | Lectures du personnel contrôlées par le middleware `RequireRole` seulement ; contacts des groupes masqués aux game masters par le template. | Toutes les routes concernées sont filtrées par rôle. | Retirer le contact dans `SessionService::detail` pour un game master. |
| Faible | `.env.example` en `APP_DEBUG=true`, repli sur `root` sans mot de passe si `DB_USER` manque, `db:reset` sans garde-fou. | Valeurs de développement ; le README impose un `.env` propre au déploiement. | Refuser `APP_ENV=prod` avec `root` ou sans mot de passe ; refuser `db:reset` en production. |
