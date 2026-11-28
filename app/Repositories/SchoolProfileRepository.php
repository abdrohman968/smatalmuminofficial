<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class SchoolProfileRepository
{
    private const FIELDS = [
        'name', 'short_name', 'npsn', 'accreditation', 'motto', 'address', 'village',
        'district', 'city', 'province', 'postal_code', 'phone', 'whatsapp', 'email',
        'website', 'maps_url', 'latitude', 'longitude', 'founded_year', 'principal_name',
        'principal_photo_path', 'vision', 'mission', 'social_json',
    ];

    public function __construct(private PDO $db) {}

    public function get(): array
    {
        $row = $this->db->query('SELECT * FROM school_profile WHERE id = 1 LIMIT 1')->fetch(PDO::FETCH_ASSOC);

        return $row ?: ['id' => 1];
    }

    public function update(array $data): void
    {
        $payload = [];
        foreach (self::FIELDS as $field) {
            $payload[$field] = array_key_exists($field, $data) ? $data[$field] : null;
        }

        // Cek apakah data dengan id = 1 sudah ada
        $exists = (bool)$this->db->query('SELECT 1 FROM school_profile WHERE id = 1 LIMIT 1')->fetchColumn();

        if ($exists) {
            $assignments = array_map(static fn(string $column): string => "{$column} = :{$column}", self::FIELDS);
            $sql = 'UPDATE school_profile SET ' . implode(', ', $assignments) . ' WHERE id = 1';
            $stmt = $this->db->prepare($sql);
            $stmt->execute($payload);
        } else {
            $columns = self::FIELDS;
            $placeholders = array_map(static fn(string $column): string => ':' . $column, $columns);
            $sql = 'INSERT INTO school_profile (id, ' . implode(', ', $columns) . ') VALUES (1, ' . implode(', ', $placeholders) . ')';
            $stmt = $this->db->prepare($sql);
            $stmt->execute($payload);
        }
    }
}
