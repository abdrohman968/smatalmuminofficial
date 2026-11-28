<?php

declare(strict_types=1);

namespace App\Controllers\Admin\Content;

use App\Core\Csrf;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\ContactRepository;
use App\Services\AuditService;

final class MessagesController extends ContentAdminController
{
    public function __construct(
        private ContactRepository $messages,
        private AuditService $audit
    ) {}

    public function index(Request $request): void
    {
        $page = max(1, (int)$request->query('page', 1));
        $status = trim((string)$request->query('status', ''));
        $search = trim((string)$request->query('search', ''));

        $pagination = $this->messages->paginate(
            $page,
            20,
            $status !== '' ? $status : null,
            $search !== '' ? $search : null
        );

        $this->render('messages/index', [
            'title' => 'Pesan Kontak',
            'activeMenu' => 'content_messages',
            'pagination' => $pagination,
            'statusFilter' => $status,
            'search' => $search,
            'counts' => $this->messages->counts(),
        ]);
    }

    public function show(Request $request, string $id): void
    {
        $messageId = (int)$id;
        $message = $this->messages->find($messageId);
        if ($message === null) {
            throw new HttpException(404, 'Pesan tidak ditemukan.');
        }

        if ($message['status'] === 'new') {
            $this->messages->markRead($messageId);
            $message['status'] = 'read';
            $message['read_at'] = date('Y-m-d H:i:s');
        }

        $this->render('messages/show', [
            'title' => 'Detail Pesan',
            'activeMenu' => 'content_messages',
            'message' => $message,
        ]);
    }

    public function setStatus(Request $request, string $id): void
    {
        Csrf::verify($request->csrfToken());

        $messageId = (int)$id;
        $message = $this->messages->find($messageId);
        if ($message === null) {
            throw new HttpException(404, 'Pesan tidak ditemukan.');
        }

        $status = (string)$request->input('status', 'read');
        $this->messages->setStatus($messageId, $status);
        $this->audit->log('content_message_status', 'contact_messages', $messageId, ['status' => $status]);
        $this->success('Status pesan diperbarui.');

        Response::redirect('/admin/konten/pesan/' . $messageId);
    }

    public function delete(Request $request, string $id): void
    {
        Csrf::verify($request->csrfToken());

        $messageId = (int)$id;
        $message = $this->messages->find($messageId);
        if ($message === null) {
            throw new HttpException(404, 'Pesan tidak ditemukan.');
        }

        $this->messages->delete($messageId);
        $this->audit->log('content_message_delete', 'contact_messages', $messageId);
        $this->success('Pesan dihapus.');

        Response::redirect('/admin/konten/pesan');
    }
}
