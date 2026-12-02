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
                <p style="margin:10px 0 0;font-size:12.5px;color:#475569;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:10px 12px;">
                    Setelah masuk, ujian <strong>wajib dikerjakan dalam mode layar penuh</strong>. Pindah tab atau keluar layar penuh akan tercatat oleh pengawas.
                </p>
                <div id="modalError" class="field-error" style="display:none;"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeTokenModal()">Batal</button>
                <button type="submit" id="btnSubmitToken" class="btn btn-primary">Mulai Mengerjakan</button>
            </div>
        </form>
    </div>
</div>

<script>
const csrfToken = <?= json_encode($csrf) ?>;

function openTokenModal(examId, title) {
    document.getElementById('modalExamId').value = examId;
    document.getElementById('modalExamTitle').textContent = title;
    document.getElementById('tokenInput').value = '';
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
    const btn = document.getElementById('btnSubmitToken');
    const errDiv = document.getElementById('modalError');
    if (!token) return;
    btn.disabled = true; btn.textContent = 'Memverifikasi...'; errDiv.style.display = 'none';
    try {
        const res = await fetch(`/api/exams/${examId}/start`, {
            method: 'POST',
            headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken},
            body: JSON.stringify({token: token})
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