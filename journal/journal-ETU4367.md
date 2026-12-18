# Journal de bord individuel

**Nom et prénom :** ANDRIANANDRAINY Ny Avo
**Numéro étudiant :** ETU4367
**Binôme avec :** RANDRIAMAHEFA Jean Pierre (ETU4085)

## Mode d'emploi

1. Copiez ce modèle sous le nom `journal-ETU` suivi de **votre** numéro, par exemple `journal/journal-ETU1234.md`. Chaque personne du binôme tient **son propre** journal : deux fichiers, aucun conflit à la fusion.
2. Remplissez-le **au fil du travail**, une ligne par commit important (au moins un par tâche, et un par relecture croisée).
3. Le hash s'obtient avec `git log --oneline` : recopiez les 7 premiers caractères du commit qui contient le travail décrit. Il n'est connu qu'après le commit : ajoutez-le au journal, puis validez le journal dans le commit suivant.
4. Validez et poussez le fichier avec le reste (`git push`) : il fait partie du dépôt public.

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

## Journal

| N° | Date et heure             | Niveau | Tâche réalisée                             | Hash du commit | Jeu d'essai vérifié                                                                                                                                                                                                                            | Remarque                                                                                                                                                                                                                                                                                                                                                                                                                                                                              |
| --- | ------------------------- | ------ | --------------------------------------------- | -------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 0   | *(exemple)* 18/12 10h50 | 1      | Contrôle de capacité (R3)                   | `a1b2c3d`    | Vanille 2/5 : refus                                                                                                                                                                                                                              | Oubli de l'arrondi supérieur, corrigé                                                                                                                                                                                                                                                                                                                                                                                                                                               |
| 1   | 18/12 12:30               | 1      | Disponibilité (R2)                           | f951004        | Ylang 14-16/01 refus, 16-18/01 OK ; Vanille fermeture OK                                                                                                                                                                                         | **Chevauchement SQL** : vérifier que `arrivee < :depart` et `depart > :arrivee` (avec `<` et non `<=`) laisse passer un départ le même jour qu'une arrivée.<br />**Fermetures** : inclure la table `fermeture` dans la même requête que `reservation` (`CONFIRMEE`) pour éviter deux allers-retours SQL.<br />**Exclusion d'ID** : tester `$ignorerReservationId` sur une réservation existante pour préparer la modification d'un séjour |
| 2   | 18/12 14:01               | 2      | **Remise de longue durée ** (R8)            | 9851cfb        | `6` nuits → `0`, `7` nuits → `10`, `13` nuits → `10`, `14` nuits → `15`^^.                                                                                                                                                   | bornes inclusives (`>= 7` et `>= 14`) vérifiées sur les cas B (7 nuits) et F (14 nuits)                                                                                                                                                                                                                                                                                                                                                                                         |
| 3   | 18/12 14:09               | 2      | **Remise de fidélité(R9)**            | d080508        | `2026-12-18`, `faly@exemple.mg` a 5 séjours terminés → `8 %` hors haute saison, mais `0 %` en cas E (`13 → 18 juillet 2027`, haute saison) ; `rakoto@exemple.mg` → `5 %` (cas D2) ; email avec espaces/majuscules ignorés^^. | exclusion de la fidélité testée si au moins une nuit est en haute saison (`$aHauteSaison`), sans appel à `date()`                                                                                                                                                                                                                                                                                                                                                             |
|     | 18/12 14:13               | 2      | Les remises **ne se cumulent pas(R10)** | 7bb5e9d        | as C (`faly@exemple.mg`, 7 nuits, `1 332 000`) → `longue_duree` `10 %` (`133 200`) gagne face à `8 %` ; cas D (`936 000`) → `fidelite` `8 %` (`74 880`)^^.                                                                | arrondi entier `intdiv(sousTotal * pct + 50, 100)` sans `float`^^                                                                                                                                                                                                                                                                                                                                                                                                                 |
|     | 18/12 14:16               | 2      | **Taxe de séjour(R11)**                | 8094124        | cas D (`3` adultes, `5` nuits → `30 000`) ; cas F (`2` adultes, `14` nuits → plafonné à 7 nuits = `28 000`) ; cas H (`2` adultes + `2` enfants, `6` nuits → `24 000`                                                    | plafond à 7 nuits et exonération des enfants vérifiés sur F et H                                                                                                                                                                                                                                                                                                                                                                                                                  |
|     |                           |        |                                               |                |                                                                                                                                                                                                                                                  |                                                                                                                                                                                                                                                                                                                                                                                                                                                                                       |


## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
| ------ | --------- | ------------------------- | -------------------- |
| 1      |           |                           |                      |
| 2      |           |                           |                      |
| 3      |           |                           |                      |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
| ------ | -------------- | ---- |
| 1      | `niveau-1`   |      |
| 2      | `niveau-2`   |      |
| 3      | `niveau-3`   |      |
