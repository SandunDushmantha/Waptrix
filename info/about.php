<?php
// info/about.php - URL: /Waptrix/info/about
require_once __DIR__ . '/../apis/config.php';
waptrix_page_init();
$pageTitle = 'About us';
require __DIR__ . '/../components/header.php';
?>
<main id="main" class="wrap info" data-page="info">
  <h1>About Waptrix</h1>
  <p>Waptrix is a freelance marketplace where sellers list their services as gigs with five packages, and buyers order in a tap on WhatsApp.</p>
  <h2>How it works</h2>
  <p>1. Find a gig by searching or browsing the categories.<br>2. Choose a package and press Order Now.<br>3. Check the summary and continue to WhatsApp. Your order message is ready to send to the seller.</p>
  <h2 id="contact">Contact</h2>
  <p>Replace this text with your contact details.</p>
</main>
<?php require __DIR__ . '/../components/footer.php'; ?>
