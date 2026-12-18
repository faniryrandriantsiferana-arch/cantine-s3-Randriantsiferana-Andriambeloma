<?php

declare(strict_types=1);

namespace App;

use DateTime;
use PDO;

class Validation
{
    public static function r1(array $saisie, PDO $pdo): ?string
    {
        $longueur = mb_strlen(trim($saisie['client']));
        if ($longueur < 1 || $longueur > 40) {
            return 'R1 : le nom du client doit compter de 1 à 40 caractères.';
        }

        $couverts = $saisie['couverts'];
        if (preg_match('/^[0-9]+$/', $couverts) !== 1 || (int) $couverts < 1 || (int) $couverts > 50) {
            return 'R1 : le nombre de couverts doit être un entier de 1 à 50.';
        }


        $stmt = $pdo->prepare('SELECT COUNT(*) FROM menus WHERE code = :code');
        $stmt->execute([':code' => $saisie['menu']]);
        if ((int) $stmt->fetchColumn() === 0) {
            return 'R1 : ce menu n\'existe pas.';
        }

        return null;
    }


    public static function r2(array $saisie): ?string
    {
        $debut = self::dateValide($saisie['date_debut']);
        $fin = self::dateValide($saisie['date_fin']);

        if ($debut === null || $fin === null) {
            return 'R2 : les dates doivent être au format AAAA-MM-JJ et exister vraiment.';
        }
        if ($fin < $debut) {
            return 'R2 : la date de fin ne peut pas être avant la date de début.';
        }

        // +1 car le premier et le dernier jour comptent
        $duree = (int) $debut->diff($fin)->format('%a') + 1;
        if ($duree > 5) {
            return 'R2 : la réservation ne peut pas durer plus de 5 jours.';
        }

        return null;
    }

    private static function dateValide(string $texte): ?DateTime
    {
        $d = DateTime::createFromFormat('!Y-m-d', $texte);

        return ($d !== false && $d->format('Y-m-d') === $texte) ? $d : null;
    }
}