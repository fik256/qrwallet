<?php
// Navbar component for QR WALLET
// Usage: include this file after setting $navbar_title and $nav_items

if (!isset($navbar_title)) {
    $navbar_title = 'QR WALLET';
}

if (!isset($nav_items)) {
    $nav_items = [];
}
?>
<nav class="navbar navbar-expand-lg qr-navbar">
    <div class="container-fluid">
        <span class="navbar-brand mb-0 h1">
            <i class="icon-wallet"></i>
            <?= $navbar_title ?>
        </span>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
            <div class="d-flex flex-wrap gap-2">
                <?php foreach ($nav_items as $item): ?>
                    <?php if (isset($item['is_logout']) && $item['is_logout']): ?>
                        <a href="<?= $item['url'] ?>" class="btn btn-danger">
                            <?php if (isset($item['icon'])): ?>
                                <i class="<?= $item['icon'] ?>"></i>
                            <?php endif; ?>
                            <?= $item['label'] ?>
                        </a>
                    <?php else: ?>
                        <a href="<?= $item['url'] ?>" class="btn btn-outline-light">
                            <?php if (isset($item['icon'])): ?>
                                <i class="<?= $item['icon'] ?>"></i>
                            <?php endif; ?>
                            <?= $item['label'] ?>
                        </a>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</nav>
