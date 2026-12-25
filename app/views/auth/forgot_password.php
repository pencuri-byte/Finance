        <form id="forgotForm" method="post" action="index.php?page=forgot_password" class="form-stack" data-validate="forgot">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <label for="forgot-identifier">Email atau Username</label>
          <input id="forgot-identifier" name="identifier" type="text" maxlength="120" required placeholder="Masukkan email atau username" autocomplete="username">
          <p class="form-feedback" role="alert" hidden></p>
          <button type="submit" class="btn btn-primary btn-full">Kirim kode OTP</button>
        </form>
        <p class="auth-switch">Ingat password? <a href="index.php?page=login">Kembali ke Login</a></p>
        <p class="auth-help-box">
          Lupa atau kehilangan akses ke email akunmu?
          <a href="<?= e(support_gmail_url('Bantuan Pemulihan Email - FinanceNote', support_default_body('forgot'))) ?>" target="_blank" rel="noopener noreferrer">Minta Bantuan via Gmail</a>
        </p>
