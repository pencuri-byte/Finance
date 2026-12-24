document.addEventListener('DOMContentLoaded', () => {
  const toggle = document.getElementById('menuToggle');
  const sidebar = document.getElementById('sidebar');
  if (toggle && sidebar) {
    toggle.addEventListener('click', () => {
      sidebar.classList.toggle('open');
    });
  }

  const themeButtons = document.querySelectorAll('[data-theme-toggle]');
  const syncThemeButtons = () => {
    const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
    themeButtons.forEach((btn) => {
      btn.textContent = isDark ? '☀ Mode Terang' : '🌙 Mode Gelap';
      btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
    });
  };
  syncThemeButtons();

  themeButtons.forEach((btn) => {
    btn.addEventListener('click', () => {
      const nextDark = document.documentElement.getAttribute('data-theme') !== 'dark';
      if (nextDark) {
        document.documentElement.setAttribute('data-theme', 'dark');
      } else {
        document.documentElement.removeAttribute('data-theme');
      }
      try {
        localStorage.setItem('financenote_theme', nextDark ? 'dark' : 'light');
      } catch (e) {}
      syncThemeButtons();
    });
  });

  const txKategoriSelect = document.getElementById('tx-kategori');
  if (txKategoriSelect) {
    txKategoriSelect.addEventListener('change', () => {
      if (txKategoriSelect.value === '__add_new__') {
        const addUrl = txKategoriSelect.dataset.addUrl || 'index.php?page=categories&focus=1';
        txKategoriSelect.value = '';
        window.location.href = addUrl;
      }
    });
  }

  const urlParams = new URLSearchParams(window.location.search);
  if (urlParams.get('page') === 'categories' && urlParams.get('focus') === '1') {
    const catInput = document.getElementById('cat-nama');
    if (catInput) {
      catInput.focus();
    }
  }

  // Live Budget Preview di Form Transaksi
  const txForm = document.getElementById('transactionForm');
  const txBudgetHint = document.getElementById('txBudgetHint');
  const formatRupiah = (val) => {
    const num = Math.round(Number(val) || 0);
    return 'Rp ' + num.toLocaleString('id-ID');
  };

  if (txForm && txBudgetHint) {
    const txJenis = txForm.querySelector('#tx-jenis');
    const txKategori = txForm.querySelector('#tx-kategori');
    const txNominal = txForm.querySelector('#tx-nominal');
    const txTanggal = txForm.querySelector('#tx-tanggal');

    const updateBudgetPreview = () => {
      txBudgetHint.hidden = true;
      txBudgetHint.className = 'budget-live-hint full-field';
      txBudgetHint.textContent = '';

      if (!txJenis || txJenis.value !== 'pengeluaran') {
        return;
      }
      const currentMonth = txForm.dataset.currentMonth || '';
      const txMonth = txTanggal && txTanggal.value ? txTanggal.value.slice(0, 7) : '';
      if (!currentMonth || txMonth !== currentMonth) {
        return;
      }

      const amount = txNominal ? Number(txNominal.value) : 0;
      if (Number.isNaN(amount) || amount <= 0) {
        return;
      }

      const editCat = txForm.dataset.editCategory || '0';
      const editType = txForm.dataset.editType || '';
      const editAmount = Number(txForm.dataset.editAmount || '0');
      const editMonth = txForm.dataset.editMonth || '';
      const isEditingCurrentExpense = (editType === 'pengeluaran' && editMonth === currentMonth);

      const messages = [];
      let level = 'ok';

      if (txKategori && txKategori.selectedIndex >= 0) {
        const opt = txKategori.options[txKategori.selectedIndex];
        const catBudget = Number(opt.dataset.budget || '0');
        let catSpent = Number(opt.dataset.spent || '0');
        if (isEditingCurrentExpense && opt.value === editCat) {
          catSpent = Math.max(0, catSpent - editAmount);
        }
        if (catBudget > 0) {
          const projected = catSpent + amount;
          const pct = (projected / catBudget) * 100;
          if (projected > catBudget) {
            level = 'danger';
            messages.push(
              `Budget kategori "${opt.textContent.trim()}" akan terlampaui sebesar ${formatRupiah(projected - catBudget)} (${Math.round(pct)}%).`
            );
          } else if (pct >= 80) {
            if (level !== 'danger') {
              level = 'warn';
            }
            messages.push(
              `Budget kategori "${opt.textContent.trim()}" akan mencapai ${Math.round(pct)}% (sisa ${formatRupiah(catBudget - projected)}).`
            );
          } else {
            messages.push(
              `Sisa budget kategori "${opt.textContent.trim()}" setelah transaksi ini: ${formatRupiah(catBudget - projected)}.`
            );
          }
        }
      }

      const totalBudget = Number(txForm.dataset.totalBudget || '0');
      let totalSpent = Number(txForm.dataset.totalSpent || '0');
      if (isEditingCurrentExpense) {
        totalSpent = Math.max(0, totalSpent - editAmount);
      }
      if (totalBudget > 0) {
        const projectedTotal = totalSpent + amount;
        const totalPct = (projectedTotal / totalBudget) * 100;
        if (projectedTotal > totalBudget) {
          level = 'danger';
          messages.push(
            `Total pengeluaran bulan ini akan melebihi budget bulanan sebesar ${formatRupiah(projectedTotal - totalBudget)} (${Math.round(totalPct)}%).`
          );
        } else if (totalPct >= 80) {
          if (level !== 'danger') {
            level = 'warn';
          }
          messages.push(
            `Total pengeluaran bulan ini akan mencapai ${Math.round(totalPct)}% budget bulanan (sisa ${formatRupiah(totalBudget - projectedTotal)}).`
          );
        }
      }

      if (messages.length > 0) {
        txBudgetHint.textContent = messages.join(' ');
        txBudgetHint.classList.add(`hint-${level}`);
        txBudgetHint.hidden = false;
      }
    };

    [txJenis, txKategori, txNominal, txTanggal].forEach((el) => {
      if (el) {
        el.addEventListener('input', updateBudgetPreview);
        el.addEventListener('change', updateBudgetPreview);
      }
    });
    updateBudgetPreview();
  }

  const photoInput = document.getElementById('acc-photo');
  const avatarPreviewWrap = document.getElementById('avatarPreviewWrap');
  if (photoInput && avatarPreviewWrap) {
    photoInput.addEventListener('change', () => {
      const file = photoInput.files && photoInput.files[0];
      if (!file || !['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
        return;
      }
      const reader = new FileReader();
      reader.onload = (e) => {
        const src = e.target && typeof e.target.result === 'string' ? e.target.result : '';
        if (!src) {
          return;
        }
        avatarPreviewWrap.textContent = '';
        const box = document.createElement('div');
        box.className = 'avatar avatar-lg has-photo';
        const img = document.createElement('img');
        img.src = src;
        img.alt = 'Preview foto profil';
        box.appendChild(img);
        avatarPreviewWrap.appendChild(box);
      };
      reader.readAsDataURL(file);
    });
  }

  document.querySelectorAll('.confirm-form').forEach((form) => {
    form.addEventListener('submit', (event) => {
      const msg = form.dataset.confirm || 'Yakin ingin melanjutkan tindakan ini?';
      if (!window.confirm(msg)) {
        event.preventDefault();
      }
    });
  });

  document.querySelectorAll('form[data-validate]').forEach((form) => {
    const feedback = form.querySelector('.form-feedback');

    const showFeedback = (input, message) => {
      if (feedback) {
        feedback.textContent = message;
        feedback.hidden = false;
      }
      if (input) {
        input.focus();
      }
    };

    const clearFeedback = () => {
      if (feedback) {
        feedback.textContent = '';
        feedback.hidden = true;
      }
    };

    const validatePasswordStrength = (pw, isAdmin) => {
      const minLen = isAdmin ? 10 : 8;
      if (pw.length < minLen) {
        return `Password minimal ${minLen} karakter.`;
      }
      if (pw.length > 72) {
        return 'Password maksimal 72 karakter.';
      }
      const weakList = [
        'password',
        'password123',
        '12345678',
        '123456789',
        'qwerty123',
        'admin123',
        'admin1234',
        'financenote',
        'financenote123',
        'adminfinance123!',
      ];
      if (weakList.includes(pw.toLowerCase())) {
        return 'Password terlalu umum atau masih menggunakan password default. Gunakan kombinasi yang lebih unik.';
      }
      if (!/[a-z]/.test(pw) || !/[A-Z]/.test(pw) || !/\d/.test(pw)) {
        return 'Password wajib mengandung huruf besar, huruf kecil, dan angka.';
      }
      if (isAdmin && !/[^a-zA-Z0-9\s]/.test(pw)) {
        return 'Password Administrator wajib mengandung minimal 1 simbol (contoh: ! @ # $ % & *).';
      }
      return null;
    };

    form.addEventListener('input', clearFeedback);
    form.addEventListener('change', clearFeedback);

    form.addEventListener('submit', (event) => {
      clearFeedback();
      const mode = form.dataset.validate;

      if (mode === 'login') {
        const username = form.querySelector('#login-username');
        const password = form.querySelector('#login-password');
        if (username && username.value.trim() === '') {
          event.preventDefault();
          showFeedback(username, 'Username atau email wajib diisi.');
          return;
        }
        if (password && password.value === '') {
          event.preventDefault();
          showFeedback(password, 'Password wajib diisi.');
        }
      } else if (mode === 'register') {
        const nama = form.querySelector('#reg-nama');
        const username = form.querySelector('#reg-username');
        const email = form.querySelector('#reg-email');
        const password = form.querySelector('#reg-password');
        if (nama && nama.value.trim() === '') {
          event.preventDefault();
          showFeedback(nama, 'Nama lengkap wajib diisi.');
          return;
        }
        if (username && username.value.trim() === '') {
          event.preventDefault();
          showFeedback(username, 'Username wajib diisi.');
          return;
        }
        const emailVal = email ? email.value.trim() : '';
        if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailVal)) {
          event.preventDefault();
          showFeedback(email, 'Masukkan alamat email yang valid.');
          return;
        }
        const pwErr = validatePasswordStrength(password ? password.value : '', false);
        if (password && pwErr) {
          event.preventDefault();
          showFeedback(password, pwErr);
        }
      } else if (mode === 'otp') {
        const otpCode = form.querySelector('#otp-code');
        const otpVal = otpCode ? otpCode.value.trim() : '';
        if (!/^\d{6}$/.test(otpVal)) {
          event.preventDefault();
          showFeedback(otpCode, 'Kode OTP harus berupa 6 digit angka.');
        }
      } else if (mode === 'forgot') {
        const identifier = form.querySelector('#forgot-identifier');
        if (identifier && identifier.value.trim() === '') {
          event.preventDefault();
          showFeedback(identifier, 'Email atau username wajib diisi.');
        }
      } else if (mode === 'reset') {
        const newPass = form.querySelector('#reset-password');
        const confirmPass = form.querySelector('#reset-confirm');
        const isStrongAdmin = form.dataset.strongAdmin === '1';
        const pwErr = validatePasswordStrength(newPass ? newPass.value : '', isStrongAdmin);
        if (newPass && pwErr) {
          event.preventDefault();
          showFeedback(newPass, pwErr);
          return;
        }
        if (confirmPass && newPass && confirmPass.value !== newPass.value) {
          event.preventDefault();
          showFeedback(confirmPass, 'Konfirmasi password baru tidak cocok.');
        }
      } else if (mode === 'profile-name') {
        const namaInput = form.querySelector('#acc-nama');
        const val = namaInput ? namaInput.value.trim() : '';
        if (val === '' || val.length > 100) {
          event.preventDefault();
          showFeedback(namaInput, 'Nama lengkap wajib diisi (maksimal 100 karakter).');
        }
      } else if (mode === 'profile-photo') {
        const fileInput = form.querySelector('#acc-photo');
        const file = fileInput && fileInput.files ? fileInput.files[0] : null;
        if (!file) {
          event.preventDefault();
          showFeedback(fileInput, 'Pilih file foto profil terlebih dahulu.');
          return;
        }
        if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
          event.preventDefault();
          showFeedback(fileInput, 'Format foto harus JPG, PNG, atau WebP.');
          return;
        }
        if (file.size > 2 * 1024 * 1024) {
          event.preventDefault();
          showFeedback(fileInput, 'Ukuran foto maksimal 2 MB.');
        }
      } else if (mode === 'change-password') {
        const currentPass = form.querySelector('#acc-current-password');
        const newPass = form.querySelector('#acc-new-password');
        const confirmPass = form.querySelector('#acc-confirm-password');
        const isStrongAdmin = form.dataset.strongAdmin === '1';
        if (currentPass && currentPass.value === '') {
          event.preventDefault();
          showFeedback(currentPass, 'Password saat ini wajib diisi.');
          return;
        }
        if (newPass && currentPass && newPass.value === currentPass.value) {
          event.preventDefault();
          showFeedback(newPass, 'Password baru harus berbeda dari password saat ini.');
          return;
        }
        const pwErr = validatePasswordStrength(newPass ? newPass.value : '', isStrongAdmin);
        if (newPass && pwErr) {
          event.preventDefault();
          showFeedback(newPass, pwErr);
          return;
        }
        if (confirmPass && newPass && confirmPass.value !== newPass.value) {
          event.preventDefault();
          showFeedback(confirmPass, 'Konfirmasi password baru tidak cocok.');
        }
      } else if (mode === 'transaction') {
        const kategori = form.querySelector('#tx-kategori');
        const nominal = form.querySelector('#tx-nominal');
        const tanggal = form.querySelector('#tx-tanggal');
        const keterangan = form.querySelector('#tx-keterangan');
        if (kategori && (kategori.value === '' || kategori.value === '__add_new__')) {
          event.preventDefault();
          showFeedback(kategori, 'Kategori harus dipilih.');
          return;
        }
        const amount = nominal ? Number(nominal.value) : 0;
        if (!nominal || Number.isNaN(amount) || amount <= 0) {
          event.preventDefault();
          showFeedback(nominal, 'Nominal harus lebih dari 0.');
          return;
        }
        if (tanggal && !/^\d{4}-\d{2}-\d{2}$/.test(tanggal.value)) {
          event.preventDefault();
          showFeedback(tanggal, 'Tanggal transaksi tidak valid.');
          return;
        }
        if (keterangan && keterangan.value.trim().length > 200) {
          event.preventDefault();
          showFeedback(keterangan, 'Keterangan maksimal 200 karakter.');
        }
      } else if (mode === 'category') {
        const namaKategori = form.querySelector('#cat-nama');
        const catBudget = form.querySelector('#cat-budget');
        const value = namaKategori ? namaKategori.value.trim() : '';
        if (value === '' || value.length > 50) {
          event.preventDefault();
          showFeedback(namaKategori, 'Nama kategori wajib diisi (maksimal 50 karakter).');
          return;
        }
        if (catBudget && catBudget.value.trim() !== '') {
          const bVal = Number(catBudget.value);
          if (Number.isNaN(bVal) || bVal < 0) {
            event.preventDefault();
            showFeedback(catBudget, 'Budget kategori harus berupa angka 0 atau lebih.');
          }
        }
      } else if (mode === 'budget-total') {
        const totalInput = form.querySelector('#total-budget-input');
        if (totalInput && totalInput.value.trim() !== '') {
          const val = Number(totalInput.value);
          if (Number.isNaN(val) || val < 0) {
            event.preventDefault();
            showFeedback(totalInput, 'Target total budget harus berupa angka 0 atau lebih.');
          }
        }
      } else if (mode === 'budget-categories') {
        const inputs = form.querySelectorAll('input[type="number"]');
        for (const inp of inputs) {
          if (inp.value.trim() !== '') {
            const val = Number(inp.value);
            if (Number.isNaN(val) || val < 0) {
              event.preventDefault();
              showFeedback(inp, 'Semua nilai budget kategori harus berupa angka 0 atau lebih.');
              return;
            }
          }
        }
      } else if (mode === 'admin-email') {
        const emailInput = form.querySelector('#admin-new-email');
        const val = emailInput ? emailInput.value.trim() : '';
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)) {
          event.preventDefault();
          showFeedback(emailInput, 'Masukkan alamat email pemulihan yang valid.');
        }
      } else if (mode === 'default-category') {
        const nameInput = form.querySelector('input[name="nama_kategori"]');
        const val = nameInput ? nameInput.value.trim() : '';
        if (val === '' || val.length > 50) {
          event.preventDefault();
          showFeedback(nameInput, 'Nama kategori bawaan wajib diisi (maksimal 50 karakter).');
        }
      }
    });
  });

  // Panel Admin: Buka form Ganti Email pengguna tanpa reload
  const adminEmailPanel = document.getElementById('adminEmailPanel');
  const adminEmailUserId = document.getElementById('admin-email-user-id');
  const adminEmailTargetLabel = document.getElementById('adminEmailTargetLabel');
  const adminNewEmailInput = document.getElementById('admin-new-email');
  const cancelAdminEmailBtn = document.getElementById('cancelAdminEmailBtn');

  if (adminEmailPanel && adminEmailUserId && adminNewEmailInput) {
    document.querySelectorAll('[data-edit-email]').forEach((btn) => {
      btn.addEventListener('click', (event) => {
        event.preventDefault();
        adminEmailUserId.value = btn.dataset.userId || '0';
        const uName = btn.dataset.userName || '';
        const uHandle = btn.dataset.username || '';
        if (adminEmailTargetLabel) {
          adminEmailTargetLabel.textContent = `Akun: ${uName} (@${uHandle})`;
        }
        adminNewEmailInput.value = btn.dataset.userEmail || '';
        adminEmailPanel.hidden = false;
        adminEmailPanel.scrollIntoView({ behavior: 'smooth', block: 'center' });
        adminNewEmailInput.focus();
      });
    });

    if (cancelAdminEmailBtn) {
      cancelAdminEmailBtn.addEventListener('click', (event) => {
        if (!window.location.search.includes('edit_email=')) {
          event.preventDefault();
          adminEmailPanel.hidden = true;
        }
      });
    }
  }

  // Panel Admin: Toggle form tambah cepat Kategori Bawaan
  const toggleQuickCatBtn = document.getElementById('toggleQuickCatBtn');
  const quickCatForm = document.getElementById('quickCatForm');
  const cancelQuickCatBtn = document.getElementById('cancelQuickCatBtn');
  const quickCatInput = document.getElementById('quick-cat-nama');

  if (toggleQuickCatBtn && quickCatForm) {
    toggleQuickCatBtn.addEventListener('click', () => {
      quickCatForm.hidden = !quickCatForm.hidden;
      if (!quickCatForm.hidden && quickCatInput) {
        quickCatInput.focus();
      }
    });
    if (cancelQuickCatBtn) {
      cancelQuickCatBtn.addEventListener('click', () => {
        quickCatForm.hidden = true;
      });
    }
  }

  const chart = document.getElementById('financeChart');
  if (chart && chart.dataset.api) {
    loadChart(chart, formatRupiah);
  }
});

