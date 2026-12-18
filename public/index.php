<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../src/Disponibilite.php';

use App\Database;
use App\Disponibilite;
use App\Validation;
use App\Annulation;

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

    // 2. Contrôles R1 et R2 : à ajouter par A (T2).

    // R3 : délai minimum de 2 jours après la date du jour
    $erreur = Disponibilite::verifierDelai($dateJour, $dateDebut);
    if ($erreur !== null) {
        afficher($erreur, 'erreur', $saisie, $dateJour);
        return;
    }

    // R4 : disponibilité quotidienne (<= 120 couverts, hors réservations annulées)
    $pdo = Database::connexion();
    $couverts = filter_var($couvertsRaw, FILTER_VALIDATE_INT) !== false
        ? (int) $couvertsRaw
        : (int) $couvertsRaw; // provisoire tant que R1 de A n'est pas branchée

    $erreur = Disponibilite::verifierDisponibilite($pdo, $dateDebut, $dateFin, $couverts);
    if ($erreur !== null) {
        afficher($erreur, 'erreur', $saisie, $dateJour);
        return;
    }

    // Emplacement réservé pour le bonus B1 (après R4, avant l'enregistrement).

    // 3. Enregistrement (montant = 0 pour l'instant ; remplacé en T5 par Tarification)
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
        ':date_debut' => $dateDebut,
        ':date_fin' => $dateFin,
        ':statut' => 'confirmee',
        ':date_reservation' => $dateJour,
    ]);

    // 4. Réafficher la page avec un message de succès
    afficher('Réservation enregistrée.', 'succes', [], $dateJour);
});

// T6 : annulation d'une réservation (R8).
Flight::route('POST /annuler/@id', function (string $id) {
    $donnees = Flight::request()->data->getData();
    $dateJour = $donnees['date_jour'] ?? '2026-03-02';

    $resultat = Annulation::annuler(Database::connexion(), $id, $dateJour);

    afficher($resultat['message'], $resultat['type'], [], $dateJour);
});

Flight::start();
