<?php

/**
 * Indique si une date d'expiration de carte « MM/AA » n'est pas encore passée.
 * Une carte reste valable jusqu'à la fin de son mois d'expiration : le mois en cours est accepté.
 * L'horloge est injectée ($today) pour pouvoir tester la règle à une date fixe.
 * Renvoie false si le format n'est pas MM/AA.
 */
function is_card_expiry_valid(string $mmYy, DateTimeImmutable $today): bool
{
    if (!preg_match('/^(0[1-9]|1[0-2])\/([0-9]{2})$/', $mmYy, $matches)) {
        return false;
    }

    $expiryMonth = (int) $matches[1];
    $expiryYear  = 2000 + (int) $matches[2];
    $currentYear  = (int) $today->format('Y');
    $currentMonth = (int) $today->format('n');

    if ($expiryYear !== $currentYear) {
        return $expiryYear > $currentYear;
    }
    return $expiryMonth >= $currentMonth;
}

/**
 * Construit le motif HTML `pattern` du champ MM/AA : le navigateur refuse une carte
 * expirée avant l'envoi, sans JavaScript.
 *
 * Le motif est calculé pour le mois courant et la plage d'années acceptée par le
 * formulaire (20-39). Il accepte exactement les valeurs que is_card_expiry_valid
 * accepte sur cette plage, et ne contient aucun antislash (les navigateurs récents
 * compilent `pattern` avec le drapeau `v`, plus strict).
 */
function card_expiry_html_pattern(DateTimeImmutable $today): string
{
    $month = (int) $today->format('n');
    $year2 = (int) $today->format('y');

    $months = static function (int $from, int $to): string {
        $list = [];
        for ($m = $from; $m <= $to; $m++) {
            $list[] = str_pad((string) $m, 2, '0', STR_PAD_LEFT);
        }
        return '(?:' . implode('|', $list) . ')';
    };

    $years = static function (int $from, int $to): string {
        $list = [];
        for ($y = $from; $y <= $to; $y++) {
            $list[] = str_pad((string) $y, 2, '0', STR_PAD_LEFT);
        }
        return '(?:' . implode('|', $list) . ')';
    };

    $parts = [];

    if ($year2 >= 20 && $year2 <= 39) {
        $parts[] = $months($month, 12) . '/' . str_pad((string) $year2, 2, '0', STR_PAD_LEFT);
    }

    $futureFrom = max($year2 + 1, 20);
    if ($futureFrom <= 39) {
        $parts[] = $months(1, 12) . '/' . $years($futureFrom, 39);
    }

    if ($parts === []) {
        // Aucune carte n'est plus acceptée (au-delà de la plage 20-39).
        return '(?!x)x';
    }

    return implode('|', $parts);
}
