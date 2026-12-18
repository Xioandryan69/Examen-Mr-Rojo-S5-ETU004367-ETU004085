# Notes du binôme

**Binôme :** Prénom NOM (A) et Prénom NOM (B)
**Groupe / classe :**

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | | |
| 2 | | |
| 3 | | |

## Architecture choisie

Classes créées dans `src/` et rôle de chacune (une ligne par classe).

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | | | | |

## Table de décision de l'annulation

| Jours entre annulation et arrivée | Arrivée hors haute saison | Arrivée en haute saison | Pénalité |
|---|---|---|---|
| Au moins 14 jours | 14 jours ou plus | 28 jours ou plus | 0 % |
| Palier intermédiaire | 7 à 13 jours | 14 à 27 jours | 30 % |
| Palier rapproché | 2 à 6 jours | 4 à 13 jours | 70 % |
| Dernier palier ou arrivée dépassée | 0 ou 1 jour, ou négatif | 0 à 3 jours, ou négatif | 100 % |

La haute saison est déterminée par la nuit d'arrivée seulement. La pénalité est calculée sur le net et arrondie à l'ariary le plus proche (0,5 vers le haut) ; remboursement et reste dû sont respectivement `max(0, versé - pénalité)` et `max(0, pénalité - versé)`.

### Jeux d'essai d'annulation à exécuter

| Arrivée | Date d'annulation | Jours avant | Taux | Pénalité | Remboursement | Reste dû |
|---|---|---:|---:|---:|---:|---:|
| 10/01/2027, hors haute saison | 27/12/2026 | 14 | 0 % | 0 Ar | 137 000 Ar | 0 Ar |
| 10/01/2027, hors haute saison | 03/01/2027 | 7 | 30 % | 136 800 Ar | 200 Ar | 0 Ar |
| 10/01/2027, hors haute saison | 05/01/2027 | 5 | 70 % | 319 200 Ar | 0 Ar | 182 200 Ar |
| 10/08/2027, haute saison | 13/07/2027 | 28 | 0 % | 0 Ar | 438 000 Ar | 0 Ar |
| 10/08/2027, haute saison | 28/07/2027 | 13 | 70 % | 1 020 600 Ar | 0 Ar | 582 600 Ar |
| 10/08/2027, haute saison | 06/08/2027 | 4 | 70 % | 1 020 600 Ar | 0 Ar | 582 600 Ar |
| 10/08/2027, haute saison | 07/08/2027 | 3 | 100 % | 1 458 000 Ar | 0 Ar | 1 020 000 Ar |

À vérifier également : identifiant inconnu, réservation déjà annulée et date d'annulation égale ou postérieure au départ doivent être refusés.

## Réponses aux questions

1. 
2. 

## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.
