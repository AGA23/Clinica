<?php

class SimplificarNavegador {

    /**
     * Traduce un User Agent complejo a una cadena legible (Ej: Chrome en Windows 10)
     * @param string $ua El User Agent capturado de $_SERVER['HTTP_USER_AGENT']
     * @return string Texto simplificado
     */
    public static function obtener($ua) {
        if (empty($ua) || $ua === 'Desconocido') return "N/A";

        $os = "S.O. Desconocido";
        $browser = "Navegador Desconocido";
        $device = "";

        // 1. DETECTAR SISTEMA OPERATIVO
        $os_array = [
            '/windows nt 10/i'      =>  'Windows 10/11',
            '/windows nt 6.3/i'     =>  'Windows 8.1',
            '/windows nt 6.2/i'     =>  'Windows 8',
            '/windows nt 6.1/i'     =>  'Windows 7',
            '/macintosh|mac os x/i' =>  'Mac OS X',
            '/android/i'            =>  'Android',
            '/iphone/i'             =>  'iPhone (iOS)',
            '/ipad/i'               =>  'iPad (iOS)',
            '/linux/i'              =>  'Linux'
        ];

        foreach ($os_array as $regex => $value) {
            if (preg_match($regex, $ua)) {
                $os = $value;
                break;
            }
        }

        // 2. DETECTAR NAVEGADOR
        if (preg_match('/MSIE/i', $ua) && !preg_match('/Opera/i', $ua)) {
            $browser = 'Internet Explorer';
        } elseif (preg_match('/Firefox/i', $ua)) {
            $browser = 'Firefox';
        } elseif (preg_match('/Edg/i', $ua)) {
            $browser = 'Microsoft Edge';
        } elseif (preg_match('/Chrome/i', $ua)) {
            $browser = 'Google Chrome';
        } elseif (preg_match('/Safari/i', $ua)) {
            $browser = 'Safari';
        } elseif (preg_match('/Opera/i', $ua) || preg_match('/OPR/i', $ua)) {
            $browser = 'Opera';
        }

        // 3. DETECTAR SI ES MÓVIL
        if (preg_match('/mobile/i', $ua)) {
            $device = " <i class='fa fa-mobile'></i>";
        } else {
            $device = " <i class='fa fa-desktop'></i>";
        }

        return $browser . " en " . $os . $device;
    }
}