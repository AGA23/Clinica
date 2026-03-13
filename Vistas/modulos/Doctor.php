<?php
// 1. CONTROL DE ACCESO Y SEGURIDAD (Backend Estricto)
if($_SESSION["rol"] != "Paciente"){
    header("Location: " . BASE_URL . "inicio");
    exit();
}

// 2. LOGICA DE NEGOCIO Y RECOLECCION DE DATOS (MVC: Controlador y Modelo)
$columna = "id";
$valor = substr($_GET["url"], 7);

$resultado = DoctoresC::DoctorC($columna, $valor);
$consultorio = ConsultoriosC::VerConsultoriosC($columna, $resultado["id_consultorio"]);

// Instanciacion de controladores para procesar envios de formularios POST
$enviarC = new CitasC();
$enviarC->EnviarCitaC();

$cancelarC = new CitasC();
$cancelarC->CancelarCitaC();
?>

<section class="content-header">
    <?php if($resultado["sexo"] == "Femenino"): ?>
        <h1>Doctora: <?= htmlspecialchars($resultado["apellido"] . ' ' . $resultado["nombre"]) ?></h1>
    <?php else: ?>
        <h1>Doctor: <?= htmlspecialchars($resultado["apellido"] . ' ' . $resultado["nombre"]) ?></h1>
    <?php endif; ?>
    
    <br>
    <h1>Consultorio de: <?= htmlspecialchars($consultorio["nombre"]) ?></h1>
</section>

<section class="content">
    <div class="box">
        <div class="box-body">
            <div id="calendar"></div>
        </div>
    </div>
</section>

<div class="modal fade" role="dialog" id="CitaModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post">
                <div class="modal-body">
                    <div class="box-body">

                        <div class="form-group">
                            <h2>Nombre del Paciente:</h2>
                            <input type="text" class="form-control input-lg" name="nyaC" value="<?= htmlspecialchars($_SESSION["nombre"] . ' ' . $_SESSION["apellido"]) ?>" readonly>
                            <input type="hidden" name="Did" value="<?= $resultado["id"] ?>">
                            <input type="hidden" name="Pid" value="<?= $_SESSION["id"] ?>">
                        </div>

                        <div class="form-group">
                            <h2>Documento:</h2>
                            <input type="text" class="form-control input-lg" name="documentoC" value="<?= htmlspecialchars($_SESSION["documento"]) ?>" readonly>
                        </div>

                        <div class="form-group">
                            <input type="hidden" name="Cid" value="<?= $consultorio["id"] ?>">
                        </div>

                        <div class="form-group">
                            <h2>Fecha:</h2>
                            <input type="text" class="form-control input-lg" id="fechaC" value="" readonly>
                        </div>

                        <div class="form-group">
                            <h2>Hora:</h2>
                            <input type="text" class="form-control input-lg" id="horaC" value="" readonly>
                        </div>

                        <div class="form-group">
                            <input type="hidden" class="form-control input-lg" name="fyhIC" id="fyhIC" value="" readonly>
                            <input type="hidden" class="form-control input-lg" name="fyhFC" id="fyhFC" value="" readonly>
                        </div>

                    </div>
                </div>

                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">Pedir Cita</button>
                    <button type="button" class="btn btn-danger" data-dismiss="modal">Cancelar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" role="dialog" id="EventoModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post">
                <div class="modal-body">
                    <div class="box-body">
                        <div class="form-group">
                            <h2>¿Cancelar Cita?</h2>
                            <input type="hidden" id="idCita" value="" name="id_Cita" readonly>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="submit" class="btn btn-warning">Cancelar Cita</button>
                    <button type="button" class="btn btn-danger" data-dismiss="modal">Cancelar</button>
                </div>
            </form>
        </div>
    </div>
</div>