<?php
declare(strict_types=1);
namespace Clinica;

final class Sesion
{
    public const RECEPCION = ['Administrador','Secretario'];
    public const ROLES = ['Administrador','Secretario','Doctor','Paciente'];

    public static function iniciar(): void
    {
        $segura = ($_ENV['APP_HTTPS'] === '1') || (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.gc_maxlifetime', '1800');
        session_name('clinica');
        session_set_cookie_params(['path'=>parse_url(BASE_URL, PHP_URL_PATH) ?: '/', 'secure'=>$segura,
            'httponly'=>true,'samesite'=>'Lax']);
        session_start();
        header('Cache-Control: no-store, private');
        header('Referrer-Policy: no-referrer');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header("Permissions-Policy: camera=(), microphone=(), geolocation=()");
        if ($segura) header('Strict-Transport-Security: max-age=31536000');
        $script = basename($_SERVER['SCRIPT_NAME']);
        $rol = $_SESSION['rol'] ?? '';
        if (!empty($_SESSION['Ingresar'])) {
            $vencida = time() - ($_SESSION['ultima'] ?? 0) > 1800 || time() - ($_SESSION['creada'] ?? 0) > 28800;
            $usuario = $vencida ? null : self::cuenta('u.id', $_SESSION['id']);
            if (!$usuario || $usuario['rol'] !== $rol || $usuario['version_acceso'] !== ($_SESSION['version_acceso'] ?? null) || $usuario['perfil'] != ($_SESSION['perfil'] ?? null)
                || !hash_equals($_SESSION['credencial'] ?? '', hash('sha256', $usuario['clave']))) {
                self::limpiar();
                $rol = '';
            } else {
                $_SESSION['ultima'] = time();
                $_SESSION['id_consultorio'] = (int)$usuario['id_consultorio'];
            }
        }
        $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
        if (!in_array($_SERVER['REQUEST_METHOD'], ['GET','POST','HEAD'], true)) self::denegar(405);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? '';
            if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) self::denegar(403);
        }
        // Los módulos nuevos se despachan en el controlador frontal. Cerramos las vías antiguas.
        if ($script !== 'index.php' && $script !== 'verificar.php') {
            if (empty($_SESSION['Ingresar'])) self::denegar(401);
            if ($script === 'generar_documento.php') {
                self::exigir(['Paciente','Doctor']);
                return;
            }
            self::exigir(['Administrador']);
            $lecturas = ['descargar-excel.php','generar_reporte.php'];
            $ajax = ['adminA.php','doctoresA.php','secretariosA.php','consultoriosA.php',
                'tratamientosA.php','reportesA.php','logCitasA.php','plantillas-documentosA.php'];
            if (!in_array($script,$lecturas,true) &&
                (!in_array($script,$ajax,true) || $_SERVER['REQUEST_METHOD'] !== 'POST')) self::denegar(403);
        }
    }

    private static function cuenta(string $campo, string|int $id): ?array
    {
        return (new Db(\ConexionBD::getInstancia()))->fila(
            "SELECT u.id,u.usuario,u.clave,u.version_acceso,u.rol,s.id_consultorio,
              COALESCE(a.id,s.id,d.id,p.id) perfil, COALESCE(a.nombre,s.nombre,d.nombre,p.nombre) nombre,
              COALESCE(a.apellido,s.apellido,d.apellido,p.apellido) apellido, COALESCE(a.foto,s.foto,d.foto,p.foto) foto
             FROM usuarios u
             LEFT JOIN administradores a ON u.rol='Administrador' AND a.id_usuario=u.id AND a.eliminado_en IS NULL
             LEFT JOIN secretarios s ON u.rol='Secretario' AND s.id_usuario=u.id AND s.eliminado_en IS NULL
             LEFT JOIN doctores d ON u.rol='Doctor' AND d.id_usuario=u.id AND d.eliminado_en IS NULL
             LEFT JOIN pacientes p ON u.rol='Paciente' AND p.id_usuario=u.id AND p.eliminado_en IS NULL
             WHERE $campo=? AND u.estado='Activo' AND u.eliminado_en IS NULL
             AND COALESCE(a.id,s.id,d.id,p.id) IS NOT NULL", [$id]);
    }

    public static function entrar(Db $db, string $nombre, string $clave): bool
    {
        $nombre = trim($nombre);
        if ($nombre === '' || mb_strlen($nombre)>100 || $clave === '' || strlen($clave)>512) return false;
        $ip = $_SERVER['REMOTE_ADDR'];
        $par = hash('sha256', $ip.'|'.mb_strtolower($nombre));
        foreach ([$par=>8,hash('sha256',$ip)=>100] as $key=>$max) {
            $db->consulta('INSERT INTO intentos_acceso VALUES (?,NOW(),1) ON DUPLICATE KEY UPDATE
                intentos=IF(inicio<NOW()-INTERVAL 15 MINUTE,1,intentos+1), inicio=IF(intentos=1,NOW(),inicio)',[$key]);
            if ($db->fila('SELECT intentos FROM intentos_acceso WHERE clave=?',[$key])['intentos']>$max) return false;
        }
        $usuario = self::cuenta('u.usuario_activo', $nombre);
        $valida = password_verify($clave, $usuario['clave'] ?? '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
        if (!$valida || !$usuario) return false;
        $db->consulta('DELETE FROM intentos_acceso WHERE clave=? OR inicio<NOW()-INTERVAL 1 DAY',[$par]);
        $db->consulta('UPDATE intentos_acceso SET intentos=GREATEST(0,CAST(intentos AS SIGNED)-1) WHERE clave=?',[hash('sha256',$ip)]);
        $db->consulta('UPDATE usuarios SET ultimo_acceso=NOW() WHERE id=?',[$usuario['id']]);
        self::limpiar();
        $huella = hash('sha256',$usuario['clave']);
        unset($usuario['clave']);
        $_SESSION = $usuario + ['id_usuario'=>$usuario['id'],'credencial'=>$huella,'creada'=>time(),'ultima'=>time(),
            'csrf_token'=>bin2hex(random_bytes(32))];
        $db->auditar('Ingreso','usuario',$usuario['id']);
        $_SESSION['Ingresar'] = true;
        return true;
    }

    public static function limpiar(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
    }

    public static function exigir(array $roles): void
    {
        if (empty($_SESSION['Ingresar']) || !in_array($_SESSION['rol'], $roles, true)) self::denegar(403);
    }

    public static function denegar(int $estado = 403): never
    {
        http_response_code($estado);
        exit('Acceso no disponible. Revisá la sesión y los permisos.');
    }
}
