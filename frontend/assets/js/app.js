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
      btn.textContent = isDark ? '☀ Mode Terang  ' : '🌙 Mode Gelap';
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
        if (password && password.value.length < 8) {
          event.preventDefault();
          showFeedback(password, 'Password minimal 8 karakter.');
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
        if (newPass && newPass.value.length < 8) {
          event.preventDefault();
          showFeedback(newPass, 'Password baru minimal 8 karakter.');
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
        if (currentPass && currentPass.value === '') {
          event.preventDefault();
          showFeedback(currentPass, 'Password saat ini wajib diisi.');
          return;
        }
        if (newPass && newPass.value.length < 8) {
          event.preventDefault();
          showFeedback(newPass, 'Password baru minimal 8 karakter.');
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
        const value = namaKategori ? namaKategori.value.trim() : '';
        if (value === '' || value.length > 50) {
          event.preventDefault();
          showFeedback(namaKategori, 'Nama kategori wajib diisi (maksimal 50 karakter).');
        }
      }
    });
  });

  const chart = document.getElementById('financeChart');
  if (chart && chart.dataset.api) {
    loadChart(chart);
  }
});

async function loadChart(chart) {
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
      const group = document.createElement('div');
      group.className = 'chart-group';
      group.title = String(row.bulan || '');

      const incomeVal = Number(row.pemasukan) || 0;
      const expenseVal = Number(row.pengeluaran) || 0;

      const incomeBar = document.createElement('div');
      incomeBar.className = 'bar income';
      incomeBar.style.height = `${Math.max(2, (incomeVal / max) * 150)}px`;

      const expenseBar = document.createElement('div');
      expenseBar.className = 'bar expense';
      expenseBar.style.height = `${Math.max(2, (expenseVal / max) * 150)}px`;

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
