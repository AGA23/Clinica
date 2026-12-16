<?php
declare(strict_types=1);

use Clinica\Db;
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
if (!$db->fila("SELECT GET_LOCK('clinica.recordatorios',0) adquirido")['adquirido']) exit(0);
$plantilla = PlantillasCorreoC::ObtenerPlantillaC('recordatorio_cita');
$horas = max(1,min(72,(int)$plantilla['tiempo_envio_horas']));
$pendientes = $db->lista("SELECT c.id, c.inicio, u.email, p.nombre, d.apellido, co.nombre sede, i.intro
    FROM citas c JOIN pacientes p ON p.id=c.id_paciente JOIN usuarios u ON p.id_usuario=u.id
    JOIN doctores d ON d.id=c.id_doctor JOIN consultorios co ON co.id=c.id_consultorio JOIN inicio i ON i.id=1
    WHERE p.recordatorios=1 AND c.estado='Pendiente' AND u.estado='Activo' AND p.eliminado_en IS NULL
      AND c.eliminado_en IS NULL AND u.eliminado_en IS NULL AND c.recordatorio_enviado_fecha IS NULL
      AND c.inicio>NOW() AND c.inicio<=DATE_ADD(NOW(), INTERVAL ? HOUR)
    ORDER BY c.inicio LIMIT 100",[$horas]);
echo 'Turnos pendientes de aviso: '.count($pendientes)."\n";
if (!$enviar) exit(0);
$errores = 0;
foreach ($pendientes as $fila) {
    if (!filter_var($fila['email'],FILTER_VALIDATE_EMAIL)) {
        $errores++;
        continue;
    }
    $valores = ['{PACIENTE_NOMBRE}'=>$fila['nombre'],'{DOCTOR_NOMBRE}'=>$fila['apellido'],
        '{CLINICA_NOMBRE}'=>$fila['intro'],'{CONSULTORIO_NOMBRE}'=>$fila['sede'],
        '{CITA_FECHA_HORA}'=>date('d/m/Y H:i',strtotime($fila['inicio']))];
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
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
        $mail->send();
        $db->consulta('UPDATE citas SET recordatorio_enviado_fecha=NOW() WHERE id=? AND inicio=?',[$fila['id'],$fila['inicio']]);
    } catch (Throwable) {
        $errores++;
    }
}
echo "Fallos: $errores\n";
exit($errores ? 1 : 0);
