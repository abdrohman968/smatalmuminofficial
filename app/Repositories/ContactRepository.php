<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class ContactRepository
{
    public function __construct(private PDO $db) {}

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO contact_messages (name, email, phone, subject, message, status, ip_address, user_agent)
             VALUES (:name, :email, :phone, :subject, :message, :status, :ip_address, :user_agent)'
        );
        $stmt->execute([
            'name' => (string)$data['name'],
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'subject' => (string)$data['subject'],
            'message' => (string)$data['message'],
            'status' => 'new',
            'ip_address' => $data['ip_address'] ?? null,
            'user_agent' => $data['user_agent'] ?? null,
        ]);

        return (int)$this->db->lastInsertId();
    }

    public function paginate(int $page = 1, int $perPage = 20, ?string $status = null, ?string $search = null): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        $where = [];
        $params = [];

        if ($status !== null && in_array($status, ['new', 'read', 'archived'], true)) {
            $where[] = 'status = ?';
            $params[] = $status;
        }

        if ($search !== null && trim($search) !== '') {
            $where[] = '(name LIKE ? OR email LIKE ? OR subject LIKE ? OR message LIKE ?)';
            $term = '%' . trim($search) . '%';
            array_push($params, $term, $term, $term, $term);
        }

        $whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';

        $count = $this->db->prepare("SELECT COUNT(*) FROM contact_messages {$whereSql}");
        $count->execute($params);
        $total = (int)$count->fetchColumn();

        $sql = "SELECT * FROM contact_messages {$whereSql} ORDER BY created_at DESC, id DESC LIMIT {$perPage} OFFSET {$offset}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return [
            'data' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => (int)ceil($total / $perPage),
        ];
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM contact_messages WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function markRead(int $id): void
    {
        $stmt = $this->db->prepare(
            "UPDATE contact_messages SET status = 'read', read_at = NOW()
             WHERE id = ? AND status = 'new'"
        );
        $stmt->execute([$id]);
    }

    public function setStatus(int $id, string $status): void
    {
        if (!in_array($status, ['new', 'read', 'archived'], true)) {
            return;
        }

        $stmt = $this->db->prepare(
            'UPDATE contact_messages SET status = ?, read_at = CASE
                WHEN ? = \'new\' THEN NULL ELSE COALESCE(read_at, NOW()) END
             WHERE id = ?'
        );
        $stmt->execute([$status, $status, $id]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM contact_messages WHERE id = ?');
        $stmt->execute([$id]);
    }

    /** @return array{new:int,read:int,archived:int,total:int} */
    public function counts(): array
    {
        $row = $this->db->query(
            "SELECT
                SUM(status = 'new') AS new_count,
                SUM(status = 'read') AS read_count,
                SUM(status = 'archived') AS archived_count,
                COUNT(*) AS total
             FROM contact_messages"
        )->fetch(PDO::FETCH_ASSOC);

        return [
            'new' => (int)($row['new_count'] ?? 0),
            'read' => (int)($row['read_count'] ?? 0),
            'archived' => (int)($row['archived_count'] ?? 0),
            'total' => (int)($row['total'] ?? 0),
        ];
    }
}
