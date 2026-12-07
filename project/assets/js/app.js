document.addEventListener('DOMContentLoaded', () => {
    // Mengelola buka-tutup sidebar drawer pada tampilan layar kecil
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebar-overlay');
    const menuToggle = document.getElementById('menu-toggle');

    const closeSidebar = () => {
        sidebar?.classList.remove('is-open');
        overlay?.classList.remove('is-open');
    };

    menuToggle?.addEventListener('click', () => {
        sidebar?.classList.toggle('is-open');
        overlay?.classList.toggle('is-open');
    });

    overlay?.addEventListener('click', closeSidebar);

    // Mengelola penutupan banner notifikasi dan membersihkan query parameter msg dari URL
    const flashBanner = document.querySelector('[data-flash-banner]');
    const flashClose = document.querySelector('[data-flash-close]');
    if (flashBanner && window.history?.replaceState) {
        const url = new URL(window.location.href);
        if (url.searchParams.has('msg')) {
            url.searchParams.delete('msg');
            window.history.replaceState({}, document.title, url.toString());
        }
    }
    flashClose?.addEventListener('click', () => {
        flashBanner?.remove();
    });

    // Mengelola modal pembaca lirik lagu
    const lyricsModal = document.getElementById('lyrics-modal');
    const lyricsTitle = document.getElementById('lyrics-modal-title');
    const lyricsSubtitle = document.getElementById('lyrics-modal-subtitle');
    const lyricsBody = document.getElementById('lyrics-modal-body');
    const lyricsCoverSlot = document.getElementById('lyrics-cover-slot');
    const lyricsEditLink = document.getElementById('lyrics-edit-link');
    const lyricsCloseBtn = document.getElementById('lyrics-modal-close');

    // Mengisi konten modal lirik dan menampilkannya ke layar
    const openLyricsModal = (trigger) => {
        if (!lyricsModal || !lyricsTitle || !lyricsSubtitle || !lyricsBody || !lyricsCoverSlot) {
            return;
        }

        const payloadId = trigger.getAttribute('data-lyrics-target') || '';
        const payloadEl = payloadId ? document.getElementById(payloadId) : null;
        const lyricsText = payloadEl ? payloadEl.textContent || '' : '';

        const title = trigger.getAttribute('data-track-title') || '';
        const artist = trigger.getAttribute('data-track-artist') || '';
        const album = trigger.getAttribute('data-track-album') || '';
        const duration = trigger.getAttribute('data-track-duration') || '';
        const editUrl = trigger.getAttribute('data-track-edit') || '#';

        lyricsTitle.textContent = title;
        lyricsSubtitle.textContent = `${artist} \u2014 ${album} \u00b7 ${duration}`;
        lyricsBody.textContent = lyricsText;
        lyricsBody.scrollTop = 0;

        if (lyricsEditLink) {
            lyricsEditLink.setAttribute('href', editUrl);
        }

        lyricsCoverSlot.innerHTML = '';
        const thumb = trigger.closest('tr, .top-song-item')?.querySelector('.track-thumb')
            || document.querySelector('[data-album-detail-cover] .artwork-img, [data-album-detail-cover] .artwork-placeholder');
        if (thumb) {
            const cloned = thumb.cloneNode(true);
            cloned.classList.remove('detail-artwork-img');
            cloned.classList.add('track-thumb');
            lyricsCoverSlot.appendChild(cloned);
        }

        lyricsModal.hidden = false;
        lyricsModal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        lyricsCloseBtn?.focus();
    };

    // Menutup modal lirik dan mengembalikan scroll halaman
    const closeLyricsModal = () => {
        if (!lyricsModal) {
            return;
        }
        lyricsModal.hidden = true;
        lyricsModal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    };

    // Menangani klik baris lagu untuk membuka modal lirik tanpa mengganggu link atau tombol aksi
    document.addEventListener('click', (event) => {
        const interactive = event.target.closest('a, button, input, select, textarea');
        if (interactive && !interactive.hasAttribute('data-lyrics-trigger')) {
            return;
        }
        const trigger = event.target.closest('[data-lyrics-trigger]');
        if (trigger) {
            openLyricsModal(trigger);
        }
    });

    // Membuka modal lirik lewat keyboard (Enter/Spasi) saat baris lagu difokuskan
    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter' && event.key !== ' ') {
            return;
        }
        const target = event.target;
        if (target instanceof HTMLElement && target.hasAttribute('data-lyrics-trigger')) {
            event.preventDefault();
            openLyricsModal(target);
        }
    });

    lyricsCloseBtn?.addEventListener('click', closeLyricsModal);
    lyricsModal?.addEventListener('click', (event) => {
        if (event.target === lyricsModal) {
            closeLyricsModal();
        }
    });

    // Mengelola modal konfirmasi penghapusan data
    const deleteModal = document.getElementById('delete-modal');
    const deleteForm = document.getElementById('delete-confirm-form');
    const deleteTargetName = document.getElementById('delete-target-name');
    const deleteCancelBtn = document.getElementById('delete-modal-cancel');

    // Mengisi target form hapus dan membuka modal konfirmasi
    const openDeleteModal = (trigger) => {
        if (!deleteModal || !deleteForm || !deleteTargetName) {
            return;
        }
        const deleteUrl = trigger.getAttribute('data-delete-url') || '';
        const itemName = trigger.getAttribute('data-delete-name') || 'data ini';

        deleteForm.setAttribute('action', deleteUrl);
        deleteTargetName.textContent = itemName;

        deleteModal.hidden = false;
        deleteModal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        deleteCancelBtn?.focus();
    };

    // Menutup modal konfirmasi hapus
    const closeDeleteModal = () => {
        if (!deleteModal) {
            return;
        }
        deleteModal.hidden = true;
        deleteModal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    };

    // Menangani klik tombol Delete untuk memunculkan modal konfirmasi
    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-delete-trigger]');
        if (trigger) {
            openDeleteModal(trigger);
        }
    });

    deleteCancelBtn?.addEventListener('click', closeDeleteModal);
    deleteModal?.addEventListener('click', (event) => {
        if (event.target === deleteModal) {
            closeDeleteModal();
        }
    });

    // Menutup modal aktif atau sidebar drawer saat tombol Escape ditekan
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeLyricsModal();
            closeDeleteModal();
            closeSidebar();
        }
    });
});
