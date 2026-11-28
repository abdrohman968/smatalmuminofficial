<?php

declare(strict_types=1);

namespace App\Controllers\Admin\Content;

use App\Core\Request;
use PDO;

final class DashboardController extends ContentAdminController
{
    public function __construct(private PDO $db) {}

    public function index(Request $request): void
    {
        $stats = [
            'pages_published' => $this->count("SELECT COUNT(*) FROM pages WHERE status = 'published'"),
            'pages_draft' => $this->count("SELECT COUNT(*) FROM pages WHERE status = 'draft'"),
            'posts_published' => $this->count("SELECT COUNT(*) FROM posts WHERE status = 'published'"),
            'posts_draft' => $this->count("SELECT COUNT(*) FROM posts WHERE status = 'draft'"),
            'messages_new' => $this->count("SELECT COUNT(*) FROM contact_messages WHERE status = 'new'"),
            'messages_total' => $this->count('SELECT COUNT(*) FROM contact_messages'),
            'media' => $this->count('SELECT COUNT(*) FROM media'),
            'categories' => $this->count('SELECT COUNT(*) FROM post_categories'),
            'faqs_active' => $this->count('SELECT COUNT(*) FROM faqs WHERE is_active = 1'),
            'faqs_total' => $this->count('SELECT COUNT(*) FROM faqs'),
        ];

        $recentPosts = $this->rows(
            "SELECT id, type, title, slug, status, updated_at
             FROM posts ORDER BY updated_at DESC, id DESC LIMIT 6"
        );

        $recentMessages = $this->rows(
            "SELECT id, name, email, subject, status, created_at
             FROM contact_messages ORDER BY created_at DESC, id DESC LIMIT 5"
        );

        $this->render('dashboard', [
            'title' => 'Konten Situs',
            'activeMenu' => 'content',
            'stats' => $stats,
            'recentPosts' => $recentPosts,
            'recentMessages' => $recentMessages,
        ]);
    }

    private function count(string $sql): int
    {
        try {
            return (int)$this->db->query($sql)->fetchColumn();
        } catch (\Throwable) {
            return 0;
        }
    }

    /** @return array<int, array<string, mixed>> */
    private function rows(string $sql): array
    {
        try {
            return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable) {
            return [];
        }
    }
}
