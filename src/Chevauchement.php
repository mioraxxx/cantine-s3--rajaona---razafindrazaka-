<?php

declare(strict_types=1);

namespace App;

use PDO;

class Chevauchement
{
    // B1 : un même client n'a pas deux réservations confirmées qui se chevauchent.
    // Renvoie un message d'erreur, ou null si tout est bon.
    public static function verifierB1(array $saisie, PDO $pdo): ?string
    {
        $client = mb_strtolower(trim($saisie['client']));

        // Réservations confirmées qui ont au moins un jour en commun avec la période demandée :
        // elles commencent avant la fin demandée ET finissent après le début demandé.
        $stmt = $pdo->prepare(
            "SELECT client FROM reservations
             WHERE statut = 'confirmee'
               AND date_debut <= :fin
               AND date_fin >= :debut"
        );
        $stmt->execute([
            ':fin' => $saisie['date_fin'],
            ':debut' => $saisie['date_debut'],
        ]);

        // Le nom est comparé sans tenir compte des majuscules, en PHP
        foreach ($stmt->fetchAll() as $reservation) {
            if (mb_strtolower(trim($reservation['client'])) === $client) {
                return 'B1 : ce client a déjà une réservation confirmée qui chevauche cette période.';
            }
        }

        return null;
    }
}