        <form id="registerForm" method="post" action="index.php?page=register" class="form-stack" data-validate="register">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <label for="reg-nama">Nama lengkap</label>
          <input id="reg-nama" name="nama_user" type="text" maxlength="100" required placeholder="Nama kamu">
          <label for="reg-username">Username</label>
          <input id="reg-username" name="username" type="text" maxlength="50" required placeholder="Buat username">
          <label for="reg-email">Email</label>
          <input id="reg-email" name="email" type="email" maxlength="120" required placeholder="nama@email.com" autocomplete="email">
          <label for="reg-password">Password</label>
          <input id="reg-password" name="password" type="password" minlength="8" maxlength="72" required placeholder="Min 8 karakter: huruf besar, kecil, angka" autocomplete="new-password">
          <p class="form-feedback" role="alert" hidden></p>
          <button type="submit" class="btn btn-primary btn-full">Buat akun</button>
        </form>
        <p class="auth-switch">Sudah punya akun? <a href="index.php?page=login">Login</a></p>
