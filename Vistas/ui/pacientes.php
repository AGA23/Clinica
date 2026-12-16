<?php
$propia = $rol==='Paciente';
$id = $propia ? $_SESSION['perfil'] : $get->id('id',false);
$paciente = $id ? $pacientes->ficha($id) : null;
$alta = !$id;
$catalogo = $propia ? [] : $obras->catalogo();
$anterior = null;
if (!$id):
    $buscar = $get->texto('q',100)??'';
    $pagina = $get->id('pagina',false)??1;
    $filas = $pacientes->buscar($buscar,$pagina);
    $mas = count($filas)>20;
?>
<div class="encabezado">
    <div><h1>Pacientes</h1><p>Fichas, datos de contacto y coberturas.</p></div>
    <button class="boton" data-abrir="editar"><?= icono('user-round-plus') ?> Nuevo paciente</button>
</div>
<section class="tarjeta listado">
    <form class="titulo-lista" method="get" action="pacientes">
        <label class="buscar"><?= icono('search') ?><input type="search" name="q" placeholder="Apellido, nombre o documento" aria-label="Buscar paciente" value="<?= h($buscar) ?>" maxlength="100"></label>
        <button class="boton secundario">Buscar</button>
        <?php if ($buscar): ?><a class="enlace" href="pacientes">Limpiar</a><?php endif ?>
    </form>
    <?php if (!$filas): ?><div class="vacio"><span class="insignia"><?= icono('users-round') ?></span><h3>No hay pacientes para mostrar</h3></div><?php endif ?>
    <?php if ($filas): ?>
    <div class="guia-pacientes" aria-hidden="true">
        <span>Paciente</span><span class="telefono">Teléfono</span><span class="cobertura">Cobertura</span>
    </div>
    <?php endif ?>
    <?php foreach (array_slice($filas,0,20) as $p): ?>
    <a class="fila-paciente" href="pacientes?id=<?= $p['id'] ?>">
        <span class="avatar tono<?= $p['id']%4 ?>"><?= iniciales($p['nombre'].' '.$p['apellido']) ?></span>
        <span class="datos"><strong><?= h($p['apellido'].', '.$p['nombre']) ?></strong><small><?= h($p['tipo_documento'].' '.$p['numero_documento']) ?></small></span>
        <span class="telefono"><?= h($p['telefono']?:'Sin registrar') ?></span>
        <span class="cobertura"><?= h($p['cobertura']?:'Particular') ?></span>
        <?= icono('chevron-right') ?>
    </a>
    <?php endforeach ?>
    <?php if ($pagina>1||$mas): ?>
        <div class="acciones">
        <?php foreach ([-1=>'Anterior',1=>'Siguiente'] as $sentido=>$texto): if (($sentido===-1 && $pagina===1)||($sentido===1 && !$mas)) continue; ?>
            <a class="enlace" href="pacientes?pagina=<?= $pagina+$sentido ?>&amp;q=<?= urlencode($buscar) ?>"><?= $texto ?></a>
        <?php endforeach ?>
        </div>
    <?php endif ?>
</section>
<?php else:
    $afiliaciones = $obras->afiliaciones($id);
    $hoy=date('Y-m-d');
?>
<?php if (!$propia): ?><a class="enlace volver" href="pacientes"><?= icono('arrow-left') ?> Pacientes</a><?php endif ?>
<div class="encabezado">
    <div><h1><?= $propia?'Mis coberturas':h($paciente['nombre'].' '.$paciente['apellido']) ?></h1>
    <p><?= h($paciente['tipo_documento'].' '.$paciente['numero_documento']) ?></p></div>
    <a class="boton" href="calendario?nuevo=1&amp;paciente=<?= $id ?>"><?= icono('plus') ?> Nuevo turno</a>
