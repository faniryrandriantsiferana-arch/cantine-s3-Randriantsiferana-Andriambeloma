<?php

declare(strict_types=1);

namespace App;

use DateTime;
use PDO;

class Disponibilite
{
    /** R3 : le premier jour doit tomber au moins 2 jours après la date du jour. */
    public static function r3(array $saisie, string $dateJour): ?string
    {
        $jour = DateTime::createFromFormat('!Y-m-d', $dateJour);
        $debut = DateTime::createFromFormat('!Y-m-d', $saisie['date_debut']);

        if ($jour === false || $debut === false) {
            return 'R3 : la date du jour ou la date de début est invalide.';
        }

        // Écart en jours (négatif si le début est avant la date du jour)
        $ecart = (int) $jour->diff($debut)->format('%r%a');

        if ($ecart < 2) {
            return 'R3 : le premier jour doit être au moins 2 jours après la date du jour.';
        }

        return null;
    }

    /** R4 : pour chaque jour de la période, déjà réservé + demandé <= 120. */
    public static function r4(array $saisie, PDO $pdo): ?string
    {
        $jour = new DateTime($saisie['date_debut']);
        $fin = new DateTime($saisie['date_fin']);
        $demandes = (int) $saisie['couverts'];

        $stmt = $pdo->prepare(
            'SELECT COALESCE(SUM(couverts), 0)
             FROM reservations
             WHERE statut = \'confirmee\'
               AND date_debut <= :jour_a
               AND date_fin >= :jour_b'
        );

        while ($jour <= $fin) {
            $texte = $jour->format('Y-m-d');
            $stmt->execute([':jour_a' => $texte, ':jour_b' => $texte]);
            $dejaReserves = (int) $stmt->fetchColumn();

            if ($dejaReserves + $demandes > 120) {
                return 'R4 : plus assez de places le ' . $texte . ' (maximum 120 couverts par jour).';
            }

            $jour->modify('+1 day');
        }

        return null;
    }
}