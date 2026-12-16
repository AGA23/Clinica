<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
require dirname(__DIR__).'/loader.php';

$user = $argv[1] ?? '';
if (!preg_match('/^[a-z0-9._-]{4,60}$/iD',$user)) exit("Indicá un usuario de 4 a 60 caracteres.\n");
fwrite(STDERR,"Contraseña inicial (12 a 72 bytes)\n");
if (stream_isatty(STDIN)) system('stty -echo');
try {
    $clave = rtrim((string)fgets(STDIN),"\r\n");
} finally {
    if (stream_isatty(STDIN)) system('stty echo');
}
if (strlen($clave)<12 || strlen($clave)>72) exit("Longitud inválida.\n");
$db = new Clinica\Db(ConexionBD::getInstancia());
$db->transaccion(static function () use ($user,$clave,$db) {
    if ($db->fila('SELECT id FROM administradores LIMIT 1 FOR UPDATE')) throw new RuntimeException('Ya existe un administrador.');
    $id = $db->insertar("INSERT INTO usuarios(usuario,clave,rol) VALUES(?,?,'Administrador')",[$user,password_hash($clave,PASSWORD_DEFAULT)]);
    $db->consulta("INSERT INTO administradores(id_usuario,nombre,apellido) VALUES(?,'Administración','')",[$id]);
});
echo "Cuenta creada.\n";
