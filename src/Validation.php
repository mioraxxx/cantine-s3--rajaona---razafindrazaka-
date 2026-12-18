<?php

declare(strict_types=1);

namespace App;

use DateTime;
use PDO;

class Validation
{
    // R1 : nom, couverts, menu. Renvoie un message d'erreur, ou null si tout est bon.
    public static function verifierR1(array $saisie, PDO $pdo): ?string
    {
        // Nom : 1 à 40 caractères une fois les espaces du début et de la fin enlevés
        $client = trim($saisie['client']);
        $longueur = mb_strlen($client);
        if ($longueur < 1 || $longueur > 40) {
            return 'R1 : le nom du client doit compter de 1 à 40 caractères.';
        }

        // Couverts : seulement des chiffres (1 ou 2), puis valeur entre 1 et 50
        $couverts = trim($saisie['couverts']);
        if (preg_match('/^[0-9]{1,2}$/', $couverts) !== 1
            || (int) $couverts < 1
            || (int) $couverts > 50) {
            return 'R1 : le nombre de couverts par jour doit être un entier de 1 à 50.';
        }

        // Menu : il doit exister dans la table menus
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM menus WHERE code = :code');
        $stmt->execute([':code' => $saisie['menu']]);
        if ((int) $stmt->fetchColumn() === 0) {
            return 'R1 : ce menu n\'existe pas.';
        }

        return null;
    }

    // R2 : dates valides, fin pas avant début, durée de 5 jours au plus.
    public static function verifierR2(array $saisie): ?string
    {
        $debut = self::lireDate($saisie['date_debut']);
        $fin = self::lireDate($saisie['date_fin']);

        if ($debut === null || $fin === null) {
            return 'R2 : les dates doivent être au format AAAA-MM-JJ et exister.';
        }

        // Écart en jours (négatif si la fin est avant le début)
        $ecart = (int) $debut->diff($fin)->format('%r%a');

        if ($ecart < 0) {
            return 'R2 : la date de fin ne peut pas être avant la date de début.';
        }

        // Durée = écart + 1 (premier et dernier jour compris)
        if ($ecart + 1 > 5) {
            return 'R2 : la durée ne peut pas dépasser 5 jours.';
        }

        return null;
    }

    // Transforme un texte AAAA-MM-JJ en date, ou renvoie null si ce n'est pas une vraie date.
    private static function lireDate(string $texte): ?DateTime
    {
        $date = DateTime::createFromFormat('!Y-m-d', $texte);

        // Le 2026-02-30 devient le 2026-03-02 : on compare pour détecter ce glissement.
        if ($date === false || $date->format('Y-m-d') !== $texte) {
            return null;
        }

        return $date;
    }
}