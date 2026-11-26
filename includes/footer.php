</main>
<footer class="site-footer">
    <div class="footer-brand-block"><a class="brand footer-brand" href="<?= e(BASE_URL) ?>/index.php" aria-label="BidSquare home"><img src="<?= e(BASE_URL) ?>/assets/images/LOGO.png" alt="BidSquare"></a><p>A fairer way to find your next favourite thing.</p></div>
    <div class="footer-contact">
        <strong>Questions about an auction? Get in touch.</strong>
        <a class="contact-link" href="https://wa.me/<?= e(WHATSAPP_CONTACT) ?>?text=<?= rawurlencode('Hello, I would like more information about BidSquare auctions.') ?>" target="_blank" rel="noopener noreferrer">
            <img src="<?= e(BASE_URL) ?>/assets/images/icons/whatsapp.svg" alt="">
            <span>WhatsApp · +<?= e(WHATSAPP_CONTACT) ?></span>
        </a>
        <div class="social-share" aria-label="Share BidSquare">
            <a class="social-link social-facebook" data-social-share="facebook" href="https://www.facebook.com/sharer/sharer.php" target="_blank" rel="noopener noreferrer" aria-label="Share BidSquare on Facebook"><img src="<?= e(BASE_URL) ?>/assets/images/icons/facebook.svg" alt=""></a>
            <a class="social-link social-telegram" data-social-share="telegram" href="https://t.me/share/url" target="_blank" rel="noopener noreferrer" aria-label="Share BidSquare on Telegram"><img src="<?= e(BASE_URL) ?>/assets/images/icons/telegram.svg" alt=""></a>
            <button class="social-link social-instagram" type="button" data-copy-page aria-label="Copy BidSquare page link to share on Instagram"><img src="<?= e(BASE_URL) ?>/assets/images/icons/instagram.svg" alt=""></button>
            <span class="share-feedback" data-copy-status aria-live="polite"></span>
        </div>
        <small class="contact-social-note">Facebook and Telegram open sharing; Instagram copies the page link.</small>
    </div>
    <p>&copy; <?= date('Y') ?> BidSquare · Online Auction System</p>
</footer>
<script src="<?= e(BASE_URL) ?>/assets/js/app.js" defer></script>
</body>
</html>
