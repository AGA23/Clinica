<?php

?>
<aside class="main-sidebar">
    <section class="sidebar">
       
        <ul class="sidebar-menu" data-widget="tree">
            
            <?= MenuHelper::header('Menú del Doctor') ?>
            <?= MenuHelper::item('inicio', 'Inicio', 'fa-home', BASE_URL . 'index.php?url=inicio') ?>
            <?= MenuHelper::item('calendario', 'Mi Agenda de Citas', 'fa-calendar-check-o', BASE_URL . 'index.php?url=calendario') ?>
            <?= MenuHelper::item('mis-pacientes', 'Mis Pacientes', 'fa-users', BASE_URL . 'index.php?url=mis-pacientes') ?>
            <?= MenuHelper::item('historial-d', 'Búsqueda de Historial', 'fa-book', BASE_URL . 'index.php?url=historial-d') ?>

        </ul>
    </section>
</aside>