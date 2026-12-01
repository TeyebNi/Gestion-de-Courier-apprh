# Gestion de Courrier

Application Laravel de gestion et de suivi du courrier/des demandes administratives d'une commune (Mauritanie). Chaque demande déposée par un citoyen est suivie de l'accueil jusqu'à sa clôture à travers un circuit de validation impliquant plusieurs intervenants.

## Circuit d'une demande

```
Accueil → Cabinet de Maire (annotations du Maire) → Destinataire (ou clôture)
```

- **Accueil** : enregistre le courrier (`Tabdepot`), imprime un reçu (format A6), l'envoie au Cabinet.
- **Cabinet de Maire** (rôle interne `fatou`) : porte le dossier papier au Maire — qui ne se connecte
  jamais — puis saisit ses annotations et choisit la destination :
  - courrier **interne** : un service (ou son Chef de Service), un Adjoint au Maire, un Conseiller,
    ou « Autre » (destinataire saisi librement, courrier clôturé « Transmis ») ;
  - courrier **externe** : une autorité externe (Hakem, Wali, ou autre saisie libre), courrier
    clôturé « Transmis » ;
  - ou aucune destination : courrier classé directement.
- **Destinataire** (service, Chef de Service, Adjoint au Maire, Conseiller) : traite, classe ou
  convoque depuis `circuit/service`.

Aucun nom de personne n'est affiché dans le routage ni dans le suivi : un Adjoint au Maire est
désigné par son rang (« 1er Adjoint au Maire »), un Conseiller par le titre de son poste, un Chef de
Service par son service. Chaque changement d'étape est journalisé dans `DemandeHistorique` (visible
via `circuit/{id}/historique` et `circuit/suivi`).

## Autres modules

- **Clôture avec suite donnée** : le destinataire qui traite/classe/convoque peut saisir ce qui a
  été fait (`note_service`) et joindre la réponse ; la date de clôture est enregistrée (`cloture_le`).
- **Copies pour information** : le Cabinet peut, en plus du destinataire principal, envoyer le
  courrier en copie (`CourrierCopie`) à d'autres services / Adjoints / Conseillers, qui le
  consultent en lecture seule depuis leur page (« Reçus en copie »).
- **Documents multiples** (`PieceJointe`, polymorphe) : documents supplémentaires au dépôt, réponses
  à la clôture, copies des courriers départ. Servis par `pieces-jointes/{id}` avec contrôle d'accès.
- **Courrier départ** (`courrier-depart`, `CourrierDepart`) : registre de ce que la commune envoie,
  numéroté `D-001`…, lié si besoin au courrier arrivée auquel il répond. Accueil, Cabinet et admin.
- **Rapport mensuel** (`rapports`, PDF) : volumes, clôtures, délai moyen, charge et retards par
  destinataire, avec l'en-tête officiel de la commune. Accueil, Cabinet et admin (pas les services).
- **Rappels de retard** : `php artisan courrier:rappels-retard` (planifié chaque jour à 08:00)
  notifie les destinataires des courriers en attente depuis plus de 15 jours (au plus un rappel par
  courrier et par semaine).
- **Mon compte** (`mon-compte`) : chacun change son propre mot de passe (journalisé).
- **Reçu de dépôt bilingue** français / arabe.
- **Interface en arabe** : bouton « ع / FR » dans la barre du haut (et sur la page de connexion),
  choix gardé dans un cookie (`SetLocale`). Textes traduits via `__()` et `lang/ar.json` ; mise en
  page de droite à gauche. Les données enregistrées (historique, notifications, identifiants de
  file comme « 1er Adjoint au Maire ») restent en français ; seul leur affichage est traduit
  (`Tabdepot::statutLabelAffiche()`, `traduireDestinataire()`). Un test vérifie que chaque clé
  `__('...')` a sa traduction arabe.

Mise en production du serveur : voir `scripts/deploiement-serveur/MISE-EN-PRODUCTION.md`.

## Rôles

Définis dans `App\Enums\UserRole` et appliqués via les middlewares `admin` et `fatou` (`app/Http/Middleware`) :

