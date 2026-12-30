<?php if (!empty($workspacePage)): ?>
    </main>
  </div>
</div>
<?php else: ?>
</main>
<footer class="footer">
  <div class="footer-inner">
    <div class="footer-brand">
      <strong>TemuBalik</strong>
      <span>Layanan Informasi Barang Hilang &amp; Temuan Kampus &middot; &copy; <?= date('Y') ?></span>
    </div>
    <div class="footer-links">
      <a href="index.php">Beranda</a>
      <a href="index.php?jenis=hilang">Barang Hilang</a>
      <a href="index.php?jenis=ditemukan">Barang Temuan</a>
      <a href="<?= user() ? 'report_create.php' : 'login.php' ?>">Buat Laporan</a>
    </div>
  </div>
</footer>
<?php endif; ?>
</body>
</html>
