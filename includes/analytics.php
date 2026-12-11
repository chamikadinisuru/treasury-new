<?php
/**
 * Real-Time Website Analytics Helper
 * Tracks page views, active visitors (usage), and document downloads.
 */

if (!function_exists('nwp_ensure_analytics_tables')) {
    function nwp_ensure_analytics_tables(PDO $db): void {
        static $ensured = false;
        if ($ensured) return;
        $ensured = true;

        $db->exec("
            CREATE TABLE IF NOT EXISTS treasury_analytics_events (
                id INT AUTO_INCREMENT PRIMARY KEY,
                event_type VARCHAR(24) NOT NULL,
                page_name VARCHAR(50) NOT NULL DEFAULT '',
                target_label VARCHAR(255) NOT NULL DEFAULT '',
                visitor_hash VARCHAR(64) NOT NULL DEFAULT '',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_type_created (event_type, created_at),
                INDEX idx_visitor_created (visitor_hash, created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $db->exec("
            CREATE TABLE IF NOT EXISTS treasury_active_visitors (
                visitor_hash VARCHAR(64) PRIMARY KEY,
                current_page VARCHAR(50) NOT NULL DEFAULT '',
                last_seen TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_last_seen (last_seen)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }
}

if (!function_exists('nwp_get_visitor_hash')) {
    function nwp_get_visitor_hash(): string {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $ua = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 140);
        return hash('sha256', $ip . '|' . $ua);
    }
}

if (!function_exists('nwp_record_analytics_event')) {
    function nwp_record_analytics_event(PDO $db, string $event_type, string $page_name = '', string $target_label = ''): void {
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
        if ($ua !== '' && preg_match('/bot|crawl|spider|slurp|mediapartners/i', $ua)) {
            return;
        }

        $allowed_types = ['view', 'download', 'heartbeat'];
        if (!in_array($event_type, $allowed_types, true)) {
            return;
        }

        $page_name = substr(preg_replace('/[^a-zA-Z0-9_-]/', '', $page_name), 0, 50);
        $target_label = mb_substr(trim($target_label), 0, 255);
        $visitor_hash = nwp_get_visitor_hash();

        nwp_ensure_analytics_tables($db);

        if ($event_type === 'view' || $event_type === 'download') {
            $stmt = $db->prepare("INSERT INTO treasury_analytics_events (event_type, page_name, target_label, visitor_hash) VALUES (?, ?, ?, ?)");
            $stmt->execute([$event_type, $page_name, $target_label, $visitor_hash]);
        }

        $up = $db->prepare("
            INSERT INTO treasury_active_visitors (visitor_hash, current_page, last_seen)
            VALUES (?, ?, NOW())
            ON DUPLICATE KEY UPDATE current_page = VALUES(current_page), last_seen = NOW()
        ");
        $up->execute([$visitor_hash, $page_name]);
    }
}

if (!function_exists('nwp_get_live_analytics')) {
    function nwp_get_live_analytics(PDO $db): array {
        nwp_ensure_analytics_tables($db);

        $views_total = (int)$db->query("SELECT COUNT(*) FROM treasury_analytics_events WHERE event_type = 'view'")->fetchColumn();
        $views_today = (int)$db->query("SELECT COUNT(*) FROM treasury_analytics_events WHERE event_type = 'view' AND DATE(created_at) = CURDATE()")->fetchColumn();

        $active_now = (int)$db->query("SELECT COUNT(*) FROM treasury_active_visitors WHERE last_seen >= (NOW() - INTERVAL 5 MINUTE)")->fetchColumn();
        $unique_today = (int)$db->query("SELECT COUNT(DISTINCT visitor_hash) FROM treasury_analytics_events WHERE DATE(created_at) = CURDATE()")->fetchColumn();

        $dl_total = (int)$db->query("SELECT COUNT(*) FROM treasury_analytics_events WHERE event_type = 'download'")->fetchColumn();
        $dl_today = (int)$db->query("SELECT COUNT(*) FROM treasury_analytics_events WHERE event_type = 'download' AND DATE(created_at) = CURDATE()")->fetchColumn();

        $top_file_row = $db->query("SELECT target_label, COUNT(*) AS cnt FROM treasury_analytics_events WHERE event_type = 'download' AND target_label != '' GROUP BY target_label ORDER BY cnt DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $top_file = $top_file_row['target_label'] ?? '—';

        $top_page_row = $db->query("SELECT page_name, COUNT(*) AS cnt FROM treasury_analytics_events WHERE event_type = 'view' AND page_name != '' GROUP BY page_name ORDER BY cnt DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $top_page = $top_page_row['page_name'] ?? 'home';
        $top_page_views = (int)($top_page_row['cnt'] ?? 0);

        $today_events = $views_today + $dl_today;

        return [
            'views' => [
                'total' => $views_total,
                'today' => $views_today,
            ],
            'usage' => [
                'active_now'   => $active_now,
                'unique_today' => $unique_today,
            ],
            'downloads' => [
                'total'    => $dl_total,
                'today'    => $dl_today,
                'top_file' => $top_file,
            ],
            'engagement' => [
                'top_page'       => $top_page,
                'top_page_views' => $top_page_views,
                'today_events'   => $today_events,
            ],
            'updated_at' => (new DateTimeImmutable('now', new DateTimeZone('Asia/Colombo')))->format('h:i:s A'),
        ];
    }
}
