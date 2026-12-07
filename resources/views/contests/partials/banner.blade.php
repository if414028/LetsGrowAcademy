@php
    $maxSizeKb = \App\Models\Contest::BANNER_MAX_SIZE_KB;
    $maxSizeMb = $maxSizeKb / 1024;
    $sizeMessage = "Ukuran banner maksimal {$maxSizeMb} MB.";
@endphp

<div class="md:col-span-2" x-data="{ bannerTooLarge: false }">
    <label for="contest-banner" class="text-sm font-semibold text-gray-700">Banner (Opsional)</label>

    @if (!empty($bannerSrc))
        <div class="mt-2 flex items-center gap-3">
            <img src="{{ $bannerSrc }}" alt="Banner" class="h-16 w-16 rounded-xl border object-cover">
            <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                <input type="checkbox" name="remove_banner" value="1"
                    class="rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                    {{ old('remove_banner') ? 'checked' : '' }}>
                Hapus banner
            </label>
        </div>
    @endif

    <input id="contest-banner" type="file" name="banner" accept="image/*" aria-describedby="contest-banner-hint"
        data-size-message="{{ $sizeMessage }}" x-bind:aria-invalid="bannerTooLarge ? 'true' : null"
        x-on:change="
            const input = $event.currentTarget;
            bannerTooLarge = (input.files[0]?.size ?? 0) > {{ $maxSizeKb * 1024 }};
            input.setCustomValidity(bannerTooLarge ? input.dataset.sizeMessage : '');
        "
        class="mt-2 block w-full text-sm text-gray-600
            file:mr-4 file:rounded-xl file:border-0 file:bg-gray-100
            file:px-4 file:py-2 file:text-sm file:font-semibold
            file:text-gray-700 hover:file:bg-gray-200">
    <p id="contest-banner-hint" class="mt-2 text-xs text-gray-500">
        {{ $sizeMessage }}
        @if (!empty($bannerSrc))
            Banner baru akan mengganti banner sebelumnya.
        @endif
    </p>
    <p x-show="bannerTooLarge" x-cloak role="alert" class="mt-2 text-sm text-red-600">
        Pilih gambar yang lebih kecil untuk melanjutkan.
    </p>
</div>
