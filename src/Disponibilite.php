<?php

namespace App;

use PDO;
use DateTime;

class Disponibilite
{
    const CAPACITE = 120;

    public static function parserDateStrict($date)
    {
        $d = DateTime::createFromFormat('!Y-m-d', $date);

        if ($d && $d->format('Y-m-d') == $date) {
            return $d;
        }

        return null;
    }

    public static function ecartJours($dateJour, $dateDebut)
    {
        $difference = $dateJour->diff($dateDebut);

        return (int) $difference->format('%r%a');
    }



    public static function couvertsReservesJour($pdo, $jour)
    {
        $sql = "SELECT SUM(couverts) 
                FROM reservations
                WHERE statut = 'confirmee'
                AND date_debut <= ?
                AND date_fin >= ?";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$jour, $jour]);

        $total = $stmt->fetchColumn();

        if ($total == null) {
            return 0;
        }

        return (int) $total;
    }

    public static function verifierDelai($dateJourStr, $dateDebutStr)
{
    $dateJour = self::parserDateStrict($dateJourStr);
    $dateDebut = self::parserDateStrict($dateDebutStr);

    if ($dateJour === null || $dateDebut === null) {
        return "Date invalide (format attendu : AAAA-MM-JJ).";
    }

    if (self::ecartJours($dateJour, $dateDebut) < 2) {
        return "R3 : le premier jour doit être au moins 2 jours après la date du jour.";
    }

    return null;
}

public static function verifierDisponibilite($pdo, $dateDebutStr, $dateFinStr, $couvertsDemandes)
{
    $debut = self::parserDateStrict($dateDebutStr);
    $fin = self::parserDateStrict($dateFinStr);

    if ($debut === null || $fin === null) {
        return "Date invalide (format attendu : AAAA-MM-JJ).";
    }
    if ($debut > $fin) {
        return "La date de fin doit être postérieure ou égale à la date de début.";
    }
    if (!is_int($couvertsDemandes) || $couvertsDemandes <= 0) {
        return "Nombre de couverts invalide.";
    }

    $courant = clone $debut;
    while ($courant <= $fin) {
        $jour = $courant->format('Y-m-d');
        $dejaReserves = self::couvertsReservesJour($pdo, $jour);

        if ($dejaReserves + $couvertsDemandes > self::CAPACITE) {
            return "R4 : capacité dépassée le $jour ($dejaReserves déjà réservés + $couvertsDemandes demandés > " . self::CAPACITE . ").";
        }
        $courant->modify('+1 day');
    }

    return null;
}
}
