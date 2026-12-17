<?php
$footSupport = url('support');
$contacts = support_contacts();
$address = trim(config()['support_address']);
?>
<footer class="site-footer">
    <div class="footer-inner">
        <div class="footer-columns">
            <div class="footer-identity">
                <a class="footer-wordmark" href="<?=url()?>">VELVET VOGUE</a>
                <p>Casualwear, tailoring and accessories.</p>
            </div>
            <nav class="footer-navigation" aria-labelledby="footer-shop-heading">
                <h2 id="footer-shop-heading">The collection</h2>
                <ul>
                    <li><a href="<?=url('shop')?>">Shop all</a></li>
                    <?php foreach (['Casual', 'Formal', 'Accessories'] as $category): ?>
                        <li><a href="<?=e(url('shop', ['category' => $category]))?>"><?=e($category)?></a></li>
                    <?php endforeach; ?>
                </ul>
            </nav>
            <nav class="footer-navigation" aria-labelledby="footer-account-heading">
                <h2 id="footer-account-heading">Your account</h2>
                <ul>
                    <li><a href="<?=url('account')?>">Account &amp; orders</a></li>
                    <li><a href="<?=url('cart')?>">Shopping bag</a></li>
                    <li><a href="<?=e($footSupport.'#help-topics')?>">Help centre</a></li>
                </ul>
            </nav>
            <section class="footer-contact" aria-labelledby="footer-contact-heading">
                <h2 id="footer-contact-heading">Contact us</h2>
                <?php if ($address !== '' || $contacts): ?>
                    <address>
                        <?php if ($address !== ''): ?>
                            <div><strong>Address</strong> <span><?=nl2br(e($address), false)?></span></div>
                        <?php endif; ?>
                        <?php foreach ($contacts as $channel => $contact): ?>
                            <div><strong><?=e($channel)?></strong> <a href="<?=e($contact['href'])?>"><?=e($contact['label'])?></a></div>
                        <?php endforeach; ?>
                    </address>
                <?php endif; ?>
                <a class="footer-contact-link" href="<?=e($footSupport.'#contact-us')?>">Send an inquiry <span aria-hidden="true">&rarr;</span></a>
            </section>
        </div>

        <div class="footer-bottom">
            <p>&copy; <?=date('Y')?> Velvet Vogue Studio <span>Academic store demonstration</span></p>
            <a class="footer-top-link" href="#top">Back to top <span aria-hidden="true">&uarr;</span></a>
        </div>
    </div>
</footer>
