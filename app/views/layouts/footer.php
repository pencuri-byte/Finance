      </div>

      <footer class="app-footer">
        <p>
          &copy; <?= date('Y') ?> FinanceNote &middot; Catatan Keuangan Pribadi
          <?php if (!is_admin()): ?>
            &middot; <a class="footer-help-link" href="<?= e(support_gmail_url('Bantuan FinanceNote', support_default_body('umum'))) ?>" target="_blank" rel="noopener noreferrer">Bantuan</a>
          <?php endif; ?>
        </p>
      </footer>
    </main>
  </div>
<script src="<?= e(asset_url('frontend/assets/js/app.js')) ?>"></script>
</body>
</html>
