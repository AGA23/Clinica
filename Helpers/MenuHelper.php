<?php

class MenuHelper 
{
    // 1. Genera un enlace simple con validación de seguridad
    public static function item($slugActivo, $label, $icon, $urlReal, $rolesPermitidos = []) 
    {
        $rolUsuario = strtolower(trim($_SESSION['rol'] ?? ''));
        
        if (!empty($rolesPermitidos)) {
            $rolesPermitidosMin = array_map('strtolower', $rolesPermitidos);
            if (!in_array($rolUsuario, $rolesPermitidosMin)) {
                return ''; 
            }
        }

        $urlActual = $_GET['url'] ?? 'inicio';
        $active = ($urlActual == $slugActivo) ? 'active' : '';

        return "<li class='{$active}'>
                    <a href='{$urlReal}'>
                        <i class='fa {$icon}'></i> <span>{$label}</span>
                    </a>
                </li>";
    }

    // 2. Genera un encabezado de sección seguro
    public static function header($label, $rolesPermitidos = []) 
    {
        $rolUsuario = strtolower(trim($_SESSION['rol'] ?? ''));
        
        if (!empty($rolesPermitidos)) {
            $rolesPermitidosMin = array_map('strtolower', $rolesPermitidos);
            if (!in_array($rolUsuario, $rolesPermitidosMin)) {
                return '';
            }
        }

        return "<li class='header'>" . strtoupper($label) . "</li>";
    }

    // 3. Genera un menú desplegable (Treeview) EL QUE FALTABA
    public static function treeview($label, $icon, $slugsActivos, $itemsHtml, $rolesPermitidos = []) 
    {
        $rolUsuario = strtolower(trim($_SESSION['rol'] ?? ''));
        
        if (!empty($rolesPermitidos)) {
            $rolesPermitidosMin = array_map('strtolower', $rolesPermitidos);
            if (!in_array($rolUsuario, $rolesPermitidosMin)) {
                return '';
            }
        }

        $urlActual = $_GET['url'] ?? 'inicio';
        $claseActiva = in_array($urlActual, $slugsActivos) ? 'active menu-open' : '';

        return "<li class='treeview {$claseActiva}'>
                  <a href='#'>
                    <i class='fa {$icon}'></i> <span>{$label}</span>
                    <span class='pull-right-container'>
                      <i class='fa fa-angle-left pull-right'></i>
                    </span>
                  </a>
                  <ul class='treeview-menu'>
                    {$itemsHtml}
                  </ul>
                </li>";
    }
}