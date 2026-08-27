<?php

declare(strict_types=1);

require (__DIR__ . '/autoload.php');
require (__DIR__ . '/../../views/header.php');

use App\Repository\FeatureRepository;
use App\Repository\RoomRepository;
use App\Repository\SettingsRepository;

$roomRepository = new RoomRepository($database);
$settingsRepository = new SettingsRepository($database);
$featureRepository = new FeatureRepository($database);

$rooms = $roomRepository->all();
$discountPercent = $settingsRepository->getDiscountPercent();

// Fetch active features grouped by their activity name
$groupedFeatures = $featureRepository->activeGroupedByActivity();

$selectedRoomId = (int) ($_GET['room_id'] ?? 1);
?>

<main class="booking-container">
    <section class="booking-section">
        <h2>Book a room</h2>

        <form action="./app/src/process_booking.php" method="POST" class="booking-form">
            <div class="form-group">
                    <label for="user_name">Name (UserID):</label>
                    <input type="text" id="user_name" name="user_name" required placeholder="John">
                </div>

                <div class="form-group">
                    <label for="transfer_code">Transfer Code:</label>
                    <input type="text" id="transfer_code" name="transfer_code" required placeholder="XXXXXXXX-XXXX-XXXX-XXXX-XXXXXXXXXXXX">
                </div>

                <div class="form-group">
                    <label for="room_id">Select Room:</label>
                    <select name="room_id" id="room_id" required>
                        <?php foreach ($rooms as $room): ?>
                            <option value="<?= (int) $room['id']; ?>" data-price="<?= (float) $room['price']; ?>" <?= (int) $room['id'] === $selectedRoomId ? 'selected' : ''; ?>>
                                <?= htmlspecialchars($room['type']); ?> ($<?= (float) $room['price']; ?>/night)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="date-inputs">
                    <div class="form-group">
                        <label for="arrival-<?= $selectedRoomId; ?>">Arrival Date (15:00)</label>
                        <input type="date" id="arrival-<?= $selectedRoomId; ?>" name="arrival_date" required min="2026-01-01" max="2026-01-30">
                    </div>

                    <div class="form-group">
                        <label for="departure-<?= $selectedRoomId; ?>">Departure Date (11:00)</label>
                        <input type="date" id="departure-<?= $selectedRoomId; ?>" name="departure_date" required min="2026-01-02" max="2026-01-31">
                    </div>
                </div>

                <div class="features-selection">
                    <h3>Extra Features</h3>

                    <?php foreach ($groupedFeatures as $activityName => $features): ?>
                        <div class="activity-group">
                            <h4><?= ucfirst(htmlspecialchars($activityName)); ?></h4>

                            <?php foreach ($features as $feature): ?>
                                <div class="feature-item">
                                    <input type="checkbox"
                                        name="features[]"
                                        class="feature-checkbox"
                                        id="feat-<?= (int) $feature['id']; ?>"
                                        value="<?= (int) $feature['id']; ?>"
                                        data-price="<?= (float) $feature['price']; ?>">
                                    <label for="feat-<?= (int) $feature['id']; ?>">
                                        <?= htmlspecialchars($feature['name']); ?>
                                        (+$<?= (float) $feature['price']; ?>)
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="loyalty">
                    <p class="peragraph">Returning guests automatically receive a <br> <strong><?= (int) $discountPercent; ?>% loyalty discount</strong> on their entire booking!</p>
                    <small>Simply use the same name you used for your previous stay.</small>
                </div>
                <div class="summary-box">
                    <div id="booking-summary">
                        <p>Total Cost: <span id="display-total">$0</span></p>
                    </div>
                    <button type="submit" class="complete-button">Complete Booking</button>
                </div>
        </form>
    </section>

    <section class="rooms-booking">
        <h2>Room Availability - January 2026</h2>
        <?php
        // Reuse the rooms already fetched above instead of a hardcoded
        // id => name map, so this stays in sync with the admin dashboard.
        $roomNames = array_column($rooms, 'type', 'id');

        foreach ($roomNames as $roomId => $roomName): ?>
            <div class="room">
                <h3><?= htmlspecialchars(ucfirst($roomName)) ?></h3>
                <?php include __DIR__ . '/../../views/calendar.php'; ?>
            </div>
            <?php endforeach; ?>
    </section>

</main>
<?php require (__DIR__ . '/../../views/footer.php'); ?>
