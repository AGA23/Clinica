<?php
/**
 * Archivo: Vistas/modulos/generar_hoja_servicio.php
 * Endpoint dedicado para la generación al vuelo de la Hoja de Servicio en formato PDF.
 */

// 1. CARGA DE ENTORNO Y LIBRERÍAS
// Como estamos dentro de Vistas/modulos/, debemos subir dos niveles (../../) para llegar a la raíz
require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../../loader.php';

use Dompdf\Dompdf;
use Dompdf\Options;

// 2. SEGURIDAD Y SESIÓN
if (session_status() === PHP_SESSION_NONE) session_start();

// Solo el personal administrativo o médico puede generar este documento
if (!isset($_SESSION["rol"]) || !in_array($_SESSION["rol"], ["Administrador", "Secretario", "Doctor"])) {
    http_response_code(403);
    die("<h1>Acceso Denegado</h1><p>No tiene permisos suficientes para generar este documento.</p>");
}

// 3. CAPTURA Y VALIDACIÓN DEL ID DE CITA
$id_cita = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id_cita || $id_cita <= 0) {
    http_response_code(400);
    die("<h1>Error en la Solicitud</h1><p>El identificador de la cita es inválido o no fue proporcionado.</p>");
}

try {
    // 4. RECOLECCIÓN DE DATOS
    $citasM = new CitasM();
    $cita = $citasM->ObtenerCitaM($id_cita);
    
    if (!$cita) {
        http_response_code(404);
        die("<h1>Cita no encontrada</h1><p>El registro solicitado no existe en la base de datos.</p>");
    }

    // Blindaje de Seguridad para Secretarios: Solo pueden ver citas de su propia sede
    if ($_SESSION['rol'] === 'Secretario' && $cita['id_consultorio'] != $_SESSION['id_consultorio']) {
        http_response_code(403);
        die("<h1>Permiso Denegado</h1><p>Esta cita pertenece a una sede diferente a la suya.</p>");
    }

    // Recopilación de datos periféricos
    $paciente    = PacientesM::ObtenerPacienteM($cita['id_paciente']) ?: [];
    $doctor      = DoctoresM::ObtenerPerfilDoctorM($cita['id_doctor']) ?: [];
    $infoClinica = (new ClinicaM())->ObtenerDatosGlobalesM() ?: [];
    
    // FIX DEUDA TÉCNICA: Se elimina el "?: []" para que la excepción del modelo
    // (si la sede no existe o falla la BD) sea capturada por el catch general.
    $infoSede    = ConsultoriosM::ObtenerConsultorioPorIdM($cita['id_consultorio']);
    
    // Tratamientos
    $tratamientos_aplicados = AtencionesM::ObtenerTratamientosAtencionM($cita['id_atencion'] ?? 0);

    // Resolución del nombre de la Obra Social
    $id_cobertura = $cita['id_cobertura_aplicada'] ?? null;
    if ($id_cobertura) {
        $paciente['nombre_obra_social'] = $citasM->ObtenerNombreCoberturaCitaM($id_cobertura, null);
    } else {
        $paciente['nombre_obra_social'] = 'Particular';
    }

    // 5. OBTENCIÓN DE LA PLANTILLA
    $plantilla = PlantillasDocumentosM::ObtenerPlantillaPorTipoM('hoja_servicio');
    
    if (!$plantilla || empty(trim($plantilla['contenido']))) {
        // Fallback al archivo físico (Ajustamos también esta ruta)
        $rutaDefecto = __DIR__ . '/../plantillas_default/hoja_servicio.html';
        if (file_exists($rutaDefecto)) {
            $plantilla_html = file_get_contents($rutaDefecto);
        } else {
            die("<h1>Error de Configuración</h1><p>No se encontró la plantilla 'hoja_servicio' en la base de datos ni el archivo de respaldo físico.</p>");
        }
    } else {
        $plantilla_html = $plantilla['contenido'];
    }

    // 6. INYECCIÓN DE VARIABLES
    $documentosGenerados = DocumentosHelper::ProcesarTextosPDF(
        $doctor, $paciente, $infoClinica, $infoSede,
        '', '', '', '', [], '', [], 
        $plantilla_html, $cita, $tratamientos_aplicados 
    );

    $html_final = $documentosGenerados['hoja_servicio_texto'];

    // 7. GENERACIÓN DEL PDF
    $options = new Options();
    $options->set('isHtml5ParserEnabled', true);
    $options->set('isRemoteEnabled', true); 

    $dompdf = new Dompdf($options);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->loadHtml($html_final);
    $dompdf->render();

    // 8. ENVÍO AL NAVEGADOR
    $nombre_archivo = "Hoja_Servicio_" . date('Ymd', strtotime($cita['inicio'])) . "_Cita_" . $id_cita . ".pdf";
    $dompdf->stream($nombre_archivo, ["Attachment" => false]);

} catch (Exception $e) {
    error_log("Fallo crítico en generar_hoja_servicio.php (Cita ID: $id_cita): " . $e->getMessage());
    http_response_code(500);
    die("<h1>Error Interno</h1><p>Ocurrió un error al procesar y generar el documento PDF. El incidente ha sido registrado.</p>");
}