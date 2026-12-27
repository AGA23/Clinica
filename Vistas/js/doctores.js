/* Archivo: Vistas/js/doctores.js */

$(document).ready(function () {


    const PATH = (typeof BASE_URL !== 'undefined') ? BASE_URL : "";

    // 1. Inicializar DataTable
    if (!$.fn.DataTable.isDataTable('#tabla-doctores')) {
        $('#tabla-doctores').DataTable({
            "language": {  },
            "responsive": true,
            "autoWidth": false
        });
    }

    // =========================================================================
    // 2. LÓGICA DE EDICIÓN (Cargar datos)
    // =========================================================================
    $(document).on('click', '.btn-editar-doctor', function(e) {
        e.preventDefault();
        const id = $(this).data('id');
        
        $.post(PATH + 'Ajax/doctoresA.php?action=obtener', { id_doctor: id }, function(res) {
            if (res.success) {
                const d = res.datos;
                
                // Llenar campos básicos
                $('#id_doctor_editar').val(d.id);
                $('#nombre_editar').val(d.nombre);
                $('#apellido_editar').val(d.apellido);
                $('#usuario_editar').val(d.usuario);
                
                // ADAPTACIÓN: Llenar campos nuevos
                $('#email_editar').val(d.email);
                $('#sexo_editar').val(d.sexo);
                $('#matricula_nacional_editar').val(d.matricula_nacional);
                $('#matricula_provincial_editar').val(d.matricula_provincial);
                
                // ADAPTACIÓN: Llenar Select2 múltiple
                if(d.consultorios && d.consultorios.length > 0) {
                    $('#consultorios_editar').val(d.consultorios).trigger('change');
                } else {
                    $('#consultorios_editar').val(null).trigger('change');
                }

                bootstrap.Modal.getOrCreateInstance(document.querySelector('#modal-editar-doctor')).show();
            } else {
                Swal.fire("Error", res.error || "No se pudieron cargar los datos.", "error");
            }
        }, 'json');
    });

    // =========================================================================
    // 3. GESTIÓN DE HORARIOS (Adaptado para múltiples sedes)
    // =========================================================================
    
    function cargarHorariosSede(idDoctor, idConsultorio, nombreDoctor) {
        $('#id-doctor-horarios').val(idDoctor);
        $('#id-consultorio-limite').val(idConsultorio);
        $('#nombre-doctor-horarios').text(nombreDoctor);
        $('#tabla-horarios-doctor').html('<tr><td colspan="4" class="text-center"><i class="fa fa-refresh fa-spin"></i> Cargando...</td></tr>');
        $('#info-limites-consultorio').hide();

        $.post(PATH + 'Ajax/doctoresA.php?action=obtenerHorariosConLimites', { id_doctor: idDoctor, id_consultorio: idConsultorio }, function(r) {
            if(r.success) {
                const limitesSede = r.limites_sede.reduce((acc, l) => { acc[l.dia_semana] = l; return acc; }, {});
                
                const horariosDoctorEnEstaSede = r.horarios.filter(h => h.id_consultorio == idConsultorio);
                const horariosDoctor = horariosDoctorEnEstaSede.reduce((acc, h) => { acc[h.dia_semana] = h; return acc; }, {});
                
                let html = '';
                const dias = {1:'Lunes', 2:'Martes', 3:'Miércoles', 4:'Jueves', 5:'Viernes', 6:'Sábado', 7:'Domingo'};

                for (let i = 1; i <= 7; i++) {
                    const lim = limitesSede[i];
                    const hDoc = horariosDoctor[i];
                    
                    const sedeCerrada = !lim;
                    const apeSede = !sedeCerrada ? lim.hora_apertura.substring(0, 5) : "--:--";
                    const cieSede = !sedeCerrada ? lim.hora_cierre.substring(0, 5) : "--:--";

                    html += `
                    <tr class="${sedeCerrada ? 'bg-gray' : ''}">
                        <td>
                            <strong>${dias[i]}</strong><br>
                            <small class="text-muted">${sedeCerrada ? 'Sede Cerrada' : 'Apertura: '+apeSede+' a '+cieSede}</small>
                        </td>
                        <td class="text-center">
                            <input type="checkbox" class="check-trabaja" 
                                   data-dia="${i}" 
                                   data-ape="${apeSede}" 
                                   data-cie="${cieSede}" 
                                   ${hDoc ? 'checked' : ''} 
                                   ${sedeCerrada ? 'disabled' : ''} 
                                   style="transform:scale(1.3)">
                        </td>
                        <td>
                            <input type="time" name="inicio" class="form-control" 
                                   value="${hDoc ? hDoc.hora_inicio.substring(0, 5) : ''}" 
                                   ${!hDoc || sedeCerrada ? 'disabled' : ''} 
                                   min="${apeSede}" max="${cieSede}">
                        </td>
                        <td>
                            <input type="time" name="fin" class="form-control" 
                                   value="${hDoc ? hDoc.hora_fin.substring(0, 5) : ''}" 
                                   ${!hDoc || sedeCerrada ? 'disabled' : ''} 
                                   min="${apeSede}" max="${cieSede}">
                        </td>
                    </tr>`;
                }
                $('#tabla-horarios-doctor').html(html);
                bootstrap.Modal.getOrCreateInstance(document.querySelector('#modal-gestionar-horarios')).show();
            } else {
                Swal.fire("Error", r.error, "error");
            }
        }, 'json');
    }

    $(document).on('click', '.btn-gestionar-horarios', function(e) {
        e.preventDefault();
        const idDoctor = $(this).data('id');
        const nombreDoctor = $(this).data('nombre');

        $.post(PATH + 'Ajax/doctoresA.php?action=obtener', { id_doctor: idDoctor }, function(res) {
            if (res.success && res.datos.consultorios && res.datos.consultorios.length > 0) {
                
                if (res.datos.consultorios.length === 1) {
                    cargarHorariosSede(idDoctor, res.datos.consultorios[0], nombreDoctor);
                } else {
                    let opcionesSedes = {};
                    res.datos.consultorios.forEach(idSede => {
                        let nombreSede = $('#consultorios_editar option[value="'+idSede+'"]').text() || 'Sede ID: ' + idSede;
                        opcionesSedes[idSede] = nombreSede;
                    });

                    Swal.fire({
                        title: 'Seleccione la Sede',
                        text: "Este doctor trabaja en varias sedes. ¿Para cuál desea configurar los horarios?",
                        input: 'select',
                        inputOptions: opcionesSedes,
                        inputPlaceholder: 'Seleccione una sede',
                        showCancelButton: true,
                        confirmButtonText: 'Gestionar',
                        cancelButtonText: 'Cancelar'
                    }).then((result) => {
                        if (result.isConfirmed && result.value) {
                            cargarHorariosSede(idDoctor, result.value, nombreDoctor);
                        }
                    });
                }
            } else {
                Swal.fire("Sede Requerida", "Asigne al menos una sede al doctor primero.", "warning");
            }
        }, 'json');
    });

    $(document).on('change', '.check-trabaja', function() {
        const fila = $(this).closest('tr');
        const inputs = fila.find('input[type="time"]');
        if (this.checked) {
            inputs.prop('disabled', false);
            if(inputs.eq(0).val() === '') inputs.eq(0).val($(this).data('ape'));
            if(inputs.eq(1).val() === '') inputs.eq(1).val($(this).data('cie'));
        } else {
            inputs.prop('disabled', true).val('');
        }
    });

    $(document).on('click', '#btn-guardar-horarios-doctor', function() {
        const btn = $(this);
        const id = $('#id-doctor-horarios').val();
        const idCon = $('#id-consultorio-limite').val();
        let horarios = [];
        let errorMsg = "";
        
        $('#tabla-horarios-doctor tr').each(function() {
            const check = $(this).find('.check-trabaja');
            if (check.is(':checked')) {
                const ini = $(this).find('input[name="inicio"]').val();
                const fin = $(this).find('input[name="fin"]').val();
                const apeLim = check.data('ape');
                const cieLim = check.data('cie');

                if (!ini || !fin || ini >= fin) {
                    errorMsg = "La hora de inicio debe ser menor a la de fin.";
                    return false;
                }
                if (ini < apeLim || fin > cieLim) {
                    errorMsg = "El horario debe estar dentro de los límites de la sede.";
                    return false;
                }

                horarios.push({
                    dia_semana: check.data('dia'),
                    hora_inicio: ini,
                    hora_fin: fin,
                    id_consultorio: idCon
                });
            }
        });

        if (errorMsg !== "") {
            Swal.fire("Horario Inválido", errorMsg, "error");
            return;
        }

        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Guardando...');

        $.post(PATH + 'Ajax/doctoresA.php?action=guardarHorarios', { 
            id_doctor: id, 
            horarios: JSON.stringify(horarios),
            id_consultorio: idCon
        }, function(r) {
            if(r.success) {
                bootstrap.Modal.getOrCreateInstance(document.querySelector('#modal-gestionar-horarios')).hide();
                Swal.fire("Éxito", "Agenda actualizada para esta sede.", "success");
            } else {
                Swal.fire("Error", r.error, "error");
            }
            btn.prop('disabled', false).html('Guardar');
        }, 'json');
    });

    // =========================================================================
    // 4. ASIGNACIÓN DE TRATAMIENTOS
    // =========================================================================
    let solicitudTratamientos = 0;
    let guardandoTratamientos = false;
    let asignacionOriginal = [];
    const modalTratamientos = document.querySelector('#modal-asignar-tratamientos');
    $(modalTratamientos).on('hide.bs.modal', function (e) {
        if (guardandoTratamientos) e.preventDefault();
        else solicitudTratamientos++;
    });
    $(document).on('click', '.btn-asignar-tratamientos', function() {
        if (guardandoTratamientos) return;
        const id = $(this).data('id');
        const solicitud = ++solicitudTratamientos;
        asignacionOriginal = [];
        const btn = $('#btn-guardar-asignacion-doctor');
        const contenedor = $('#contenedor-checkboxes-tratamientos');
        $('#id-doctor-tratamientos').val(id);
        $('#nombre-doctor-tratamientos').text($(this).data('nombre'));
        contenedor.text('Cargando...');
        btn.prop('disabled', true).text('Guardar');
        bootstrap.Modal.getOrCreateInstance(modalTratamientos).show();
        const error = mensaje => {
            if (solicitud !== solicitudTratamientos) return;
            contenedor.empty().append($('<p>', {class:'alert alert-danger'}).text(mensaje));
        };
        $.post(PATH + 'Ajax/doctoresA.php?action=obtenerTratamientosParaAsignar', {id_doctor:id}, function(res) {
            if (solicitud !== solicitudTratamientos) return;
            if (!res.success || !Array.isArray(res.todos) || !Array.isArray(res.asignados)) {
                error(res.error || 'No se pudieron cargar los tratamientos.'); return;
            }
            contenedor.empty();
            const asignados = new Set(res.asignados.map(String));
            asignacionOriginal = [...asignados];
            if (!res.todos.length) { contenedor.text('No hay tratamientos activos.'); return; }
            res.todos.forEach(t => {
                const input = $('<input>', {type:'checkbox', value:String(t.id)}).prop('checked', asignados.has(String(t.id)));
                const label = $('<label>', {class:'d-block mb-2'}).append(input, document.createTextNode(' '+t.nombre));
                contenedor.append(label);
            });
            btn.prop('disabled', false);
        }, 'json').fail(() => error('Error de conexión. Cerrá y volvé a abrir la asignación.'));
    });

    $(document).on('click', '#btn-guardar-asignacion-doctor', function() {
        if (guardandoTratamientos || this.disabled) return;
        const btn = $(this);
        const ids = $('#contenedor-checkboxes-tratamientos input:checked').map(function(){return this.value;}).get();
        guardandoTratamientos = true;
        btn.prop('disabled', true).text('Guardando...');
        $.post(PATH + 'Ajax/doctoresA.php?action=guardarTratamientosAsignados', {
            id_doctor: $('#id-doctor-tratamientos').val(),
            ids_tratamientos: JSON.stringify(ids),
            asignacion_original: JSON.stringify(asignacionOriginal)
        }, function(res) {
            if (res.success) {
                guardandoTratamientos = false;
                bootstrap.Modal.getOrCreateInstance(modalTratamientos).hide();
                Swal.fire('Éxito', 'Tratamientos actualizados.', 'success');
            } else Swal.fire('Error', res.error || 'No se guardaron los tratamientos.', 'error');
        }, 'json').fail(() => {
            Swal.fire('Error', 'No se pudo confirmar el guardado. Cerrá y volvé a abrir para verificar.', 'error');
        }).always(() => {
            guardandoTratamientos = false;
            btn.prop('disabled', true).text('Guardar');
        });
    });

    // =========================================================================
    // 5. ELIMINAR DOCTOR
    // =========================================================================
    $(document).on('click', '.btn-eliminar-doctor', function() {
        const id = $(this).data('id');
        const nombre = $(this).data('nombre');

        Swal.fire({
            title: '¿Eliminar Doctor?',
            text: `Se borrará permanentemente a ${nombre}.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                $.post(PATH + 'Ajax/doctoresA.php?action=eliminar', { id_doctor: id }, function(res) {
                    if (res.success) {
                        Swal.fire('¡Eliminado!', '', 'success').then(() => { location.reload(); });
                    } else {
                        Swal.fire('Error', res.error, 'error');
                    }
                }, 'json');
            }
        });
    });

});