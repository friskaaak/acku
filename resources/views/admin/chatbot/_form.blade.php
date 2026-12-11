{{-- Variabel: $item, $categories, $action, $method (POST atau PUT) --}}
<form method="POST" action="{{ $action }}" data-prevent-double novalidate>
    @csrf
    @if ($method === 'PUT')
        @method('PUT')
    @endif
    <input type="hidden" name="from_log_id" value="{{ old('from_log_id', $fromLogId ?? '') }}">

    <div class="card">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-12 col-md-4">
                    <label for="category" class="form-label">Kategori</label>
                    <select id="category" name="category" class="form-select @error('category') is-invalid @enderror" required>
                        <option value="">Pilih kategori</option>
                        @foreach ($categories as $slug => $nama)
                            <option value="{{ $slug }}" @selected(old('category', $item->category) === $slug)>{{ $nama }}</option>
                        @endforeach
                    </select>
                    <div class="invalid-feedback">{{ $errors->first('category') }}</div>
                </div>

                <div class="col-12 col-md-8">
                    <label for="title" class="form-label">Judul informasi</label>
                    <input type="text" id="title" name="title" maxlength="150" value="{{ old('title', $item->title) }}"
                           class="form-control @error('title') is-invalid @enderror" required>
                    <div class="invalid-feedback">{{ $errors->first('title') }}</div>
                </div>

                <div class="col-12">
                    <label for="question" class="form-label">Pertanyaan yang sering diajukan (opsional)</label>
                    <input type="text" id="question" name="question" maxlength="255" value="{{ old('question', $item->question) }}"
                           class="form-control @error('question') is-invalid @enderror"
                           placeholder="Contoh: Apakah teknisi membawa alat sendiri?">
                    <div class="invalid-feedback">{{ $errors->first('question') }}</div>
                </div>

                <div class="col-12">
                    <label for="answer" class="form-label">Jawaban resmi ACKU</label>
                    <textarea id="answer" name="answer" rows="6" maxlength="1500"
                              class="form-control @error('answer') is-invalid @enderror" required>{{ old('answer', $item->answer) }}</textarea>
                    <div class="invalid-feedback">{{ $errors->first('answer') }}</div>
                    <div class="form-text">
                        <span id="answer-count">0</span>/1500 karakter.
                        Tulis seperti admin berbicara ke pelanggan. <strong>Jangan menulis harga atau nomor telepon di sini</strong>:
                        harga diambil otomatis dari data layanan, dan nomor WhatsApp dari pengaturan.
                    </div>
                </div>

                <div class="col-12">
                    <label for="keywords" class="form-label">Kata kunci dan sinonim (opsional)</label>
                    <input type="text" id="keywords" name="keywords" maxlength="500" value="{{ old('keywords', $item->keywords) }}"
                           class="form-control @error('keywords') is-invalid @enderror"
                           placeholder="Contoh: alat, peralatan, bawa alat, perlengkapan">
                    <div class="invalid-feedback">{{ $errors->first('keywords') }}</div>
                    <div class="form-text">
                        Pisahkan dengan koma. Isi cara lain pelanggan menanyakan hal yang sama. Semakin lengkap, semakin mudah chatbot menemukan informasi ini.
                    </div>
                </div>

                <div class="col-12">
                    <input type="hidden" name="is_active" value="0">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1"
                               @checked(old('is_active', $item->is_active))>
                        <label class="form-check-label" for="is_active">Aktif (dipakai chatbot untuk menjawab)</label>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="d-grid d-md-flex gap-2 justify-content-md-end mt-3">
        <a href="{{ $item->exists ? route('admin.chatbot.show', $item) : route('admin.chatbot.index') }}"
           class="btn btn-outline-primary rounded-pill px-4">Batal</a>
        <button type="submit" class="btn btn-primary rounded-pill px-4">Simpan</button>
    </div>
</form>