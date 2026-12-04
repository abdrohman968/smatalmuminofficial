<?php
/**
 * Partial: Modal Token Ujian
 *
 * @var string $csrf
 */
?>
<div id="tokenModal" class="modal-backdrop">
    <div class="modal is-sm">
        <div class="modal-header">
            <h3>Mulai Ujian</h3>
            <button type="button" class="modal-close" onclick="closeTokenModal()">&times;</button>
        </div>
        <form id="tokenForm" onsubmit="submitToken(event)">
            <input type="hidden" id="modalExamId" name="exam_id" value="">
            <div class="modal-body">
                <p id="modalExamTitle" style="font-weight:700;color:var(--brand-900);margin-bottom:8px;"></p>
                <div class="field">
                    <label class="field-label" for="tokenInput">Kode Token Ujian</label>
                    <input type="text" id="tokenInput" name="token" class="form-control mono" maxlength="8" placeholder="A1B2C3D4" required autocomplete="off" style="text-align:center;letter-spacing:.18em;text-transform:uppercase;font-weight:700;">
                </div>
                <div style="margin-top:12px;background:#fff7ed;border:1px solid #fed7aa;border-radius:12px;padding:12px;color:#7c2d12;font-size:12.5px;">
                    <div style="font-weight:800;margin-bottom:6px;">Peringatan Aturan Ujian</div>
                    <ul style="margin:0 0 10px 16px;padding:0;line-height:1.5;">
                        <li>Ujian wajib dikerjakan dalam mode layar penuh (full-screen).</li>
                        <li>Dilarang berpindah tab, membuka aplikasi lain, atau menyalin soal.</li>
                        <li>Setiap pelanggaran fokus otomatis tercatat oleh pengawas.</li>
                    </ul>
                    <label style="display:flex;align-items:flex-start;gap:8px;cursor:pointer;font-weight:700;color:#0f172a;">
                        <input type="checkbox" id="agreeExamRules" required style="margin-top:2px;width:16px;height:16px;">
                        <span>Saya siap mengikuti aturan ujian dan mengerjakan dengan jujur.</span>
                    </label>
                </div>
                <div id="modalError" class="field-error" style="display:none;"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeTokenModal()">Batal</button>
                <button type="submit" id="btnSubmitToken" class="btn btn-primary">Mulai Mengerjakan</button>
            </div>
        </form>
    </div>
</div>

<script nonce="<?= \App\Core\Csp::nonce() ?>">
const csrfToken = <?= json_encode($csrf) ?>;

function cbtDeviceId() {
    try {
        let id = localStorage.getItem('cbt_device_id');
        if (!id) {
            id = (window.crypto && typeof crypto.randomUUID === 'function')
                ? crypto.randomUUID()
                : Date.now().toString(36) + '-' + Math.random().toString(36).slice(2) + Math.random().toString(36).slice(2);
            localStorage.setItem('cbt_device_id', id);
        }
        document.cookie = 'cbt_device_id=' + encodeURIComponent(id) + '; path=/; max-age=31536000; SameSite=Lax';
        return id;
    } catch (_) {
        return '';
    }
}

function openTokenModal(examId, title) {
    document.getElementById('modalExamId').value = examId;
    document.getElementById('modalExamTitle').textContent = title;
    document.getElementById('tokenInput').value = '';
    const agree = document.getElementById('agreeExamRules');
    if (agree) agree.checked = false;
    document.getElementById('modalError').style.display = 'none';
    document.getElementById('tokenModal').classList.add('open');
    setTimeout(() => document.getElementById('tokenInput').focus(), 50);
}
function closeTokenModal() { document.getElementById('tokenModal').classList.remove('open'); }
window.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeTokenModal(); });
async function submitToken(e) {
    e.preventDefault();
    const examId = document.getElementById('modalExamId').value;
    const token = document.getElementById('tokenInput').value.trim();
    const agree = document.getElementById('agreeExamRules');
    const btn = document.getElementById('btnSubmitToken');
    const errDiv = document.getElementById('modalError');
    if (!token) return;
    if (agree && !agree.checked) {
        errDiv.textContent = 'Centang persetujuan aturan ujian terlebih dahulu.';
        errDiv.style.display = 'block';
        return;
    }
    try {
        const el = document.documentElement;
        const reqFs = el.requestFullscreen || el.webkitRequestFullscreen;
        if (reqFs && !document.fullscreenElement) {
            reqFs.call(el).catch(() => {});
        }
    } catch (_) {}
    btn.disabled = true; btn.textContent = 'Memverifikasi...'; errDiv.style.display = 'none';
    const deviceId = cbtDeviceId();
    try {
        const res = await fetch(`/api/exams/${examId}/start`, {
            method: 'POST',
            headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'X-Device-Id': deviceId},
            body: JSON.stringify({token: token, device_id: deviceId})
        });
        const data = await res.json();
        if (!res.ok) throw new Error(data.message || 'Gagal memulai ujian.');
        window.location.href = data.redirect;
    } catch (err) {
        errDiv.textContent = err.message; errDiv.style.display = 'block';
        btn.disabled = false; btn.textContent = 'Mulai Mengerjakan';
    }
}
</script>