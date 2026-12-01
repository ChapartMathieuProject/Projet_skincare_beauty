<?php

use PHPUnit\Framework\TestCase;

class PaymentValidationTest extends TestCase
{
    private DateTimeImmutable $today;

    protected function setUp(): void
    {
        // Horloge figée : 27 novembre 2026
        $this->today = new DateTimeImmutable('2026-11-27 12:00:00', new DateTimeZone('Europe/Paris'));
    }

    public function testMoisEnCoursAccepte(): void
    {
        $this->assertTrue(is_card_expiry_valid('11/26', $this->today), 'La carte reste valable jusqu\'à la fin du mois');
    }

    public function testMoisPasseDeLAnneeEnCoursRefuse(): void
    {
        $this->assertFalse(is_card_expiry_valid('10/26', $this->today));
    }

    public function testAnneeSuivanteAcceptee(): void
    {
        $this->assertTrue(is_card_expiry_valid('01/27', $this->today));
    }

    public function testAnneePasseeRefusee(): void
    {
        $this->assertFalse(is_card_expiry_valid('12/25', $this->today));
    }

    public function testDernierJourDuMoisAccepteEtPremierJourDuMoisSuivantRefuse(): void
    {
        $lastDay  = new DateTimeImmutable('2026-11-30 23:59:59', new DateTimeZone('Europe/Paris'));
        $nextDay  = new DateTimeImmutable('2026-12-01 00:00:00', new DateTimeZone('Europe/Paris'));

        $this->assertTrue(is_card_expiry_valid('11/26', $lastDay));
        $this->assertFalse(is_card_expiry_valid('11/26', $nextDay));
    }

    public function testFormatInvalideRefuse(): void
    {
        $this->assertFalse(is_card_expiry_valid('13/27', $this->today));
        $this->assertFalse(is_card_expiry_valid('1/27', $this->today));
        $this->assertFalse(is_card_expiry_valid('', $this->today));
    }

    /**
     * Pour trois dates fixes, le motif HTML accepte exactement les 240 valeurs
     * 01/20 → 12/39 que is_card_expiry_valid accepte (refus serveur et refus
     * navigateur doivent dire la même chose).
     */
    public function testMotifHtmlAccepteExactementLesCartesNonExpirees(): void
    {
        $dates = [
            new DateTimeImmutable('2026-01-15 12:00:00', new DateTimeZone('Europe/Paris')),
            new DateTimeImmutable('2026-12-15 12:00:00', new DateTimeZone('Europe/Paris')),
            new DateTimeImmutable('2039-06-15 12:00:00', new DateTimeZone('Europe/Paris')),
        ];

        foreach ($dates as $today) {
            $pattern = card_expiry_html_pattern($today);
            $regex   = '~^(?:' . $pattern . ')$~';

            for ($year = 20; $year <= 39; $year++) {
                for ($month = 1; $month <= 12; $month++) {
                    $value = sprintf('%02d/%02d', $month, $year);
                    $this->assertSame(
                        is_card_expiry_valid($value, $today),
                        preg_match($regex, $value) === 1,
                        sprintf('%s / %s / %s', $today->format('Y-m-d'), $value, $pattern)
                    );
                }
            }
        }
    }
}
