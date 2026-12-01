# Mise en production — à faire sur le serveur (192.168.1.150)

Ces réglages concernent le **serveur**, pas les postes de développement.

## 1. Fichier `.env` du serveur

```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://courrier
```

`APP_DEBUG=false` est indispensable : en `true`, une erreur affiche le code et
des secrets (mot de passe de la base...) à l'écran.

Après toute modification du `.env` :

```
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## 2. Mise à jour de la base

À chaque nouvelle version : sauvegarder d'abord, puis migrer.

```
powershell -ExecutionPolicy Bypass -File scripts\backup-database.ps1
php artisan migrate --force
```

(`--force` est obligatoire en production : sans lui, Laravel demande une
confirmation.)

## 3. Tâches planifiées (une seule fois)

Clic droit sur `scripts\installer-taches-planifiees.bat` → « Exécuter en tant
qu'administrateur ». Il installe :

- le planificateur Laravel (chaque minute) : rappels automatiques des courriers
  en retard, envoyés chaque matin à 08:00 ;
- la sauvegarde quotidienne de la base (13:00).

Vérifier que tout tourne : `php artisan schedule:list`.

## 4. Copie de sauvegarde hors du serveur

Dans `scripts\backup-database.ps1`, renseigner `$CopieExterne` (clé USB,
disque externe ou dossier partagé d'un autre PC, ex.
`\PC-SAUVEGARDE\Sauvegardes`). La base **et** les documents scannés y sont
copiés à chaque sauvegarde. Sans cela, une panne du disque du serveur fait
tout perdre.

Tester une restauration de temps en temps avec `scripts\restore-database.ps1`
sur un autre poste : une sauvegarde jamais testée n'est pas une sauvegarde.
