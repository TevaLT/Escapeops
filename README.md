# EscapeOps

Application de réservation et d'exploitation pour **Les Archives Obscures**, un escape game de 3 salles (client fictif).
Projet BTS SIO SLAM · semaine du 23 au 27 novembre 2026 · PHP 8.2+, Slim 4, Medoo/PDO, MySQL 8.4.

## Ce que fait l'application

- **Public** : consulter les salles et leurs créneaux, poser une option de 15 minutes pour un groupe, puis la confirmer ou l'annuler depuis un lien personnel.
- **Responsable / admin** : gérer le planning et l'affectation des game masters, les salles et les équipements, suivre le tableau de bord d'exploitation.
- **Game master** : animer ses sessions, remplir la checklist d'ouverture, déclarer des incidents.

### Règles métier choisies

| Type | Règles |
|---|---|
| Contractuelles | **E1** Une option pendant quinze minutes · **E5** Un game master ne peut pas se dédoubler · **E10** Checklist avant ouverture |
| Extensions | **E2** Équipement critique hors service (faite le 26/11) · **E6** Partie interrompue et **E9** Maintenance après dix parties (faites le 11/12, version `v1.1`) |

Détail et cas de refus : [CHOIX_REGLES.md](CHOIX_REGLES.md).

## Lancer l'application

Tout le code est dans [starter-kit/](starter-kit/). Installation, comptes de test et routes : **[starter-kit/README.md](starter-kit/README.md)**.

En résumé, pour un premier lancement :

```powershell
cd starter-kit
composer install
Copy-Item .env.example .env
docker run -d --name escapeops-db -p 127.0.0.1:3306:3306 `
  -e MYSQL_ROOT_PASSWORD=rootpass -e MYSQL_DATABASE=escapeops `
  -e MYSQL_USER=escapeops -e MYSQL_PASSWORD=escapeops `
  -v escapeops-data:/var/lib/mysql mysql:8.4
