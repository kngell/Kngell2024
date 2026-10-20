<?php declare(strict_types=1);
$this->start('head'); ?>
<!-------Costum-------->
<?= $this->entryCss($assets['assets'] ?? []); ?>
<?php $this->end(); ?>
<?php $this->start('body'); ?>
<main class="main" id="main">
    <!-- Content -->

    <section class="checkout-section span-all">
        <div class="container <?= $assets['sectionClass'] ?? ''; ?>">
            <div class="<?= $assets['sectionClass'] ?? ''; ?>__header">
                <h2 class="checkout__header__title">Checkout</h2>
                <p class="checkout__header__text">Proceed to checkout</p>
            </div>
            <?= $checkoutForm ?? ''; ?>
        </div>
    </section>
    <!-- Fin Content -->

</main>
<?php $this->end(); ?>
<?php $this->start('footer'); ?>
<!----------custom--------->
<?= $this->entryJs($assets['assets'] ?? []); ?>

<?php $this->end();
