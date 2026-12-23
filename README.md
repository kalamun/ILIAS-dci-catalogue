# ILIAS-dci-catalogue

Composant de page (PageComponent, id `pcatalogue`) « Catalogue » : affiche, pour les utilisateurs d'un rôle donné, une sélection de cinq cours au plus, avec image de tuile, description, durée estimée et bouton Démarrer / En cours.

## Compatibilité ILIAS 11

La branche `ilias11` (version 0.1.1) fonctionne avec ILIAS 11.x et PHP 8.3 / 8.4. La branche `ILIAS-8` reste la version ILIAS 8.

Changements par rapport à la version ILIAS 8 :
- API ILIAS 11 : `getRolesByFilter()` (générateur), image de tuile par le service de propriétés des objets, durée d'apprentissage par `ilLPStatus::_getTypicalLearningTime()` (`ilMDEducational` supprimé), commande `create_plug` ;
- lien de chaque cours corrigé (la référence du cours n'était jamais calculée) ; s'il est présent, le menu de cours DciSkin donne la première page non terminée ;
- seuls les cours en ligne, non supprimés et visibles par l'utilisateur sont affichés ;
- sécurité : échappement HTML de tout le contenu, plus de `unserialize()` sur la description, commandes d'écriture limitées aux POST avec jeton CSRF ;
- performance : données des cours, temps passé et contrôles d'accès lus en quelques requêtes groupées ;
  images des cours préchargées en une requête (au lieu de 8 par image) ; les calculs de progression inutilisés ont été retirés ; la liste des cours du formulaire est lue en une requête ;
- dans l'éditeur de page, le composant reste visible quel que soit le rôle choisi.

Voir `INSTALL.md` pour l'installation.
