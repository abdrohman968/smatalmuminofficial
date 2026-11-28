<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use PDO;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;

/**
 * Penampil jejak audit (tabel activity_logs) untuk admin:
 * filter aksi/pengguna/rentang waktu + paginasi. Hanya membaca —
 * penghapusan/penyuntingan log tidak disediakan agar integritas terjaga.
 */
final class AuditLogController
{
    private const PER_PAGE = 50;

    public function __construct(private PDO $db) {}

    public function index(Request $request): void
    {
        Auth::requireRole('admin');

        $page = max(1, (int)$request->query('page', 1));
        $action = trim((string)$request->query('action', ''));
        $userId = (int)$request->query('user_id', 0);
        $from = trim((string)$request->query('from', ''));
        $to = trim((string)$request->query('to', ''));

        $where = [];
        $params = [];
        if ($action !== '') {
            $where[] = 'l.action LIKE ?';
            $params[] = '%' . $action . '%';
        }
        if ($userId > 0) {
            $where[] = 'l.user_id = ?';
            $params[] = $userId;
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
            $where[] = 'l.created_at >= ?';
            $params[] = $from . ' 00:00:00';
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            $where[] = 'l.created_at <= ?';
            $params[] = $to . ' 23:59:59';
        }

        $whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';

        $count = $this->db->prepare("SELECT COUNT(*) FROM activity_logs l {$whereSql}");
        $count->execute($params);
        $total = (int)$count->fetchColumn();
        $lastPage = max(1, (int)ceil($total / self::PER_PAGE));
        $page = min($page, $lastPage);

        $stmt = $this->db->prepare(
            "SELECT l.*, u.username, u.full_name, u.role
             FROM activity_logs l
             LEFT JOIN users u ON u.id = l.user_id
             {$whereSql}
             ORDER BY l.id DESC
             LIMIT " . self::PER_PAGE . ' OFFSET ' . (($page - 1) * self::PER_PAGE)
        );
        $stmt->execute($params);
        $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $users = $this->db->query('SELECT id, username, full_name FROM users ORDER BY username ASC')
            ->fetchAll(PDO::FETCH_ASSOC);

        Response::view('admin/audit', [
            'title' => 'Log Aktivitas',
            'activeMenu' => 'audit_log',
            'logs' => $logs,
            'users' => $users,
            'total' => $total,
            'page' => $page,
            'lastPage' => $lastPage,
            'filters' => [
                'action' => $action,
                'user_id' => $userId,
                'from' => $from,
                'to' => $to,
            ],
        ]);
    }
}
