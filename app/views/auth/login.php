        <form id="loginForm" method="post" action="index.php?page=login" class="form-stack" data-validate="login">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <label for="login-username">Username atau Email</label>
          <input id="login-username" name="username" type="text" maxlength="120" placeholder="Masukkan username atau email" required autocomplete="username">
          <div class="label-row">
            <label for="login-password">Password</label>
            <a class="forgot-link" href="index.php?page=forgot_password">Lupa password?</a>
          </div>
          <input id="login-password" name="password" type="password" placeholder="Masukkan password" required autocomplete="current-password">
          <p class="form-feedback" role="alert" hidden></p>
          <button type="submit" class="btn btn-primary btn-full">Masuk</button>
        </form>
        <p class="auth-switch">Belum punya akun? <a href="index.php?page=register">Daftar sekarang</a></p>
        <p class="auth-help-box">
          Butuh bantuan login atau akun bermasalah?
          <a href="<?= e(support_gmail_url('Bantuan Login / Akun - FinanceNote', support_default_body('login'))) ?>" target="_blank" rel="noopener noreferrer">Hubungi Bantuan via Gmail</a>
        </p>
