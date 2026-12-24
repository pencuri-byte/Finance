        <?php $isAdminReset = (($resetSession['role'] ?? 'user') === 'admin'); ?>
        <form id="resetForm" method="post" action="index.php?page=reset_password" class="form-stack" data-validate="reset"<?= $isAdminReset ? ' data-strong-admin="1"' : '' ?>>
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <label for="reset-password">Password baru</label>
          <input id="reset-password" name="password" type="password" minlength="<?= $isAdminReset ? 10 : 8 ?>" maxlength="72" required placeholder="<?= $isAdminReset ? 'Min 10 karakter: huruf besar, kecil, angka, simbol' : 'Min 8 karakter: huruf besar, kecil, angka' ?>" autocomplete="new-password">
          <label for="reset-confirm">Konfirmasi password baru</label>
          <input id="reset-confirm" name="password_confirm" type="password" minlength="<?= $isAdminReset ? 10 : 8 ?>" maxlength="72" required placeholder="Ulangi password baru" autocomplete="new-password">
          <p class="form-feedback" role="alert" hidden></p>
          <button type="submit" class="btn btn-primary btn-full">Simpan password baru</button>
        </form>
        <div class="otp-meta">
          <form method="post" action="index.php?page=reset_password" class="otp-inline-action">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="cancel_reset">
            <button type="submit" class="btn-link muted">Batal dan kembali ke Login</button>
          </form>
        </div>
