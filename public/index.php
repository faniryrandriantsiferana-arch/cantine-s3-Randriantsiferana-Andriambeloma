<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;
use App\Validation;
use App\Disponibilite;
use App\Prix;











Flight::set('flight.views.path', __DIR__ . '/../views');


Flight::route('GET /', function () {
    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => null,        
        'type' => 'succes',       
        'saisie' => [],           
        'dateJour' => '2026-03-02',
    ]);
});


function afficherAccueil(string $message, string $type, array $saisie, string $dateJour): void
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

Flight::route('POST /reserver', function () {
    $donnees = Flight::request()->data->getData();

    $client = '';
    if (isset($donnees['client'])) {
        $client = (string) $donnees['client'];
    }

    $menu = '';
    if (isset($donnees['menu'])) {
        $menu = (string) $donnees['menu'];
    }

    $couverts = '';
    if (isset($donnees['couverts'])) {
        $couverts = (string) $donnees['couverts'];
    }

    $dateDebut = '';
    if (isset($donnees['date_debut'])) {
        $dateDebut = (string) $donnees['date_debut'];
    }

    $dateFin = '';
    if (isset($donnees['date_fin'])) {
        $dateFin = (string) $donnees['date_fin'];
    }

    
    $dateJour = '2026-03-02';
    if (isset($donnees['date_jour'])) {
        $dateJour = (string) $donnees['date_jour'];
    }

    $saisie = [
        'client'     => $client,
        'menu'       => $menu,
        'couverts'   => $couverts,
        'date_debut' => $dateDebut,
        'date_fin'   => $dateFin,
    ];

    $pdo = Database::connexion();



    $erreur = Validation::r1($saisie, $pdo);
    if ($erreur !== null) {
        afficherAccueil($erreur, 'erreur', $saisie, $dateJour);
        return;
    }


    $erreur = Validation::r2($saisie);
    if ($erreur !== null) {
        afficherAccueil($erreur, 'erreur', $saisie, $dateJour);
        return;
    }
    $erreur = Disponibilite::r3($saisie, $dateJour);
    if ($erreur !== null) {
        afficherAccueil($erreur, 'erreur', $saisie, $dateJour);
        return;
    }

    $erreur = Disponibilite::r4($saisie, $pdo);
    if ($erreur !== null) {
        afficherAccueil($erreur, 'erreur', $saisie, $dateJour);
        return;
    }

    $stmtPrix = $pdo->prepare('SELECT prix FROM menus WHERE code = :code');
    $stmtPrix->execute([':code' => $saisie['menu']]);
    $prixCouvert = (int) $stmtPrix->fetchColumn();

    $montant = Prix::calculer(
        $prixCouvert,
        (int) $saisie['couverts'],
        $saisie['date_debut'],
        $saisie['date_fin'],
        $dateJour
    );


    $stmt = $pdo->prepare(
        'INSERT INTO reservations
            (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
         VALUES
            (:client, :menu, :couverts, :date_debut, :date_fin, :montant, :statut, :date_reservation)'
    );
    $stmt->execute([
        ':client'           => trim($saisie['client']),
        ':menu'             => $saisie['menu'],
        ':couverts'         => (int) $saisie['couverts'],
        ':date_debut'       => $saisie['date_debut'],
        ':date_fin'         => $saisie['date_fin'],
        ':montant'          => $montant,
        ':statut'           => 'confirmee',
        ':date_reservation' => $dateJour,
    ]);

    afficherAccueil('Reservation n° ' . $pdo->lastInsertId() . ' enregistree. Montant : ' . number_format($montant, 0, '', ' ') . ' Ar.', 'succes', [], $dateJour);
});

Flight::start();