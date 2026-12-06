@php $waUrl = \App\Support\WhatsApp::link('Halo ACKU, saya mau tanya soal layanan AC.'); @endphp

<div id="acku-chat" class="no-print"
     data-message-url="{{ route('chatbot.message') }}"
     data-wa-url="{{ $waUrl }}"
     data-contact-url="{{ route('pages.contact', [], false) }}"
     data-max-length="{{ (int) config('chatbot.max_message_length', 300) }}">

    <button type="button" class="chat-launcher" aria-label="Buka Asisten ACKU"
            aria-expanded="false" aria-controls="chat-panel">
        <i class="bi bi-chat-dots-fill chat-icon-open" aria-hidden="true"></i>
        <i class="bi bi-x-lg chat-icon-close" aria-hidden="true"></i>
    </button>

    <section id="chat-panel" class="chat-panel" role="dialog" aria-label="Asisten ACKU" hidden>
        <header class="chat-header">
            <div>
                <strong>Asisten ACKU</strong>
                <div class="small text-secondary">Dibantu AI, bisa keliru</div>
            </div>
            <div class="d-flex align-items-center gap-1">
                <button type="button" class="btn btn-sm btn-link text-secondary chat-reset"
                        aria-label="Mulai percakapan baru" title="Percakapan baru">
                    <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                </button>
                <button type="button" class="btn-close chat-close" aria-label="Tutup asisten"></button>
            </div>
        </header>

        <div class="chat-log" aria-live="polite"></div>

        <form class="chat-form" autocomplete="off">
            <label class="visually-hidden" for="chat-input">Tulis pertanyaan</label>
            <input id="chat-input" class="form-control chat-input" type="text"
                   maxlength="{{ (int) config('chatbot.max_message_length', 300) }}" placeholder="Tulis pertanyaan...">
            <button type="submit" class="btn btn-primary" aria-label="Kirim pertanyaan">
                <i class="bi bi-send-fill" aria-hidden="true"></i>
            </button>
        </form>
    </section>
</div>