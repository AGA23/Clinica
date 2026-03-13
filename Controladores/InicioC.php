<?php

class InicioC
{

    public function EditarInicioC() {
        // 1. Validar sesion y permisos en el Controlador
        if (!isset($_SESSION["rol"]) || $_SESSION["rol"] != "Administrador") {
            echo '<script>window.location = "inicio";</script>';
            exit(); 
        }

        include "Vistas/modulos/dashboards/editar_inicioD.php"; 
    }

    // =========================================================================
    // PUNTO DE ENTRADA PRINCIPAL
    // =========================================================================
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

    // =========================================================================
    // 1. LOGICA: ADMIN
    // =========================================================================
    private function MostrarDashboardAdmin() {
        // Adaptacion a arquitectura no estatica
        $stats = (new InicioM())->ObtenerEstadisticasAdminM();
        include "Vistas/modulos/dashboards/adminD.php";
    }

    // =========================================================================
    // 2. LOGICA: SECRETARIO
    // =========================================================================
    private function MostrarDashboardSecretario() {
        $datos = (new InicioM())->ObtenerDatosDashboardSecretario();
        $clasesEstado = ["Completada" => "success", "Cancelada" => "danger", "Pendiente" => "warning"];
        include "Vistas/modulos/dashboards/secretarioD.php";
    }

    // =========================================================================
    // 3. LOGICA: DOCTOR
    // =========================================================================
    private function MostrarDashboardDoctor() {
        $id_doctor = $_SESSION['id'];
        
        // Instanciacion de modelos necesarios
        $inicioM = new InicioM();
        $medicamentosM = new MedicamentosM();
        $doctoresM = new DoctoresM();

        $datos = $inicioM->ObtenerDatosDashboardDoctor($id_doctor);
        
        $datos_grafico = is_array($datos['grafico_citas']) ? $datos['grafico_citas'] : [];
        $meses_grafico = json_encode(array_column($datos_grafico, 'mes'));
        $totales_grafico = json_encode(array_column($datos_grafico, 'total'));
        
        $siguiente_evento = !empty($datos['lista_citas_hoy']) ? $datos['lista_citas_hoy'][0] : null;
        $presentaciones_agrupadas = $medicamentosM->ObtenerPresentacionesAprobadasAgrupadasM();
        $tratamientos_disponibles = $doctoresM->ObtenerTratamientosPorDoctorM($id_doctor);
        
        $hoy = new DateTime(); 
        $dias_mostrados = 0; 
        $dias_semana_es = ["", "Lunes", "Martes", "Miercoles", "Jueves", "Viernes", "Sabado", "Domingo"];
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

    // =========================================================================
    // 4. LOGICA: PACIENTE (Corregido para evitar el Fatal Error)
    // =========================================================================
    private function MostrarDashboardPaciente() {
        $id_paciente = $_SESSION['id'];

        // 🟢 INSTANCIACION PARA RESPETAR ARQUITECTURA NO ESTATICA
        $clinicaM = new ClinicaM();
        $citasM = new CitasM();
        $consultoriosM = new ConsultoriosM();

        // Llamadas a metodos de instancia
        $info_clinica = $clinicaM->ObtenerDatosGlobalesM();
        $proximas_citas = $citasM->ObtenerProximasCitasPaciente($id_paciente, 3);
        $sedes = $consultoriosM->ListarTodosLosConsultoriosM();

        include "Vistas/modulos/dashboards/pacienteD.php";
    }

    // =========================================================================
    // 5. LOGICA: BIENVENIDA GENERICA
    // =========================================================================
    private function MostrarBienvenidaGenerica() {
        $resultado = (new InicioM())->MostrarInicioM("inicio", "1");
        include "Vistas/modulos/dashboards/bienvenidaD.php";
    }
}