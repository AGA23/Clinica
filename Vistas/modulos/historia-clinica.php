<?php
// 1. SEGURIDAD: Solo los doctores pueden ver esta sección
if (!isset($_SESSION["rol"]) || $_SESSION["rol"] !== "Doctor") {
    echo '<script>window.location = "inicio";</script>';
    return;
}

$id_doctor = $_SESSION["id"];

// 2. OBTENER DATOS: Traemos solo a los pacientes que tienen citas con este doctor
$pacientes = PacientesM::ListarPacientesPorDoctorM($id_doctor);
?>

<section class="content-header">
    <h1>Mis Pacientes <small>Directorio Médico</small></h1>
    <ol class="breadcrumb">
        <li><a href="inicio"><i class="fa fa-dashboard"></i> Inicio</a></li>
        <li class="active">Mis Pacientes</li>
    </ol>
</section>

<section class="content">
    
    <div class="row" style="margin-bottom: 30px;">
        <div class="col-md-8 col-md-offset-2">
            <div class="input-group input-group-lg" style="box-shadow: 0 4px 6px rgba(0,0,0,0.1); border-radius: 8px;">
                <span class="input-group-addon" style="background-color: #2c3e50; color: white; border: none; border-radius: 8px 0 0 8px;">
                    <i class="fa fa-search"></i>
                </span>
                <input type="text" id="buscador-pacientes" class="form-control" placeholder="Buscar por DNI (ej: 40...) o Nombre (ej: Jorge)..." style="border: 2px solid #2c3e50; border-radius: 0 8px 8px 0;">
            </div>
        </div>
    </div>

    <div class="row" id="grid-pacientes">
        <?php if (empty($pacientes)): ?>
            <div class="col-md-12 text-center" style="margin-top: 50px;">
                <i class="fa fa-user-md fa-5x text-muted" style="margin-bottom: 20px;"></i>
                <h3 class="text-muted">Aún no tienes pacientes asignados en tu historial.</h3>
            </div>
        <?php else: ?>
            <?php foreach ($pacientes as $p): ?>
                <?php 
                    // Validar si tiene foto, sino poner la de defecto
                    $foto = (!empty($p["foto"]) && file_exists($p["foto"])) ? $p["foto"] : "Vistas/img/defecto.png"; 
                    
                    // Validar si tiene cobertura
                    $cobertura = !empty($p["cobertura"]) ? $p["cobertura"] : "Particular";
                    
                    // Variables limpias para el buscador JS
                    $nombreCompleto = htmlspecialchars(strtolower($p['nombre'] . ' ' . $p['apellido']));
                    $dni = htmlspecialchars($p['numero_documento']);
                ?>
                
                <div class="col-lg-4 col-md-6 col-sm-6 contenedor-tarjeta">
                    <div class="box box-widget widget-user-2 tarjeta-paciente" 
                         data-nombre="<?= $nombreCompleto ?>" 
                         data-dni="<?= $dni ?>"
                         style="border-radius: 12px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.08); transition: all 0.3s ease;">
                        
                        <div class="widget-user-header" style="background-color: #f8f9fa; padding: 20px;">
                            <div class="widget-user-image">
                                <img class="img-circle" src="<?= $foto ?>" alt="Avatar Paciente" style="width: 75px; height: 75px; object-fit: cover; border: 3px solid #3498db;">
                            </div>
                            <h3 class="widget-user-username" style="font-weight: 600; color: #2c3e50; margin-left: 90px; margin-top: 5px; font-size: 20px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                <?= htmlspecialchars($p["nombre"] . " " . $p["apellido"]) ?>
                            </h3>
                            <h5 class="widget-user-desc" style="margin-left: 90px; color: #7f8c8d; font-size: 14px; margin-top: 8px;">
                                <i class="fa fa-id-card-o"></i> DNI: <strong><?= $dni ?></strong>
                            </h5>
                        </div>
                        
                        <div class="box-footer no-padding" style="background-color: #ffffff;">
                            <ul class="nav nav-stacked">
                                <li>
                                    <a href="javascript:void(0);" style="cursor: default; font-size: 15px; color: #555; padding: 12px 20px;">
                                        Obra Social / Cobertura
                                        <span class="pull-right badge" style="background-color: <?= $cobertura === 'Particular' ? '#95a5a6' : '#27ae60' ?>; font-size: 13px; padding: 5px 10px;">
                                            <?= htmlspecialchars($cobertura) ?>
                                        </span>
                                    </a>
                                </li>
                            </ul>
                            <div style="padding: 15px 20px; background-color: #fbfbfb; border-top: 1px solid #f0f0f0;">
                                <a href="index.php?url=mi-historia-clinica&id=<?= $p['id'] ?>" class="btn btn-block btn-flat" style="background-color: #2c3e50; color: white; border-radius: 6px; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; transition: background 0.3s;">
                                    <i class="fa fa-stethoscope" style="margin-right: 5px;"></i> Historia Clínica
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

</section>

<style>
    /* Efecto de levitación al pasar el mouse por la tarjeta */
    .tarjeta-paciente:hover { 
        transform: translateY(-8px); 
        box-shadow: 0 15px 25px rgba(0,0,0,0.15) !important; 
    }
    
    /* Efecto hover del botón */
    .tarjeta-paciente .btn:hover {
        background-color: #1a252f !important;
    }
    
    /* Suavizar la desaparición de las tarjetas al buscar */
    .contenedor-tarjeta {
        transition: opacity 0.3s ease;
    }
</style>

<script>
document.addEventListener("DOMContentLoaded", function() {
    var buscador = document.getElementById("buscador-pacientes");
    
    if (buscador) {
        buscador.addEventListener("input", function() {
            var termino = this.value.toLowerCase().trim();
            var tarjetas = document.querySelectorAll(".contenedor-tarjeta");
            
            tarjetas.forEach(function(contenedor) {
                var tarjeta = contenedor.querySelector(".tarjeta-paciente");
                var nombre = tarjeta.getAttribute("data-nombre");
                var dni = tarjeta.getAttribute("data-dni");
                
                // LÓGICA DE BÚSQUEDA: 
                // Si el término está vacío, muestra todo.
                // Si el DNI empieza con lo escrito, o si el nombre contiene lo escrito.
                if (termino === "" || dni.startsWith(termino) || nombre.includes(termino)) {
                    contenedor.style.display = "block";
                    // Pequeño truco para que no aparezca de golpe
                    setTimeout(() => { contenedor.style.opacity = "1"; }, 50);
                } else {
                    contenedor.style.opacity = "0";
                    // Espera a que termine la transición de opacidad antes de ocultarlo del flujo
                    setTimeout(() => { contenedor.style.display = "none"; }, 300);
                }
            });
        });
    }
});
</script>