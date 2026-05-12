/* Archivo: Vistas/js/doctores.js */

$(document).ready(function () {

    console.log("Script de Doctores Cargado correctamente.");

    // Detectar si BASE_URL existe, sino usar ruta relativa
    const PATH = (typeof BASE_URL !== 'undefined') ? BASE_URL : "";

    // 1. Inicializar DataTable
    if (!$.fn.DataTable.isDataTable('#tabla-doctores')) {
        $('#tabla-doctores').DataTable({
            "language": { "url": PATH + "Vistas/plugins/datatables/Spanish.json" },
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
                $('#id_doctor_editar').val(d.id);
                $('#nombre_editar').val(d.nombre);
                $('#apellido_editar').val(d.apellido);
                $('#usuario_editar').val(d.usuario);
                $('#id_consultorio_editar').val(d.id_consultorio);
                $('#modal-editar-doctor').modal('show');
            } else {
                Swal.fire("Error", res.error || "No se pudieron cargar los datos.", "error");
            }
        }, 'json');
    });

    // =========================================================================
    // 3. GESTIÓN DE HORARIOS (Validación de límites por día)
    // =========================================================================
    $(document).on('click', '.btn-gestionar-horarios', function(e) {
        e.preventDefault();
        const id = $(this).data('id');
        const idCon = $(this).data('consultorio');
        const nombre = $(this).data('nombre');

        if(!idCon || idCon == 0) {
            Swal.fire("Sede Requerida", "Asigne una sede al doctor primero.", "warning");
            return;
        }

        $('#id-doctor-horarios').val(id);
        $('#id-consultorio-limite').val(idCon);
        $('#nombre-doctor-horarios').text(nombre);
        $('#tabla-horarios-doctor').html('<tr><td colspan="4" class="text-center"><i class="fa fa-refresh fa-spin"></i> Cargando...</td></tr>');
        $('#info-limites-consultorio').hide();

        $.post(PATH + 'Ajax/doctoresA.php?action=obtenerHorariosConLimites', { id_doctor: id, id_consultorio: idCon }, function(r) {
            if(r.success) {
                // Convertimos los límites de la sede en un objeto indexado por día_semana para acceso rápido
                const limitesSede = r.limites_sede.reduce((acc, l) => { acc[l.dia_semana] = l; return acc; }, {});
                const horariosDoctor = r.horarios.reduce((acc, h) => { acc[h.dia_semana] = h; return acc; }, {});
                
                let html = '';
                const dias = {1:'Lunes', 2:'Martes', 3:'Miércoles', 4:'Jueves', 5:'Viernes', 6:'Sábado', 7:'Domingo'};

                for (let i = 1; i <= 7; i++) {
                    const lim = limitesSede[i];
                    const hDoc = horariosDoctor[i];
                    
                    // Si la sede no tiene horario configurado ese día, no se puede marcar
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
                $('#modal-gestionar-horarios').modal('show');
            } else {
                Swal.fire("Error", r.error, "error");
            }
        }, 'json');
    });

    // Control de inputs al marcar checkbox
    $(document).on('change', '.check-trabaja', function() {
        const fila = $(this).closest('tr');
        const inputs = fila.find('input[type="time"]');
        if (this.checked) {
            inputs.prop('disabled', false);
            // Autocompletar con los límites de la sede si el campo está vacío
            if(inputs.eq(0).val() === '') inputs.eq(0).val($(this).data('ape'));
            if(inputs.eq(1).val() === '') inputs.eq(1).val($(this).data('cie'));
        } else {
            inputs.prop('disabled', true).val('');
        }
    });

    // Guardar Horarios con Validación final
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

                // Validación de rango lógico
                if (!ini || !fin || ini >= fin) {
                    errorMsg = "La hora de inicio debe ser menor a la de fin.";
                    return false;
                }
                // Validación contra límites de sede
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
            horarios: JSON.stringify(horarios) 
        }, function(r) {
            if(r.success) {
                $('#modal-gestionar-horarios').modal('hide');
                Swal.fire("Éxito", "Agenda del doctor actualizada.", "success");
            } else {
                Swal.fire("Error", r.error, "error");
            }
            btn.prop('disabled', false).html('Guardar Horarios');
        }, 'json');
    });

    // =========================================================================
    // 4. ASIGNACIÓN DE TRATAMIENTOS
    // =========================================================================
    $(document).on('click', '.btn-asignar-tratamientos', function() {
        const id = $(this).data('id');
        $('#id-doctor-tratamientos').val(id);
        $('#nombre-doctor-tratamientos').text($(this).data('nombre'));
        $('#contenedor-checkboxes-tratamientos').html('<p class="text-center"><i class="fa fa-refresh fa-spin"></i> Cargando...</p>');
        $('#modal-asignar-tratamientos').modal('show');

        $.post(PATH + 'Ajax/doctoresA.php?action=obtenerTratamientosParaAsignar', { id_doctor: id }, function(res) {
            if (res.success) {
                let html = '<div class="row" style="padding:10px">';
                if (res.todos.length > 0) {
                    res.todos.forEach(t => {
                        const isChecked = res.asignados.includes(t.id.toString()) || res.asignados.includes(parseInt(t.id)) ? 'checked' : '';
                        html += `
                        <div class="col-md-6">
                            <div class="checkbox" style="border-bottom:1px solid #eee; padding-bottom:5px;">
                                <label><input type="checkbox" value="${t.id}" ${isChecked}> ${t.nombre}</label>
                            </div>
                        </div>`;
                    });
                } else {
                    html += '<p class="text-center text-muted">No hay tratamientos configurados para esta sede.</p>';
                }
                $('#contenedor-checkboxes-tratamientos').html(html + '</div>');
            }
        }, 'json');
    });

    $(document).on('click', '#btn-guardar-asignacion-doctor', function() {
        let ids = [];
        $('#contenedor-checkboxes-tratamientos input:checked').each(function() { ids.push($(this).val()); });
        const btn = $(this);
        
        btn.prop('disabled', true).text("Guardando...");

        $.post(PATH + 'Ajax/doctoresA.php?action=guardarTratamientosAsignados', { 
            id_doctor: $('#id-doctor-tratamientos').val(), 
            ids_tratamientos: JSON.stringify(ids) 
        }, function(res) {
            if (res.success) {
                $('#modal-asignar-tratamientos').modal('hide');
                Swal.fire("Éxito", "Tratamientos actualizados.", "success");
            } else {
                Swal.fire("Error", res.error, "error");
            }
            btn.prop('disabled', false).text("Guardar");
        }, 'json');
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
                        location.reload();
                    } else {
                        Swal.fire('Error', res.error, 'error');
                    }
                }, 'json');
            }
        });
    });

});