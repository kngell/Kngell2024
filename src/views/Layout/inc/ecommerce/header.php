<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?= $this->getPageTitle(); ?>
    <link rel="shortcut icon" href="data:," />
    <?= $this->content('head'); ?>


</head>

<body class="page-body">
    <!-- Main Header -->
    <header class="header">
        <div class="header-top">
            <!-- Header Top -->
            <?= $headerTop ?? ''; ?>
        </div>
        <div class="header-bottom">
            <?= $headerBottom ?? ''; ?>
        </div>
    </header>