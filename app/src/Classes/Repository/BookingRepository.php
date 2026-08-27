<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;
use RuntimeException;
use Throwable;

/**
 * Data access for `bookings` and `booking_features`.
 */
class BookingRepository
{
    public function __construct(private PDO $db)
    {
    }

    public function hasOverlap(int $roomId, string $arrivalDate, string $departureDate): bool
    {
        $stmt = $this->db->prepare('
            SELECT id FROM bookings
            WHERE room_id = :room_id
            AND (
                (arrival_date < :departure_date) AND
                (departure_date > :arrival_date)
            )
        ');

        $stmt->execute([
            ':room_id' => $roomId,
            ':arrival_date' => $arrivalDate,
            ':departure_date' => $departureDate,
        ]);

        return (bool) $stmt->fetch();
    }

    public function countByUserName(string $userName): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM bookings WHERE user_name = :user_name');
        $stmt->execute([':user_name' => $userName]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * @param array{room_id:int,user_name:string,arrival_date:string,departure_date:string,total_cost:float,transfer_code:string,discount_amount:float} $booking
     */
    public function create(array $booking): int
    {
        $stmt = $this->db->prepare('
            INSERT INTO bookings (room_id, user_name, arrival_date, departure_date, total_cost, transfer_code, discount_amount)
            VALUES (:room_id, :user_name, :arrival_date, :departure_date, :total_cost, :transfer_code, :discount_amount)
        ');

        $stmt->execute([
            ':room_id' => $booking['room_id'],
            ':user_name' => $booking['user_name'],
            ':arrival_date' => $booking['arrival_date'],
            ':departure_date' => $booking['departure_date'],
            ':total_cost' => $booking['total_cost'],
            ':transfer_code' => $booking['transfer_code'],
            ':discount_amount' => $booking['discount_amount'],
        ]);

        $bookingId = (int) $this->db->lastInsertId();

        if ($bookingId === 0) {
            throw new RuntimeException('Could not retrieve booking ID from database.');
        }

        return $bookingId;
    }

    public function addFeature(int $bookingId, int $featureId): void
    {
        $stmt = $this->db->prepare('
            INSERT INTO booking_features (booking_id, feature_id)
            VALUES (:booking_id, :feature_id)
        ');

        $stmt->execute([
            ':booking_id' => $bookingId,
            ':feature_id' => $featureId,
        ]);
    }

    /**
     * Creates the booking and its feature rows as a single atomic unit, so
     * a failure partway through the feature inserts can never leave a
     * booking persisted with only some of its paid-for features attached.
     *
     * @param array{room_id:int,user_name:string,arrival_date:string,departure_date:string,total_cost:float,transfer_code:string,discount_amount:float} $booking
     * @param int[] $featureIds
     */
    public function createWithFeatures(array $booking, array $featureIds): int
    {
        $this->db->beginTransaction();

        try {
            $bookingId = $this->create($booking);

            foreach ($featureIds as $featureId) {
                $this->addFeature($bookingId, $featureId);
            }

            $this->db->commit();

            return $bookingId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }
}
