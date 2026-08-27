<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

/**
 * Data access for `features` (hotel add-ons), including their parent
 * `activities`.
 */
class FeatureRepository
{
    public function __construct(private PDO $db)
    {
    }

    /** All features, active or not - used by the admin dashboard. */
    public function all(): array
    {
        return $this->db->query('SELECT * FROM features')->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Active features grouped by activity name, for the public booking page. */
    public function activeGroupedByActivity(): array
    {
        $stmt = $this->db->query('
            SELECT features.*, activities.name AS activity_name
            FROM features
            JOIN activities ON features.activity_id = activities.id
            WHERE features.active = 1
            ORDER BY activities.id ASC, features.id ASC
        ');

        $grouped = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $feature) {
            $grouped[$feature['activity_name']][] = $feature;
        }

        return $grouped;
    }

    /** Feature + activity details for the given feature IDs, used for pricing. */
    public function findByIds(array $featureIds): array
    {
        if ($featureIds === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($featureIds), '?'));
        $stmt = $this->db->prepare("
            SELECT f.name, f.price, a.name AS activity_name, f.tier_name
            FROM features f
            JOIN activities a ON f.activity_id = a.id
            WHERE f.id IN ($placeholders)
        ");
        $stmt->execute($featureIds);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function deactivateAll(): void
    {
        $this->db->exec('UPDATE features SET active = 0');
    }

    public function activate(int $featureId): void
    {
        $stmt = $this->db->prepare('UPDATE features SET active = 1 WHERE id = ?');
        $stmt->execute([$featureId]);
    }
}
