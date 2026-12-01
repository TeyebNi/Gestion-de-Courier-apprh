@echo off
:: ============================================================
:: Installe les deux taches planifiees Windows du serveur :
::  1) "Courrier - Planificateur" : lance chaque minute le
::     planificateur Laravel (rappels automatiques des courriers
::     en retard, chaque matin a 08:00).
::  2) "Courrier - Sauvegarde" : sauvegarde de la base chaque jour
::     a 13:00 (scripts\backup-database.ps1).
::
:: A executer UNE SEULE FOIS, en tant qu'administrateur, sur le
:: SERVEUR (pas sur les postes des agents). Relancer ce script
:: remplace simplement les taches existantes.
:: ============================================================

set APP_DIR=C:\xampp\htdocs\Gestion-de-Courier-apprh
set PHP_EXE=C:\xampp\php\php.exe

net session >nul 2>&1
if %errorLevel% NEQ 0 (
    echo Ce script doit etre execute en tant qu'administrateur.
    echo Clic droit sur ce fichier, puis "Executer en tant qu'administrateur".
    pause
    exit /b 1
)

if not exist "%PHP_EXE%" (
    echo ERREUR : PHP introuvable a %PHP_EXE%
    pause
    exit /b 1
)

echo Creation de la tache "Courrier - Planificateur" (chaque minute)...
schtasks /Create /F /TN "Courrier - Planificateur" /SC MINUTE /MO 1 /RU SYSTEM ^
  /TR "\"%PHP_EXE%\" \"%APP_DIR%\artisan\" schedule:run"
if %errorLevel% NEQ 0 goto erreur

echo Creation de la tache "Courrier - Sauvegarde" (chaque jour a 13:00)...
schtasks /Create /F /TN "Courrier - Sauvegarde" /SC DAILY /ST 13:00 /RU SYSTEM ^
  /TR "powershell.exe -NoProfile -ExecutionPolicy Bypass -File \"%APP_DIR%\scripts\backup-database.ps1\""
if %errorLevel% NEQ 0 goto erreur

echo.
echo Taches installees. Verification :
schtasks /Query /TN "Courrier - Planificateur"
schtasks /Query /TN "Courrier - Sauvegarde"
echo.
echo Pensez a renseigner $CopieExterne dans scripts\backup-database.ps1
echo pour garder une copie de la base HORS de ce serveur.
pause
exit /b 0

:erreur
echo ERREUR lors de la creation d'une tache planifiee.
pause
exit /b 1
