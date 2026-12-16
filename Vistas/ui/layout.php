<!doctype html>
<html lang="es-AR">
<head>
<meta charset="utf-8">
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 40 40'%3E%3Cpath fill='%232260b4' d='M13 2h14v11h11v14H27v11H13V27H2V13h11z'/%3E%3C/svg%3E">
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
<body class="panel-clinica">
<a class="salto" href="#principal">Ir al contenido</a>
<div class="sombra-menu" data-menu></div>
<aside class="lateral">
    <a class="identidad" href="inicio"><?= marca() ?><span><?= h($clinica) ?></span></a>
    <nav aria-label="Secciones">
        <?php foreach ($menu as $ruta=>[$titulo,$icono]): ?>
            <?php if ($seccion = ['inicio'=>'Principal','doctores'=>'Recursos','admins'=>'Administración'][$ruta]??null): ?>
                <small><?= $seccion ?></small>
            <?php endif ?>
            <a href="<?= $ruta ?>" <?= $url===$ruta?'aria-current="page"':'' ?>><?= icono($icono).h($titulo) ?></a>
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
    <header class="barra">
        <button class="solo hamburguesa" data-menu aria-expanded="false" aria-label="Menú"><?= icono('menu') ?></button>
        <div class="ruta"><?= icono($menu[$url][1]??'user-round') ?> <?= h($menu[$url][0]??'Mi cuenta') ?></div>
        <span class="fecha"><?= icono('calendar-days').larga(date('Y-m-d')) ?></span>
        <?= selectorTema() ?>
        <a class="solo" aria-label="Mi cuenta" href="perfil"><?= icono('circle-user-round') ?></a>
    </header>
    <div class="interior">
    <?php if ($aviso||$error): ?><div class="aviso <?= $error?'mal':'' ?>" role="alert"><?= icono($error?'circle-alert':'circle-check').h($error??$aviso) ?></div><?php endif ?>
    <?php if ($error && !$legacy):
        // Recuperar solo campos visibles, nunca credenciales ni tokens.
        $campos = ['accion','id','version','anterior','nombre','apellido','tipo_documento','numero_documento',
            'nacimiento','telefono','direccion','obra','plan','afiliado','desde','hasta','sigla','tipo','cuit',
            'registro','estado','codigo','coseguro','motivo','evolucion','peso','talla','presion','tratamiento',
            'medicamento','indicaciones','nota','comprobante'];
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
