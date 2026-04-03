<?php

if (!isset($_SESSION["rol"])) {
    header("Location:index.php?url=login");
    exit();
}

if (!isset($_GET["id"])) {
    echo "<div class='alert alert-danger'>Paciente no encontrado</div>";
    return;
}

$idPaciente = intval($_GET["id"]);

$pacientes = new PacientesC();
$paciente = $pacientes->VerPacientePorIdC($idPaciente);

if (!$paciente) {
    echo "<div class='alert alert-danger'>Paciente no encontrado</div>";
    return;
}

$alergias = PacientesM::ObtenerCondicionesClinicasM($idPaciente,"alergia");
$enfermedades = PacientesM::ObtenerCondicionesClinicasM($idPaciente,"enfermedad");

$rol = $_SESSION["rol"];

$esDoctor = $rol === "Doctor";
$puedeEditar = in_array($rol,["Administrador","Secretario"]);

?>

<style>

.paciente-card{
border-radius:10px;
box-shadow:0 2px 10px rgba(0,0,0,0.08);
}

.card-header{
font-weight:600;
}

.estado-verificado{
background:#28a745;
color:#fff;
padding:4px 8px;
border-radius:5px;
font-size:12px;
}

.estado-pendiente{
background:#ffc107;
color:#000;
padding:4px 8px;
border-radius:5px;
font-size:12px;
}

.btn-accion{
padding:4px 10px;
font-size:12px;
}

.alert-alergia{
background:#ffe6e6;
border-left:4px solid #dc3545;
padding:10px;
margin-bottom:15px;
}

</style>


<div class="content-wrapper">

<section class="content-header">
<div class="container-fluid">

<div class="row mb-2">
<div class="col-sm-6">

<h1>
Ficha Clínica
</h1>

</div>
</div>

</div>
</section>


<section class="content">

<div class="container-fluid">

<div class="row">


<!-- PERFIL PACIENTE -->

<div class="col-md-4">

<div class="card paciente-card">

<div class="card-body text-center">

<img class="img-circle"
style="width:120px;height:120px;object-fit:cover;margin-bottom:10px"
src="<?php echo !empty($paciente["foto"]) ? $paciente["foto"] : "Vistas/img/pacientes/default.png"; ?>">

<h3 style="margin-bottom:2px">

<?php echo $paciente["nombre"]." ".$paciente["apellido"]; ?>

</h3>

<p style="color:#777">Paciente</p>


<ul class="list-group list-group-unbordered">

<li class="list-group-item">
<strong>DNI</strong>
<span class="float-right">
<?php echo $paciente["numero_documento"]; ?>
</span>
</li>

<?php if($puedeEditar): ?>

<li class="list-group-item">
<strong>Usuario</strong>
<span class="float-right">
<?php echo $paciente["usuario"]; ?>
</span>
</li>

<li class="list-group-item">
<strong>Email</strong>
<span class="float-right">
<?php echo $paciente["correo"]; ?>
</span>
</li>

<li class="list-group-item">
<strong>Teléfono</strong>
<span class="float-right">
<?php echo $paciente["telefono"]; ?>
</span>
</li>

<?php endif; ?>

</ul>

</div>

</div>

</div>



<!-- PANEL MEDICO -->

<div class="col-md-8">


<?php if(!empty($alergias)): ?>

<div class="alert-alergia">

<strong>⚠ Atención médica:</strong>  
El paciente tiene alergias registradas.

</div>

<?php endif; ?>


<!-- ALERGIAS -->

<div class="card paciente-card">

<div class="card-header bg-danger text-white">

Alergias

</div>

<div class="card-body p-0">

<table class="table table-hover">

<thead>

<tr>
<th>Alergia</th>
<th>Estado</th>
<th width="160">Acciones</th>
</tr>

</thead>

<tbody>

<?php if(!empty($alergias)): ?>

<?php foreach($alergias as $a): ?>

<tr>

<td>

<strong><?php echo $a["nombre"]; ?></strong>

</td>

<td>

<?php if(!empty($a["fecha_verificacion"])): ?>

<span class="estado-verificado">
Verificada
</span>

<?php else: ?>

<span class="estado-pendiente">
Pendiente
</span>

<?php endif; ?>

</td>

<td>

<?php if($esDoctor && empty($a["fecha_verificacion"])): ?>

<button class="btn btn-success btn-accion validar"
data-id="<?php echo $a["id_condicion"]; ?>">

Validar

</button>

<?php endif; ?>


<?php if($esDoctor || $rol=="Administrador"): ?>

<button class="btn btn-danger btn-accion eliminar"
data-id="<?php echo $a["id_condicion"]; ?>">

Eliminar

</button>

<?php endif; ?>

</td>

</tr>

<?php endforeach; ?>

<?php else: ?>

<tr>

<td colspan="3" class="text-center text-muted">

No hay alergias registradas

</td>

</tr>

<?php endif; ?>

</tbody>

</table>

</div>

</div>



<!-- ENFERMEDADES -->

<div class="card paciente-card">

<div class="card-header bg-warning">

Enfermedades Preexistentes

</div>

<div class="card-body p-0">

<table class="table table-hover">

<thead>

<tr>
<th>Enfermedad</th>
<th>Estado</th>
<th width="160">Acciones</th>
</tr>

</thead>

<tbody>

<?php if(!empty($enfermedades)): ?>

<?php foreach($enfermedades as $e): ?>

<tr>

<td>

<strong><?php echo $e["nombre"]; ?></strong>

</td>

<td>

<?php if(!empty($e["fecha_verificacion"])): ?>

<span class="estado-verificado">
Verificada
</span>

<?php else: ?>

<span class="estado-pendiente">
Pendiente
</span>

<?php endif; ?>

</td>

<td>

<?php if($esDoctor && empty($e["fecha_verificacion"])): ?>

<button class="btn btn-success btn-accion validar"
data-id="<?php echo $e["id_condicion"]; ?>">

Validar

</button>

<?php endif; ?>


<?php if($esDoctor || $rol=="Administrador"): ?>

<button class="btn btn-danger btn-accion eliminar"
data-id="<?php echo $e["id_condicion"]; ?>">

Eliminar

</button>

<?php endif; ?>

</td>

</tr>

<?php endforeach; ?>

<?php else: ?>

<tr>

<td colspan="3" class="text-center text-muted">

No hay enfermedades registradas

</td>

</tr>

<?php endif; ?>

</tbody>

</table>

</div>

</div>


</div>

</div>

</div>

</section>

</div>



<script>

document.addEventListener("click",function(e){

/* VALIDAR */

if(e.target.closest(".validar")){

let id = e.target.closest(".validar").dataset.id

fetch("Ajax/pacientesA.php",{

method:"POST",

headers:{
"Content-Type":"application/x-www-form-urlencoded"
},

body:"action=validarCondicionDoctor&id_condicion="+id

})
.then(res=>res.json())
.then(data=>{

if(data.success){
location.reload()
}else{
alert(data.error)
}

})

}


/* ELIMINAR */

if(e.target.closest(".eliminar")){

if(!confirm("Eliminar condición?")) return

let id = e.target.closest(".eliminar").dataset.id

fetch("Ajax/pacientesA.php",{

method:"POST",

headers:{
"Content-Type":"application/x-www-form-urlencoded"
},

body:"action=eliminarCondicionClinica&id_condicion="+id

})
.then(res=>res.json())
.then(data=>{

if(data.success){
location.reload()
}else{
alert(data.error)
}

})

}

})

</script>