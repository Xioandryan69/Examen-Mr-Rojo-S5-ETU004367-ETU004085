# Journal d'usage de l'IA individuel

**Nom et prénom :** RANDRIAMAHEFA Jean Pierre
**Numéro étudiant :** ETU004085
**Binôme avec :** Ny Avo Andrianandrainy ETU004367

## Règle

L'usage d'un assistant IA est **autorisé, à condition de le déclarer** dans ce journal. Vous restez responsable du code livré : vous devez pouvoir l'expliquer et le modifier en séance.

À déclarer : chaque échange qui a influencé le code, les jeux d'essai, la table de décision, les notes ou les réponses aux questions. Une ligne par échange important (pas par message). Si vous n'avez pas utilisé d'IA, écrivez-le en une phrase dans la section « Journal ».

## Mode d'emploi

Copiez ce modèle sous le nom `journal-ia-ETU` suivi de **votre** numéro, par exemple `journal/journal-ia-ETU1234.md`. Chaque personne du binôme tient son propre fichier. Validez-le et poussez-le avec le reste (`git push`) : il fait partie du dépôt public.

## Journal

| N°  | Heure             | Outil et modèle       | Demande (résumé en une phrase)                                                                                | Réponse : gardée, modifiée ou rejetée | Vos modifications                                                                                                 | Vérification faite (jeu d'essai, relecture)                                                                                             | Hash du commit            |
| --- | ----------------- | --------------------- | ------------------------------------------------------------------------------------------------------------- | ------------------------------------- | ----------------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------- | ------------------------- |
| 0   | *(exemple)* 11h10 | Assistant X, modèle Y | Condition de chevauchement de deux périodes                                                                   | Modifiée                              | `<=` remplacé par `<` après le tableau à la main                                                                  | Tableau de l'énoncé : 4 cas sur 4                                                                                                       | `a1b2c3d`                 |
| 1   |                   |                       |                                                                                                               |                                       |                                                                                                                   |                                                                                                                                         |                           |
| 2   |                   |                       |                                                                                                               |                                       |                                                                                                                   |                                                                                                                                         |                           |
| 3   |                   |                       |                                                                                                               |                                       |                                                                                                                   |                                                                                                                                         |                           |
| 4   | 18/12 13h00       | Copilot SDK           | Ajuster le commentaire sur le format de retour de `demande()`                                                 | Rejetée et annulée                    | La proposition `@return` a été annulée après correction de la demande                                             | Aucun changement conservé, aucun commit                                                                                                 | —                         |
| 5   | 18/12 14h05       | Copilot SDK           | Implémenter la détermination de la saison (R5) et noter le travail dans les journaux                          | Adaptée                               | Ajout de `Saison::coefficient()` et consignation dans les deux journaux                                           | Analyse PHP sans erreur ; cas R5 non exécutés                                                                                           | f5951eb                   |
| 6   | 18/12 14h11       | Copilot SDK           | Implémenter le calcul du prix de nuit avec la majoration de week-end (R6)                                     | Adaptée                               | Ajout de `Tarification::prixNuit()` et consignation dans les deux journaux                                        | Diagnostics PHP sans problème ; exemples R6 calculés manuellement, non exécutés                                                         | cbf2641                   |
| 7   | 18/12 14h18       | Copilot SDK           | Implémenter la durée minimale du séjour selon R7 et l'appliquer à la demande                                  | Adaptée                               | Ajout de `Sejour::nuitsMinimales()` et contrôle dans `/devis`                                                     | `Sejour.php` sans problème ; diagnostics existants dans `index.php`, aucun sur le contrôle ajouté ; essais R7 non exécutés              | ea5a424                   |
| 8   | 18/12 14h56       | Copilot SDK           | Implémenter l'annulation selon R13 et ses seuils de haute saison (R14), avec table de décision                | Adaptée                               | Ajout de l'annulation transactionnelle, route, table et cas d'essai dans NOTES.md                                 | `ReservationService.php` sans problème ; `index.php` a seulement des diagnostics préexistants Flight/parenthèses ; essais non exécutés  | d394585, af51950          |
| 9   | 18/12 15h11       | Copilot SDK           | Auditer le travail de la personne A et corriger le contournement du contrôle R1 par une date simulée invalide | Adaptée                               | Refus explicite si la date simulée n'est pas valide ; mise à jour des journaux                                    | Aucun diagnostic sur le contrôle ajouté ; diagnostics existants de propriétés magiques et parenthèses ; tests fonctionnels non exécutés | bb0f685                   |
| 10  | 18/12 15h23       | Copilot SDK           | Implémenter les Bonus A et B et consigner précisément l'aide reçue                                            | Adaptée                               | Recherche d'arrivée libre, installation du déclencheur et documentation des scénarios                             | Lint PHP réussi ; recherches Ylang/Vanille vérifiées en mémoire ; insertion chevauchante refusée par le trigger                         | à renseigner après commit |
| 11  | 18/12 15h31       | Copilot SDK           | Compléter le journal de bord en vérifiant les commits, les tests et les étiquettes existantes                 | Adaptée                               | Suppression de la ligne d'exemple et renseignement des données vérifiées ; champs non connus signalés à compléter | Hash et étiquettes relevés dans Git ; tests historiques non revendiqués                                                                 | à renseigner après commit |
| 12  | 18/12 15h34       | Copilot SDK           | Rédiger une proposition de bilan personnel fondée sur les échanges observés                                   | À valider par l'étudiant              | Proposition basée sur la correction du commentaire, R14 et ses seuils                                             | À confirmer que le bilan reflète bien mon expérience personnelle                                                                        | à renseigner après commit |

## Bilan personnel (trois à cinq lignes)

1. Un cas où l'IA s'est trompée, et comment vous l'avez repéré :
   L'IA avait d'abord proposé un `@return` pour `demande()`. J'ai vu que cela ne suivait pas le format descriptif de `page()` et j'ai demandé de le corriger.
2. Une chose comprise grâce à elle :
   J'ai retenu que pour R14, seule la nuit d'arrivée détermine si les seuils de pénalité sont doublés.
3. Une règle (R1 à R15) que vous savez maintenant expliquer sans elle :
   R14 : si l'arrivée est en haute saison, les seuils de R13 passent à 28, 14 et 4 jours; sinon ils restent à 14, 7 et 2 jours. La saison des autres nuits ne change pas ce choix.

À relire et confirmer avant remise : les réponses 2 et 3 doivent correspondre à ce que je peux réellement expliquer.

## Déclaration

- [x] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [x] Je peux expliquer l'ensemble du code livré.
