<!doctype html>
<html lang="es-AR" data-lte-color-mode="off">
<head>
<meta charset="utf-8">
<link rel="icon" href="data:image/svg+xml,<?= rawurlencode(simboloClinica()) ?>">
<base href="<?= h(BASE_URL) ?>">
<script src="Vistas/ui/tema.js"></script>
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf-token" content="<?= h($_SESSION['csrf_token']) ?>">
<title><?= h($menu[$url][0]??'Mi cuenta') ?> · <?= h($clinica) ?></title>
<?php if ($legacy) require __DIR__.'/recursos.php' ?>
<link rel="stylesheet" href="Vistas/ui/clinica.css">
<?php if ($legacy): ?><link rel="stylesheet" href="Vistas/ui/administracion.css"><?php endif ?>
<script defer src="Vistas/ui/clinica.js"></script>
</head>
<body class="panel-clinica<?= $url==='inicio'?' portada-dia':'' ?>">
<a class="salto" href="#principal">Ir al contenido</a>
<div class="sombra-menu" data-menu></div>
<aside class="lateral" id="navegacion">
    <button type="button" class="solo cerrar-menu" data-menu aria-label="Cerrar menú"><?= icono('x') ?></button>
    <a class="identidad" href="inicio"><?= marca() ?><span><?= h($clinica) ?></span></a>
    <nav aria-label="Secciones">
        <?php foreach ($menu as $ruta=>[$titulo,$icono]): ?>
            <?php if ($seccion = ['inicio'=>$rol==='Paciente'?'Mi portal':'Atención','doctores'=>'Equipo y recursos','admins'=>'Administración'][$ruta]??null): ?>
                <small><?= $seccion ?></small>
            <?php endif ?>
            <a href="<?= $ruta ?>" <?= $url===$ruta?'aria-current="page"':'' ?>><?= icono($icono) ?><span><?= h($titulo) ?></span></a>
        <?php endforeach ?>
    </nav>
    <div class="pie-menu">
        <a href="perfil" class="cuenta"><span class="avatar"><?= iniciales($_SESSION['nombre'].' '.$_SESSION['apellido']) ?></span>
            <span><strong><?= h($_SESSION['nombre'].' '.$_SESSION['apellido']) ?></strong><small><?= h($rol) ?></small></span>
        </a>
        <form method="post" action="salir"><?= csrf() ?><button title="Cerrar sesión" aria-label="Cerrar sesión" class="solo"><?= icono('log-out') ?></button></form>
    </div>
</aside>
<main class="centro" id="principal" tabindex="-1">
    <header class="cabecera">
        <?php if ($url==='inicio') require __DIR__.'/selva.php' ?>
        <div class="barra">
            <button class="solo hamburguesa" data-menu aria-controls="navegacion" aria-expanded="false" aria-label="Menú"><?= icono('menu') ?></button>
            <?php if ($url==='inicio'): ?>
                <a class="identidad marca-movil" href="inicio"><?= marca() ?><span><?= h($clinica) ?></span></a>
                <div class="saludo">
                    <h1>Hola, <?= h(explode(' ',$_SESSION['nombre'])[0]) ?></h1>
                    <time datetime="<?= date('Y-m-d') ?>"><?= icono('calendar-days').larga(date('Y-m-d')) ?></time>
                </div>
            <?php else: ?>
                <div class="ruta"><a href="inicio">Inicio</a><?= icono('chevron-right') ?><span><?= h($menu[$url][0]??'Mi cuenta') ?></span></div>
            <?php endif ?>
            <div class="utilidades">
                <?= selectorTema() ?>
                <a class="perfil-rapido" aria-label="Mi cuenta" title="Mi cuenta" href="perfil"><?= iniciales($_SESSION['nombre'].' '.$_SESSION['apellido']) ?></a>
            </div>
        </div>
    </header>
    <div class="interior">
    <?php if ($aviso||$error): ?><div class="aviso <?= $error?'mal':'' ?>" role="alert"><?= icono($error?'circle-alert':'circle-check').h($error??$aviso) ?></div><?php endif ?>
    <?php if ($error && !$legacy):
        // Recuperar solo campos visibles, nunca credenciales ni tokens.
        $campos = ['accion','id','version','anterior','nombre','apellido','tipo_documento','numero_documento',
            'nacimiento','telefono','direccion','obra','plan','afiliado','desde','hasta','sigla','tipo','cuit',
            'registro','estado','codigo','coseguro','motivo','evolucion','peso','talla','presion','tratamiento',
            'medicamento','presentacion','indicaciones','nota','comprobante','generico','descripcion','cronico','observaciones','decision','resultado','referencia','medicacion','afiliacion'];
        if (($_POST['accion']??null)==='reservar') {
            $campos = ['accion','id','version','paciente','doctor','sede','fecha','duracion','cobertura','practica'];
        }
        $valores = array_filter(array_intersect_key($_POST,array_flip($campos)), 'is_string');
    ?>
        <span hidden data-reintento="<?= h(json_encode($valores,JSON_INVALID_UTF8_SUBSTITUTE)) ?>"></span>
    <?php endif ?>
    <?php if ($legacy): ?>
        <div class="heredado">
            <?php require VIEWS_PATH.'modulos/'.$url.'.php' ?>
        </div>
        <?php require __DIR__.'/scripts.php' ?>
    <?php else:
        $vista = match($url) {
            'inicio','calendario','historial'=>'agenda',
            'obras-sociales'=>'obras',
            'pacientes','coberturas'=>'pacientes',
            'historia-clinica','mi-historia-clinica'=>'historia',
            default=>$url
        };
        require __DIR__.'/'.$vista.'.php';
    endif ?>
    </div>
</main>
</body></html>
