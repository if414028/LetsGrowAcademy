<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <title>Terima kasih sudah mendaftar | Let's Grow Community</title>
    @include('partials.nunito-font')
    @vite('resources/css/app.css')
    @include('grow-ads.pixel', ['pixelId' => $growAdPixelId, 'registration' => true, 'purchase' => $purchase])
</head>
<body class="recruitment-page recruitment-community-page">
    <main class="recruitment-success" aria-labelledby="registration-success-title">
        <div class="recruitment-success-content">
            <span class="recruitment-success-icon" aria-hidden="true"><x-recruitment-icon name="check" /></span>
            <h1 id="registration-success-title">Terima kasih sudah mendaftar!</h1>
            <p>Pembayaran Anda sudah terkonfirmasi.</p>
            <p class="recruitment-registration-code">Kode pendaftaran: <strong>{{ $lead->registrationId() }}</strong></p>
            @include('subscriber-recruitment.event-details', ['eventDetails' => $lead->only(['seminar_name', 'batch_id', 'batch_starts_at'])])
            <div class="recruitment-chat-action">
                <a id="registration-whatsapp" class="recruitment-button" href="{{ $contactAdminUrl }}">Chat via WhatsApp <x-recruitment-icon name="chat" /></a>
                <p>Kirim pesan yang sudah disiapkan di WhatsApp untuk mendapatkan informasi seminar dan langkah berikutnya.</p>
            </div>
        </div>
    </main>
    <script>
        (() => {
            const whatsappLink = document.getElementById('registration-whatsapp');
            whatsappLink.addEventListener('click', () => {
                window.history.replaceState({ ...window.history.state, registrationWhatsAppOpened: true }, '');
            });

            const openWhatsApp = () => {
                if (!window.history.state?.registrationWhatsAppOpened) whatsappLink.click();
            };

            @if ($growAdPixelId)
                // Give the conversion pixel time to load without blocking the WhatsApp handoff.
                const fallback = window.setTimeout(openWhatsApp, 2500);
                window.addEventListener('load', () => {
                    window.clearTimeout(fallback);
                    window.setTimeout(openWhatsApp, 350);
                }, { once: true });
            @else
                openWhatsApp();
            @endif
        })();
    </script>
</body>
</html>
