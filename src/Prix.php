<?php

declare(strict_types=1);

namespace App;

use DateTime;

class Prix
{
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

      
        $nbJours = (int) $debut->diff($fin)->format('%a') + 1;
        $repas = $couverts * $nbJours;


        $base = $repas * $prixCouvert;
        $montant = $base;

        $ecart = (int) $jour->diff($debut)->format('%r%a');
        if ($ecart >= 2 && $ecart <= 4) {
            $montant = $montant + intdiv($base * 10, 100);
        }

        if ($repas >= 100) {
            $montant = $montant - intdiv($montant * 10, 100);
        }

        $montant = intdiv($montant + 99, 100) * 100;

        return $montant;
    }
}