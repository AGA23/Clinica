<?php
declare(strict_types=1);

use Clinica\Db;
use Clinica\Recordatorios;
use PHPMailer\PHPMailer\PHPMailer;

if (PHP_SAPI!=='cli') exit;
require_once dirname(__DIR__).'/loader.php';

$enviar = in_array('--enviar',$argv,true);
$config = [];
foreach (['SMTP_HOST','SMTP_USERNAME','SMTP_PASSWORD','SMTP_FROM_EMAIL'] as $nombre) {
    $config[$nombre] = $_ENV[$nombre] ?? (getenv($nombre) ?: (defined($nombre)?constant($nombre):''));
    if ($enviar && !$config[$nombre]) {
        fwrite(STDERR,"Falta configurar $nombre.\n");
        exit(1);
    }
}
$db = new Db(ConexionBD::getInstancia());
$plantilla = PlantillasCorreoC::ObtenerPlantillaC('recordatorio_cita');
$entregar = static function (array $fila) use ($config, $plantilla): bool {
    $valores = ['{PACIENTE_NOMBRE}'=>$fila['nombre'],'{DOCTOR_NOMBRE}'=>$fila['apellido'],
        '{CLINICA_NOMBRE}'=>$fila['intro'],'{CONSULTORIO_NOMBRE}'=>$fila['sede'],
        '{CITA_FECHA_HORA}'=>date('d/m/Y H:i',strtotime($fila['inicio']))];
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Timeout = 15;
    $mail->Host = $config['SMTP_HOST'];
    $mail->SMTPAuth = true;
    $mail->Username = $config['SMTP_USERNAME'];
    $mail->Password = $config['SMTP_PASSWORD'];
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;
    $mail->CharSet = 'UTF-8';
    $mail->setFrom($config['SMTP_FROM_EMAIL'],$fila['intro']);
    $mail->addAddress($fila['email']);
    $mail->Subject = $plantilla['asunto'];
    $mail->isHTML(true);
    $mail->Body = strtr($plantilla['cuerpo_html'],array_map('htmlspecialchars',$valores));
    $mail->AltBody = strip_tags($mail->Body);
    return $mail->send();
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
