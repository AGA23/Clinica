<?php
// En Vistas/modulos/inicio-editar.php (O donde lo tengas)

$editarInicio = new InicioC();

// Procesamos el POST si existe
$editarInicio->ActualizarInicioC(); 

// Mostramos la vista
$editarInicio->EditarInicioC();
?>