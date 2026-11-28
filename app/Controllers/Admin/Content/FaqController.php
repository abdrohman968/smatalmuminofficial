<?php

declare(strict_types=1);

namespace App\Controllers\Admin\Content;

use App\Core\Csrf;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\FaqRepository;
use App\Services\AuditService;

final class FaqController extends ContentAdminController
{
    private const SCOPES = ['general', 'spmb', 'cbt'];

    public function __construct(
        private FaqRepository $faqs,
        private AuditService $audit
    ) {}

    public function index(Request $request): void
    {
        $page = max(1, (int)$request->query('page', 1));
        $scope = trim((string)$request->query('scope', ''));
        $activeParam = $request->query('active');
        $isActive = $activeParam === '1' ? 1 : ($activeParam === '0' ? 0 : null);

        $this->render('faqs/index', [
            'title' => 'Tanya Jawab',
            'activeMenu' => 'content_faqs',
            'pagination' => $this->faqs->paginate($page, 30, $scope !== '' ? $scope : null, $isActive),
            'scopeFilter' => $scope,
            'activeFilter' => $isActive,
            'counts' => $this->faqs->counts(),
        ]);
    }

    public function store(Request $request): void
    {
        Csrf::verify($request->csrfToken());

        [$data, $errors] = $this->payload($request);
        if ($errors !== []) {
            $this->error(implode(' ', $errors));
            Response::redirect('/admin/konten/faq');
        }

        $id = $this->faqs->create($data);
        $this->audit->log('content_faq_create', 'faqs', $id, ['scope' => $data['scope']]);
        $this->success('Pertanyaan ditambahkan.');
        Response::redirect('/admin/konten/faq');
    }

    public function update(Request $request, string $id): void
    {
        Csrf::verify($request->csrfToken());

        $faqId = (int)$id;
        $faq = $this->faqs->find($faqId);
        if ($faq === null) {
            throw new HttpException(404, 'Pertanyaan tidak ditemukan.');
        }

        [$data, $errors] = $this->payload($request);
        if ($errors !== []) {
            $this->error(implode(' ', $errors));
            Response::redirect('/admin/konten/faq');
        }

        $this->faqs->update($faqId, $data);
        $this->audit->log('content_faq_update', 'faqs', $faqId);
        $this->success('Pertanyaan diperbarui.');
        Response::redirect('/admin/konten/faq');
    }

    public function toggle(Request $request, string $id): void
    {
        Csrf::verify($request->csrfToken());

        $faqId = (int)$id;
        if ($this->faqs->find($faqId) === null) {
            throw new HttpException(404, 'Pertanyaan tidak ditemukan.');
        }

        $this->faqs->toggle($faqId);
        $this->audit->log('content_faq_toggle', 'faqs', $faqId);
        $this->success('Status pertanyaan diubah.');
        Response::redirect('/admin/konten/faq');
    }

    public function delete(Request $request, string $id): void
    {
        Csrf::verify($request->csrfToken());

        $faqId = (int)$id;
        if ($this->faqs->find($faqId) === null) {
            throw new HttpException(404, 'Pertanyaan tidak ditemukan.');
        }

        $this->faqs->delete($faqId);
        $this->audit->log('content_faq_delete', 'faqs', $faqId);
        $this->success('Pertanyaan dihapus.');
        Response::redirect('/admin/konten/faq');
    }

    /**
     * @return array{0: array<string, mixed>, 1: array<int, string>}
     */
    private function payload(Request $request): array
    {
        $scope = (string)$request->input('scope', 'general');
        if (!in_array($scope, self::SCOPES, true)) {
            $scope = 'general';
        }

        $question = trim((string)$request->input('question', ''));
        $answer = trim((string)$request->input('answer', ''));

        $errors = [];
        if (mb_strlen($question) < 5) {
            $errors[] = 'Pertanyaan minimal 5 karakter.';
        }
        if (mb_strlen($question) > 255) {
            $errors[] = 'Pertanyaan maksimal 255 karakter.';
        }
        if (mb_strlen($answer) < 5) {
            $errors[] = 'Jawaban minimal 5 karakter.';
        }

        return [[
            'scope' => $scope,
            'question' => $question,
            'answer' => $answer,
            'sort_order' => (int)$request->input('sort_order', 0),
            'is_active' => $this->isChecked($request->input('is_active')),
        ], $errors];
    }
}
