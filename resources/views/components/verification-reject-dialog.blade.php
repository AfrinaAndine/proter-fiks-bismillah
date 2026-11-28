<dialog class="verification-dialog" id="verification-reject-dialog" aria-labelledby="verification-reject-title">
    <form method="post" id="verification-reject-form" action="">
        @csrf
        <div class="verification-dialog-header">
            <div>
                <h2 id="verification-reject-title">Tolak Verifikasi</h2>
                <p id="verification-reject-description">Tuliskan alasan penolakan sebelum melanjutkan.</p>
            </div>
            <button type="button" class="verification-dialog-close" data-close-reject-dialog aria-label="Tutup">&times;</button>
        </div>
        <label for="verification-reject-reason">Alasan Penolakan <span aria-hidden="true">*</span>
            <textarea id="verification-reject-reason" name="reason" rows="4" maxlength="1000" required placeholder="Tuliskan alasan penolakan secara jelas..."></textarea>
        </label>
        <div class="verification-dialog-actions">
            <button type="button" class="button button-outline" data-close-reject-dialog>Batal</button>
            <button type="submit" class="danger">Konfirmasi Tolak</button>
        </div>
    </form>
</dialog>

@once
<script>
(() => {
    const initializeRejectDialog = () => {
        const dialog = document.getElementById('verification-reject-dialog');
        const form = document.getElementById('verification-reject-form');
        const description = document.getElementById('verification-reject-description');
        const reason = document.getElementById('verification-reject-reason');
        if (!dialog || !form || !description || !reason) return;

        document.addEventListener('click', (event) => {
            const trigger = event.target.closest('[data-open-reject-dialog]');
            if (trigger) {
                form.action = trigger.dataset.rejectUrl || '';
                description.textContent = `Tuliskan alasan penolakan untuk ${trigger.dataset.rejectLabel || 'transaksi ini'}.`;
                reason.value = '';
                if (typeof dialog.showModal === 'function') {
                    dialog.showModal();
                    window.setTimeout(() => reason.focus(), 50);
                }
                return;
            }
            if (event.target.closest('[data-close-reject-dialog]')) dialog.close();
        });

        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) dialog.close();
        });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initializeRejectDialog, { once: true });
    } else initializeRejectDialog();
})();
</script>
@endonce
