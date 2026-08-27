<?php

declare(strict_types=1);

require (__DIR__ . '/../../vendor/autoload.php');
require __DIR__ . '/autoload.php';

use App\Exception\BookingException;
use App\Repository\BookingRepository;
use App\Repository\FeatureRepository;
use App\Repository\RoomRepository;
use App\Repository\SettingsRepository;
use App\Service\BookingService;
use App\Service\CentralBankClient;
use App\Service\PricingCalculator;

header('Content-Type: application/json');

// Ensure the request method is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

if (empty($_ENV['ISLAND_USER']) || empty($_ENV['API_KEY'])) {
    error_log('process_booking.php: ISLAND_USER/API_KEY missing from environment.');
    http_response_code(500);
    echo json_encode(['error' => 'Booking is temporarily unavailable. Please try again later.']);
    exit;
}

$bookingService = new BookingService(
    new RoomRepository($database),
    new FeatureRepository($database),
    new SettingsRepository($database),
    new BookingRepository($database),
    new PricingCalculator(),
    new CentralBankClient($_ENV['ISLAND_USER'], $_ENV['API_KEY'])
);

$input = [
    'user_name' => trim((string) ($_POST['user_name'] ?? '')),
    'transfer_code' => trim((string) ($_POST['transfer_code'] ?? '')),
    'room_id' => (int) ($_POST['room_id'] ?? 0),
    'arrival_date' => (string) ($_POST['arrival_date'] ?? ''),
    'departure_date' => (string) ($_POST['departure_date'] ?? ''),
    'features' => (array) ($_POST['features'] ?? []),
];

try {
    echo json_encode($bookingService->createBooking($input));
} catch (BookingException $e) {
    // Expected, user-facing failure (validation, bank declined, ...) - its
    // message is safe to show to the client.
    http_response_code(422);
    echo json_encode(['error' => $e->getMessage()]);
} catch (\Throwable $e) {
    // Unexpected failure - never leak internal exception details to the client.
    error_log('process_booking.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Something went wrong while processing your booking. Please try again.']);
}