| Rôle | Accès |
|---|---|
| `admin` | Tout le système, y compris configuration (Orientation = liste des services) et gestion des utilisateurs |
| `user` | Dépôt, suivi ; ou sa propre file (`circuit/service`) et ses notifications s'il a un `service` renseigné |
| `fatou` | Cabinet de Maire (`circuit/fatou`) et gestion des comptes Adjoint au Maire / Chef de Service / Conseiller |

Les comptes `user` peuvent avoir un `role_kind` : `maire_adjoint`, `chef_service` (rattaché à un
service via `division_of`) ou `conseiller`.

## Stack technique

- Laravel 12 / PHP 8.2, MySQL
- `laravel/ui` pour l'authentification
- Reçu de dépôt : `mpdf/mpdf` + `mpdf/qrcode` (QR code)

## Installation

```bash
composer install
cp .env.example .env   # configurer DB_*, TWILIO_* si besoin
php artisan key:generate
php artisan migrate --seed
php artisan storage:link   # requis pour que les pièces jointes soient accessibles
php artisan serve
```

Le seeder crée les comptes de démarrage suivants (mot de passe à changer après la première connexion) :

| Email | Rôle |
|---|---|
| `admin@commune.mr` | admin |
| `acceil@gmail.com` | admin (poste Accueil) |
| `cabinet@gmail.com` | fatou |

## Tests

```bash
php artisan test
```

Les tests tournent sur SQLite en mémoire (`phpunit.xml`) et couvrent le circuit complet de la demande, les permissions par rôle, le dépôt, la configuration admin, la gestion des utilisateurs et les notifications de service.

## Déploiement — usage prévu

Application destinée à tourner en **réseau local de la commune uniquement**, jamais exposée sur Internet.
Ce choix évite d'imposer HTTPS (certificat auto-signé inutile sur un intranet de confiance) et le
mot de passe oublié se gère **manuellement par un administrateur** (Gestion des Utilisateurs → icône clé),
pas par e-mail — `MAIL_MAILER=log` reste donc suffisant, aucun SMTP réel n'est nécessaire.

Avant de considérer le déploiement final terminé (au-delà des tests de développement sur ce poste) :

- [ ] Dans `.env` : `APP_ENV=production` et `APP_DEBUG=false` (actuellement laissés à `local`/`true`
      pour faciliter le développement — passer en `false` masque les messages d'erreur détaillés
      aux utilisateurs, à faire seulement une fois le développement terminé).
- [ ] Vérifier que la tâche planifiée Windows `Backup-GestionCourier` (sauvegarde quotidienne de la base
      via `scripts/backup-database.ps1`) est bien active sur le poste serveur final.
- [ ] Le virtual host Apache (`http://courrier`) et l'entrée du fichier `hosts` doivent être recréés sur
      le poste serveur final (voir section Installation) si ce n'est pas le même poste que celui du développement.

## Notes

- Les tables métier (`tabdepot`, `orientation`) utilisent des noms **singuliers**, contrairement à la convention Laravel — c'est voulu, ne pas renommer.
- Les noms de services commencent par « Service » (ex : « Service Informatique »). Renommer un service depuis Orientation met aussi à jour les comptes, courriers et notifications qui y font référence (`Orientation::renameTo()`).
- Les listes de travail (Dépôt) affichent les entrées les plus récentes en premier (tri par id décroissant).
- `CircuitController::decide()` crée une notification (`ServiceNotification`) pour le destinataire au moment où le Cabinet lui envoie le courrier. Rien n'est envoyé pour un courrier transmis hors circuit (autorité externe, « Autre »).
- Supprimés car plus utilisés (migration `2026_11_30_120000_…`) : les Divisions (le Cabinet ne leur envoie plus de courrier), l'ancien module « Affectation », la décision accepté/refusé du Maire, les champs adresse / type d'expéditeur / type de demande, et la « réponse » des services aux notifications.
- "Interne" (Origine) est réservé aux notes d'un service municipal vers un autre. Toute demande venant d'un citoyen — y compris une réclamation liée à un service interne comme les impôts — doit être classée "Externe", jamais "Interne".
