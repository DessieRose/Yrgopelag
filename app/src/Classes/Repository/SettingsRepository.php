<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

/**
 * Data access for the single-row `settings` table (hotel stars & the
 * recurring-customer loyalty discount).
 */
class SettingsRepository
{
    public function __construct(private PDO $db)
    {
    }

    public function get(): array
    {
        $stmt = $this->db->query('SELECT * FROM settings WHERE id = 1');

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    public function getDiscountPercent(): float
    {
        $stmt = $this->db->query('SELECT discount_percent FROM settings WHERE id = 1');

        return (float) $stmt->fetchColumn();
    }

    public function getHotelStars(): int
    {
        $stmt = $this->db->query('SELECT hotel_stars FROM settings WHERE id = 1');

        return (int) $stmt->fetchColumn();
    }

    public function update(int $hotelStars, int $discountPercent): void
    {
        $stmt = $this->db->prepare('UPDATE settings SET hotel_stars = ?, discount_percent = ? WHERE id = 1');
        $stmt->execute([$hotelStars, $discountPercent]);
    }
}
