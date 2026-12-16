<?php
// Los QR antiguos no autorizan acceso ni acreditan firma digital.
require_once __DIR__.'/loader.php';
header('Location: '.BASE_URL.'inicio',true,303);
exit;
