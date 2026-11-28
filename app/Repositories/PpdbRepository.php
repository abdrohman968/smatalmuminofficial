<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class PpdbRepository
{
    public function __construct(private PDO $db) {}

    public function paginate(
        int $page = 1,
        int $perPage = 15,
        ?string $search = null,
        ?string $status = null
    ): array {
        $offset = max(0, ($page - 1) * $perPage);
        $where = [];
        $params = [];

        if ($search !== null && trim($search) !== '') {
            $where[] = '(r.full_name LIKE ? OR r.registration_number LIKE ? OR r.nisn LIKE ? OR r.parent_name LIKE ?)';
            $term = '%' . trim($search) . '%';
            array_push($params, $term, $term, $term, $term);
        }

        if ($status !== null && $status !== '' && in_array($status, ['pending', 'verified', 'accepted', 'rejected'], true)) {
            $where[] = 'r.status = ?';
            $params[] = $status;
        }

        $whereClause = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM ppdb_registrants r {$whereClause}");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $sql = "SELECT r.id, r.registration_number, r.full_name, r.nisn, r.gender, r.birth_date,
            r.parent_name, r.parent_phone, r.status, r.doc_verification, r.created_at, r.accepted_student_id
            FROM ppdb_registrants r
            {$whereClause}
            ORDER BY r.created_at DESC, r.id DESC
            LIMIT {$perPage} OFFSET {$offset}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            'data' => $data,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => (int)ceil($total / $perPage),
        ];
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT r.* FROM ppdb_registrants r WHERE r.id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function findByRegistrationNumber(string $registrationNumber): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM ppdb_registrants WHERE registration_number = ?');
        $stmt->execute([trim($registrationNumber)]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Simpan hasil verifikasi per-dokumen (kolom JSON doc_verification):
     * [field => ['status' => valid|invalid|pending, 'note' => ?string]].
     * Menerima entri parsial — field yang tidak ada di $doc tidak diubah.
     */
    public function updateDocVerification(int $id, array $doc): bool
    {
        $stmt = $this->db->prepare('SELECT doc_verification FROM ppdb_registrants WHERE id = ?');
        $stmt->execute([$id]);
        $current = $stmt->fetchColumn();

        $data = [];
        if (is_string($current) && $current !== '') {
            $decoded = json_decode($current, true);
            if (is_array($decoded)) {
                $data = $decoded;
            }
        }

        foreach ($doc as $field => $entry) {
            $data[(string)$field] = [
                'status' => in_array($entry['status'] ?? 'pending', ['valid', 'invalid', 'pending'], true)
                    ? $entry['status'] : 'pending',
                'note' => trim((string)($entry['note'] ?? '')),
            ];
        }

        $update = $this->db->prepare(
            'UPDATE ppdb_registrants SET doc_verification = ? WHERE id = ?'
        );
        return $update->execute([json_encode($data, JSON_UNESCAPED_UNICODE), $id]);
    }

    /** Decode doc_verification JSON ke array (kosong bila tidak ada). */
    public static function decodeDocVerification(?string $raw): array
    {
        if ($raw === null || $raw === '' || !is_string($raw)) {
            return [];
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    public function nisnTaken(string $nisn, ?int $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM ppdb_registrants WHERE nisn = ?';
        $params = [trim($nisn)];
        if ($excludeId !== null) {
            $sql .= ' AND id != ?';
            $params[] = $excludeId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn() > 0;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO ppdb_registrants
                (registration_number, full_name, nisn, gender, birth_date, birth_place, religion,
                 previous_school, address, parent_name, parent_phone, parent_email,
                 doc_kk, doc_akta, doc_ijazah, doc_foto)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            trim((string)$data['registration_number']),
            trim((string)$data['full_name']),
            !empty($data['nisn']) ? trim((string)$data['nisn']) : null,
            !empty($data['gender']) ? strtoupper(trim((string)$data['gender'])) : null,
            trim((string)$data['birth_date']),
            !empty($data['birth_place']) ? trim((string)$data['birth_place']) : null,
            !empty($data['religion']) ? trim((string)$data['religion']) : null,
            !empty($data['previous_school']) ? trim((string)$data['previous_school']) : null,
            !empty($data['address']) ? trim((string)$data['address']) : null,
            trim((string)$data['parent_name']),
            trim((string)$data['parent_phone']),
            !empty($data['parent_email']) ? trim((string)$data['parent_email']) : null,
            !empty($data['doc_kk']) ? (string)$data['doc_kk'] : null,
            !empty($data['doc_akta']) ? (string)$data['doc_akta'] : null,
            !empty($data['doc_ijazah']) ? (string)$data['doc_ijazah'] : null,
            !empty($data['doc_foto']) ? (string)$data['doc_foto'] : null,
        ]);
        return (int)$this->db->lastInsertId();
    }

    /**
     * Pendaftaran atomik: nomor berikutnya diambil DI DALAM transaksi dengan
     * SELECT ... FOR UPDATE pada baris terakhir sehingga dua pengiriman
     * bersamaan tidak bisa mendapatkan nomor yang sama (nomor berurut tetap
     * unik, dilindungi juga UNIQUE KEY registration_number). Bila dua proses
     * tetap bertabrakan (deadlock), dicoba ulang maksimal 3 kali.
     *
     * @param array<string, mixed> $data tanpa registration_number
     */
    public function createInTransaction(array $data, int $year): string
    {
        $prefix = "PPDB{$year}-";
        $maxTries = 3;
        $attempt = 0;

        do {
            $attempt++;
            $this->db->beginTransaction();
            try {
                // Kunci baris terakhir pada rentang nomor tahun ini. Dengan
                // index registration_number, InnoDB juga mengunci celah index
                // sehingga proses kedua menunggu commit pertama.
                $lock = $this->db->prepare(
                    "SELECT registration_number FROM ppdb_registrants
                     WHERE registration_number LIKE ?
                     ORDER BY registration_number DESC LIMIT 1
                     FOR UPDATE"
                );
                $lock->execute([$prefix . '%']);
                $last = (string)($lock->fetchColumn() ?: '');

                $seq = ((int)substr($last, strlen($prefix))) + 1;
                $number = $prefix . str_pad((string)$seq, 4, '0', STR_PAD_LEFT);

                $stmt = $this->db->prepare(
                    "INSERT INTO ppdb_registrants
                        (registration_number, full_name, nisn, gender, birth_date, birth_place, religion,
                         previous_school, address, parent_name, parent_phone, parent_email,
                         doc_kk, doc_akta, doc_ijazah, doc_foto)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );
                $stmt->execute([
                    $number,
                    trim((string)$data['full_name']),
                    !empty($data['nisn']) ? trim((string)$data['nisn']) : null,
                    !empty($data['gender']) ? strtoupper(trim((string)$data['gender'])) : null,
                    trim((string)$data['birth_date']),
                    !empty($data['birth_place']) ? trim((string)$data['birth_place']) : null,
                    !empty($data['religion']) ? trim((string)$data['religion']) : null,
                    !empty($data['previous_school']) ? trim((string)$data['previous_school']) : null,
                    !empty($data['address']) ? trim((string)$data['address']) : null,
                    trim((string)$data['parent_name']),
                    trim((string)$data['parent_phone']),
                    !empty($data['parent_email']) ? trim((string)$data['parent_email']) : null,
                    !empty($data['doc_kk']) ? (string)$data['doc_kk'] : null,
                    !empty($data['doc_akta']) ? (string)$data['doc_akta'] : null,
                    !empty($data['doc_ijazah']) ? (string)$data['doc_ijazah'] : null,
                    !empty($data['doc_foto']) ? (string)$data['doc_foto'] : null,
                ]);

                $this->db->commit();
                return $number;
            } catch (\PDOException $e) {
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }

                $duplicate = ($e->getCode() === '23000');
                if (!$duplicate || $attempt >= $maxTries) {
                    throw $e;
                }
                // Duplikat karena tabrakan antar-proses: coba lagi dengan
                // nomor terbaru setelah proses pertama commit.
                usleep(50000 * $attempt);
            }
        } while (true);

        // Tidak pernah tercapai; PHP statis memerlukan return di sini.
        // @codeCoverageIgnoreStart
        throw new \RuntimeException('Gagal membuat nomor pendaftaran.');
        // @codeCoverageIgnoreEnd
    }

    public function updateStatus(int $id, string $status, ?string $note): bool
    {
        $stmt = $this->db->prepare('UPDATE ppdb_registrants SET status = ?, admin_note = ? WHERE id = ?');
        return $stmt->execute([$status, $note !== null && trim($note) !== '' ? trim($note) : null, $id]);
    }

    public function linkAcceptedStudent(int $id, int $studentId): bool
    {
        $stmt = $this->db->prepare('UPDATE ppdb_registrants SET accepted_student_id = ? WHERE id = ?');
        return $stmt->execute([$studentId, $id]);
    }

    public function statusCounts(): array
    {
        $rows = $this->db->query('SELECT status, COUNT(*) AS total FROM ppdb_registrants GROUP BY status')->fetchAll(PDO::FETCH_ASSOC);
        $out = ['pending' => 0, 'verified' => 0, 'accepted' => 0, 'rejected' => 0];
        foreach ($rows as $row) {
            $out[(string)$row['status']] = (int)$row['total'];
        }
        return $out;
    }

    /** Pendaftar per hari untuk grafik (N hari terakhir, hari tanpa data = 0). */
    public function countsPerDay(int $days = 14): array
    {
        $since = date('Y-m-d 00:00:00', strtotime('-' . ($days - 1) . ' days'));
        $stmt = $this->db->prepare(
            "SELECT DATE(created_at) AS d, COUNT(*) AS total
             FROM ppdb_registrants
             WHERE created_at >= ?
             GROUP BY DATE(created_at)"
        );
        $stmt->execute([$since]);
        $map = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $map[(string)$row['d']] = (int)$row['total'];
        }
        $out = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $day = date('Y-m-d', strtotime("-{$i} days"));
            $out[] = ['date' => $day, 'total' => $map[$day] ?? 0];
        }
        return $out;
    }

    /** Jumlah pendaftar yang tidak lengkap dokumen tertentu (masih pending). */
    public function countIncompleteDocs(array $fields): int
    {
        if ($fields === []) {
            return 0;
        }
        $checks = [];
        $params = [];
        foreach ($fields as $field) {
            $checks[] = "(doc_{$field} IS NULL OR doc_{$field} = '')";
        }
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM ppdb_registrants
             WHERE status IN ('pending','verified') AND (" . implode(' OR ', $checks) . ')'
        );
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    public function allForExport(?string $status = null): array
    {
        $sql = "SELECT r.registration_number, r.full_name, r.nisn, r.gender, r.birth_date, r.birth_place,
            r.religion, r.previous_school, r.address, r.parent_name, r.parent_phone, r.parent_email,
            r.status, r.admin_note, r.created_at
            FROM ppdb_registrants r";
        $params = [];
        if ($status !== null && $status !== '' && in_array($status, ['pending', 'verified', 'accepted', 'rejected'], true)) {
            $sql .= ' WHERE r.status = ?';
            $params[] = $status;
        }
        $sql .= ' ORDER BY r.created_at ASC, r.id ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM ppdb_registrants WHERE id = ?');
        $ok = $stmt->execute([$id]);
        return $ok && $stmt->rowCount() > 0;
    }
}
