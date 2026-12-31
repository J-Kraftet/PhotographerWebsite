<?php
$cartCount = count(is_array($model['selectedIDs'] ?? null) ? $model['selectedIDs'] : []);
?>
<div class="cart-widget">
    <a href="/saved-gallery" aria-label="Zapamiętane zdjęcia">
        <span aria-hidden="true">&#128722;</span>
        <span>Koszyk: <?= $cartCount ?></span>
    </a>
</div>