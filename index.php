<?php
declare(strict_types=1);

require_once __DIR__.'/loader.php';
require_once VIEWS_PATH.'ui/helpers.php';

(new Clinica\Aplicacion(new Clinica\Db(ConexionBD::getInstancia())))->ejecutar();
