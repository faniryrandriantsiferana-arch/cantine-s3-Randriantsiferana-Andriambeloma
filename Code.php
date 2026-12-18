<?php

declare(strict_types=1);

namespace App;

use DateTime;

class Prix
{
    /** Calcule le montant : base, puis majoration, puis remise, puis arrondi. */
    public static function calculer(
        int $prixCouvert,
        int $couverts,
        string $dateDebut,
        string $dateFin,
        string $dateJour
    ): int {
        $debut = DateTime::createFromFormat('!Y-m-d', $dateDebut);
        $fin = DateTime::createFromFormat('!Y-m-d', $dateFin);
        $jour = DateTime::createFromFormat('!Y-m-d', $dateJour);

        // Repas = couverts par jour x nombre de jours (premier et dernier jour compris)
        $nbJours = (int) $debut->diff($fin)->format('%a') + 1;
        $repas = $couverts * $nbJours;

        // R5 : prix de base
        $base = $repas * $prixCouvert;
        $montant = $base;

        // R5 : majoration de 10 % du prix de base si l'écart est de 2 à 4 jours
        $ecart = (int) $jour->diff($debut)->format('%r%a');
        if ($ecart >= 2 && $ecart <= 4) {
            $montant = $montant + intdiv($base * 10, 100);
        }

        // R6 : remise de 10 % du montant obtenu après la majoration
        if ($repas >= 100) {
            $montant = $montant - intdiv($montant * 10, 100);
        }

        // R7 : arrondi à la centaine d'Ariary supérieure (4950 -> 5000, 5000 -> 5000, 5001 -> 5100)
        $montant = intdiv($montant + 99, 100) * 100;

        return $montant;
    }
}











use App\Prix;















    // Calcul du montant (R5, R6, R7)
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




















             VALUES
            (:client, :menu, :couverts, :date_debut, :date_fin, :montant, :statut, :date_reservation)'














                    ':montant'          => $montant,















                        afficherAccueil(
        'Reservation n° ' . $pdo->lastInsertId() . ' enregistree. Montant : ' . number_format($montant, 0, '', ' ') . ' Ar.',
        'succes',
        [],
        $dateJour
    );