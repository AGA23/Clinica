<?php

?>
<aside class="main-sidebar">
    <section class="sidebar">
        

        <ul class="sidebar-menu" data-widget="tree">
            
            <?= MenuHelper::header('Portal del Paciente') ?>
            <?= MenuHelper::item('inicio', 'Inicio', 'fa-home', BASE_URL . 'index.php?url=inicio') ?>
            <?= MenuHelper::item('perfil-Paciente', 'Mi Perfil', 'fa-user-circle-o', BASE_URL . 'index.php?url=perfil-Paciente') ?>
            <?= MenuHelper::item('mi-historia-clinica', 'Mi Historia Clínica', 'fa-heartbeat', BASE_URL . 'index.php?url=mi-historia-clinica') ?>
            <?= MenuHelper::item('citas', 'Mis Citas y Turnos', 'fa-calendar-check-o', BASE_URL . 'index.php?url=citas') ?>
            <?= MenuHelper::item('historial', 'Historial de Citas', 'fa-archive', BASE_URL . 'index.php?url=historial') ?>
            <?= MenuHelper::item('Ver-consultorios', 'Consultorios', 'fa-hospital-o', BASE_URL . 'index.php?url=Ver-consultorios') ?>

        </ul>
    </section>
</aside>