<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;
use App\Validation;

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

// T1 : enregistrement d'une réservation.
Flight::route('POST /reserver', function () {
    $donnees = Flight::request()->data->getData();

    // 1. Lire les champs du formulaire ('' si le champ est absent)
    $saisie = [
        'client' => $donnees['client'] ?? '',
        'menu' => $donnees['menu'] ?? '',
        'couverts' => $donnees['couverts'] ?? '',
        'date_debut' => $donnees['date_debut'] ?? '',
        'date_fin' => $donnees['date_fin'] ?? '',
    ];
    $dateJour = $donnees['date_jour'] ?? '2026-03-02';

    // 2. Contrôles, dans l'ordre : R1, puis R2 (R3 et R4 seront ajoutés par B)
    $pdo = Database::connexion();

    $erreur = Validation::verifierR1($saisie, $pdo);
    if ($erreur === null) {
        $erreur = Validation::verifierR2($saisie);
    }
    if ($erreur !== null) {
        afficher($erreur, 'erreur', $saisie, $dateJour);
        return;   // on s'arrête ici : rien n'est enregistré
    }

    // 3. Enregistrement (montant = 0 pour l'instant)
    $stmt = $pdo->prepare(
        'INSERT INTO reservations
            (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
         VALUES
            (:client, :menu, :couverts, :date_debut, :date_fin, 0, :statut, :date_reservation)'
    );
    $stmt->execute([
        ':client' => trim($saisie['client']),
        ':menu' => $saisie['menu'],
        ':couverts' => (int) $saisie['couverts'],
        ':date_debut' => $saisie['date_debut'],
        ':date_fin' => $saisie['date_fin'],
        ':statut' => 'confirmee',
        ':date_reservation' => $dateJour,
    ]);

    // 4. Réafficher la page avec un message de succès
    afficher('Réservation enregistrée.', 'succes', [], $dateJour);
});

Flight::start();
