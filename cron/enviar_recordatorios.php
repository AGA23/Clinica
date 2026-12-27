<?php
declare(strict_types=1);

use Clinica\Db;
use Clinica\Recordatorios;
use PHPMailer\PHPMailer\PHPMailer;

if (PHP_SAPI!=='cli') exit;
require_once dirname(__DIR__).'/loader.php';

$enviar = in_array('--enviar',$argv,true);
$comprobar = in_array('--comprobar-smtp',$argv,true);
$prueba = array_search('--prueba',$argv,true);
if ((int)$enviar + (int)$comprobar + (int)($prueba!==false) > 1) exit(2);
$config = [];
foreach (['SMTP_HOST','SMTP_USERNAME','SMTP_PASSWORD','SMTP_FROM_EMAIL','SMTP_PORT','SMTP_SECURITY'] as $nombre) {
    $config[$nombre] = $_ENV[$nombre] ?? (getenv($nombre) ?: (defined($nombre)?constant($nombre):''));
}
if ($enviar || $comprobar || $prueba!==false) {
    foreach (['SMTP_HOST','SMTP_USERNAME','SMTP_PASSWORD','SMTP_FROM_EMAIL'] as $nombre) {
        if (!$config[$nombre]) { fwrite(STDERR,"Falta configurar $nombre.\n"); exit(1); }
    }
    if (!filter_var($config['SMTP_FROM_EMAIL'],FILTER_VALIDATE_EMAIL) ||
        !filter_var($config['SMTP_PORT'] ?: '587',FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>65535]]) ||
        !in_array($config['SMTP_SECURITY'] ?: 'starttls',['starttls','smtps'],true)) {
        fwrite(STDERR,"Configuración SMTP inválida.\n"); exit(1);
    }
}
$transporte = static function () use ($config): PHPMailer {
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Timeout = 15;
    $mail->Host = $config['SMTP_HOST'];
    $mail->SMTPAuth = true;
    $mail->Username = $config['SMTP_USERNAME'];
    $mail->Password = $config['SMTP_PASSWORD'];
    $mail->SMTPSecure = ($config['SMTP_SECURITY'] ?: 'starttls')==='smtps'
        ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = (int)($config['SMTP_PORT'] ?: 587);
    $mail->CharSet = 'UTF-8';
    return $mail;
};
if ($comprobar || $prueba!==false) {
    if ($prueba!==false && !filter_var($argv[$prueba+1]??'',FILTER_VALIDATE_EMAIL)) {
        fwrite(STDERR,"Indicá un buzón de prueba válido.\n"); exit(2);
    }
    try {
        $mail = $transporte();
        if (!$mail->smtpConnect()) throw new RuntimeException('SMTP');
        echo "Conexión TLS y autenticación SMTP correctas.\n";
        if ($prueba!==false) {
            $mail->setFrom($config['SMTP_FROM_EMAIL'],'Clínica - ensayo');
            $mail->addAddress($argv[$prueba+1]);
            $mail->Subject = 'Prueba de conexión Clínica';
            $mail->Body = 'Mensaje sintético de prueba. No contiene datos clínicos.';
            $mail->send();
            echo "Mensaje aceptado por SMTP. Verificá la recepción en el buzón.\n";
        }
        $mail->smtpClose();
        exit(0);
    } catch (Throwable $e) {
        fwrite(STDERR,"Falló la conexión, autenticación o entrega SMTP. Revisá el proveedor.\n");
        exit(1);
    }
}
$db = new Db(ConexionBD::getInstancia());
$plantilla = PlantillasCorreoC::ObtenerPlantillaC('recordatorio_cita');
$entregar = static function (array $fila) use ($config, $plantilla, $transporte): bool {
    $valores = ['{PACIENTE_NOMBRE}'=>$fila['nombre'],'{DOCTOR_NOMBRE}'=>$fila['apellido'],
        '{CLINICA_NOMBRE}'=>$fila['intro'],'{CONSULTORIO_NOMBRE}'=>$fila['sede'],
        '{CITA_FECHA_HORA}'=>date('d/m/Y H:i',strtotime($fila['inicio']))];
    $mail = $transporte();
    // Fallo de conexión previo al envío: rechazo confirmado, admite reintento.
    try {
        if (!$mail->smtpConnect()) return false;
    } catch (Throwable) {
        error_log('Recordatorios: fallo de conexión o autenticación SMTP.');
        return false;
    }
    $mail->setFrom($config['SMTP_FROM_EMAIL'],$fila['intro']);
    $mail->addAddress($fila['email']);
    $mail->Subject = $plantilla['asunto'];
    $mail->isHTML(true);
    $mail->Body = strtr($plantilla['cuerpo_html'],array_map('htmlspecialchars',$valores));
    $mail->AltBody = strip_tags($mail->Body);
    try {
        return $mail->send();
    } catch (Throwable $e) {
        error_log('Recordatorios: resultado de entrega SMTP incierto; requiere conciliación.');
        throw $e;
    } finally {
        $mail->smtpClose();
    }
};
$resultado = (new Recordatorios($db))->procesar((int)$plantilla['tiempo_envio_horas'],$enviar ? $entregar : null);
if ($resultado === null) {
    echo "Ya hay una ejecución en curso.\n";
    exit(0);
}
echo 'Turnos pendientes de aviso: '.$resultado['pendientes']."\n";
if ($enviar) {
    printf("Confirmados: %d. Omitidos: %d. Fallos: %d.\n",
        $resultado['enviados'],$resultado['omitidos'],$resultado['fallos']);
}
exit($resultado['fallos'] ? 1 : 0);
