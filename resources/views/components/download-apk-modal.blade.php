@props(['showAndroidBar' => false])

@php
    $appVersion    = config('toko.mobile_app.version', 'v1.2.2');
    $releasesUrl   = config('toko.mobile_app.releases_url', 'https://github.com/gsibyte-ops/eco-tahu-mobile/releases/latest');
    $apkArm64Url   = config('toko.mobile_app.apk_arm64_url');
    $apkArm64Mb    = config('toko.mobile_app.apk_arm64_mb', '23.4 MB');
    $apkArm32Url   = config('toko.mobile_app.apk_arm32_url');
    $apkArm32Mb    = config('toko.mobile_app.apk_arm32_mb', '20.9 MB');
@endphp

@if ($showAndroidBar)
    {{-- SMART ANDROID AUTO-HIDE MINI-BAR (Hanya tampil di HP Android, otomatis sembunyi saat Footer masuk layar) --}}
    <div id="ecotahuApkMiniBar"
         aria-hidden="true"
         class="fixed bottom-3 left-3 right-3 sm:left-auto sm:right-5 sm:max-w-sm hidden transition-all duration-300 ease-out opacity-0 translate-y-4 pointer-events-none"
         style="z-index: 180;">
        <div class="rounded-2xl px-3.5 py-2.5 flex items-center gap-3 shadow-2xl"
             style="background: rgb(var(--surface) / 0.92); backdrop-filter: blur(20px) saturate(160%); -webkit-backdrop-filter: blur(20px) saturate(160%); border: 1px solid rgb(var(--brand) / 0.35); box-shadow: 0 14px 36px rgb(0 0 0 / 0.28);">
            <div class="w-9 h-9 rounded-xl flex items-center justify-center text-white shrink-0 brand-gradient">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M17.6 9.48l1.84-3.18c.16-.31.04-.69-.26-.85-.29-.15-.65-.06-.83.22l-1.88 3.24a11.463 11.463 0 00-8.94 0L5.65 5.67c-.19-.29-.55-.38-.84-.22-.3.16-.42.54-.26.85L6.4 9.48C3.3 11.25 1.28 14.44 1 18h22c-.28-3.56-2.3-6.75-5.4-8.52zM7 15.25a1.25 1.25 0 110-2.5 1.25 1.25 0 010 2.5zm10 0a1.25 1.25 0 110-2.5 1.25 1.25 0 010 2.5z"/>
                </svg>
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-xs font-extrabold leading-tight truncate" style="color: rgb(var(--text-primary));">Aplikasi EcoTahu Android</p>
                <p class="text-[11px] leading-tight truncate mt-0.5" style="color: rgb(var(--text-muted));">Checkout GPS &amp; Push Notif ETA</p>
            </div>
            <button type="button"
                    onclick="window.openDownloadApkModal()"
                    class="px-3 py-1.5 rounded-xl text-xs font-bold text-white shrink-0 transition hover:brightness-110"
                    style="background: var(--gradient-brand);">
                Unduh
            </button>
            <button type="button"
                    onclick="window.dismissApkMiniBar()"
                    aria-label="Tutup banner aplikasi"
                    title="Tutup"
                    class="p-1 rounded-lg transition hover:opacity-100 opacity-65 shrink-0"
                    style="color: rgb(var(--text-muted));">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
    </div>
@endif

