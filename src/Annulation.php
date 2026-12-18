<?php

declare(strict_types=1);

namespace App;

use DateTime;
use PDO;

class Annulation
{
    /**
     * R8 : annule une réservation et calcule le remboursement.
     * Renvoie ['type' => 'succes' ou 'erreur', 'message' => texte à afficher].
     */
    public static function annuler(PDO $pdo, string $id, string $dateJour): array
    {
        // 1. Retrouver la réservation (un numéro qui n'est pas un nombre est forcément inconnu)
        $reservation = false;
        if (preg_match('/^[0-9]+$/', $id) === 1) {
            $stmt = $pdo->prepare('SELECT * FROM reservations WHERE id = :id');
            $stmt->execute([':id' => (int) $id]);
            $reservation = $stmt->fetch();
        }
        if ($reservation === false) {
            return self::erreur('R8 : la réservation n° ' . $id . ' n\'existe pas.');
        }

        // 2. Une réservation déjà annulée ne peut pas l'être une seconde fois
        if ($reservation['statut'] === 'annulee') {
            return self::erreur('R8 : la réservation n° ' . $id . ' est déjà annulée.');
        }

        // 3. La date du jour doit être une vraie date
        $aujourdhui = self::lireDate($dateJour);
        if ($aujourdhui === null) {
            return self::erreur('R8 : la date du jour doit être au format AAAA-MM-JJ et exister.');
        }

        // 4. Écart en jours entre la date du jour et le premier jour (négatif si déjà commencée)
        $debut = new DateTime($reservation['date_debut']);
        $ecart = (int) $aujourdhui->diff($debut)->format('%r%a');

        if ($ecart < 0) {
            return self::erreur('R8 : la réservation n° ' . $id . ' a déjà commencé, elle ne peut plus être annulée.');
        }

        // 5. Remboursement en entiers (division entière)
        $montant = (int) $reservation['montant'];
        $pourcentage = self::pourcentage($ecart);
        $remboursement = intdiv($montant * $pourcentage, 100);

        // 6. On change le statut, on ne supprime rien
        $stmt = $pdo->prepare(
            'UPDATE reservations
             SET statut = :statut, date_annulation = :date_annulation, remboursement = :remboursement
             WHERE id = :id'
        );
        $stmt->execute([
            ':statut' => 'annulee',
            ':date_annulation' => $dateJour,
            ':remboursement' => $remboursement,
            ':id' => (int) $id,
        ]);

        return [
            'type' => 'succes',
            'message' => 'Réservation n° ' . $id . ' annulée. Remboursement : '
                . number_format($remboursement, 0, '', ' ') . ' Ar (' . $pourcentage . ' %).',
        ];
    }

    // Pourcentage remboursé selon l'écart (l'écart est déjà >= 0 ici).
    private static function pourcentage(int $ecart): int
    {
        if ($ecart >= 7) {
            return 100;
        }
        if ($ecart >= 3) {
            return 50;
        }
        return 0;
    }

    private static function erreur(string $message): array
    {
        return ['type' => 'erreur', 'message' => $message];
    }

    // Transforme un texte AAAA-MM-JJ en date, ou renvoie null si ce n'est pas une vraie date.
    private static function lireDate(string $texte): ?DateTime
    {
        $date = DateTime::createFromFormat('!Y-m-d', $texte);

        if ($date === false || $date->format('Y-m-d') !== $texte) {
            return null;
        }

        return $date;
    }
}