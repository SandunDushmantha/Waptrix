<?php
// components/footer.php - footer + bin/index.js + closing tags.
global $basePath;
$b = waptrix_e($basePath);
?>
<footer class="footer">
  <div class="ft-in">
    <div class="ft-brand">
      <a class="logo" href="<?= $b ?>"><?= waptrix_e(WAPTRIX_SITE_NAME) ?><span>.</span></a>
      <p>Hire talented freelancers and place your order in a tap on WhatsApp.</p>
    </div>
    <div class="ft-col"><h4>Explore</h4>
      <a href="<?= $b ?>search?q=Logo%20Design">Logo Design</a>
      <a href="<?= $b ?>search?q=Web%20Development">Web Development</a>
      <a href="<?= $b ?>search?q=Video%20Editing">Video Editing</a>
      <a href="<?= $b ?>search?q=Writing">Writing</a>
    </div>
    <div class="ft-col"><h4>Sellers</h4>
      <a href="<?= $b ?>create">Become a Seller</a>
      <a href="<?= $b ?>about">How it works</a>
    </div>
    <div class="ft-col"><h4>Support</h4>
      <a href="<?= $b ?>about">About us</a>
      <a href="<?= $b ?>terms">Terms</a>
      <a href="<?= $b ?>privacy">Privacy</a>
    </div>
  </div>
  <div class="ft-bot">&copy; <?= date('Y') ?> <?= waptrix_e(WAPTRIX_SITE_NAME) ?>. All rights reserved.</div>
</footer>
<script src="<?= waptrix_asset('bin/index.js') ?>"></script>
</body>
</html>