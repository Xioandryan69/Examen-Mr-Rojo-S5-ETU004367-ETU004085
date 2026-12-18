# Journal de bord individuel

**Nom et prénom :** RANDRIAMAHEFA Jean Pierre
**Numéro étudiant :** ETU004085
**Binôme avec :** Ny Avo Andrianandrainy ETU004367

## Mode d'emploi

1. Copiez ce modèle sous le nom `journal-ETU` suivi de **votre** numéro, par exemple `journal/journal-ETU1234.md`. Chaque personne du binôme tient **son propre** journal : deux fichiers, aucun conflit à la fusion.
2. Remplissez-le **au fil du travail**, une ligne par commit important (au moins un par tâche, et un par relecture croisée).
3. Le hash s'obtient avec `git log --oneline` : recopiez les 7 premiers caractères du commit qui contient le travail décrit. Il n'est connu qu'après le commit : ajoutez-le au journal, puis validez le journal dans le commit suivant.
4. Validez et poussez le fichier avec le reste (`git push`) : il fait partie du dépôt public.

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

## Journal

| N°  | Date et heure           | Niveau | Tâche réalisée                    | Hash du commit | Jeu d'essai vérifié                       | Remarque                                      |
| --- | ----------------------- | ------ | --------------------------------- | -------------- | ----------------------------------------- | --------------------------------------------- |
| 0   | *(exemple)* 18/12 10h50 | 1      | Contrôle de capacité (R3)         | `a1b2c3d`      | Vanille 2/5 : refus                       | Oubli de l'arrondi supérieur, corrigé         |
| 1   | 18/12 12h46             | 1      | R1                                | 0922143        |                                           |                                               |
| 2   | 18/12 13:04             | 1      | R3                                | a15d38b        |                                           |                                               |
| 3   | 18/12                   | 1      | R4                                | 97c52cb        |                                           |                                               |
| 4   | 18/12 14h05             | 2      | Saison et coefficient (R5)        | f5951eb        | Cas R5 non exécutés : bornes à vérifier   | Coefficient par nuit selon le mois et le jour |
| 5   | 18/12 14h11             | 2      | Majoration du week-end (R6)       | cbf2641        | À exécuter : Vanille 4/02, 5/02 et 16/07  | Calcul entier avec arrondi à l'ariary         |
| 6   | 18/12 14h18             | 2      | Durée minimale du séjour (R7)     | ea5a424        | À exécuter : 24→27/12, 14→16/07, 20→23/12 | Priorité Noël, puis haute saison, puis basse  |
| 7   | 18/12 14h56             | 3      | Annulation et pénalités (R13–R14) | d394585        | Jeux d'annulation de l'énoncé à exécuter  | Annulation logique, plafonds et arrondis      |
| 8   | 18/12 15h11             | 1      | Relecture R1 : date simulée invalide | à renseigner après commit | Date simulée invalide : refus attendu | Évite de désactiver le contrôle d'arrivée passée |

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | | | |
| 2 | | | |
| 3 | | | |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | |
| 2 | `niveau-2` | |
| 3 | `niveau-3` | |
