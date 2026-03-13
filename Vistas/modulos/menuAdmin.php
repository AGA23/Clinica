<?php
// En Vistas/modulos/menuAdmin.php
?>
<aside class="main-sidebar">
    <section class="sidebar">
        

        <ul class="sidebar-menu" data-widget="tree">
            
            <?= MenuHelper::header('Administración General') ?>
            <?= MenuHelper::item('inicio', 'Inicio', 'fa-home', BASE_URL . 'index.php?url=inicio') ?>
            <?= MenuHelper::item('obras-sociales', 'Obras Sociales', 'fa-medkit', 'obras-sociales') ?>
            <?= MenuHelper::item('calendario-admin', 'Calendario Global', 'fa-calendar-plus-o', BASE_URL . 'index.php?url=calendario-admin') ?>
            <?= MenuHelper::item('historial-d', 'Historial Clínico', 'fa-book', BASE_URL . 'index.php?url=historial-d') ?>

            <?php 
            $itemsReportes = 
                MenuHelper::item('reportes', 'Reportes en Vivo', 'fa-circle-o', BASE_URL . 'index.php?url=reportes') .
                MenuHelper::item('exportar-reportes', 'Gestión y Exportación', 'fa-circle-o', BASE_URL . 'exportar-reportes');

            echo MenuHelper::treeview('Reportes', 'fa-pie-chart', ['reportes', 'exportar-reportes'], $itemsReportes);
            ?>

            <?= MenuHelper::header('Gestión de Recursos') ?>
            <?= MenuHelper::item('secretarios', 'Personal de Recepción', 'fa-id-card-o', BASE_URL . 'index.php?url=secretarios') ?>
            <?= MenuHelper::item('admins', 'Administradores', 'fa-key', BASE_URL . 'index.php?url=admins') ?>
            <?= MenuHelper::item('doctores', 'Doctores', 'fa-user-md', BASE_URL . 'index.php?url=doctores') ?>
            <?= MenuHelper::item('consultorios', 'Consultorios', 'fa-hospital-o', BASE_URL . 'index.php?url=consultorios') ?>
            <?= MenuHelper::item('tratamientos', 'Tratamientos', 'fa-medkit', BASE_URL . 'index.php?url=tratamientos') ?>
            <?= MenuHelper::item('medicamentos', 'Medicamentos', 'fa-flask', BASE_URL . 'index.php?url=medicamentos') ?>
            <?= MenuHelper::item('pacientes', 'Pacientes', 'fa-users', BASE_URL . 'index.php?url=pacientes') ?>

            <?= MenuHelper::header('Auditoría y Sistema') ?>
            <?= MenuHelper::item('citas-log', 'Historial de Cambios', 'fa-history', BASE_URL . 'index.php?url=citas-log') ?>
            <?= MenuHelper::item('plantillas-correo', 'Plantillas de Correo', 'fa-envelope-o', BASE_URL . 'index.php?url=plantillas-correo') ?>
            <?= MenuHelper::item('clinica', 'Datos de la Clínica', 'fa-cogs', BASE_URL . 'index.php?url=clinica') ?>
            <?= MenuHelper::item('plantillas-documentos', 'Plantillas de Documentos', 'fa-file-text-o', BASE_URL . 'index.php?url=plantillas-documentos') ?>
        
        </ul>
    </section>
</aside>