<?php

class InicioC
{

    public function EditarInicioC() {
        if (!isset($_SESSION["rol"]) || $_SESSION["rol"] != "Administrador") {
            echo '<script>window.location = "inicio";</script>';
            exit(); 
        }

        include "Vistas/modulos/dashboards/editar_inicioD.php"; 
    }

    public function MostrarInicioC()
    {
        if (isset($_POST["accion"]) && $_POST["accion"] === "bloquear_horario") {
            $controladorBloqueos = new BloqueosC();
            $controladorBloqueos->CrearBloqueoDoctorC();
        }
    
        if (!isset($_SESSION['rol'])) { return; }

        switch ($_SESSION['rol']) {
            case 'Administrador': $this->MostrarDashboardAdmin(); break;
            case 'Secretario':    $this->MostrarDashboardSecretario(); break;
            case 'Doctor':        $this->MostrarDashboardDoctor(); break;
            case 'Paciente':      $this->MostrarDashboardPaciente(); break;
            default:              $this->MostrarBienvenidaGenerica(); break;
        }
    }

    private function MostrarDashboardAdmin() {
        $stats = (new InicioM())->ObtenerEstadisticasAdminM();
        include "Vistas/modulos/dashboards/adminD.php";
    }

    private function MostrarDashboardSecretario() {
        $datos = (new InicioM())->ObtenerDatosDashboardSecretario();
        $clasesEstado = ["Completada" => "success", "Cancelada" => "danger", "Pendiente" => "warning"];
        include "Vistas/modulos/dashboards/secretarioD.php";
    }

    private function MostrarDashboardDoctor() {
        // --- INICIO DE LA ADAPTACIÓN ---
        // $_SESSION['id'] es el ID del USUARIO. Necesitamos el ID del perfil del DOCTOR.
        $id_usuario = $_SESSION['id'];

        // Instanciamos el modelo de Doctores para obtener su perfil
        $doctoresM = new DoctoresM();
        $perfilDoctor = $doctoresM->ObtenerPerfilDoctorPorUsuarioIdM($id_usuario);

        // Si por alguna razón no se encuentra el perfil, evitamos errores.
        if (!$perfilDoctor) {
            echo "Error: No se pudo encontrar el perfil del doctor.";
            return;
        }

        // Ahora usamos el ID del perfil del doctor (doctores.id) para las consultas.
        $id_doctor = $perfilDoctor['id'];
        // --- FIN DE LA ADAPTACIÓN ---
        
        // El resto del código usa el $id_doctor correcto
        $inicioM = new InicioM();
        $medicamentosM = new MedicamentosM();
        // $doctoresM ya está instanciado arriba

        $datos = $inicioM->ObtenerDatosDashboardDoctor($id_doctor);
        
        $datos_grafico = is_array($datos['grafico_citas']) ? $datos['grafico_citas'] : [];
        $meses_grafico = json_encode(array_column($datos_grafico, 'mes'));
        $totales_grafico = json_encode(array_column($datos_grafico, 'total'));
        
        $siguiente_evento = !empty($datos['lista_citas_hoy']) ? $datos['lista_citas_hoy'][0] : null;
        $presentaciones_agrupadas = $medicamentosM->ObtenerPresentacionesAprobadasAgrupadasM();
        $tratamientos_disponibles = $doctoresM->ObtenerTratamientosPorDoctorM($id_doctor);
        
        $hoy = new DateTime(); 
        $dias_mostrados = 0; 
        $dias_semana_es = ["", "Lunes", "Martes", "Miércoles", "Jueves", "Viernes", "Sábado", "Domingo"];
        $opciones_fecha = [];
        
        while ($dias_mostrados < 7) {
            if ($hoy->format('N') >= 1 && $hoy->format('N') <= 6) {
                $opciones_fecha[] = [
                    'valor' => $hoy->format('Y-m-d'), 
                    'texto' => $dias_semana_es[$hoy->format('N')] . ' ' . $hoy->format('d/m')
                ];
                $dias_mostrados++;
            }
            $hoy->modify('+1 day');
        }

        include "Vistas/modulos/dashboards/doctorD.php";
    }

    private function MostrarDashboardPaciente() {
        // Esta sección ya está preparada para el cambio.
        // Asume que $_SESSION['id'] es el ID de usuario, y el modelo `CitasM` debe estar preparado
        // para buscar el perfil del paciente a partir de este ID de usuario.
        $id_usuario_paciente = $_SESSION['id'];

        $clinicaM = new ClinicaM();
        $citasM = new CitasM();
        $consultoriosM = new ConsultoriosM();

        $info_clinica = $clinicaM->ObtenerDatosGlobalesM();
        // La función ObtenerProximasCitasPaciente ahora debe usar el ID de usuario.
        $proximas_citas = $citasM->ObtenerProximasCitasPacientePorUsuarioId($id_usuario_paciente, 3);
        $sedes = $consultoriosM->ListarTodosLosConsultoriosM();

        include "Vistas/modulos/dashboards/pacienteD.php";
    }

    private function MostrarBienvenidaGenerica() {
        $resultado = (new InicioM())->MostrarInicioM("inicio", "1");
        include "Vistas/modulos/dashboards/bienvenidaD.php";
    }
}