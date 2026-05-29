<?php
// 1. INICIAR BUFFER: Evita errores de cabeceras y PDFs corruptos
ob_start();

require_once __DIR__ . '/loader.php';

// 2. VALIDACION DE SESION BASICA
if (!isset($_SESSION["rol"])) {
    if (ob_get_length()) ob_end_clean();
    die("Acceso denegado. Por favor, inicie sesion.");
}

// Validar roles permitidos
$roles_permitidos = ["Secretario", "Doctor", "Administrador", "Paciente"];
if (!in_array($_SESSION["rol"], $roles_permitidos)) {
    if (ob_get_length()) ob_end_clean();
    die("Acceso denegado. Rol no autorizado.");
}

// 3. CAPTURA DE PARAMETROS
$tipo = filter_input(INPUT_GET, 'tipo', FILTER_SANITIZE_SPECIAL_CHARS);
$uuid = filter_input(INPUT_GET, 'uuid', FILTER_SANITIZE_SPECIAL_CHARS);

if (!$tipo || !$uuid) {
    if (ob_get_length()) ob_end_clean();
    die("Error: Faltan parametros para generar el documento.");
}

// 4. MAPEO DE COLUMNAS SEGUN TIPO DE DOCUMENTO (Integracion de orden medica)
$columnas_por_tipo = [
    'receta' => [
        'busqueda' => 'receta_uuid',
        'texto'    => 'receta_texto_final'
    ],
    'certificado' => [
        'busqueda' => 'certificado_uuid',
        'texto'    => 'certificado_texto_final'
    ],
    'orden' => [
        'busqueda' => 'orden_uuid',
        'texto'    => 'orden_texto_final'
    ]
];

if (!array_key_exists($tipo, $columnas_por_tipo)) {
    if (ob_get_length()) ob_end_clean();
    die("Error: Tipo de documento no valido.");
}

$columna_busqueda = $columnas_por_tipo[$tipo]['busqueda'];
$columna_texto    = $columnas_por_tipo[$tipo]['texto'];

// 5. CONSULTA A LA BASE DE DATOS (Delegada al Modelo CitasM)
// Definir validacion estricta para pacientes
$id_paciente_validacion = ($_SESSION['rol'] === 'Paciente') ? $_SESSION['id'] : null;

$documento = CitasM::mdlObtenerDocumentoPorUuid($columna_busqueda, $columna_texto, $uuid, $id_paciente_validacion);

if (!$documento) {
    if (ob_get_length()) ob_end_clean();
    if ($_SESSION['rol'] === 'Paciente') {
        die("Acceso denegado: El documento solicitado no pertenece a su historial clinico o no existe.");
    } else {
        die("Error: El documento solicitado no existe en la base de datos.");
    }
}

// 6. VALIDACION DEL CONTENIDO HTML
$html_contenido = $documento[$columna_texto];

if (empty($html_contenido)) {
    if (ob_get_length()) ob_end_clean();
    die("Error: El documento se encontro, pero su contenido esta vacio.");
}

// 7. LIMPIEZA FINAL DEL BUFFER ANTES DE RENDERIZAR EL PDF
if (ob_get_length()) {
    ob_end_clean();
}

// 8. GENERACION DEL PDF (Usando Dompdf)
use Dompdf\Dompdf;
use Dompdf\Options;

try {
    $options = new Options();
    $options->set('isRemoteEnabled', true); // Permite cargar imagenes externas o en base64
    $options->set('isHtml5ParserEnabled', true);
    
    $dompdf = new Dompdf($options);
    $dompdf->loadHtml($html_contenido);
    
    // Configurar tamano de papel
    $dompdf->setPaper('A4', 'portrait');
    
    $dompdf->render();
    
    $nombre_archivo = ucfirst($tipo) . "_" . date("d-m-Y") . ".pdf";
    
    // Descargar o mostrar en el navegador
    $dompdf->stream($nombre_archivo, ["Attachment" => false]);
    
} catch (Exception $e) {
    // Se registra el error internamente y se muestra un mensaje generico al usuario
    error_log("Error al compilar el PDF con Dompdf: " . $e->getMessage());
    die("Error interno al compilar el documento PDF.");
}