{{-- MODAL DOWNLOAD APK TRANSPARAN (Tidak auto-download, bebas iklan) --}}
<div id="ecotahuDownloadApkModal"
     role="dialog"
     aria-modal="true"
     aria-labelledby="downloadApkModalTitle"
     class="fixed inset-0 hidden items-center justify-center p-4"
     style="z-index: 260;">
    <div onclick="window.closeDownloadApkModal()"
         class="fixed inset-0 bg-black/60 backdrop-blur-sm"></div>

    <div class="relative w-full max-w-md rounded-3xl p-5 sm:p-6 shadow-2xl space-y-4 overflow-y-auto max-h-[90vh]"
         style="background: rgb(var(--surface)); border: 1px solid rgb(var(--border)); z-index: 261;">

        {{-- Header --}}
        <div class="flex items-start justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-2xl flex items-center justify-center text-white shrink-0 brand-gradient">
                    <svg class="w-6 h-6" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M17.6 9.48l1.84-3.18c.16-.31.04-.69-.26-.85-.29-.15-.65-.06-.83.22l-1.88 3.24a11.463 11.463 0 00-8.94 0L5.65 5.67c-.19-.29-.55-.38-.84-.22-.3.16-.42.54-.26.85L6.4 9.48C3.3 11.25 1.28 14.44 1 18h22c-.28-3.56-2.3-6.75-5.4-8.52zM7 15.25a1.25 1.25 0 110-2.5 1.25 1.25 0 010 2.5zm10 0a1.25 1.25 0 110-2.5 1.25 1.25 0 010 2.5z"/>
                    </svg>
                </div>
                <div>
                    <h3 id="downloadApkModalTitle" class="text-base font-extrabold leading-tight" style="color: rgb(var(--text-primary));">
                        Unduh EcoTahu Android
                    </h3>
                    <p class="text-xs mt-0.5" style="color: rgb(var(--text-muted));">
                        Versi Resmi <b style="color: rgb(var(--brand));">{{ $appVersion }}</b> · Sumber GitHub (Tanpa Iklan)
                    </p>
                </div>
            </div>
            <button type="button"
                    onclick="window.closeDownloadApkModal()"
                    aria-label="Tutup modal"
                    class="w-8 h-8 rounded-xl flex items-center justify-center transition"
                    style="background: rgb(var(--bg-secondary)); color: rgb(var(--text-muted)); border: 1px solid rgb(var(--border-soft));">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        {{-- Opsi Utama: Halaman GitHub Releases Resmi (Transparan & Manual) --}}
        <div class="rounded-2xl p-3.5 space-y-2.5"
             style="background: rgb(var(--brand-soft) / 0.55); border: 1px solid rgb(var(--brand) / 0.35);">
            <div class="flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-xs font-extrabold" style="color: rgb(var(--text-primary));">Halaman Rilis Resmi (GitHub)</p>
                    <p class="text-[11px]" style="color: rgb(var(--text-secondary));">Lihat catatan versi &amp; unduh manual dengan aman</p>
                </div>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold text-white shrink-0" style="background: var(--gradient-brand);">Disarankan</span>
            </div>
            <a href="{{ $releasesUrl }}"
               target="_blank"
               rel="noopener noreferrer"
               class="w-full py-2.5 px-4 rounded-xl text-xs font-bold text-white flex items-center justify-center gap-2 transition hover:brightness-110"
               style="background: var(--gradient-brand); box-shadow: 0 6px 18px rgb(var(--brand) / 0.30);">
                <span>Buka Halaman GitHub Releases</span>
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/>
                </svg>
            </a>
        </div>

        {{-- Opsi Unduh Langsung File APK dari GitHub Releases --}}
        @if ($apkArm64Url || $apkArm32Url)
            <div class="space-y-2">
                <p class="text-[11px] font-bold uppercase tracking-wider" style="color: rgb(var(--text-muted));">Atau Unduh File APK Langsung:</p>
                <div class="grid grid-cols-2 gap-2.5">
                    @if ($apkArm64Url)
                        <a href="{{ $apkArm64Url }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="rounded-xl p-3 text-left transition block hover:-translate-y-0.5"
                           style="background: rgb(var(--bg-secondary)); border: 1px solid rgb(var(--border-soft));">
                            <p class="text-xs font-extrabold" style="color: rgb(var(--text-primary));">Android 64-bit</p>
                            <p class="text-[11px] mt-0.5" style="color: rgb(var(--text-muted));">arm64-v8a · {{ $apkArm64Mb }}</p>
                            <p class="text-[10px] font-semibold mt-1" style="color: rgb(var(--brand));">HP Modern (Rekomendasi)</p>
                        </a>
                    @endif
                    @if ($apkArm32Url)
                        <a href="{{ $apkArm32Url }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="rounded-xl p-3 text-left transition block hover:-translate-y-0.5"
                           style="background: rgb(var(--bg-secondary)); border: 1px solid rgb(var(--border-soft));">
                            <p class="text-xs font-extrabold" style="color: rgb(var(--text-primary));">Android 32-bit</p>
                            <p class="text-[11px] mt-0.5" style="color: rgb(var(--text-muted));">armeabi-v7a · {{ $apkArm32Mb }}</p>
                            <p class="text-[10px] font-semibold mt-1" style="color: rgb(var(--text-secondary));">Untuk HP Lawas</p>
                        </a>
                    @endif
                </div>
            </div>
        @endif

        {{-- Panduan Instalasi 3 Langkah --}}
        <div class="rounded-2xl p-3.5 text-xs space-y-1.5"
             style="background: rgb(var(--warning-soft) / 0.55); border: 1px solid rgb(var(--warning) / 0.35);">
            <p class="font-bold" style="color: rgb(var(--warning));">Cara Instalasi di Android:</p>
            <ol class="list-decimal list-inside space-y-0.5 text-[11px] leading-relaxed" style="color: rgb(var(--text-secondary));">
                <li>Unduh file <b>.apk</b> dari tautan GitHub Releases resmi di atas.</li>
                <li>Buka file APK yang sudah selesai diunduh di HP Android Anda.</li>
                <li>Jika diminta, aktifkan izin <b>"Instal dari Sumber Tidak Dikenal"</b>.</li>
            </ol>
            <p class="pt-1 text-[11px]" style="color: rgb(var(--text-muted));">
                <i>Pengguna iPhone (iOS)?</i> Buka web ini di Safari lalu pilih <b>Add to Home Screen</b>.
            </p>
        </div>
    </div>
