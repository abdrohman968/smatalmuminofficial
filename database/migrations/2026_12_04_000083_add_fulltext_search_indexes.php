<?php

declare(strict_types=1);

return static function (PDO $db): void {
    $check = $db->prepare(
        'SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = ?
           AND INDEX_NAME = ?
           AND INDEX_TYPE = ?'
    );

    $indexes = [
        'media' => [
            'ft_media_search' => 'ALTER TABLE media ADD FULLTEXT INDEX ft_media_search (filename, alt, caption)',
        ],
        'posts' => [
            'ft_posts_search' => 'ALTER TABLE posts ADD FULLTEXT INDEX ft_posts_search (title, excerpt, body)',
        ],
        'ppdb_registrants' => [
            'ft_ppdb_search' => 'ALTER TABLE ppdb_registrants ADD FULLTEXT INDEX ft_ppdb_search (full_name, registration_number, nisn, parent_name)',
        ],
    ];

    foreach ($indexes as $table => $tableIndexes) {
        foreach ($tableIndexes as $name => $sql) {
            $check->execute([$table, $name, 'FULLTEXT']);
            if ((int)$check->fetchColumn() === 0) {
                $db->exec($sql);
            }
        }
    }
};