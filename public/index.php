<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../src/Validation.php';
require_once __DIR__ . '/../src/Disponibilite.php';
require_once __DIR__ . '/../src/Tarification.php';

use App\Database;
use App\Validation;
use App\Disponibilite;
use App\Tarification;
use App\Annulation;
use App\Chevauchement;

Flight::set('flight.views.path', __DIR__ . '/../views');

// Réaffiche la page d'accueil avec un message (ou sans).
function afficher(?string $message, string $type, array $saisie, string $dateJour): void
{
    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => $message,
        'type' => $type,
        'saisie' => $saisie,
        'dateJour' => $dateJour,
    ]);
}

// Page d'accueil : formulaire de réservation et liste des réservations.
Flight::route('GET /', function () {
    afficher(null, 'succes', [], '2026-03-02');
});

// Route de réservation : R1 -> R2 -> R3 -> R4 -> (B1) -> calcul R5/R6/R7 -> INSERT.
Flight::route('POST /reserver', function () {
    $donnees = Flight::request()->data->getData();

    // 1. Lire les champs du formulaire ('' si le champ est absent)
    $saisie = [
        'client' => (string) ($donnees['client'] ?? ''),
        'menu' => (string) ($donnees['menu'] ?? ''),
        'couverts' => (string) ($donnees['couverts'] ?? ''),
        'date_debut' => (string) ($donnees['date_debut'] ?? ''),
        'date_fin' => (string) ($donnees['date_fin'] ?? ''),
    ];
    $dateJour = trim((string) ($donnees['date_jour'] ?? '2026-03-02'));
    $dateDebut = trim($saisie['date_debut']);
    $dateFin = trim($saisie['date_fin']);
    $couvertsRaw = trim($saisie['couverts']);

    $pdo = Database::connexion();

    // 2. R1 puis R2
    $erreur = Validation::verifierR1($saisie, $pdo);
    if ($erreur === null) {
        $erreur = Validation::verifierR2($saisie);
    }
    if ($erreur !== null) {
        afficher($erreur, 'erreur', $saisie, $dateJour);
        return;
    }

    // 3. R3 : délai minimum de 2 jours après la date du jour
    $erreur = Disponibilite::verifierDelai($dateJour, $dateDebut);
    if ($erreur !== null) {
        afficher($erreur, 'erreur', $saisie, $dateJour);
        return;
    }

    // 4. R4 : disponibilité quotidienne (<= 120 couverts, hors réservations annulées)
    $couverts = (int) $couvertsRaw;
    $erreur = Disponibilite::verifierDisponibilite($pdo, $dateDebut, $dateFin, $couverts);
    if ($erreur !== null) {
        afficher($erreur, 'erreur', $saisie, $dateJour);
        return;
    }

        // B1 : pas de chevauchement pour un même client (après R4)
    $erreur = Chevauchement::verifierB1($saisie, $pdo);
    if ($erreur !== null) {
        afficher($erreur, 'erreur', $saisie, $dateJour);
        return;
    }


    // 5. Calcul du montant (R5, R6, R7) en division entière
    $stmtMenu = $pdo->prepare('SELECT prix FROM menus WHERE code = :code');
    $stmtMenu->execute([':code' => $saisie['menu']]);
    $prixUnitaire = (int) $stmtMenu->fetchColumn();

    $montant = Tarification::calculerMontant(
        $prixUnitaire,
        $couverts,
        $dateJour,
        $dateDebut,
        $dateFin
    );

    // 6. Enregistrement
    $stmt = $pdo->prepare(
        'INSERT INTO reservations
            (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
         VALUES
            (:client, :menu, :couverts, :date_debut, :date_fin, :montant, :statut, :date_reservation)'
    );
    $stmt->execute([
        ':client' => trim($saisie['client']),
        ':menu' => $saisie['menu'],
        ':couverts' => $couverts,
        ':date_debut' => $dateDebut,
        ':date_fin' => $dateFin,
        ':montant' => $montant,
        ':statut' => 'confirmee',
        ':date_reservation' => $dateJour,
    ]);

    // 7. Réafficher la page avec le montant dans le message de succès
    $montantFormate = number_format($montant, 0, '', ' ') . ' Ar';
    afficher("Réservation enregistrée — montant : {$montantFormate}.", 'succes', [], $dateJour);
});

// T6 : annulation d'une réservation (R8).
Flight::route('POST /annuler/@id', function (string $id) {
    $donnees = Flight::request()->data->getData();
    $dateJour = $donnees['date_jour'] ?? '2026-03-02';

    $resultat = Annulation::annuler(Database::connexion(), $id, $dateJour);

    afficher($resultat['message'], $resultat['type'], [], $dateJour);
});

Flight::start();