</div>

<script>
    (function () {
        if (window.__ecotahuApkInit) return;
        window.__ecotahuApkInit = true;

        const DISMISS_KEY = 'ecotahu_apk_bar_dismissed_v1';
        const modal = document.getElementById('ecotahuDownloadApkModal');
        const miniBar = document.getElementById('ecotahuApkMiniBar');

        let isFooterVisible = false;
        let isModalOpen = false;
        let isDismissed = false;
        let isAndroidDevice = false;

        try {
            isDismissed = localStorage.getItem(DISMISS_KEY) === '1';
        } catch (e) {}

        isAndroidDevice = /Android/i.test(navigator.userAgent || '');

        function syncMiniBar() {
            if (!miniBar) return;
            const shouldShow = isAndroidDevice && !isDismissed && !isFooterVisible && !isModalOpen;
            if (shouldShow) {
                miniBar.classList.remove('hidden');
                miniBar.setAttribute('aria-hidden', 'false');
                requestAnimationFrame(function () {
                    miniBar.classList.remove('opacity-0', 'translate-y-4', 'pointer-events-none');
                    miniBar.classList.add('opacity-100', 'translate-y-0');
                });
            } else {
                miniBar.classList.add('opacity-0', 'translate-y-4', 'pointer-events-none');
                miniBar.classList.remove('opacity-100', 'translate-y-0');
                miniBar.setAttribute('aria-hidden', 'true');
            }
        }

        window.openDownloadApkModal = function () {
            if (!modal) return;
            isModalOpen = true;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
            syncMiniBar();
        };

        window.closeDownloadApkModal = function () {
            if (!modal) return;
            isModalOpen = false;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = '';
            syncMiniBar();
        };

        window.dismissApkMiniBar = function () {
            isDismissed = true;
            try { localStorage.setItem(DISMISS_KEY, '1'); } catch (e) {}
            syncMiniBar();
        };

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && isModalOpen) {
                window.closeDownloadApkModal();
            }
        });

        if (miniBar && isAndroidDevice && !isDismissed) {
            const footer = document.querySelector('footer');
            if (footer && 'IntersectionObserver' in window) {
                const observer = new IntersectionObserver(function (entries) {
                    isFooterVisible = entries.some(function (entry) { return entry.isIntersecting; });
                    syncMiniBar();
                }, { threshold: 0.05 });
                observer.observe(footer);
            }
            setTimeout(syncMiniBar, 450);
        }
    })();
</script>
