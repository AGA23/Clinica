<?php
global $scriptDinamico;
$script = ['doctores'=>'doctores','medicamentos'=>'medicamentos','consultorios'=>'gestorConsultorios','clinica'=>'gestorImagenes'][$url]??null;
if ($script): ?><script src="Vistas/js/<?= $script ?>.js"></script><?php endif ?>
<?= $scriptDinamico??'' ?>
