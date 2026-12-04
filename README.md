# kintai-bundle-timeoff

Bundle officiel **congés** de Kintai (slug `timeoff`). Il valide le moteur de plugins et le moteur de demandes du noyau.

- **Demande de congé** : un type de demande du moteur du noyau (période, motif facultatif). Le dépôt, la soumission,
  l'approbation, l'historique et les notifications sont ceux du moteur (`/demandes`, `/demandes/a-traiter`).
- **Absences** : un congé approuvé est une absence bloquante dans le planning (grille, calendrier mensuel) et le noyau
  refuse d'y planifier un shift. Annulée ou refusée, la période se libère.
- **Solde facultatif** : réglage `jours par an` (page `/extensions/timeoff/reglages`). Jours calendaires, demandes en
  attente et approuvées de l'année ; vide = pas de solde.
- **Permissions** : `timeoff.request` (déposer), `timeoff.approve` (traiter, par magasin), `timeoff.configure` (quota).
  À l'activation seul le rôle propriétaire les reçoit : les autres rôles se règlent dans l'écran des rôles.

Contrat : `contrat` 1, `contrat_revision` 1 (types de demande et fournisseurs d'absences), noyau 0.0.1 au minimum.
Le bundle ne dépend que de `Kintai\Contract` (et de la bibliothèque Illuminate de l'application) : il n'importe rien de `App\`.

## Installation

Poser le dossier dans celui des bundles de l'application (`storage/bundles/timeoff`), puis, pour une organisation :
`php artisan kintai:bundles:activate timeoff <organisation>`.

## Tests

```bash
../Kintai-app/vendor/bin/phpunit      # ou KINTAI_APP_PATH=... pour un autre emplacement de l'application
```

L'intégration complète (demande, notification, approbation, absence dans la grille, isolation entre organisations) est
testée dans l'application : `tests/Feature/Demandes/ParcoursCongesTest.php`.

## Analyse statique

PHPStan niveau 6, sans baseline (`phpstan.neon`), lancé avec le binaire de l'application hôte, depuis la racine du bundle :

```
KINTAI_APP_PATH=D:/audri/Xamp/htdocs/kintai-app ../kintai-app/vendor/bin/phpstan analyse -c phpstan.neon --no-progress --memory-limit=1G
```
