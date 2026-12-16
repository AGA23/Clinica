<?php
declare(strict_types=1);

use Clinica\Db;
use Clinica\Sesion;
use Dompdf\Dompdf;
use Dompdf\Options;

require_once __DIR__.'/loader.php';
Sesion::exigir(['Doctor','Paciente']);
$tabla = match ($_GET['tipo']??null) {
    'receta'=>'atencion_receta', 'orden'=>'atencion_orden', 'certificado'=>'atencion_certificado',
    default=>Sesion::denegar(404),
};
$uuid = $_GET['uuid']??null;
if (!is_string($uuid) || !preg_match('/^[a-f0-9-]{36}$/iD',$uuid)) Sesion::denegar(404);
$campo = $_SESSION['rol']==='Doctor' ? 'id_doctor' : 'id_paciente';
$db = new Db(ConexionBD::getInstancia());
$doc = $db->fila("SELECT doc.texto_final,doc.id FROM $tabla doc
    JOIN atenciones_medicas am ON am.id=doc.id_atencion JOIN citas c ON c.id=am.id_cita
    WHERE c.estado='Completada' AND c.$campo=? AND doc.uuid=?",[$_SESSION['perfil'],$uuid]);
if (!$doc) Sesion::denegar(404);
$db->auditar('Consulta documental',$tabla,$doc['id']);

// Para no ejecutar HTML de plantillas antiguas, entregar una transcripción de consulta.
$texto = preg_replace('~<(style|script)\b[^>]*>.*?</\1>~is','',$doc['texto_final']??'');
$texto = html_entity_decode(strip_tags(preg_replace('~<(br|/p|/div|/tr)\b[^>]*>~i',"\n",$texto)),ENT_QUOTES|ENT_HTML5);
$opciones = new Options();
$opciones->setIsRemoteEnabled(false);
$opciones->setIsPhpEnabled(false);
$opciones->setIsJavascriptEnabled(false);
$pdf = new Dompdf($opciones);
$pdf->loadHtml('<meta charset="utf-8"><body style="font-family:DejaVu Sans;font-size:11pt">'.
    '<b>Transcripción para consulta. Sin validez como receta ni copia autenticada.</b><hr>'.
    nl2br(htmlspecialchars($texto,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8')).'</body>', 'UTF-8');
$pdf->setPaper('A4');
$pdf->render();
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="consulta.pdf"');
echo $pdf->output();
