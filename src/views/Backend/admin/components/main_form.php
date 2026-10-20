<?php declare(strict_types=1);
$this->start('head'); ?>
<!-------Costum-------->
<?= $this->entryCss($assets ?? []); ?>
<?php $this->end(); ?>
<?php $this->start('body'); ?>
<main class="dashboard__main main" id="main">
    <!-- Content -->
    <section class="<?= $assets['sectionClass'] ?? ''; ?> span-all">
        <?= $adminMainHeader ?? ''; ?>
        <?= $mainForm ?? ''; ?>
    </section>
    <!-- Fin Content -->
    <?= $confirmDeletionModal ?? ''; ?>
</main>
<?php $this->end(); ?>
<?php $this->start('footer'); ?>
<!----------custom--------->
<?= $this->entryJs($assets ?? []); ?>

<?php $this->end();