(() => {
  'use strict';

  const cfg = window.IKIW_CONFIG || { baseUrl: '', csrfToken: '' };
  const adminApi = `${cfg.baseUrl}/api/admin.php`.replace(/\/{2,}/g, '/');
  const formatRupiah = (n) => 'Rp ' + Math.max(0, Math.round(Number(n) || 0)).toLocaleString('id-ID');

  const toastStack = document.getElementById('toastStack');
  function showToast(msg, type = 'info') {
    if (!toastStack) return;
    const el = document.createElement('div');
    el.className = `toast ${type}`;
    el.textContent = msg;
    toastStack.appendChild(el);
    setTimeout(() => el.remove(), 3500);
  }

  // Welcome flash toast
  const flashBanner = document.getElementById('flashWelcomeBanner');
  if (flashBanner?.dataset.message) {
    showToast(flashBanner.dataset.message, 'success');
  }

  async function adminPost(payload) {
    const res = await fetch(adminApi, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token': cfg.csrfToken,
      },
      body: JSON.stringify({ ...payload, csrf_token: cfg.csrfToken }),
    });
    const json = await res.json();
    if (!res.ok || !json.ok) throw new Error(json.message || 'Permintaan gagal.');
    return json;
  }

  async function refreshSummary() {
    try {
      const res = await fetch(`${adminApi}?action=summary`);
      const json = await res.json();
      if (!json.ok) return;
      const d = json.data;
      const set = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };
      set('kpiBkToday', d.bookings_today);
      set('kpiBkPending', d.bookings_pending);
      set('kpiRevToday', formatRupiah(d.total_rev_today));
      set('kpiRevWeek', formatRupiah(d.total_rev_week));
      set('kpiRevMonth', formatRupiah(d.total_rev_month));
      set('kpiStudioToday', formatRupiah(d.studio_rev_today));
      set('kpiHomeToday', formatRupiah(d.home_rev_today));
      set('kpiPpRevToday', formatRupiah(d.ppob_rev_today));
      set('kpiPpFeeMonth', formatRupiah(d.ppob_fee_month));
    } catch {}
  }

  /* ---------- Tabs ---------- */
  const tabBtns = document.querySelectorAll('[data-admin-tab]');
  const panes = document.querySelectorAll('.admin-pane');
  tabBtns.forEach((btn) => {
    btn.addEventListener('click', () => {
      tabBtns.forEach((b) => b.classList.remove('active'));
      panes.forEach((p) => p.classList.remove('active'));
      btn.classList.add('active');
      document.getElementById(btn.dataset.adminTab)?.classList.add('active');
    });
  });

  /* ---------- Mobile Nav ---------- */
  document.getElementById('navToggle')?.addEventListener('click', () => {
    document.getElementById('navLinks')?.classList.toggle('open');
  });

  /* ---------- Live Filter: Bookings ---------- */
  const bkSearchInput = document.getElementById('bkSearchInput');
  const bkStatusFilter = document.getElementById('bkStatusFilter');
  const bkDateFilter = document.getElementById('bkDateFilter');
  function filterBookings() {
    const q = (bkSearchInput?.value || '').trim().toLowerCase();
    const st = bkStatusFilter?.value || 'all';
    const dt = bkDateFilter?.value || '';
    document.querySelectorAll('#bkAdminTable tbody tr[data-row-id]').forEach((tr) => {
      const okQ = q === '' || (tr.dataset.search || '').includes(q);
      const okSt = st === 'all' || tr.dataset.status === st;
      const okDt = dt === '' || tr.dataset.date === dt;
      tr.style.display = (okQ && okSt && okDt) ? '' : 'none';
    });
  }
  bkSearchInput?.addEventListener('input', filterBookings);
  bkStatusFilter?.addEventListener('change', filterBookings);
  bkDateFilter?.addEventListener('change', filterBookings);

  /* ---------- Live Filter: PPOB ---------- */
  const ppSearchInput = document.getElementById('ppSearchInput');
  const ppStatusFilter = document.getElementById('ppStatusFilter');
  function filterPpob() {
    const q = (ppSearchInput?.value || '').trim().toLowerCase();
    const st = ppStatusFilter?.value || 'all';
    document.querySelectorAll('#ppAdminTable tbody tr[data-row-id]').forEach((tr) => {
      const okQ = q === '' || (tr.dataset.search || '').includes(q);
      const okSt = st === 'all' || tr.dataset.status === st;
      tr.style.display = (okQ && okSt) ? '' : 'none';
    });
  }
  ppSearchInput?.addEventListener('input', filterPpob);
  ppStatusFilter?.addEventListener('change', filterPpob);

  /* ---------- Booking Status & Delete ---------- */
  document.querySelectorAll('.js-bk-status').forEach((sel) => {
    sel.addEventListener('change', async () => {
      try {
        const json = await adminPost({ action: 'booking_status', id: Number(sel.dataset.id), status: sel.value });
        const tr = sel.closest('tr');
        if (tr) tr.dataset.status = sel.value;
        showToast(json.message, 'success');
        refreshSummary();
      } catch (err) { showToast(err.message, 'error'); }
    });
  });

  document.querySelectorAll('.js-bk-delete').forEach((btn) => {
    btn.addEventListener('click', async () => {
      if (!confirm('Hapus data booking ini?')) return;
      try {
        const json = await adminPost({ action: 'booking_delete', id: Number(btn.dataset.id) });
        btn.closest('tr')?.remove();
        showToast(json.message, 'success');
        refreshSummary();
      } catch (err) { showToast(err.message, 'error'); }
    });
  });

  /* ---------- PPOB Status & Delete ---------- */
  document.querySelectorAll('.js-pp-status').forEach((sel) => {
    sel.addEventListener('change', async () => {
      try {
        const json = await adminPost({ action: 'ppob_status', id: Number(sel.dataset.id), status: sel.value });
        const tr = sel.closest('tr');
        if (tr) tr.dataset.status = sel.value;
        showToast(json.message, 'success');
        refreshSummary();
      } catch (err) { showToast(err.message, 'error'); }
    });
  });

  document.querySelectorAll('.js-pp-delete').forEach((btn) => {
    btn.addEventListener('click', async () => {
      if (!confirm('Hapus pesanan PPOB ini?')) return;
      try {
        const json = await adminPost({ action: 'ppob_delete', id: Number(btn.dataset.id) });
        btn.closest('tr')?.remove();
        showToast(json.message, 'success');
        refreshSummary();
      } catch (err) { showToast(err.message, 'error'); }
    });
  });

  /* ---------- Service CRUD Modal ---------- */
  const svcModal = document.getElementById('svcModal');
  const svcForm = document.getElementById('svcForm');
  const svcModalTitle = document.getElementById('svcModalTitle');
  const svcGroup = document.getElementById('svcGroup');
  const svcMode = document.getElementById('svcMode');

  function openSvcModal(item = null) {
    if (!svcModal || !svcForm) return;
    svcForm.reset();
    document.getElementById('svcId').value = item ? item.id : '0';
    svcModalTitle.textContent = item ? 'Edit Layanan / Produk PPOB' : 'Tambah Layanan / Produk PPOB';
    if (item) {
      svcGroup.value = item.group_type || 'barber';
      svcMode.value = item.service_mode || 'both';
      document.getElementById('svcCategory').value = item.category || '';
      document.getElementById('svcPrice').value = item.price ?? 0;
      document.getElementById('svcName').value = item.name || '';
      document.getElementById('svcDesc').value = item.description || '';
      document.getElementById('svcDuration').value = item.duration_minutes ?? '';
      document.getElementById('svcBadge').value = item.badge || '';
      document.getElementById('svcSort').value = item.sort_order ?? 0;
      document.getElementById('svcActive').value = String(item.is_active ?? 1);
    } else {
      svcGroup.value = 'barber';
      svcMode.value = 'studio';
      document.getElementById('svcActive').value = '1';
      document.getElementById('svcSort').value = '100';
    }
    svcModal.classList.add('open');
    svcModal.setAttribute('aria-hidden', 'false');
  }
  const closeSvcModal = () => { svcModal?.classList.remove('open'); svcModal?.setAttribute('aria-hidden', 'true'); };

  document.getElementById('addServiceBtn')?.addEventListener('click', () => openSvcModal(null));
  document.querySelectorAll('.js-open-add-svc').forEach((b) => b.addEventListener('click', () => openSvcModal(null)));
  document.getElementById('svcModalClose')?.addEventListener('click', closeSvcModal);
  document.getElementById('svcCancelBtn')?.addEventListener('click', closeSvcModal);
  svcModal?.addEventListener('click', (e) => { if (e.target === svcModal) closeSvcModal(); });

  svcGroup?.addEventListener('change', () => {
    if (svcGroup.value === 'ppob') svcMode.value = 'digital';
    else if (svcMode.value === 'digital') svcMode.value = 'studio';
  });

  document.querySelectorAll('.js-svc-edit').forEach((btn) => {
    btn.addEventListener('click', () => {
      try { openSvcModal(JSON.parse(btn.dataset.item || '{}')); } catch { showToast('Gagal membaca item.', 'error'); }
    });
  });

  document.querySelectorAll('.js-svc-delete').forEach((btn) => {
    btn.addEventListener('click', async () => {
      if (!confirm('Hapus layanan/produk ini?')) return;
      try {
        const json = await adminPost({ action: 'service_delete', id: Number(btn.dataset.id) });
        btn.closest('tr')?.remove();
        showToast(json.message, 'success');
      } catch (err) { showToast(err.message, 'error'); }
    });
  });

  svcForm?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const payload = Object.fromEntries(new FormData(svcForm).entries());
    try {
      const json = await adminPost({ ...payload, action: 'service_save' });
      showToast(json.message, 'success');
      closeSvcModal();
      setTimeout(() => window.location.reload(), 650);
    } catch (err) { showToast(err.message, 'error'); }
  });

  /* ---------- Gallery & Testimonials ---------- */
  document.getElementById('galleryForm')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const payload = Object.fromEntries(new FormData(e.target).entries());
    try {
      const json = await adminPost({ ...payload, action: 'gallery_save' });
      showToast(json.message, 'success');
      setTimeout(() => window.location.reload(), 600);
    } catch (err) { showToast(err.message, 'error'); }
  });

  document.querySelectorAll('.js-gal-delete').forEach((btn) => {
    btn.addEventListener('click', async () => {
      if (!confirm('Hapus item galeri ini?')) return;
      try {
        const json = await adminPost({ action: 'gallery_delete', id: Number(btn.dataset.id) });
        btn.closest('tr')?.remove();
        showToast(json.message, 'success');
      } catch (err) { showToast(err.message, 'error'); }
    });
  });

  document.querySelectorAll('.js-rev-toggle').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const next = btn.dataset.approved;
      try {
        const json = await adminPost({ action: 'testimonial_toggle', id: Number(btn.dataset.id), is_approved: Number(next) });
        showToast(json.message, 'success');
        setTimeout(() => window.location.reload(), 450);
      } catch (err) { showToast(err.message, 'error'); }
    });
  });

  document.querySelectorAll('.js-rev-delete').forEach((btn) => {
    btn.addEventListener('click', async () => {
      if (!confirm('Hapus ulasan pelanggan ini?')) return;
      try {
        const json = await adminPost({ action: 'testimonial_delete', id: Number(btn.dataset.id) });
        btn.closest('tr')?.remove();
        showToast(json.message, 'success');
      } catch (err) { showToast(err.message, 'error'); }
    });
  });

  /* ---------- Store Settings & Profile ---------- */
  document.getElementById('storeSettingsForm')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const payload = Object.fromEntries(new FormData(e.target).entries());
    try {
      const json = await adminPost({ ...payload, action: 'store_settings_save' });
      showToast(json.message, 'success');
      setTimeout(() => window.location.reload(), 650);
    } catch (err) { showToast(err.message, 'error'); }
  });

  document.getElementById('profileForm')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const payload = Object.fromEntries(new FormData(e.target).entries());
    try {
      const json = await adminPost({ ...payload, action: 'profile_save' });
      showToast(json.message, 'success');
      setTimeout(() => window.location.reload(), 650);
    } catch (err) { showToast(err.message, 'error'); }
  });

  /* ---------- Change Password ---------- */
  const changePasswordForm = document.getElementById('changePasswordForm');
  changePasswordForm?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const btn = document.getElementById('changePasswordBtn');
    const payload = Object.fromEntries(new FormData(changePasswordForm).entries());
    if (String(payload.new_password || '').length < 8) {
      showToast('Password baru minimal 8 karakter.', 'error');
      return;
    }
    if (payload.new_password !== payload.confirm_password) {
      showToast('Konfirmasi password baru tidak cocok.', 'error');
      return;
    }
    btn.disabled = true;
    btn.textContent = 'Menyimpan...';
    try {
      const json = await adminPost({ ...payload, action: 'change_password' });
      showToast(json.message, 'success');
      changePasswordForm.reset();
    } catch (err) { showToast(err.message, 'error'); }
    finally { btn.disabled = false; btn.textContent = 'Simpan Password Baru'; }
  });

  /* ---------- Logout Confirmation Modal ---------- */
  const appModal = document.getElementById('appModal');
  const appModalClose = document.getElementById('modalClose');
  const appModalIcon = document.getElementById('modalIcon');
  const appModalTitle = document.getElementById('modalTitle');
  const appModalSubtitle = document.getElementById('modalSubtitle');
  const appModalBody = document.getElementById('modalBody');
  const appModalActions = document.getElementById('modalActions');
  const closeAppModal = () => { appModal?.classList.remove('open'); appModal?.setAttribute('aria-hidden', 'true'); };
  appModalClose?.addEventListener('click', closeAppModal);
  appModal?.addEventListener('click', (e) => { if (e.target === appModal) closeAppModal(); });

  document.querySelectorAll('.js-logout-link').forEach((link) => {
    link.addEventListener('click', (e) => {
      e.preventDefault();
      const targetUrl = link.getAttribute('href');
      if (!appModal || !targetUrl) {
        if (confirm('Yakin ingin logout?')) window.location.href = targetUrl;
        return;
      }
      appModalIcon.textContent = '!';
      appModalIcon.style.background = 'rgba(245, 158, 11, 0.18)';
      appModalIcon.style.borderColor = '#F59E0B';
      appModalIcon.style.color = '#FCD34D';
      appModalTitle.textContent = 'Konfirmasi Logout';
      appModalSubtitle.textContent = 'Apakah Anda yakin ingin keluar dari Panel Admin IKIW?';
      appModalBody.innerHTML = '';
      appModalActions.innerHTML = '';

      const confirmBtn = document.createElement('button');
      confirmBtn.type = 'button';
      confirmBtn.className = 'btn btn-danger';
      confirmBtn.textContent = 'Ya, Logout';
      confirmBtn.addEventListener('click', () => {
        showToast('Sedang keluar dari Panel Admin...', 'info');
        window.location.href = targetUrl;
      });
      const cancelBtn = document.createElement('button');
      cancelBtn.type = 'button';
      cancelBtn.className = 'btn btn-outline-gold';
      cancelBtn.textContent = 'Batal';
      cancelBtn.addEventListener('click', closeAppModal);
      appModalActions.appendChild(confirmBtn);
      appModalActions.appendChild(cancelBtn);
      appModal.classList.add('open');
      appModal.setAttribute('aria-hidden', 'false');
    });
  });
})();
