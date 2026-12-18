<?php

declare(strict_types=1);

namespace App;

use DateTimeImmutable;
use InvalidArgumentException;

final class Tarification
{
    public static function calculerMontant(
        int $prixUnitaire,
        int $couvertsParJour,
        string $dateJourStr,
        string $dateDebutStr,
        string $dateFinStr
    ): int {
        $dateJour = DateTimeImmutable::createFromFormat('!Y-m-d', $dateJourStr);
        $debut = DateTimeImmutable::createFromFormat('!Y-m-d', $dateDebutStr);
        $fin = DateTimeImmutable::createFromFormat('!Y-m-d', $dateFinStr);

        if ($dateJour === false || $debut === false || $fin === false) {
            throw new InvalidArgumentException('Dates invalides pour le calcul du montant.');
        }

        $nbJours = (int) $debut->diff($fin)->format('%a') + 1;
        $repas = $couvertsParJour * $nbJours;

        $montant = $repas * $prixUnitaire;
        $ecart = (int) $dateJour->diff($debut)->format('%r%a');
        if ($ecart >= 2 && $ecart <= 4) {
            $montant += intdiv($montant, 10);
        }

        if ($repas >= 100) {
            $montant -= intdiv($montant, 10);
        }

        return intdiv($montant + 99, 100) * 100;
    }
}
