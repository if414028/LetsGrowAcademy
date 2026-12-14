<x-dashboard-layout>
    <section class="ga-page" data-grow-ads><header class="ga-page-header"><div><a class="ga-back" href="{{ route('admin.grow-ads.index') }}"><x-grow-ad-icon name="back" />Kampanye pengguna</a><h1>Kampanye #{{ $campaign->id }}</h1><p>{{ $campaign->user->full_name ?: $campaign->user->name }} · {{ $campaign->user->email }}</p></div><span class="ga-status ga-status--{{ $campaign->status }}">{{ $campaign->status_label }}</span></header>
        @include('grow-ads.partials.feedback')
        <div class="ga-checkout-layout"><section class="ga-panel"><h2>Landing page pembimbing</h2><p class="ga-panel-description">{{ $campaign->user->full_name ?: $campaign->user->name }} ditampilkan sebagai pembimbing. Gunakan tautan masing-masing konten di bawah sebagai tujuan iklan agar pendaftaran tercatat pada kampanye ini.</p><a class="ga-text-link" href="{{ route('subscriber-recruitment.show', $campaign->user->landing_page_slug) }}" target="_blank" rel="noopener">Pratinjau landing page <span aria-hidden="true">↗</span><span class="sr-only">(tab baru)</span></a><p class="ga-footnote">{{ $campaign->user->hasActiveSubscription() && $campaign->user->whatsapp_url ? 'Landing page siap digunakan.' : 'Landing page belum tersedia. Periksa subscription dan nomor WhatsApp pemilik.' }}</p></section><aside class="ga-panel"><h2>Rincian pembayaran</h2>@include('grow-ads.partials.cost', ['item' => $campaign->toArray()])<p class="ga-footnote">{{ $campaign->payment_status === 'paid' ? 'Pembayaran kampanye terkonfirmasi.' : 'Pembayaran belum terkonfirmasi; penyiapan iklan terkunci.' }}</p></aside></div>
        @if($campaign->payment_status === 'paid')
            <form method="POST" action="{{ route('admin.grow-ads.update', $campaign) }}" class="ga-admin-campaign" x-data="{busy:false}" @submit="busy=true">@csrf @method('PUT')
                <section class="ga-panel">
                    <h2>Penyiapan iklan</h2>
                    <p class="ga-panel-description">Isi Meta Ad ID satu kali untuk pengguna ini. Atur status kampanye setelah semua iklan siap ditayangkan di Meta Ads.</p>
                    <div class="ga-field">
                        <label for="meta_ad_id">Meta Ad ID</label>
                        <input name="meta_ad_id" id="meta_ad_id" inputmode="numeric" pattern="[0-9]{5,40}" maxlength="40" value="{{ old('meta_ad_id', $metaAdId) }}" placeholder="5–40 digit" aria-describedby="meta-ad-help">
                        <p id="meta-ad-help">Digunakan untuk seluruh iklan milik pengguna ini dan otomatis terisi pada kampanye berikutnya.</p>
                        @if($legacyMetaAdIds->count() > 1)
                            <p>Data lama memiliki Meta Ad ID berbeda: {{ $legacyMetaAdIds->implode(', ') }}. Periksa dan isi satu ID yang akan digunakan untuk pengguna ini.</p>
                        @endif
                    </div>
                    <div class="ga-field"><label for="campaign_status">Status kampanye</label><select name="status" id="campaign_status">@foreach(['preparing' => 'Sedang disiapkan', 'active' => 'Sedang berjalan', 'completed' => 'Selesai'] as $key => $label)@if(in_array($key, match($campaign->status) {'preparing' => ['preparing','active'], 'active' => ['active','completed'], default => ['completed']}))<option value="{{ $key }}" @selected(old('status', $campaign->status) === $key)>{{ $label }}</option>@endif @endforeach</select><p>{{ $campaign->starts_at ? 'Mulai '.$campaign->starts_at->timezone('Asia/Jakarta')->format('d M Y, H:i').' WIB. Jadwal tidak diulang saat menyimpan.' : 'Pilih “Sedang berjalan” setelah iklan siap. Durasi dihitung dari waktu tersebut.' }}</p></div>
                    <div class="ga-field"><label for="admin_note">Catatan untuk pemilik kampanye (opsional)</label><textarea name="admin_note" id="admin_note" rows="3" maxlength="2000">{{ old('admin_note', $campaign->admin_note) }}</textarea></div>
                </section>
                <section class="ga-panel"><h2>Konten & data Meta Ads</h2><p class="ga-panel-description">Isi Meta Pixel ID untuk masing-masing konten. Gunakan pixel yang sama dengan pengaturan iklannya di Meta Ads. Kosongkan tayangan dan klik jika data belum tersedia.</p>
                    @foreach($campaign->placements as $placement)
                        <article class="ga-admin-placement">
                            <div class="ga-admin-placement-heading" x-data>
                                <div class="ga-admin-placement-preview" x-ref="previewFrame">
                                    @include('grow-ads.partials.media', ['item' => $placement])
                                    <button type="button" class="ga-media-preview-trigger" x-cloak x-ref="previewTrigger"
                                        aria-haspopup="dialog" aria-controls="ga-media-dialog-{{ $placement->id }}"
                                        @click="
                                            $refs.previewFrame.querySelector('video')?.pause();
                                            $refs.mediaDialog.querySelector('video')?.setAttribute('preload', 'metadata');
                                            $refs.mediaDialog.showModal()
                                        ">
                                        <x-grow-ad-icon name="eye" /> Lihat detail<span class="sr-only"> {{ $placement->title }}</span>
                                    </button>
                                </div>
                                <div class="ga-admin-placement-copy"><h3>{{ $placement->title }}</h3><p>{{ $placement->description }}</p></div>

                                <dialog id="ga-media-dialog-{{ $placement->id }}" class="ga-media-dialog" x-ref="mediaDialog"
                                    aria-labelledby="ga-media-title-{{ $placement->id }}" @click.self="$el.close()"
                                    @close="$el.querySelector('video')?.pause(); $refs.previewTrigger.focus()">
                                    <div>
                                        <header class="ga-media-dialog-header">
                                            <h3 id="ga-media-title-{{ $placement->id }}">{{ $placement->title }}</h3>
                                            <button type="button" class="ga-button ga-button--secondary" @click="$refs.mediaDialog.close()" autofocus>Tutup</button>
                                        </header>
                                        <div class="ga-media-dialog-stage">
                                            @include('grow-ads.partials.media', ['item' => $placement, 'preload' => 'none'])
                                        </div>
                                    </div>
                                </dialog>
                            </div>
                            <input type="hidden" name="placements[{{ $loop->index }}][id]" value="{{ $placement->id }}">
                            <div class="ga-field"><label for="link-{{ $placement->id }}">Tautan tujuan iklan untuk konten ini</label><div class="ga-copy" x-data="growAdCopy"><input id="link-{{ $placement->id }}" readonly value="{{ $placement->landingUrl() }}" @focus="$event.target.select()"><button type="button" class="ga-button ga-button--secondary" @click="copy($el.previousElementSibling)" x-text="copied ? 'Tersalin' : 'Salin tautan'">Salin tautan</button><p x-show="message" x-text="message" x-cloak role="status"></p></div></div>
                            <div class="ga-field">
                                <label for="pixel-{{ $placement->id }}">Meta Pixel ID</label>
                                <input name="placements[{{ $loop->index }}][pixel_id]" id="pixel-{{ $placement->id }}" inputmode="numeric" pattern="[0-9]{5,30}" maxlength="30" value="{{ old('placements.'.$loop->index.'.pixel_id', $placement->pixel_id) }}" placeholder="5–30 digit" aria-describedby="pixel-help-{{ $placement->id }}">
                                <p id="pixel-help-{{ $placement->id }}">Salin angka Pixel ID dari Events Manager untuk pixel yang digunakan iklan ini. Setelah disimpan, tautan tujuan konten ini otomatis memuat pixel tersebut saat kampanye berjalan. Beberapa konten boleh memakai Pixel ID yang sama.</p>
                            </div>
                            <div class="ga-metrics-inputs"><div class="ga-field"><label for="impressions-{{ $placement->id }}">Tayangan</label><input name="placements[{{ $loop->index }}][impressions]" id="impressions-{{ $placement->id }}" type="number" min="0" max="1000000000000" value="{{ old('placements.'.$loop->index.'.impressions', $placement->impressions) }}" placeholder="Belum tersedia"></div><div class="ga-field"><label for="clicks-{{ $placement->id }}">Klik</label><input name="placements[{{ $loop->index }}][clicks]" id="clicks-{{ $placement->id }}" type="number" min="0" max="1000000000000" value="{{ old('placements.'.$loop->index.'.clicks', $placement->clicks) }}" placeholder="Belum tersedia"></div></div>
                        </article>
                    @endforeach
                </section>
                <div class="ga-form-footer"><p>Isi Meta Ad ID pengguna dan Meta Pixel ID setiap konten sebelum kampanye berjalan.</p><button type="submit" class="ga-button" :disabled="busy" x-text="busy ? 'Menyimpan…' : 'Simpan penyiapan & performa'">Simpan penyiapan &amp; performa</button></div>
            </form>
        @endif
        @include('grow-ads.partials.leads', ['admin' => true])
    </section>
</x-dashboard-layout>
