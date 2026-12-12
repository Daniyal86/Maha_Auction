<?php
// api/live_activity.php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';

// Ensure site_settings table exists
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `site_settings` (
          `setting_key` VARCHAR(64) PRIMARY KEY,
          `setting_value` TEXT NOT NULL,
          `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    $pdo->exec("
        INSERT IGNORE INTO `site_settings` (`setting_key`, `setting_value`) VALUES
        ('live_users_min', '20'),
        ('live_users_max', '150')
    ");
} catch (PDOException $e) {
    // Fallback to defaults below
}

$min_users = 20;
$max_users = 150;

try {
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM site_settings WHERE setting_key IN ('live_users_min', 'live_users_max')");
    $rows = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    if (isset($rows['live_users_min'])) {
        $min_users = max(1, (int)$rows['live_users_min']);
    }
    if (isset($rows['live_users_max'])) {
        $max_users = max($min_users, (int)$rows['live_users_max']);
    }
} catch (PDOException $e) {
    // Use defaults
}

// Compute a realistic baseline count anchored softly to time-of-day within [min, max]
$range = max(0, $max_users - $min_users);
$hour = (int)date('G');
// Activity wave: quieter late night (0-6), busier mid-day/evening (10-21)
$activity_factor = 0.5 + 0.3 * sin(($hour - 6) * M_PI / 12);
$base_center = (int)round($min_users + $range * max(0.15, min(0.85, $activity_factor)));
$jitter = $range > 0 ? rand(-max(1, (int)round($range * 0.12)), max(1, (int)round($range * 0.12))) : 0;
$current_count = max($min_users, min($max_users, $base_center + $jitter));

// Fetch a few real city/property titles for grounded recent activity feed
$recent_feed = [];
try {
    $p_stmt = $pdo->query("SELECT p.title, c.name as city_name FROM properties p JOIN cities c ON p.city_id = c.id ORDER BY RAND() LIMIT 5");
    $sample_props = $p_stmt->fetchAll();
} catch (PDOException $e) {
    $sample_props = [];
}

$actions = [
    'viewing auction details for',
    'downloading PDF brochure for',
    'checking reserve price in',
    'exploring SARFAESI listings in',
    'requesting loan eligibility for'
];
$cities_fallback = ['Mumbai', 'Pune', 'Nashik', 'Thane', 'Nagpur', 'Kolhapur', 'Chhatrapati Sambhajinagar'];
$intervals = ['Just now', '1 min ago', '2 mins ago', '4 mins ago', '6 mins ago'];

for ($i = 0; $i < 5; $i++) {
    $action = $actions[$i % count($actions)];
    if (!empty($sample_props[$i])) {
        $label = $action === 'exploring SARFAESI listings in' || $action === 'checking reserve price in'
            ? $sample_props[$i]['city_name']
            : mb_strimwidth($sample_props[$i]['title'], 0, 38, '...');
    } else {
        $label = $cities_fallback[$i % count($cities_fallback)];
    }
    $recent_feed[] = [
        'text' => "Investor {$action} {$label}",
        'time' => $intervals[$i] ?? 'Recently'
    ];
}

echo json_encode([
    'success' => true,
    'min_users' => $min_users,
    'max_users' => $max_users,
    'count' => $current_count,
    'updated_at' => date('c'),
    'feed' => $recent_feed
]);

