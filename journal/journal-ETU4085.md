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

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---:|---|---|---|---|---|---|
| 1 | 18/12 12h44 | 1 | Validation des dates (R1) | `0922143` | À rejouer : date invalide, arrivée passée, départ non postérieur | Vérification des dates avant les autres règles |
| 2 | 18/12 13h03 | 1 | Capacité (R3) | `a15d38b` | À rejouer : Vanille, 2 adultes et 5 enfants | Arrondi supérieur du nombre de places enfants |
| 3 | 18/12 13h17 | 1 | Durée maximale et adulte minimum (R4) | `97c52cb` | À rejouer : plus de 30 nuits et 0 adulte | Les refus durée et adulte peuvent se cumuler |
| 4 | 18/12 14h10 | 2 | Saison (R5) | `f5951eb` | Non exécuté : vérifier les bornes haute, moyenne et basse | Coefficient calculé pour chaque nuit |
| 5 | 18/12 14h16 | 2 | Week-end et prix de nuit (R6) | `cbf2641` | À rejouer : Vanille les 4/02, 5/02 et 16/07 | Calcul entier avec arrondi à l'ariary |
| 6 | 18/12 14h23 | 2 | Durée minimale du séjour (R7) | `ea5a424` | À rejouer : 24→27/12, 14→16/07 et 20→23/12 | Noël prioritaire sur les autres saisons |
| 7 | 18/12 15h01 | 3 | Pénalité d'annulation (R13) | `d394585` | Non exécuté : cas Rakoto des 14, 7 et 5 jours | Pénalité sur le net, remboursement et reste dû |
| 8 | 18/12 15h09 | 3 | Seuils haute saison (R14) | `af51950` | Non exécuté : cas Vanille des 28, 13, 4 et 3 jours | Seule la nuit d'arrivée détermine la saison |
| 9 | 18/12 15h17 | 1 | Refus d'une date de simulation invalide | `bb0f685` | Non exécuté : date simulée invalide | Empêche de contourner le contrôle d'arrivée passée |
| 10 | 18/12 15h23 | Bonus | Recherche libre et déclencheur SQL | À renseigner après commit | Base mémoire : Ylang→16/01, Vanille→08/03; conflit refusé | Recherche et déclencheur vérifiés |

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu   | Remarque faite à l'autre      | Suite donnée (hash) |
| ------ | ----------- | ----------------------------- | ------------------- |
| 1      | À compléter | Relecture croisée à consigner | À compléter         |
| 2      | À compléter | Relecture croisée à consigner | À compléter         |
| 3      | À compléter | Relecture croisée à consigner | À compléter         |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | `c61f6ad` |
| 2 | `niveau-2` | `5ee76da` |
| 3 | `niveau-3` | `bb0f685` |
