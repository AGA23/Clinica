<?php
// 1. VALIDACION DE ESTADO
// Verificamos que la variable exista y sea un arreglo antes de intentar iterarla
if (isset($horarios) && is_array($horarios) && count($horarios) > 0):

    // 2. ARQUITECTURA DRY (Don't Repeat Yourself)
    // Definimos un mapa de datos para generar las opciones dinamicamente
    $mapa_dias = [
        1 => 'Lunes',
        2 => 'Martes',
        3 => 'Miércoles',
        4 => 'Jueves',
        5 => 'Viernes',
        6 => 'Sábado',
        7 => 'Domingo'
    ];

    // 3. RENDERIZADO DEL COMPONENTE
    foreach($horarios as $horario): 
?>
        <div class="horario-item form-group row">
            
            <div class="col-md-4">
                <select name="dia_semana[]" class="form-control" required>
                    <option value="">Seleccione día</option>
                    <?php foreach ($mapa_dias as $num_dia => $nombre_dia): ?>
                        <option value="<?= $num_dia ?>" <?= (isset($horario['dia_semana']) && $horario['dia_semana'] == $num_dia) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($nombre_dia) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-4">
                <input type="time" class="form-control" name="hora_inicio[]" value="<?= htmlspecialchars($horario['hora_inicio'] ?? '') ?>" required>
            </div>

            <div class="col-md-4">
                <input type="time" class="form-control" name="hora_fin[]" value="<?= htmlspecialchars($horario['hora_fin'] ?? '') ?>" required>
            </div>

        </div>
<?php 
    endforeach;
else:
    // Fallback visual si el doctor no tiene horarios registrados aun
?>
    <div class="alert alert-info text-center">
        No hay horarios asignados para este doctor.
    </div>
<?php endif; ?>