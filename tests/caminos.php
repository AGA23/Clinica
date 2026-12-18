<?php
declare(strict_types=1);

use Clinica\{Db, Entrada};

if (PHP_SAPI !== 'cli' || getenv('CLINICA_PRUEBA') !== '1') exit(2);
require getcwd().'/loader.php';

// Los casos se diseñaron a partir de las condiciones de Entrada y de las salidas de Db.
function caso(string $id, callable $accion, mixed $esperado): void {
    try {
        $obtenido = $accion();
    } catch (DomainException $e) {
        $obtenido = DomainException::class;
    }
    if ($obtenido !== $esperado) throw new RuntimeException("Resultado inesperado en $id");
    echo "CB $id OK\n";
}
$error = DomainException::class;
foreach ([
    [null, null], ['abc', $error], ['0', $error], ['2147483648', $error],
    ['1', 1], ['2147483647', 2147483647]
] as $i => [$valor, $esperado]) {
    caso('ID'.($i+1), fn() => (new Entrada(['id'=>$valor]))->id('id', false), $esperado);
}
foreach ([
    [null, null], ['abc', $error], ['2025-02-29', $error], ['1899-12-31', $error],
    ['2101-01-01', $error], ['1900-01-01', '1900-01-01'], ['2100-12-31', '2100-12-31'],
    ['2024-02-29', '2024-02-29']
] as $i => [$valor, $esperado]) {
    caso('FE'.($i+1), fn() => (new Entrada(['dia'=>$valor]))->fecha('dia', false), $esperado);
}
foreach ([
    [null, null], ['300', $error], ['00000000000', $error], ['30-50001091-3', $error],
    ['30-50001091-2', '30500010912'], ['30500010912','30500010912']
] as $i => [$valor, $esperado]) {
    caso('CU'.($i+1), fn() => (new Entrada(['cuit'=>$valor]))->cuit(), $esperado);
}
foreach ([
    ['', true, true], [[], false, false], ["cero\0".str_repeat('x',12), false, false],
    [str_repeat(' ',12), false, false], [str_repeat('a',11), false, false],
    [str_repeat('a',73), false, false], [str_repeat('a',12), false, true],
    [str_repeat('a',72), false, true], [str_repeat('á',37), false, false],
    [' '.str_repeat('b',10).' ', true, true]
] as $i => [$valor, $opcional, $acepta]) {
    caso('CL'.($i+1), fn() => (new Entrada(['clave'=>$valor]))->claveNueva('clave',$opcional),
        $acepta ? $valor : $error);
}

// Comprueba los tres caminos sin insertar ni modificar registros de la clínica.
$pdo = ConexionBD::getInstancia();
$db = new Db($pdo);
caso('TX1', fn() => $db->transaccion(fn() => $pdo->inTransaction()) && !$pdo->inTransaction(), true);
foreach ([false, true] as $cerrar) {
    caso($cerrar ? 'TX3' : 'TX2', function () use ($cerrar, $db, $pdo): bool {
        $fallo = new RuntimeException('Fallo controlado');
        try {
            $db->transaccion(function () use ($cerrar, $fallo, $pdo): void {
                if ($cerrar) $pdo->rollBack();
                throw $fallo;
            });
        } catch (RuntimeException $ex) {
            return $ex === $fallo && !$pdo->inTransaction();
        }
        return false;
    }, true);
}
