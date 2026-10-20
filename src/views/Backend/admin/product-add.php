<?php declare(strict_types=1);
$this->start('head'); ?>
<!-------Costum-------->
<?= $this->entryCss($assets['assets'] ?? []); ?>
<?php $this->end(); ?>
<?php $this->start('body'); ?>
<main class="dashboard__main main" id="main">
    <!-- Content -->
    <section class="product span-all">
        <div class="product__header">
            <?= $adminMainHeader ?? ''; ?>
        </div>
        <?= $productForm ?? ''; ?>
    </section>
    <!-- Fin Content -->
    <?= $confirmDeletionModal ?? ''; ?>
</main>
<?php $this->end(); ?>
<?php $this->start('footer'); ?>
<!----------custom--------->
<?= $this->entryJs($assets['assets'] ?? []); ?>

<?php $this->end();
