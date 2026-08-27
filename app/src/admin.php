<?php

declare(strict_types=1);

session_start();

require (__DIR__ . '/autoload.php');

use App\Auth;
use App\Repository\FeatureRepository;
use App\Repository\RoomRepository;
use App\Repository\SettingsRepository;

Auth::requireLogin('login.php');

require (__DIR__ . '/../../views/header.php');

$settingsRepository = new SettingsRepository($database);
$roomRepository = new RoomRepository($database);
$featureRepository = new FeatureRepository($database);

// Handle Form Submission (POST)
$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $message = "Your session expired. Please try again.";
    } else {
        try {
            $database->beginTransaction();

            // Update General Settings (Stars & Discount)
            // Clamp to the same ranges advertised by the form's min/max attributes.
            $stars = max(1, min(5, (int) ($_POST['hotel_stars'] ?? 0)));
            $discount = max(0, min(100, (int) ($_POST['discount_percent'] ?? 0)));
            $settingsRepository->update($stars, $discount);

            // Update Room Prices (never allow a negative price)
            foreach ($_POST['room_prices'] ?? [] as $roomId => $price) {
                $roomRepository->updatePrice((int) $roomId, max(0.0, (float) $price));
            }

            // Update Features (Active Status)
            // First, set all to inactive, then strictly enable the checked ones
            $featureRepository->deactivateAll();
            foreach ($_POST['active_features'] ?? [] as $featureId) {
                $featureRepository->activate((int) $featureId);
            }

            $database->commit();
            $message = "Settings saved successfully!";
        } catch (Throwable $e) {
            if ($database->inTransaction()) {
                $database->rollBack();
            }
            error_log('admin.php: failed to save settings: ' . $e->getMessage());
            $message = "Error saving settings. Please try again.";
        }
    }
}

// Fetch Data to Display
$settings = $settingsRepository->get();
$rooms = $roomRepository->all();
$features = $featureRepository->all();

?>

<main class="admin-container">
    <h1>Admin Dashboard</h1>

    <?php if ($message): ?>
        <div class="alert"><?= htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <form action="admin.php" method="POST" class="admin-form">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Auth::csrfToken()); ?>">

        <section class="admin-section">
            <h2>General Hotel Settings</h2>
            <div class="form-group">
                <label for="stars">Hotel Stars (1-5):</label>
                <input type="number" id="stars" name="hotel_stars"
                       value="<?= (int) ($settings['hotel_stars'] ?? 0); ?>" min="1" max="5">
            </div>

            <div class="form-group">
                <label for="discount">Recurring Customer Discount (%):</label>
                <input type="number" id="discount" name="discount_percent"
                       value="<?= (int) ($settings['discount_percent'] ?? 0); ?>" min="0" max="100">
            </div>
        </section>

        <section class="admin-section">
            <h2>Room Prices</h2>
            <div class="grid-3">
                <?php foreach ($rooms as $room): ?>
                    <div class="room-card">
                        <h4><?= htmlspecialchars($room['type']); ?></h4>
                        <label>Price per night ($):</label>
                        <input type="number"
                               name="room_prices[<?= (int) $room['id']; ?>]"
                               value="<?= htmlspecialchars((string) $room['price']); ?>"
                               step="0.01">
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="admin-section">
            <h2>Manage Features</h2>
            <p class="peragraph">Uncheck a box to disable the feature on the booking page.</p>
            <div class="features-list">
                <?php foreach ($features as $feature): ?>
                    <div class="feature-item">
                        <input type="checkbox"
                               id="feat_<?= (int) $feature['id']; ?>"
                               name="active_features[]"
                               value="<?= (int) $feature['id']; ?>"
                               <?= $feature['active'] ? 'checked' : ''; ?>>
                        <label for="feat_<?= (int) $feature['id']; ?>">
                            <?= htmlspecialchars($feature['name']); ?> ($<?= htmlspecialchars((string) $feature['price']); ?>)
                        </label>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <button type="submit" class="save-btn">Save Changes</button>
    </form>
</main>

<style>
    .admin-container { max-width: 800px; margin: 2rem auto; padding: 1rem; }
    .admin-section { background: #f4f4f4; padding: 1.5rem; margin-bottom: 2rem; border-radius: 8px; }
    .grid-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem; }
    .room-card { background: white; padding: 1rem; border-radius: 4px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
    .features-list { display: grid; grid-template-columns: repeat(2, 1fr); gap: 0.5rem; }
    .save-btn { background: #2c3e50; color: white; padding: 1rem 2rem; border: none; cursor: pointer; font-size: 1.1rem; }
    .alert { background: #d4edda; color: #155724; padding: 1rem; margin-bottom: 1rem; border: 1px solid #c3e6cb; }
</style>

<?php require (__DIR__ . '/../../views/footer.php'); ?>
