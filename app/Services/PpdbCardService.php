<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Settings;
use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * Kartu pendaftaran SPMB (PDF A4) untuk pendaftar — kop sekolah, identitas
 * pendaftar, nomor pendaftaran, status, dan petunjuk penggunaan. Bukan dokumen
 * resmi kelulusan; teks status mengikuti alur verifikasi seleksi.
 */
final class PpdbCardService
{
    /**
     * @param array<string, mixed> $registrant baris dari PpdbRepository::findByRegistrationNumber()
     */
    public function render(array $registrant): string
    {
        $settings = Settings::all();
        $schoolName = htmlspecialchars($settings['school_name'] ?? "SMA Terpadu Al-Mu'min", ENT_QUOTES, 'UTF-8');
        $brand = htmlspecialchars($settings['theme_color'] ?? '#07543C', ENT_QUOTES, 'UTF-8');

        $e = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');

        $statusMap = [
            'pending' => 'Menunggu verifikasi berkas',
            'verified' => 'Berkas terverifikasi',
            'accepted' => 'Diterima',
            'rejected' => 'Tidak lolos seleksi',
        ];
        $status = $statusMap[(string)($registrant['status'] ?? 'pending')] ?? 'Status belum diketahui';

        $gender = (string)($registrant['gender'] ?? '');
        $genderText = $gender === 'M' ? 'Laki-laki' : ($gender === 'F' ? 'Perempuan' : '-');

        $html = <<<HTML
<!doctype html>
<html lang="id">
<head><meta charset="utf-8">
<style>
    body { font-family: 'DejaVu Sans', sans-serif; color: #1F2937; font-size: 12px; }
    .kop { text-align: center; border-bottom: 3px double {$brand}; padding-bottom: 10px; margin-bottom: 18px; }
    .kop h2 { margin: 0; font-size: 18px; color: {$brand}; }
    .kop p { margin: 4px 0 0; font-size: 11px; color: #4B5563; }
    .title { text-align: center; font-weight: bold; font-size: 14px; margin: 6px 0 16px; }
    table.identitas { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
    table.identitas td { padding: 4px 6px; vertical-align: top; }
    table.identitas td.k { width: 26%; font-weight: bold; }
    .number-box { border: 2px solid {$brand}; border-radius: 8px; text-align: center; padding: 14px; margin: 10px 0 16px; }
    .number-box .label { font-size: 10px; text-transform: uppercase; letter-spacing: 1px; color: #4B5563; }
    .number-box .number { font-size: 22px; font-weight: bold; color: {$brand}; }
    .status-pill { display: inline-block; padding: 4px 12px; border-radius: 999px; border: 1px solid {$brand}; color: {$brand}; font-weight: bold; font-size: 11px; }
    .note { font-size: 10.5px; color: #374151; background: #F3F4F6; padding: 10px; border-radius: 6px; line-height: 1.6; }
    .footer { margin-top: 18px; font-size: 10px; color: #6B7280; border-top: 1px solid #D1D5DB; padding-top: 8px; }
</style>
</head>
<body>
    <div class="kop">
        <h2>{$schoolName}</h2>
        <p>Kartu Pendaftaran Seleksi Penerimaan Murid Baru (SPMB)</p>
    </div>

    <div class="title">KARTU PENDAFTARAN</div>

    <table class="identitas">
        <tr><td class="k">Nama Lengkap</td><td>: <strong>{$e($registrant['full_name'] ?? '-')}</strong></td></tr>
        <tr><td class="k">NISN</td><td>: {$e($registrant['nisn'] ?? '-')}</td></tr>
        <tr><td class="k">Jenis Kelamin</td><td>: {$e($genderText)}</td></tr>
        <tr><td class="k">Tanggal Lahir</td><td>: {$e($registrant['birth_date'] ?? '-')}</td></tr>
        <tr><td class="k">Tempat Lahir</td><td>: {$e($registrant['birth_place'] ?? '-')}</td></tr>
        <tr><td class="k">Asal Sekolah</td><td>: {$e($registrant['previous_school'] ?? '-')}</td></tr>
        <tr><td class="k">Orang Tua/Wali</td><td>: {$e($registrant['parent_name'] ?? '-')}</td></tr>
        <tr><td class="k">Tanggal Daftar</td><td>: {$e(date('j F Y', strtotime((string)($registrant['created_at'] ?? 'now'))))}</td></tr>
    </table>

    <div class="number-box">
        <div class="label">Nomor Pendaftaran</div>
        <div class="number">{$e($registrant['registration_number'] ?? '-')}</div>
    </div>

    <p>Status seleksi: <span class="status-pill">{$e($status)}</span></p>

    <div class="note">
        <strong>Petunjuk penggunaan kartu:</strong>
        <ol style="margin:6px 0 0; padding-left:16px;">
            <li>Simpan kartu ini (cetak atau berkas PDF) sebagai bukti pendaftaran.</li>
            <li>Status seleksi diperiksa di halaman <em>Cek Status SPMB</em> menggunakan nomor pendaftaran dan tanggal lahir.</li>
            <li>Ikuti pengumuman resmi sekolah untuk jadwal tes/verifikasi dan pengumuman hasil.</li>
            <li>Kartu ini bukan surat keputusan kelulusan; hasil akhir mengikuti pengumuman resmi sekolah.</li>
        </ol>
    </div>

    <div class="footer">
        Dicetak pada {$e(date('j F Y H:i'))} &middot; Dokumen dihasilkan otomatis oleh sistem website {$schoolName}.
    </div>
</body>
</html>
HTML;

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');
        $pdf = new Dompdf($options);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4', 'portrait');
        $pdf->render();

        return (string)$pdf->output();
    }
}
