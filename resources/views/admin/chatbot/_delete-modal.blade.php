<div class="modal fade" id="hapusModal" tabindex="-1" aria-labelledby="hapusModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" id="hapus-form" action="#" data-prevent-double>
                @csrf
                @method('DELETE')
                <div class="modal-header">
                    <h2 class="modal-title h5" id="hapusModalLabel">Hapus informasi?</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-2">Kamu akan menghapus: <strong id="hapus-judul"></strong>. Tindakan ini tidak bisa dibatalkan.</p>
                    <p class="small text-secondary mb-2">Kalau hanya ingin chatbot berhenti memakainya, pilih Nonaktifkan saja.</p>
                    <div id="hapus-bawaan" class="alert alert-warning small mb-0 d-none">
                        Ini item bawaan seeder. Kalau seeder dijalankan lagi, item ini dibuat ulang.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-primary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger rounded-pill px-4">Ya, Hapus</button>
                </div>
            </form>
        </div>
    </div>
</div>