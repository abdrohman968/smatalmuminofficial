<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class FaqRepository
{
    public function __construct(private PDO $db) {}

    /** @return array<int, array<string, mixed>> */
    public function active(?string $scope = null, int $limit = 20): array
    {
        $limit = max(1, min(100, $limit));

        if ($scope !== null && $scope !== '') {
            $stmt = $this->db->prepare(
                "SELECT * FROM faqs WHERE is_active = 1 AND scope = ?
                 ORDER BY sort_order ASC, id ASC LIMIT {$limit}"
            );
            $stmt->execute([$scope]);
        } else {
            $stmt = $this->db->query(
                "SELECT * FROM faqs WHERE is_active = 1
                 ORDER BY FIELD(scope, 'spmb', 'general', 'cbt'), sort_order ASC, id ASC LIMIT {$limit}"
            );
        }

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function paginate(int $page = 1, int $perPage = 30, ?string $scope = null, ?int $isActive = null): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        $where = [];
        $params = [];
        if ($scope !== null && in_array($scope, ['general', 'spmb', 'cbt'], true)) {
            $where[] = 'scope = ?';
            $params[] = $scope;
        }
        if ($isActive !== null) {
            $where[] = 'is_active = ?';
            $params[] = $isActive === 1 ? 1 : 0;
        }
        $whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';

        $count = $this->db->prepare("SELECT COUNT(*) FROM faqs {$whereSql}");
        $count->execute($params);
        $total = (int)$count->fetchColumn();

        $stmt = $this->db->prepare(
            "SELECT * FROM faqs {$whereSql}
             ORDER BY FIELD(scope, 'spmb', 'general', 'cbt'), sort_order ASC, id ASC
             LIMIT {$perPage} OFFSET {$offset}"
        );
        $stmt->execute($params);

        return [
            'data' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => (int)ceil($total / $perPage),
        ];
    }

    /** @return array{total:int, active:int, inactive:int, scopes:array<string,int>} */
    public function counts(): array
    {
        $total = (int)$this->db->query('SELECT COUNT(*) FROM faqs')->fetchColumn();
        $active = (int)$this->db->query('SELECT COUNT(*) FROM faqs WHERE is_active = 1')->fetchColumn();

        $scopes = ['general' => 0, 'spmb' => 0, 'cbt' => 0];
        $rows = $this->db->query('SELECT scope, COUNT(*) FROM faqs GROUP BY scope')->fetchAll(PDO::FETCH_NUM);
        foreach ($rows as $row) {
            $scopes[(string)$row[0]] = (int)$row[1];
        }

        return [
            'total' => $total,
            'active' => $active,
            'inactive' => max(0, $total - $active),
            'scopes' => $scopes,
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public function search(string $term, int $limit = 10): array
    {
        $limit = max(1, min(50, $limit));
        $like = '%' . trim($term) . '%';
        $stmt = $this->db->prepare(
            "SELECT id, scope, question, answer
             FROM faqs
             WHERE is_active = 1 AND (question LIKE ? OR answer LIKE ?)
             ORDER BY FIELD(scope, 'spmb', 'general', 'cbt'), sort_order ASC, id ASC
             LIMIT {$limit}"
        );
        $stmt->execute([$like, $like]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM faqs WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO faqs (scope, question, answer, sort_order, is_active)
             VALUES (:scope, :question, :answer, :sort_order, :is_active)'
        );
        $stmt->execute($this->bind($data));

        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $data['id'] = $id;
        $stmt = $this->db->prepare(
            'UPDATE faqs SET scope = :scope, question = :question, answer = :answer,
                sort_order = :sort_order, is_active = :is_active
             WHERE id = :id'
        );
        $stmt->execute($this->bind($data));
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM faqs WHERE id = ?');
        $stmt->execute([$id]);
    }

    public function toggle(int $id): void
    {
        $stmt = $this->db->prepare('UPDATE faqs SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?');
        $stmt->execute([$id]);
    }

    private function bind(array $data): array
    {
        return [
            'scope' => (string)($data['scope'] ?? 'general'),
            'question' => (string)$data['question'],
            'answer' => (string)$data['answer'],
            'sort_order' => (int)($data['sort_order'] ?? 0),
            'is_active' => (int)($data['is_active'] ?? 1),
        ];
    }
}
