# Metode pembayaran

Subscription, pembayaran kelas/event, dan Grow Ads memakai daftar metode aktif yang sama melalui `GatewayPricing`. Konfigurasi berada di `config/subscription.php` dan dapat diubah dengan `SUBSCRIPTION_PAYMENT_METHODS` untuk ketiga fitur tersebut.

## Metode aktif

Berdasarkan dashboard merchant yang diberikan pada 26 November 2026:

| Metode | Kode konfigurasi |
| --- | --- |
| CIMB Niaga Virtual Account | `cimb_va` |
| BNI Virtual Account | `bni_va` |
| BRI Virtual Account | `bri_va` |
| GoPay | `gopay` |
| Mandiri Bill Payment | `echannel` |
| PermataBank Virtual Account | `permata_va` |

BSI (`bsi_va`) dan GoPay Dynamic QRIS (`gopay_qris`) masih menunggu aktivasi, sehingga tidak dimasukkan ke daftar aktif. Metode lain dalam katalog juga tidak ditawarkan sampai diaktifkan secara eksplisit setelah disetujui.

## Perilaku checkout

- Subscription dan event memvalidasi metode yang dipilih terhadap daftar aktif, kemudian mengirim satu metode ke API checkout.
- Grow Ads mengirim seluruh daftar aktif melalui `enabled_payments`. Popup juga menerima daftar yang sama melalui `enabledPayments`, termasuk saat melanjutkan token lama. Konfigurasi kosong menghentikan pembuatan transaksi baru.
- GoPay memakai mode `deeplink` untuk membuka aplikasi e-wallet. QRIS belum diaktifkan. Setelah QRIS disetujui, konfigurasi dan mode checkout perlu diperiksa kembali sesuai kebijakan biaya tiap fitur.
- Tarif, pembulatan, dan verifikasi pembayaran tetap mengikuti alur yang sudah ada. Snapshot tagihan subscription dan event yang sudah dibuat tetap dipertahankan.

Parameter checkout mengikuti [referensi request Snap](https://docs.midtrans.com/reference/request-body-json-parameter) dan [referensi Snap JS](https://docs.midtrans.com/reference/snap-js). Mode GoPay dijelaskan pada [panduan fitur checkout](https://docs.midtrans.com/docs/snap-advanced-feature).

## Bahasa UI

UI aplikasi menggunakan nama metode, rincian biaya, dan tindakan seperti **Bayar Sekarang**, **Lanjutkan pembayaran**, serta **Cek status pembayaran**. Nama gateway tidak ditampilkan dalam instruksi, tombol, status, atau pesan kesalahan, termasuk halaman Admin. URL script, identifier integrasi, webhook, dan log tetap memakai nama teknis yang diperlukan. Tampilan popup yang disediakan pihak gateway tetap mengikuti kemampuan serta pengaturannya sendiri.

Penerapan skill `ui-ux-pro-max` berfokus pada pilihan yang tersedia, label jelas, serta feedback saat pembayaran dibuka. Prinsip Apple diterapkan pada penulisan dan aksesibilitas web: `writing.md › Getting started`, “Be clear”; `writing.md › Best practices`, “Be action oriented”; `buttons.md › Content`, “Ensure that each button clearly communicates its purpose.” Navigasi native Apple tidak diterapkan pada aplikasi web.

## Deploy dan verifikasi

Jika server sudah menetapkan `SUBSCRIPTION_PAYMENT_METHODS`, sesuaikan nilainya menjadi `cimb_va,bni_va,bri_va,gopay,echannel,permata_va`. Jalankan `php artisan config:cache` dan `npm run build` saat deploy agar daftar metode dan opsi popup terbaru dipakai.

Tes pembayaran memakai mock API; tidak membuat transaksi produksi. Verifikasi mencakup metode aktif di subscription/event, penolakan metode nonaktif, whitelist Grow Ads, snapshot tagihan lama, dan callback/webhook pembayaran.
