<?php declare(strict_types=1);
$this->start('head'); ?>
<!-------Costum-------->
<?= $this->entryCss($assets['assets'] ?? []); ?>
<?php $this->end(); ?>
<?php $this->start('body'); ?>
<main class="dashboard__main main list" id="main">
    <!-- Content -->
    <div class="table-list span-all">


        <?= $adminMainHeader ?? ''; ?>

        <?= $headerSearchAndFilter ?? ''; ?>

        <div class="table-list__body">
            <?= $entityTable ?? ''; ?>
        </div>
        <div class="table-list__footer">
            <?= $pagination ?? ''; ?>
        </div>
    </div>
    <?= $confirmDeletetionModal ?? ''; ?>
    <!-- Fin Content -->
</main>
<?php $this->end(); ?>
<?php $this->start('footer'); ?>
<?= $this->entryJs($assets['assets'] ?? []); ?>
<!----------custom--------->

<?php $this->end();