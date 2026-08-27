<?php

declare(strict_types=1);

namespace App\Service;

use App\Exception\BookingException;
use App\Repository\BookingRepository;
use App\Repository\FeatureRepository;
use App\Repository\RoomRepository;
use App\Repository\SettingsRepository;
use DateTime;
use Exception;
use Throwable;

/**
 * Coordinates validation, pricing, payment and persistence for creating a
 * new booking. This replaces the ~230 lines that used to live directly in
 * process_booking.php.
 */
class BookingService
{
    public function __construct(
        private RoomRepository $rooms,
        private FeatureRepository $features,
        private SettingsRepository $settings,
        private BookingRepository $bookings,
        private PricingCalculator $pricing,
        private CentralBankClient $bank
    ) {
    }

    /**
     * @param array{user_name:string,transfer_code:string,room_id:int,arrival_date:string,departure_date:string,features:array} $input
     * @throws BookingException for any expected/user-facing failure.
     */
    public function createBooking(array $input): array
    {
        $userName = $input['user_name'];
        $transferCode = $input['transfer_code'];
        $roomId = $input['room_id'];
        $arrivalDate = $input['arrival_date'];
        $departureDate = $input['departure_date'];

        // Only keep scalar, de-duplicated feature IDs - a crafted nested
        // array or a repeated checkbox value must not double-count a feature.
        $selectedFeatureIds = array_values(array_unique(array_map(
            'intval',
            array_filter($input['features'], 'is_scalar')
        )));

        if ($roomId <= 0 || $arrivalDate === '' || $departureDate === '' || $transferCode === '' || $userName === '') {
            throw new BookingException('Missing required fields.');
        }

        if ($this->bookings->hasOverlap($roomId, $arrivalDate, $departureDate)) {
            throw new BookingException('Room is already booked for these dates.');
        }

        $room = $this->rooms->find($roomId);
        if ($room === null) {
            throw new BookingException('Invalid room selected.');
        }

        try {
            $arrival = new DateTime($arrivalDate);
            $departure = new DateTime($departureDate);
        } catch (Exception $e) {
            throw new BookingException('Invalid arrival or departure date.', 0, $e);
        }

        if ($arrival >= $departure) {
            throw new BookingException('Departure date must be after arrival date.');
        }

        $nights = $this->pricing->nightsBetween($arrival, $departure);
        $roomCost = $this->pricing->roomCost((float) $room['price'], $nights);

        $featureRows = $this->features->findByIds($selectedFeatureIds);
        $featuresCost = $this->pricing->featuresCost($featureRows);
        $featuresForReceipt = array_map(
            static fn (array $feature): array => [
                'activity' => strtolower(trim((string) $feature['activity_name'])),
                'tier' => strtolower(trim((string) $feature['tier_name'])),
            ],
            $featureRows
        );

        $totalCost = $roomCost + $featuresCost;

        // One row covers both settings we need, instead of two separate queries.
        $settings = $this->settings->get();
        $discountPercent = (int) ($settings['discount_percent'] ?? 0);
        $starRating = (int) ($settings['hotel_stars'] ?? 0);

        $discount = 0.0;
        if ($this->bookings->countByUserName($userName) > 0) {
            $discount = $this->pricing->loyaltyDiscount($totalCost, $discountPercent);
            $totalCost -= $discount;
        }

        // Avoid floating-point artifacts (e.g. 19.999999999999996) leaking
        // into the persisted totals and the receipt text below.
        $totalCost = round($totalCost, 2);
        $discount = round($discount, 2);

        // Charge the guest before persisting the booking, same order as before.
        $this->bank->deposit($transferCode, $totalCost);

        $bookingId = $this->persistBooking([
            'room_id' => $roomId,
            'user_name' => $userName,
            'arrival_date' => $arrivalDate,
            'departure_date' => $departureDate,
            'total_cost' => $totalCost,
            'transfer_code' => $transferCode,
            'discount_amount' => $discount,
        ], $selectedFeatureIds, $transferCode);

        $receiptStatus = $this->bank->sendReceipt([
            'guest_name' => $userName,
            'arrival_date' => $arrivalDate,
            'departure_date' => $departureDate,
            'features_used' => $featuresForReceipt,
            'star_rating' => $starRating,
        ]);

        return [
            'success' => true,
            'message' => 'Booking and Receipt confirmed!',
            'bookingId' => $bookingId,
            'totalCost' => $totalCost,
            'star_rating' => $starRating,
            'discountApplied' => $discount > 0 ? 'You saved $' . $discount . '!' : 'No discount applied',
            'features' => $featuresForReceipt,
            'receipt_status' => $receiptStatus,
        ];
    }

    /**
     * Saves the booking and its features as a single unit. The guest has
     * already been charged by this point, so a failure here must never be
     * silently swallowed - it's logged with the transfer code so the
     * booking can be completed manually, and the guest is told what
     * happened rather than being shown a raw database error.
     */
    private function persistBooking(array $booking, array $selectedFeatureIds, string $transferCode): int
    {
        try {
            return $this->bookings->createWithFeatures($booking, $selectedFeatureIds);
        } catch (Throwable $e) {
            error_log(sprintf(
                'Booking insert failed after successful payment (transfer code %s): %s',
                $transferCode,
                $e->getMessage()
            ));

            throw new BookingException(
                'Your payment was processed, but we could not save your booking. '
                . 'Please contact us with your transfer code so we can complete it manually.',
                0,
                $e
            );
        }
    }
}
