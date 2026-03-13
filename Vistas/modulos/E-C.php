<?php
// 1. CONTROL DE ACCESO Y SEGURIDAD
// Se verifica el rol oficial del sistema para evitar falsos rechazos
if (!isset($_SESSION["rol"]) || !in_array($_SESSION["rol"], ["Secretario"])) {
    header("Location: " . BASE_URL . "inicio");
    exit();
}

// 2. LOGICA DE NEGOCIO Y PROCESAMIENTO
// Instanciamos el controlador al inicio
$editarC = new ConsultoriosC();

// Procesamos el envio del formulario ANTES de renderizar cualquier HTML
// Asi evitamos el error fatal de "Headers already sent" si el metodo realiza una redireccion
$editarC->ActualizarConsultoriosC();
?>

<section class="content-header">
    <h1>Editar Consultorio</h1>
</section>

<section class="content">
    <div class="box">
        <div class="box-body">
            
            <form method="post">
                <?php
                // Este metodo presumiblemente dibuja los inputs del formulario en pantalla
                // Nota de arquitectura: Idealmente, el controlador no deberia imprimir HTML.
                $editarC->EditarConsultoriosC();
                ?>
            </form>

        </div>
    </div>
</section>