async function loadChart(chart, formatRupiah) {
  try {
    const response = await fetch(chart.dataset.api, {
      headers: { Accept: 'application/json' }
    });
    if (!response.ok) {
      throw new Error(`HTTP ${response.status}`);
    }

    const result = await response.json();
    if (!result.success || !Array.isArray(result.data)) {
      throw new Error(result.message || 'Format JSON tidak sesuai.');
    }

    const rows = result.data;
    chart.textContent = '';

    if (rows.length === 0) {
      const empty = document.createElement('div');
      empty.className = 'chart-empty';
      empty.textContent = 'Grafik akan tampil setelah ada transaksi.';
      chart.appendChild(empty);
      return;
    }

    const max = Math.max(
      1,
      ...rows.flatMap((r) => [Number(r.pemasukan) || 0, Number(r.pengeluaran) || 0])
    );

    rows.forEach((row) => {
      const incomeVal = Number(row.pemasukan) || 0;
      const expenseVal = Number(row.pengeluaran) || 0;
      const monthTitle = String(row.label || row.bulan || '');

      const group = document.createElement('div');
      group.className = 'chart-group';
      group.title = `${monthTitle} — Masuk: ${formatRupiah(incomeVal)} | Keluar: ${formatRupiah(expenseVal)}`;

      const incomeBar = document.createElement('div');
      incomeBar.className = 'bar income';
      incomeBar.style.height = `${Math.max(3, (incomeVal / max) * 150)}px`;
      incomeBar.title = `Pemasukan ${monthTitle}: ${formatRupiah(incomeVal)}`;

      const expenseBar = document.createElement('div');
      expenseBar.className = 'bar expense';
      expenseBar.style.height = `${Math.max(3, (expenseVal / max) * 150)}px`;
      expenseBar.title = `Pengeluaran ${monthTitle}: ${formatRupiah(expenseVal)}`;

      const monthLabel = document.createElement('span');
      monthLabel.className = 'chart-month';
      monthLabel.textContent = String(row.bulan || '').slice(5);

      group.appendChild(incomeBar);
      group.appendChild(expenseBar);
      group.appendChild(monthLabel);
      chart.appendChild(group);
    });
  } catch (error) {
    console.error(error);
    chart.textContent = '';
    const errEl = document.createElement('div');
    errEl.className = 'chart-empty';
    errEl.textContent = 'Gagal memuat grafik keuangan.';
    chart.appendChild(errEl);
  }
}
