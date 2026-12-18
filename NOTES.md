# Notes du binôme

**Binôme :** Prénom NOM (A) et Prénom NOM (B)
**Groupe / classe :A** 

## Répartition du travail



| Niveau | Personne A (ETU004085)                      | Personne B (ETU004367)                                 |
| ------ | ------------------------------------------- | ------------------------------------------------------ |
| 1      | Validation de la demande (R1, R3, R4)       | Disponibilité SQL et fermetures (R2)                  |
| 2      | Saisons, week-end, séjour minimal (R5–R7) | Remises, taxe, acompte, devis (R8–R12)                |
| 3      | Annulation et pénalités (R13–R14)        | Réservation sûre, transaction, concurrence (R9, R15) |

## Architecture choisie

Classes créées dans `src/` et rôle de chacune (une ligne par classe).

## Cas limites repérés (au moins 5)



| N° | Exigence | Cas limite                                                 | Décision prise                                                     | Comment vérifié                                              |
| --- | -------- | ---------------------------------------------------------- | ------------------------------------------------------------------- | -------------------------------------------------------------- |
| 1   | R1       | Date simulée invalide ou date impossible (`2027-02-30`) | Refus immédiat sans cumuler les autres règles                     | `Dates::lire()` + contrôle dans `validerDemandeNiveau1()` |
| 2   | R2       | Départ le jour J et arrivée le jour J (ou fermeture)     | Accepté si bornes strictes (`<` et `>`)                        | Requêtes SQL dans `Disponibilite` + jeux d'essai            |
| 3   | R3       | Nombre impair d'enfants (ex. 1 ou 5 enfants)               | Arrondi supérieur `intdiv(enfants + 1, 2)`                       | Calcul de capacité dans `verifierCapacite()`                |
| 4   | R9–R10  | Client fidèle en haute saison ou remise égale            | Fidélité exclue en haute saison ; durée prioritaire à égalité | Cas C, D, D2, E dans `Tarification`                          |
| 5   | R12–R14 | Arrivée < 7 jours ou haute saison sur la nuit d'arrivée  | Acompte = net entier ; seuils d'annulation doublés                 | Cas G et jeux d'annulation R13–R14                            |

## Table de décision de l'annulation

| Jours entre annulation et arrivée    | Arrivée hors haute saison | Arrivée en haute saison  | Pénalité |
| ------------------------------------- | -------------------------- | ------------------------- | ---------- |
| Au moins 14 jours                     | 14 jours ou plus           | 28 jours ou plus          | 0 %        |
| Palier intermédiaire                 | 7 à 13 jours              | 14 à 27 jours            | 30 %       |
| Palier rapproché                     | 2 à 6 jours               | 4 à 13 jours             | 70 %       |
| Dernier palier ou arrivée dépassée | 0 ou 1 jour, ou négatif   | 0 à 3 jours, ou négatif | 100 %      |

La haute saison est déterminée par la nuit d'arrivée seulement. La pénalité est calculée sur le net et arrondie à l'ariary le plus proche (0,5 vers le haut) ; remboursement et reste dû sont respectivement `max(0, versé - pénalité)` et `max(0, pénalité - versé)`.

### Jeux d'essai d'annulation à exécuter

| Arrivée                      | Date d'annulation | Jours avant |  Taux |   Pénalité | Remboursement |    Reste dû |
| ----------------------------- | ----------------- | ----------: | ----: | -----------: | ------------: | -----------: |
| 10/01/2027, hors haute saison | 27/12/2026        |          14 |   0 % |         0 Ar |    137 000 Ar |         0 Ar |
| 10/01/2027, hors haute saison | 03/01/2027        |           7 |  30 % |   136 800 Ar |        200 Ar |         0 Ar |
| 10/01/2027, hors haute saison | 05/01/2027        |           5 |  70 % |   319 200 Ar |          0 Ar |   182 200 Ar |
| 10/08/2027, haute saison      | 13/07/2027        |          28 |   0 % |         0 Ar |    438 000 Ar |         0 Ar |
| 10/08/2027, haute saison      | 28/07/2027        |          13 |  70 % | 1 020 600 Ar |          0 Ar |   582 600 Ar |
| 10/08/2027, haute saison      | 06/08/2027        |           4 |  70 % | 1 020 600 Ar |          0 Ar |   582 600 Ar |
| 10/08/2027, haute saison      | 07/08/2027        |           3 | 100 % | 1 458 000 Ar |          0 Ar | 1 020 000 Ar |

À vérifier également : identifiant inconnu, réservation déjà annulée et date d'annulation égale ou postérieure au départ doivent être refusés.

## Réponses aux questions


## Réponses aux questions

1. **Chevauchement (Q1) :** `arrivee1 < depart2 AND depart1 > arrivee2`. Deux segments demi-ouverts se croisent s'ils partagent au moins une nuit.
2. **Arrivée le jour d'un départ (Q2) :** cela permet le ménage et la rotation entre deux clients (ex. départ à 10h, arrivée à 14h).
3. **Non cumulable vs non applicable (Q3) :** *non cumulable* (R10) signifie que deux remises existent mais qu'on garde la plus forte ; *non applicable* (R9) signifie que la fidélité est écartée d'office en haute saison.
4. **Taxe de 28 000 Ar sur 14 nuits (Q4) :** la taxe est plafonnée aux 7 premières nuits (`2 × 2 000 × 7 = 28 000 Ar`).
5. **14 juillet vs 15 juillet à J-13 (Q5) :** seul le coefficient de la nuit d'arrivée compte (R14) ; le 15 juillet est en haute saison (150 %), donc le seuil de 30 % passe de 7–13 j à 14–27 j et J-13 tombe à 70 %.
6. **Danger de `DELETE` (Q6) :** on perd la traçabilité comptable (pénalité, remboursement, historique d'annulation) et l'audit client/litige.
7. **Concurrence et `BEGIN IMMEDIATE` (Q7) :** sans verrou, deux requêtes lisent « libre » puis insèrent toutes les deux. `BEGIN IMMEDIATE` prend le verrou d'écriture dès le début de la transaction, empêchant la double réservation.

## Bogue le plus instructif

Symptôme : la validation ou l'annulation pouvait être contournée si la date simulée n'était pas contrôlée strictement.
Cause : faire confiance à une chaîne de date non vérifiée ou mélanger logique métier et requête SQL.
Correction : valider systématiquement avec `Dates::lire()` et isoler les écritures dans `ReservationService` avec `BEGIN IMMEDIATE`, `COMMIT` et `ROLLBACK`.
