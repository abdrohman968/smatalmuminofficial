<?php

declare(strict_types=1);

namespace App\Controllers;

use PDO;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Services\TokenService;

final class AdminController
{
    public function __construct(private PDO $db, private TokenService $tokens) {}

    public function dashboard(Request $request): void
    {
        Auth::requireRole('admin', 'teacher');

        // Statistik inti untuk 5 kartu dashboard: umum dulu, CBT setelahnya.
        $stats = [
            'students' => (int)$this->db->query("SELECT COUNT(*) FROM students s JOIN users u ON u.id=s.user_id WHERE u.is_active=1")->fetchColumn(),
            'teachers' => (int)$this->db->query("SELECT COUNT(*) FROM teachers t JOIN users u ON u.id=t.user_id WHERE u.is_active=1")->fetchColumn(),
            'ppdb' => (int)$this->db->query('SELECT COUNT(*) FROM ppdb_registrants')->fetchColumn(),
            'exams' => (int)$this->db->query("SELECT COUNT(*) FROM exams WHERE status='published'")->fetchColumn(),
            'ongoing' => (int)$this->db->query("SELECT COUNT(*) FROM exam_sessions WHERE status='in_progress'")->fetchColumn(),
        ];

        Response::view('admin/dashboard', [
            'stats' => $stats,
            'chart' => $this->examActivitySeries(),
            'recentActivity' => $this->recentActivity(6),
            'calendar' => $this->buildCalendar($request->query('month')),
            'csrf' => Csrf::token(),
        ]);
    }

    /**
     * Seri grafik pengerjaan ujian: 1 hari (per jam), 7 hari, 30 hari.
     *
     * @return array<string, array{labels: array<int,string>, values: array<int,int>, total: int}>
     */
    private function examActivitySeries(): array
    {
        $tz = new \DateTimeZone('Asia/Jakarta');
        $now = new \DateTimeImmutable('now', $tz);
        $offset = $now->format('P');

        $hourly = $this->db->prepare(
            "SELECT DATE_FORMAT(CONVERT_TZ(started_at, '+00:00', ?), '%Y-%m-%d %H') AS bucket, COUNT(*) AS c
             FROM exam_sessions
             WHERE started_at >= UTC_TIMESTAMP() - INTERVAL 24 HOUR
             GROUP BY bucket"
        );
        $hourly->execute([$offset]);
        $hourMap = [];
        foreach ($hourly->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $hourMap[$row['bucket']] = (int)$row['c'];
        }

        $labels = [];
        $values = [];
        for ($i = 23; $i >= 0; $i--) {
            $t = $now->modify("-{$i} hours");
            $labels[] = $t->format('H') . ':00';
            $values[] = $hourMap[$t->format('Y-m-d H')] ?? 0;
        }
        $series['1d'] = ['labels' => $labels, 'values' => $values, 'total' => array_sum($values)];

        $series += $this->dailySeries(7, '7 DAY', $now, $offset);
        $series += $this->dailySeries(30, '30 DAY', $now, $offset);

        return $series;
    }

    /**
     * @return array{7d?: array{labels: array<int,string>, values: array<int,int>, total: int}, 30d?: array{labels: array<int,string>, values: array<int,int>, total: int}}
     */
    private function dailySeries(int $days, string $interval, \DateTimeImmutable $now, string $offset): array
    {
        $stmt = $this->db->prepare(
            "SELECT DATE_FORMAT(CONVERT_TZ(started_at, '+00:00', ?), '%Y-%m-%d') AS bucket, COUNT(*) AS c
             FROM exam_sessions
             WHERE started_at >= UTC_TIMESTAMP() - INTERVAL {$interval}
             GROUP BY bucket"
        );
        $stmt->execute([$offset]);

        $map = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $map[$row['bucket']] = (int)$row['c'];
        }

        $labels = [];
        $values = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $day = $now->modify("-{$i} days");
            $labels[] = $day->format('j') . ' ' . $this->monthShort((int)$day->format('n'));
            $values[] = $map[$day->format('Y-m-d')] ?? 0;
        }

        $key = $days === 7 ? '7d' : '30d';
        return [$key => ['labels' => $labels, 'values' => $values, 'total' => array_sum($values)]];
    }

    private function recentActivity(int $limit = 8): array
    {
        $limit = max(1, min($limit, 50));
        $stmt = $this->db->query(
            "SELECT al.id, al.action, al.entity_type, al.entity_id, al.created_at,
                    u.full_name, u.role
             FROM activity_logs al
             LEFT JOIN users u ON u.id = al.user_id
             ORDER BY al.created_at DESC, al.id DESC
             LIMIT {$limit}"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function buildCalendar(?string $month): array
    {
        $tz = new \DateTimeZone('Asia/Jakarta');
        $first = null;

        if (is_string($month) && preg_match('/^\d{4}-\d{2}$/', $month)) {
            try {
                $first = new \DateTimeImmutable($month . '-01', $tz);
            } catch (\Throwable) {
                $first = null;
            }
        }
        if (!$first) {
            $first = new \DateTimeImmutable('first day of this month', $tz);
        }

        $year = (int)$first->format('Y');
        $monthNum = (int)$first->format('n');
        $days = (int)$first->format('t');
        $firstWeekday = (int)$first->format('N'); // 1 = Senin .. 7 = Minggu

        $today = new \DateTimeImmutable('now', $tz);
        $todayDay = ($today->format('Y-m') === $first->format('Y-m')) ? (int)$today->format('j') : null;

        $offset = $today->format('P');
        $startUtc = (new \DateTimeImmutable($first->format('Y-m-d') . ' 00:00:00', $tz))
            ->setTimezone(new \DateTimeZone('UTC'))
            ->format('Y-m-d H:i:s');
        $endUtc = (new \DateTimeImmutable($first->format('Y-m-d') . ' 00:00:00', $tz))
            ->modify('+1 month')
            ->setTimezone(new \DateTimeZone('UTC'))
            ->format('Y-m-d H:i:s');

        $stmt = $this->db->prepare(
            "SELECT DAY(CONVERT_TZ(opens_at, '+00:00', ?)) AS d, COUNT(*) AS c
             FROM exams
             WHERE opens_at >= ? AND opens_at < ? AND status = 'published'
             GROUP BY d"
        );
        $stmt->execute([$offset, $startUtc, $endUtc]);

        $events = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $events[(int)$row['d']] = (int)$row['c'];
        }

        return [
            'label' => $this->monthName($monthNum) . ' ' . $year,
            'first_weekday' => $firstWeekday,
            'days' => $days,
            'today' => $todayDay,
            'events' => $events,
            'prev' => $first->modify('-1 month')->format('Y-m'),
            'next' => $first->modify('+1 month')->format('Y-m'),
            'is_current' => $today->format('Y-m') === $first->format('Y-m'),
        ];
    }

    private function monthName(int $month): string
    {
        $names = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        return $names[$month] ?? '';
    }

    private function monthShort(int $month): string
    {
        $names = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        return $names[$month] ?? '';
    }
}