<?php

class CitasHelper {
    public static function mostrarEstadoHistorial($estado) {
        $clases = [
            "Completada" => "label-success", 
            "Cancelada" => "label-danger", 
            "Pendiente" => "label-warning"
        ];
        
        $clase = $clases[$estado] ?? 'label-default';
        return "<span class='label " . $clase . "'>" . htmlspecialchars($estado) . "</span>";
    }
}