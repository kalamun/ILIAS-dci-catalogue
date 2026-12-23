# Installation : plugin Catalogue (ILIAS 11)

Composant de page (PageComponent, id `pcatalogue`) « Catalogue ». Il affiche, aux utilisateurs d'un rôle choisi, jusqu'à cinq cours avec image, description, durée estimée et bouton Démarrer ou En cours. Les administrateurs le voient toujours.

## Prérequis
- ILIAS 11.x, PHP 8.3 ou 8.4.
- Aucune dépendance obligatoire. Si DciSkin est installé, le bouton mène à la première page non terminée du cours.

## Installation
Depuis la racine d'ILIAS. **Le dossier doit s'appeler `Catalogue`.**

```bash
git clone -b ilias11 https://gitlab.dci.local/dci-dips/plugin-ilias/ilias-dci-catalogue.git public/Customizing/global/plugins/Services/COPage/PageComponent/Catalogue
```

```bash
composer dump-autoload
```

```bash
php cli/setup.php build
```

```bash
php cli/setup.php install --legacy-plugin Catalogue
```

Autre possibilité : **Administration > Plugins**, ligne **Catalogue**, Actions > Installer (ou Mettre à jour), puis Activer.

## Utilisation
Dans l'éditeur de page, cliquer sur **+**, puis **Insérer le Catalogue**. Réglages : titre, description, rôle des destinataires, cours 1 à 5.
Ne sont affichés que les cours en ligne que l'utilisateur peut voir.

## Mise à jour

```bash
git -C public/Customizing/global/plugins/Services/COPage/PageComponent/Catalogue pull
```

Relancer ensuite `composer dump-autoload`, `php cli/setup.php build`, puis `php cli/setup.php install --legacy-plugin Catalogue` ou Mettre à jour dans l'administration.

## Désinstallation
Dans **Administration > Plugins > Catalogue**, faire Désactiver, puis Désinstaller. Supprimer ensuite le dossier, puis relancer `composer dump-autoload` et `php cli/setup.php build`.

## Remarques
- Les éléments créés avec la version ILIAS 8 sont repris tels quels (mêmes propriétés).
- **Performance :** environ 100 requêtes SQL au premier affichage de deux cours (contrôles d'accès ILIAS et menu DciSkin), une vingtaine ensuite grâce au cache.
