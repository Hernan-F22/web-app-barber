(() => {
  'use strict';

  const cfg = window.IKIW_CONFIG || { baseUrl: '', waNumber: '6282148761927', storeName: 'PANGKAS RAMBUT IKIW & PPOB' };
  const apiUrl = (path) => `${cfg.baseUrl}/api/${path}`.replace(/\/{2,}/g, '/');

  const formatRupiah = (n) => 'Rp ' + Math.max(0, Math.round(Number(n) || 0)).toLocaleString('id-ID');
  const escapeHtml = (str) => String(str ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');

  const statusMeta = (status) => {
    const map = {
      menunggu: { label: 'Menunggu', cls: 'badge-wait' },
      dikonfirmasi: { label: 'Dikonfirmasi', cls: 'badge-confirm' },
      proses: { label: 'Diproses', cls: 'badge-process' },
      diproses: { label: 'Diproses', cls: 'badge-process' },
      selesai: { label: 'Selesai', cls: 'badge-done' },
      sukses: { label: 'Sukses', cls: 'badge-done' },
      batal: { label: 'Batal', cls: 'badge-cancel' },
      gagal: { label: 'Gagal', cls: 'badge-cancel' },
    };
    return map[status] || { label: status, cls: 'badge-wait' };
  };

  /* ---------- Toast ---------- */
  const toastStack = document.getElementById('toastStack');
  function showToast(message, type = 'info') {
    if (!toastStack) return;
    const el = document.createElement('div');
    el.className = `toast ${type}`;
    el.textContent = message;
    toastStack.appendChild(el);
    setTimeout(() => {
      el.style.opacity = '0';
      el.style.transform = 'translateY(10px)';
      el.style.transition = 'all 0.25s ease';
      setTimeout(() => el.remove(), 260);
    }, 3600);
  }

  /* ---------- Modal ---------- */
  const modal = document.getElementById('appModal');
  const modalClose = document.getElementById('modalClose');
  const modalIcon = document.getElementById('modalIcon');
  const modalTitle = document.getElementById('modalTitle');
  const modalSubtitle = document.getElementById('modalSubtitle');
  const modalBody = document.getElementById('modalBody');
  const modalActions = document.getElementById('modalActions');

  function closeModal() {
    if (!modal) return;
    modal.classList.remove('open');
    modal.setAttribute('aria-hidden', 'true');
  }

  function openConfirmModal({ icon = '✓', title = 'Berhasil!', subtitle = '', rows = [], waUrl = '' }) {
    if (!modal) return;
    modalIcon.textContent = icon;
    modalTitle.textContent = title;
    modalSubtitle.textContent = subtitle;
    modalBody.innerHTML = rows.length
      ? `<div class="modal-summary">${rows.map(([k, v]) => `<div><span>${escapeHtml(k)}</span><strong>${escapeHtml(v)}</strong></div>`).join('')}</div>`
      : '';
    modalActions.innerHTML = '';
    if (waUrl) {
      const a = document.createElement('a');
      a.href = waUrl;
      a.target = '_blank';
      a.rel = 'noopener';
      a.className = 'btn btn-wa';
      a.textContent = 'Konfirmasi ke WhatsApp';
      modalActions.appendChild(a);
    }
    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = 'btn btn-outline-gold';
    closeBtn.textContent = 'Tutup';
    closeBtn.addEventListener('click', closeModal);
    modalActions.appendChild(closeBtn);
    modal.classList.add('open');
    modal.setAttribute('aria-hidden', 'false');
  }

  modalClose?.addEventListener('click', closeModal);
  modal?.addEventListener('click', (e) => {
    if (e.target === modal) closeModal();
  });

  /* ---------- Mobile Nav ---------- */
  const navToggle = document.getElementById('navToggle');
  const navLinks = document.getElementById('navLinks');
  if (navToggle && navLinks) {
    navToggle.addEventListener('click', () => {
      const isOpen = navLinks.classList.toggle('open');
      navToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });
    navLinks.querySelectorAll('a').forEach((link) => {
      link.addEventListener('click', () => {
        navLinks.classList.remove('open');
        navToggle.setAttribute('aria-expanded', 'false');
      });
    });
  }

  /* ---------- Cek Status via Kode ---------- */
  const lookupForm = document.getElementById('lookupForm');
  const lookupCode = document.getElementById('lookupCode');
  const lookupResult = document.getElementById('lookupResult');
  lookupForm?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const code = (lookupCode?.value || '').trim();
    if (!code) return;
    lookupResult.innerHTML = '<div class="form-hint">Mencari kode...</div>';
    try {
      const res = await fetch(apiUrl(`lookup.php?code=${encodeURIComponent(code)}`));
      const json = await res.json();
      if (!res.ok || !json.ok) {
        lookupResult.innerHTML = `<div class="db-alert" style="margin:0;">${escapeHtml(json.message || 'Kode tidak ditemukan.')}</div>`;
        return;
      }
      const d = json.data;
      if (json.type === 'booking') {
        lookupResult.innerHTML = `
          <div class="modal-summary" style="margin:0;">
            <div><span>Kode Booking</span><strong class="mono">${escapeHtml(d.code)}</strong></div>
            <div><span>Status</span><span class="badge ${escapeHtml(d.status_class)}">${escapeHtml(d.status_label)}</span></div>
            <div><span>Pelanggan</span><strong>${escapeHtml(d.customer)}</strong></div>
            <div><span>Layanan</span><strong>${escapeHtml(d.title)} (${escapeHtml(d.mode)})</strong></div>
            <div><span>Jadwal</span><strong>${escapeHtml(d.schedule)}</strong></div>
            ${d.shipping_fee > 0 ? `<div><span>Ongkir</span><strong>${formatRupiah(d.shipping_fee)}</strong></div>` : ''}
            <div><span>Total Estimasi</span><strong style="color:var(--gold-300);">${formatRupiah(d.total)}</strong></div>
          </div>`;
      } else {
        lookupResult.innerHTML = `
          <div class="modal-summary" style="margin:0;">
            <div><span>Kode Order PPOB</span><strong class="mono">${escapeHtml(d.code)}</strong></div>
            <div><span>Status</span><span class="badge ${escapeHtml(d.status_class)}">${escapeHtml(d.status_label)}</span></div>
            <div><span>Produk</span><strong>${escapeHtml(d.title)} (${escapeHtml(d.category)})</strong></div>
            <div><span>No. Tujuan / ID</span><strong class="mono">${escapeHtml(d.target)}</strong></div>
            <div><span>Total</span><strong style="color:var(--gold-300);">${formatRupiah(d.total)}</strong></div>
          </div>`;
      }
    } catch {
      lookupResult.innerHTML = '<div class="db-alert" style="margin:0;">Gagal mengecek kode. Coba lagi.</div>';
    }
  });

  /* ---------- Barber Section Filter ---------- */
  const barberFilterBtns = document.querySelectorAll('[data-barber-filter]');
  const barberCards = document.querySelectorAll('#barberGrid .service-card');
  barberFilterBtns.forEach((btn) => {
    btn.addEventListener('click', () => {
      barberFilterBtns.forEach((b) => { b.classList.remove('active'); b.setAttribute('aria-selected', 'false'); });
      btn.classList.add('active');
      btn.setAttribute('aria-selected', 'true');
      const filter = btn.dataset.barberFilter;
      barberCards.forEach((card) => {
        const mode = card.dataset.mode;
        card.classList.toggle('hidden-item', !(filter === 'all' || mode === 'both' || mode === filter));
      });
    });
  });

  /* ---------- PPOB Live Filter ---------- */
  const ppobChips = document.querySelectorAll('[data-ppob-cat]');
  const ppobSearch = document.getElementById('ppobSearch');
  const ppobCards = document.querySelectorAll('.js-ppob-card');
  let activePpobCat = 'all';

  function filterPpob() {
    const q = (ppobSearch?.value || '').trim().toLowerCase();
    ppobCards.forEach((card) => {
      const catOk = activePpobCat === 'all' || (card.dataset.cat || '') === activePpobCat;
      const searchOk = q === '' || (card.dataset.search || '').includes(q);
      card.classList.toggle('hidden-item', !(catOk && searchOk));
    });
  }

  ppobChips.forEach((chip) => {
    chip.addEventListener('click', () => {
      ppobChips.forEach((c) => c.classList.remove('active'));
      chip.classList.add('active');
      activePpobCat = chip.dataset.ppobCat || 'all';
      filterPpob();
    });
  });
  ppobSearch?.addEventListener('input', filterPpob);

  /* ---------- Booking Form + Time Slots + Ongkir Otomatis ---------- */
  const bookingForm = document.getElementById('bookingForm');
  const serviceTypeInput = document.getElementById('bookingServiceType');
  const serviceTypeBtns = document.querySelectorAll('[data-service-type]');
  const homeFields = document.getElementById('homeServiceFields');
  const bkService = document.getElementById('bkService');
  const bkAddress = document.getElementById('bkAddress');
  const bkDistanceTier = document.getElementById('bkDistanceTier');
  const bkEstimateLabel = document.getElementById('bkEstimateLabel');
  const bkEstimateText = document.getElementById('bkEstimateText');
  const bkDate = document.getElementById('bkDate');
  const bkTime = document.getElementById('bkTime');
  const slotGrid = document.getElementById('slotGrid');

  function getShippingFee() {
    if (serviceTypeInput?.value !== 'home_service' || !bkDistanceTier) return 0;
    const opt = bkDistanceTier.options[bkDistanceTier.selectedIndex];
    return Number(opt?.dataset.fee || 0);
  }

  function updateBookingEstimate() {
    if (!bkService || !bkEstimateText) return;
    const opt = bkService.options[bkService.selectedIndex];
    const basePrice = opt ? Number(opt.dataset.price || 0) : 0;
    const ship = getShippingFee();
    if (bkEstimateLabel) {
      bkEstimateLabel.textContent = ship > 0
        ? `Estimasi Total (Termasuk Ongkir ${formatRupiah(ship)})`
        : 'Estimasi Biaya';
    }
    bkEstimateText.textContent = formatRupiah(basePrice + ship);
  }

  function setBookingServiceType(type) {
    if (serviceTypeInput) serviceTypeInput.value = type;
    serviceTypeBtns.forEach((btn) => btn.classList.toggle('active', btn.dataset.serviceType === type));
    const isHome = type === 'home_service';
    homeFields?.classList.toggle('show', isHome);
    if (bkAddress) bkAddress.required = isHome;

    if (bkService) {
      const currentOpt = bkService.options[bkService.selectedIndex];
      const currentMode = currentOpt?.dataset.mode;
      if (currentMode && currentMode !== 'both' && currentMode !== type) {
        for (const opt of bkService.options) {
          if (opt.dataset.mode === type || opt.dataset.mode === 'both') {
            bkService.value = opt.value;
            break;
          }
        }
      }
    }
    updateBookingEstimate();
  }

  serviceTypeBtns.forEach((btn) => btn.addEventListener('click', () => setBookingServiceType(btn.dataset.serviceType || 'studio')));
  bkDistanceTier?.addEventListener('change', updateBookingEstimate);
  bkService?.addEventListener('change', () => {
    const opt = bkService.options[bkService.selectedIndex];
    if (opt?.dataset.mode === 'home_service') setBookingServiceType('home_service');
    updateBookingEstimate();
  });
  updateBookingEstimate();

  async function loadSlots() {
    if (!slotGrid || !bkDate) return;
    const dateVal = bkDate.value;
    if (!dateVal) return;
    slotGrid.innerHTML = '<span class="form-hint" style="grid-column:1/-1;">Memuat slot jam...</span>';
    if (bkTime) bkTime.value = '';
    try {
      const res = await fetch(apiUrl(`slots.php?date=${encodeURIComponent(dateVal)}`));
      const json = await res.json();
      if (!json.ok || !json.slots?.length) {
        slotGrid.innerHTML = '<span class="form-hint" style="grid-column:1/-1;">Tidak ada slot tersedia.</span>';
        return;
      }
      slotGrid.innerHTML = json.slots.map((s) => `
        <button type="button" class="slot-btn" data-time="${escapeHtml(s.time)}" ${s.available ? '' : 'disabled'}>
          ${escapeHtml(s.time)}
        </button>`).join('');

      let pickedFirst = false;
      slotGrid.querySelectorAll('.slot-btn').forEach((btn) => {
        if (!btn.disabled && !pickedFirst) {
          btn.classList.add('active');
          if (bkTime) bkTime.value = btn.dataset.time;
          pickedFirst = true;
        }
        btn.addEventListener('click', () => {
          if (btn.disabled) return;
          slotGrid.querySelectorAll('.slot-btn').forEach((b) => b.classList.remove('active'));
          btn.classList.add('active');
          if (bkTime) bkTime.value = btn.dataset.time;
        });
      });
    } catch {
      slotGrid.innerHTML = '<span class="form-hint" style="grid-column:1/-1;">Gagal memuat slot jam.</span>';
    }
  }
  bkDate?.addEventListener('change', loadSlots);
  loadSlots();

  document.querySelectorAll('.js-pick-barber').forEach((btn) => {
    btn.addEventListener('click', () => {
      setBookingServiceType(btn.dataset.mode || 'studio');
      if (bkService && btn.dataset.id) bkService.value = btn.dataset.id;
      updateBookingEstimate();
      document.getElementById('booking')?.scrollIntoView({ behavior: 'smooth' });
      showToast(`Paket "${btn.dataset.name}" dipilih.`, 'info');
    });
  });

  function buildBookingWaUrl() {
    const fd = new FormData(bookingForm);
    const type = fd.get('service_type') === 'home_service' ? 'Siap Panggilan (Home Service)' : 'Pangkas di Studio';
    const opt = bkService?.options[bkService.selectedIndex];
    const svcName = opt ? opt.textContent.split('—')[0].trim() : 'Paket Pangkas';
    const lines = [
      `Halo ${cfg.storeName}, saya ingin booking pangkas:`,
      '',
      `Nama: ${fd.get('customer_name') || '-'}`,
      `No. WA: ${fd.get('customer_wa') || '-'}`,
      `Layanan: ${svcName} (${type})`,
      `Estimasi Total: ${bkEstimateText?.textContent || '-'}`,
      `Jadwal: ${fd.get('booking_date') || '-'} pukul ${fd.get('booking_time') || '-'} WIB`,
    ];
    if (fd.get('service_type') === 'home_service') {
      lines.push(`Alamat: ${fd.get('address') || '-'}`);
      if (fd.get('distance_note')) lines.push(`Patokan: ${fd.get('distance_note')}`);
    }
    if (fd.get('notes')) lines.push(`Catatan: ${fd.get('notes')}`);
    return `https://wa.me/${cfg.waNumber}?text=${encodeURIComponent(lines.join('\n'))}`;
  }
  document.getElementById('bkWaDirectBtn')?.addEventListener('click', () => window.open(buildBookingWaUrl(), '_blank', 'noopener'));

  /* ---------- PPOB Form ---------- */
  const ppobForm = document.getElementById('ppobForm');
  const ppCat = document.getElementById('ppCat');
  const ppService = document.getElementById('ppService');
  const ppProductName = document.getElementById('ppProductName');
  const ppAmount = document.getElementById('ppAmount');
  const ppEstimateText = document.getElementById('ppEstimateText');

  function updatePpobEstimate() {
    if (!ppEstimateText) return;
    const rawAmount = Number(ppAmount?.value || 0);
    const selectedOpt = ppService?.options[ppService.selectedIndex];
    const optPrice = selectedOpt && selectedOpt.value ? Number(selectedOpt.dataset.price || 0) : 0;
    const total = rawAmount > 0 ? rawAmount + 2500 : (optPrice > 0 ? optPrice : 2500);
    ppEstimateText.textContent = formatRupiah(total);
  }

  ppService?.addEventListener('change', () => {
    const opt = ppService.options[ppService.selectedIndex];
    if (opt && opt.value) {
      if (ppCat) ppCat.value = opt.dataset.cat || '';
      if (ppProductName) ppProductName.value = opt.dataset.name || '';
      const price = Number(opt.dataset.price || 0);
      if (ppAmount && price > 2500) ppAmount.value = String(price - 2500);
    }
    updatePpobEstimate();
  });
  ppAmount?.addEventListener('input', updatePpobEstimate);

  document.querySelectorAll('.js-pick-ppob').forEach((btn) => {
    btn.addEventListener('click', () => {
      if (ppService && btn.dataset.id) ppService.value = btn.dataset.id;
      if (ppCat && btn.dataset.cat) ppCat.value = btn.dataset.cat;
      if (ppProductName && btn.dataset.name) ppProductName.value = btn.dataset.name;
      const price = Number(btn.dataset.price || 0);
      if (ppAmount) ppAmount.value = price > 2500 ? String(price - 2500) : String(price);
      updatePpobEstimate();
      document.getElementById('order-ppob')?.scrollIntoView({ behavior: 'smooth' });
      showToast(`Produk "${btn.dataset.name}" dipilih.`, 'info');
    });
  });

  document.getElementById('ppWaDirectBtn')?.addEventListener('click', () => {
    const fd = new FormData(ppobForm);
    const lines = [
      `Halo ${cfg.storeName}, saya ingin order PPOB:`,
      '',
      `Kategori: ${fd.get('category') || '-'}`,
      `Produk: ${fd.get('product_name') || '-'}`,
      `No. Tujuan / ID Pelanggan: ${fd.get('target_number') || '-'}`,
      `Estimasi Total: ${ppEstimateText?.textContent || '-'}`,
    ];
    if (fd.get('customer_name')) lines.push(`Nama: ${fd.get('customer_name')}`);
    if (fd.get('notes')) lines.push(`Catatan: ${fd.get('notes')}`);
    window.open(`https://wa.me/${cfg.waNumber}?text=${encodeURIComponent(lines.join('\n'))}`, '_blank', 'noopener');
  });

  /* ---------- Refresh Queues ---------- */
  async function refreshQueues() {
    const bkBody = document.getElementById('bookingQueueBody');
    const ppBody = document.getElementById('ppobHistoryBody');
    try {
      const [bkRes, ppRes] = await Promise.all([
        fetch(apiUrl('bookings.php?limit=12')),
        fetch(apiUrl('ppob.php?limit=12')),
      ]);
      const bkJson = await bkRes.json();
      const ppJson = await ppRes.json();

      if (bkBody && bkJson.ok) {
        bkBody.innerHTML = bkJson.data.length
          ? bkJson.data.map((b) => {
              const st = statusMeta(b.status);
              const mode = b.service_type === 'home_service' ? 'Siap Panggilan' : 'Studio';
              return `<tr>
                <td class="mono">${escapeHtml(b.booking_code)}</td>
                <td>${escapeHtml(b.customer_label)}</td>
                <td>${escapeHtml(b.service_name)}<div class="form-hint">${mode}</div></td>
                <td>${escapeHtml(b.booking_date)}<div class="form-hint">${escapeHtml(b.booking_time)} WIB</div></td>
                <td><span class="badge ${st.cls}">${escapeHtml(st.label)}</span></td>
              </tr>`;
            }).join('')
          : '<tr><td colspan="5" class="empty-state">Belum ada antrean booking.</td></tr>';
      }

      if (ppBody && ppJson.ok) {
        ppBody.innerHTML = ppJson.data.length
          ? ppJson.data.map((p) => {
              const st = statusMeta(p.status);
              return `<tr>
                <td class="mono">${escapeHtml(p.order_code)}</td>
                <td>${escapeHtml(p.product_name)}<div class="form-hint">${escapeHtml(p.category)}</div></td>
                <td class="mono">${escapeHtml(p.target_display || p.target_number)}</td>
                <td>${formatRupiah(p.total_amount)}</td>
                <td><span class="badge ${st.cls}">${escapeHtml(st.label)}</span></td>
              </tr>`;
            }).join('')
          : '<tr><td colspan="5" class="empty-state">Belum ada riwayat pesanan PPOB.</td></tr>';
      }
    } catch {
      showToast('Gagal menyegarkan data antrean.', 'error');
    }
  }
  document.getElementById('refreshQueuesBtn')?.addEventListener('click', () => {
    refreshQueues();
    showToast('Antrean & riwayat diperbarui.', 'info');
  });

  /* ---------- Submit Booking ---------- */
  bookingForm?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const submitBtn = document.getElementById('bkSubmitBtn');
    const payload = Object.fromEntries(new FormData(bookingForm).entries());
    if (!payload.customer_name || !payload.customer_wa || !payload.booking_date || !payload.booking_time) {
      showToast('Mohon lengkapi nama, no. WA, tanggal, dan pilih slot jam.', 'error');
      return;
    }
    if (payload.service_type === 'home_service' && !String(payload.address || '').trim()) {
      showToast('Alamat lengkap wajib diisi untuk Siap Panggilan.', 'error');
      bkAddress?.focus();
      return;
    }

    submitBtn.disabled = true;
    submitBtn.textContent = 'Menyimpan...';
    try {
      const res = await fetch(apiUrl('bookings.php'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
      });
      const json = await res.json();
      if (!res.ok || !json.ok) throw new Error(json.message || 'Gagal menyimpan booking.');

      const d = json.data;
      showToast(`Booking ${d.booking_code} berhasil disimpan!`, 'success');
      openConfirmModal({
        icon: '✓',
        title: 'Booking Tersimpan!',
        subtitle: 'Simpan kode booking Anda untuk cek status kapan saja.',
        rows: [
          ['Kode Booking', d.booking_code],
          ['Layanan', d.service_name],
          ['Mode', d.service_type === 'home_service' ? 'Siap Panggilan' : 'Di Studio'],
          ['Jadwal', `${d.booking_date} • ${d.booking_time} WIB`],
          ...(d.shipping_fee > 0 ? [['Ongkir', formatRupiah(d.shipping_fee)]] : []),
          ['Total Estimasi', formatRupiah(d.estimated_price)],
        ],
        waUrl: d.wa_url,
      });
      bookingForm.reset();
      setBookingServiceType('studio');
      loadSlots();
      refreshQueues();
    } catch (err) {
      showToast(err.message || 'Terjadi kesalahan.', 'error');
    } finally {
      submitBtn.disabled = false;
      submitBtn.textContent = 'Simpan Booking';
    }
  });

  /* ---------- Submit PPOB ---------- */
  ppobForm?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const submitBtn = document.getElementById('ppSubmitBtn');
    const payload = Object.fromEntries(new FormData(ppobForm).entries());
    if (!payload.category || !payload.product_name || !payload.target_number) {
      showToast('Mohon lengkapi kategori, produk, dan nomor tujuan.', 'error');
      return;
    }

    submitBtn.disabled = true;
    submitBtn.textContent = 'Memproses...';
    try {
      const res = await fetch(apiUrl('ppob.php'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
      });
      const json = await res.json();
      if (!res.ok || !json.ok) throw new Error(json.message || 'Gagal mengirim pesanan PPOB.');

      const d = json.data;
      showToast(`Order ${d.order_code} berhasil dicatat!`, 'success');
      openConfirmModal({
        icon: '✓',
        title: 'Order PPOB Tercatat!',
        subtitle: 'Kirim detail pesanan ke WhatsApp admin agar segera diproses.',
        rows: [
          ['Kode Order', d.order_code],
          ['Kategori', d.category],
          ['Produk', d.product_name],
          ['No. Tujuan / ID', d.target_number],
          ['Estimasi Total', formatRupiah(d.total_amount)],
        ],
        waUrl: d.wa_url,
      });
      ppobForm.reset();
      updatePpobEstimate();
      refreshQueues();
    } catch (err) {
      showToast(err.message || 'Terjadi kesalahan.', 'error');
    } finally {
      submitBtn.disabled = false;
      submitBtn.textContent = 'Kirim Order PPOB';
    }
  });

  /* ---------- Submit Testimoni ---------- */
  const reviewForm = document.getElementById('reviewForm');
  const reviewGrid = document.getElementById('reviewGrid');
  reviewForm?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const payload = Object.fromEntries(new FormData(reviewForm).entries());
    try {
      const res = await fetch(apiUrl('reviews.php'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
      });
      const json = await res.json();
      if (!res.ok || !json.ok) throw new Error(json.message || 'Gagal mengirim ulasan.');

      showToast(json.message, 'success');
      const d = json.data;
      const stars = '★'.repeat(Number(d.rating)) + '☆'.repeat(Math.max(0, 5 - Number(d.rating)));
      if (reviewGrid) {
        reviewGrid.insertAdjacentHTML('afterbegin', `
          <article class="review-card">
            <div class="review-stars">${stars}</div>
            <p class="review-comment">"${escapeHtml(d.comment)}"</p>
            <div class="review-author">
              <strong>${escapeHtml(d.customer_name)}</strong>
              <span class="mini-pill">${escapeHtml(d.service_type)}</span>
            </div>
          </article>`);
      }
      reviewForm.reset();
    } catch (err) {
      showToast(err.message || 'Gagal mengirim ulasan.', 'error');
    }
  });
})();
