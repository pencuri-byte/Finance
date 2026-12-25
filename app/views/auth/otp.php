        <?php if (!empty($pending['is_demo_otp']) && !empty($pending['demo_otp_code'])): ?>
          <div class="demo-otp-box" role="status">
            <span class="demo-otp-label">Mode Demo Penilaian &middot; Kode OTP Admin Demo</span>
            <strong class="demo-otp-code"><?= e((string)$pending['demo_otp_code']) ?></strong>
            <small>Berlaku 5 menit. Akun <code>admin</code> utama tetap mengirim OTP asli ke email sistem.</small>
          </div>
        <?php endif; ?>
        <form id="otpForm" method="post" action="index.php?page=otp" class="form-stack" data-validate="otp">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="verify">
          <label for="otp-code">Kode OTP (6 digit)</label>
          <input id="otp-code" class="otp-input" name="otp_code" type="text" inputmode="numeric" pattern="[0-9]{6}" minlength="6" maxlength="6" placeholder="000000" required autocomplete="one-time-code">
          <p class="form-feedback" role="alert" hidden></p>
          <button type="submit" class="btn btn-primary btn-full">
            <?= (($pending['purpose'] ?? '') === 'reset_password') ? 'Verifikasi kode OTP' : 'Verifikasi &amp; Masuk' ?>
          </button>
        </form>
        <div class="otp-meta">
          <form method="post" action="index.php?page=otp" class="otp-inline-action">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="resend">
            <button type="submit" class="btn-link">Kirim ulang OTP</button>
          </form>
          <form method="post" action="index.php?page=otp" class="otp-inline-action">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="cancel">
            <button type="submit" class="btn-link muted">Batal</button>
          </form>
        </div>
        <p class="auth-help-box">
          Kode OTP tidak masuk atau ada kendala?
          <a href="<?= e(support_gmail_url('Kendala Kode OTP - FinanceNote', support_default_body('otp'))) ?>" target="_blank" rel="noopener noreferrer">Hubungi Bantuan via Gmail</a>
        </p>
