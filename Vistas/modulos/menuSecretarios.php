<?php
$url_reporte = 'reportes'; 
?>
<aside class="main-sidebar">
    <section class="sidebar">
     

        <ul class="sidebar-menu" data-widget="tree">
            
            <?= MenuHelper::header('Panel de Recepción') ?>
            <?= MenuHelper::item('inicio', 'Dashboard', 'fa-dashboard', BASE_URL . 'inicio') ?>
            <?= MenuHelper::item('calendario-citas', 'Calendario de Citas', 'fa-calendar', BASE_URL . 'calendario-citas') ?>
            <?= MenuHelper::item('historial-d', 'Historial Clínico', 'fa-book', BASE_URL . 'historial-d') ?>
            <?= MenuHelper::item($url_reporte, 'Reportes', 'fa-pie-chart', BASE_URL . $url_reporte) ?>
            
            <?= MenuHelper::header('Gestión') ?>
            <?= MenuHelper::item('pacientes', 'Pacientes', 'fa-users', BASE_URL . 'pacientes') ?>
            <?= MenuHelper::item('doctores', 'Doctores', 'fa-user-md', BASE_URL . 'doctores') ?>
            <?= MenuHelper::item('consultorios', 'Mi Consultorio', 'fa-hospital-o', BASE_URL . 'consultorios') ?>
            <?= MenuHelper::item('tratamientos', 'Tratamientos', 'fa-medkit', BASE_URL . 'tratamientos') ?>
            
            <?= MenuHelper::header('Configuración') ?>
            <?= MenuHelper::item('plantillas-correo', 'Plantillas de Correos', 'fa-envelope-o', BASE_URL . 'plantillas-correo') ?>
            
        </ul>
    </section>
</aside>