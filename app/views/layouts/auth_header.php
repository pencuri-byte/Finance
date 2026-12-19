  <main class="auth-wrap">
    <section class="auth-intro">
      <div class="brand brand-light"><span class="brand-mark">F</span> FinanceNote</div>
      <div>
        <p class="eyebrow">ATUR UANG, ATUR MASA DEPAN</p>
        <h1>Keuangan lebih rapi, hidup lebih tenang.</h1>
        <p>Catat pemasukan, pengeluaran, dan batas budget bulananmu dalam satu tempat yang sederhana.</p>
      </div>
      <footer class="auth-foot">FinanceNote &middot; Catatan keuangan pribadi</footer>
    </section>

    <section class="auth-panel">
      <div class="auth-theme-bar">
        <button type="button" class="theme-toggle" data-theme-toggle aria-label="Ganti mode gelap atau terang">Mode Gelap</button>
      </div>
      <div class="auth-card">
        <div class="brand"><span class="brand-mark">F</span> FinanceNote</div>
        <h2><?= e($authHeading ?? 'FinanceNote') ?></h2>
        <p class="muted"><?= e($authSub ?? '') ?></p>
        <?php if (!empty($flash)): ?>
          <?php $alertClass = match ($flashType ?? 'info') {
              'danger' => 'alert alert-danger',
              'warning' => 'alert alert-warning',
              'success' => 'alert alert-success',
              default => 'alert',
          }; ?>
          <div class="<?= e($alertClass) ?>" role="alert"><?= e($flash) ?></div>
        <?php endif; ?>