</div>
<div class="columnas">
    <section class="tarjeta listado">
        <div class="titulo-lista"><h2>Afiliaciones</h2>
            <?php if (!$propia): ?><button class="enlace" data-abrir="afiliar-0"><?= icono('plus') ?> Agregar</button><?php endif ?>
        </div>
        <?php if (!$afiliaciones): ?><div class="vacio"><span class="insignia"><?= icono('shield-check') ?></span><h3>Atención particular</h3><p>Sin afiliaciones registradas.</p></div><?php endif ?>
        <?php foreach ($afiliaciones as $a):
            $estado = !$a['activa']?'Baja':(!$a['habilitada']?'Inactiva':($a['desde']>$hoy?'Futura':($a['hasta']&&$a['hasta']<$hoy?'Vencida':'Vigente')));
        ?>
        <article class="bloque">
            <div class="separados"><h3><?= h($a['nombre']) ?></h3><span class="estado <?= $estado==='Vigente'?'verde':'gris' ?>"><?= $estado ?></span></div>
            <p><?= h($a['nombre_plan']?:'Sin plan') ?> · Afiliado <?= h($a['numero_afiliado']) ?></p>
            <small>Desde <?= fechaAr($a['desde']) ?> · Hasta <?= fechaAr($a['hasta']) ?></small>
            <?php if (!$propia && $a['activa']): ?>
            <div class="acciones">
                <button class="enlace" data-abrir="afiliar-<?= $a['id'] ?>">Renovar o cambiar</button>
                <form method="post" data-confirmar="¿Dar de baja esta afiliación? Revisá los turnos pendientes antes de continuar.">
                    <?= csrf('baja').oculto('paciente',$id).oculto('anterior',$a['id']) ?><button class="enlace rojo">Dar de baja</button>
                </form>
            </div>
            <?php endif ?>
        </article>
        <?php endforeach ?>
    </section>
    <section class="tarjeta bloque"><h3>Datos personales</h3>
        <dl><dt>Nacimiento</dt><dd><?= fechaAr($paciente['fecha_nacimiento']) ?></dd>
        <dt>Teléfono</dt><dd><?= h($paciente['telefono']?:'—') ?></dd>
        <dt>Domicilio</dt><dd><?= h($paciente['direccion']?:'—') ?></dd>
        <dt>Portal</dt><dd><?= h($paciente['usuario']?:'Sin acceso') ?></dd></dl>
        <?php if (!$propia): ?>
        <button class="boton secundario" data-abrir="editar"><?= icono('pencil') ?> Editar ficha</button>
        <?php if ($administrador && !$paciente['id_usuario']): ?>
        <button class="enlace" data-abrir="portal">Habilitar portal</button>
        <dialog id="portal"><div class="encabezado"><h2>Habilitar portal</h2><?= cerrar() ?></div>
            <p>Verificá la identidad antes de entregar el acceso personal.</p>
            <form method="post" class="formulario">
                <?= csrf('portal',$paciente) ?>
                <label>Usuario<input name="usuario" required maxlength="100"></label>
                <label>Correo electrónico<input type="email" name="email" required maxlength="255"></label>
                <label class="todo">Contraseña inicial<input type="password" name="clave" autocomplete="new-password" minlength="12" required maxlength="72"></label>
                <button class="boton todo">Crear cuenta</button>
            </form>
        </dialog>
        <?php endif; endif ?>
    </section>
</div>
<?php if (!$propia): foreach ([null,...$afiliaciones] as $anterior): if ($anterior && !$anterior['activa']) continue; ?>
<dialog id="afiliar-<?= $anterior['id']??0 ?>">
    <div class="encabezado"><h2><?= $anterior?'Reemplazar afiliación':'Nueva afiliación' ?></h2><?= cerrar() ?></div>
    <?php if ($anterior): ?><p>La afiliación anterior se dará de baja ahora. Revisá los turnos pendientes.</p><?php endif ?>
    <form method="post" class="formulario"><?= csrf('afiliar').oculto('paciente',$id).oculto('anterior',$anterior['id']??'') ?>
        <?php require __DIR__.'/afiliacion.php' ?>
        <button class="boton todo">Guardar afiliación</button>
    </form>
</dialog>
<?php endforeach; endif; endif ?>
<?php if (!$propia): ?>
<dialog id="editar" aria-label="Datos del paciente">
    <div class="encabezado"><h2><?= $alta?'Nuevo paciente':'Editar ficha' ?></h2><?= cerrar() ?></div>
    <form method="post" class="formulario">
        <?= csrf('paciente',$paciente) ?>
        <label>Nombre<input name="nombre" required maxlength="100" value="<?= h($paciente['nombre']??'') ?>"></label>
        <label>Apellido<input name="apellido" required maxlength="100" value="<?= h($paciente['apellido']??'') ?>"></label>
        <label>Tipo de documento<select name="tipo_documento"><?php foreach (['DNI','Pasaporte','Cédula','Otro'] as $tipo): ?><option <?= ($paciente['tipo_documento']??'')===$tipo?'selected':'' ?>><?= $tipo ?></option><?php endforeach ?></select></label>
        <label>Documento<input name="numero_documento" required maxlength="50" value="<?= h($paciente['numero_documento']??'') ?>"></label>
        <label>Fecha de nacimiento<input name="nacimiento" type="date" max="<?= date('Y-m-d') ?>" value="<?= h($paciente['fecha_nacimiento']??'') ?>"></label>
        <label>Teléfono<input name="telefono" type="tel" maxlength="20" value="<?= h($paciente['telefono']??'') ?>"></label>
        <label class="todo">Domicilio<input name="direccion" maxlength="255" value="<?= h($paciente['direccion']??'') ?>"></label>
        <?php if ($alta) require __DIR__.'/afiliacion.php' ?>
        <button class="boton todo">Guardar ficha</button>
    </form>
</dialog>
<?php endif ?>
