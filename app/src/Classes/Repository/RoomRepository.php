<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

/**
 * Data access for the `rooms` table.
 */
class RoomRepository
{
    public function __construct(private PDO $db)
    {
    }

    public function all(): array
    {
        return $this->db->query('SELECT * FROM rooms')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function find(int $roomId): ?array
    {
        $stmt = $this->db->prepare('SELECT id, room_number, type, price FROM rooms WHERE id = :id');
        $stmt->execute([':id' => $roomId]);
        $room = $stmt->fetch(PDO::FETCH_ASSOC);

        return $room === false ? null : $room;
    }

    public function updatePrice(int $roomId, float $price): void
    {
        $stmt = $this->db->prepare('UPDATE rooms SET price = ? WHERE id = ?');
        $stmt->execute([$price, $roomId]);
    }
}