composer db:reset
composer serve                 # http://127.0.0.1:8080
```

Les fois suivantes, le conteneur existe déjà : `docker start escapeops-db` suffit, puis `composer serve`.

> ⚠ Les mots de passe ci-dessus (`rootpass`, `escapeops`) et ceux des comptes de test sont des **identifiants de développement**, fictifs, publiés pour la recette. Ne jamais les réutiliser en production. Les vrais paramètres se trouvent dans `.env`, ignoré par Git. `127.0.0.1:3306` limite l'accès à MySQL à ta propre machine.

## Documents du projet

| Document | Contenu |
|---|---|
| [CAHIER_DES_CHARGES.md](CAHIER_DES_CHARGES.md) | Besoin du client, acteurs, périmètre, règles, données, critères d'acceptation, risques |
| [CHOIX_REGLES.md](CHOIX_REGLES.md) | Les 3 règles contractuelles et les 3 extensions |
| [MCD_EscapeOps.png](MCD_EscapeOps.png) · [.svg](MCD_EscapeOps.svg) | Modèle conceptuel de données (Merise) · source Looping : `Modele_de_BDD.loo` |
| [docs/MLD.md](docs/MLD.md) | Modèle logique de données : 10 tables en notation textuelle et en diagramme `erDiagram`, clés étrangères et contraintes |
| [docs/cas-utilisation.md](docs/cas-utilisation.md) | Cas d'utilisation : acteurs, diagramme de 18 cas, fiches détaillées (E1, E5, E10, « Mes réservations ») |
| [Maquette-EscapeOps.pdf](Maquette-EscapeOps.pdf) | Maquette des écrans |
| [BACKLOG.md](BACKLOG.md) | Tickets par épic et par jour, priorités, critères d'acceptation, avancement |
| [backlog-notion.csv](backlog-notion.csv) | Le même backlog, à importer dans Notion |
| [docs/journal.md](docs/journal.md) | Journal de bord quotidien |
| [starter-kit/docs/API.md](starter-kit/docs/API.md) | Contrat de l'API JSON |
| [docs/preuves/US-65.md](docs/preuves/US-65.md) | Preuves du SQL avancé : trigger avant/après, CALL, vues et pages qui en dépendent |
| [docs/RECETTE.md](docs/RECETTE.md) | Rapport de recette (US-80) : 26 essais HTTP sur MySQL, règles E1, E5, E10, extension E2, API, droits, sauvegarde |
| [docs/SECURITE.md](docs/SECURITE.md) | Revue de sécurité (US-81) : points vérifiés, défauts corrigés, risques acceptés |
| [docs/DEMONSTRATION.md](docs/DEMONSTRATION.md) | Scénario minuté de la démonstration (US-85) |
| [docs/incidents/INC-TEV-01.md](docs/incidents/INC-TEV-01.md) | Rapport de l'incident imposé INC-TEV-01 (US-72) : qualification, 16 essais, diagnostic, correction, tests · avec le [texte de l'issue de suivi](docs/incidents/INC-TEV-01-issue-suivi.md) et la [réponse à la testeuse](docs/incidents/INC-TEV-01-reponse-testeur.md) |
| [docs/preuves/](docs/preuves/) | Captures de preuve : MCD avant/après « Mes réservations », SQL avancé, échanges avec la cliente sur l'évolution EV-TEV-01 (`ev-tev-01/`), reproduction de l'incident INC-TEV-01 (`inc-tev-01/`) |
| [starter-kit/docs/ARCHITECTURE.md](starter-kit/docs/ARCHITECTURE.md) | Architecture du code et trajet d'une requête |

Ressources du cadre de projet : [docs/](docs/) (guides de la semaine), [sujets/](sujets/), [templates/](templates/) (recette, rapport d'incident, démonstration…).

## Avancement

| Jour | Épic | État |
|---|---|---|
| Lundi 23 | 0 — Socle technique (BDD, vitrine, API salles) | ✅ |
| Mardi 24 | 1 — Authentification et rôles | ✅ |
| Mardi 24 | 2 — Socle métier (sessions, réservations, tableau de bord) | ✅ |
| Mercredi 25 (matin) | 3 — Règles E1, E5, E10, avec leurs refus et leurs tests | ✅ |
| Mercredi 25 | 6 — Évolution client EV-TEV-01 « checklist et game master obligatoires » (issue #8) : analyse, code, tests | ✅ |
| Mercredi 25 (après-midi) | 4 — API JSON (US-51 à US-55) : sessions, option E1, confirmation, incidents, contrat documenté | ✅ |
| Mercredi 25 (soir) | 5 — SQL avancé : 2 vues, procédure `sp_bilan_salle`, trigger `trg_session_history` | ✅ preuves dans [docs/preuves/US-65.md](docs/preuves/US-65.md) |
| Jeudi 26 (matin) | Livrables de conception : [MLD](docs/MLD.md) et [cas d'utilisation](docs/cas-utilisation.md) ; README du starter-kit : « Déploiement » et « Limites connues » | ✅ |
| Jeudi 26 (matin) | 6 — Incident imposé INC-TEV-01 (US-72) « option peut-être confirmée après 15 min » : défaut E1 non reproduit, page de refus et bouton « Libérer » corrigés, écriture durcie, `composer test` vert (15 suites) | ✅ rapport dans [docs/incidents/INC-TEV-01.md](docs/incidents/INC-TEV-01.md) · commité et poussé (`fix/inc-tev-01`), PR à ouvrir |
| Jeudi 26 (après-midi) | 8 — Première extension E2 « équipement critique hors service » (US-90 à 92) : salle fermée à la réservation, groupes confirmés à recontacter, réouverture à la résolution ; migration `005`, `tests/extension-e2.php`, `composer test` vert (16 suites) | ✅ vérifiée sur MySQL · commit à faire |
| Vendredi 11/12 | 7 — Gel et recette ([docs/RECETTE.md](docs/RECETTE.md), 26 essais sur MySQL), revue de sécurité ([docs/SECURITE.md](docs/SECURITE.md) : faille de « Mes réservations » corrigée, en-têtes HTTP), sauvegarde et restauration testées, README final, [script de démonstration](docs/DEMONSTRATION.md) | ✅ · tag `v1.0` posé le 11/12 |
| Vendredi 11/12 (v1.1) | 8 — Extensions E6 « partie interrompue » (US-93 à 95) et E9 « maintenance après dix parties » (US-96 à 98), vérifiées sur MySQL, preuves dans [docs/preuves/e6/](docs/preuves/e6/README.md) et [docs/preuves/e9/](docs/preuves/e9/README.md) ; `composer test` : 18 suites vertes | ✅ · tag `v1.1` ([CHANGELOG](CHANGELOG.md)) |
| Vendredi 11/12 (v1.2) | Bonus : planning en calendrier (US-110), écran « régie » (US-111), taux d'occupation (US-113), historique de maintenance (US-114), preuves dans [docs/preuves/bonus/](docs/preuves/bonus/README.md) ; `composer test` : 20 suites vertes ; QR code de check-in (US-112) en attente | ✅ · tag `v1.2` à poser |

Détail ticket par ticket : [BACKLOG.md](BACKLOG.md).
