<?php
declare(strict_types=1);
// Controles sin conexión a la base. Las métricas se inyectan en los métodos del producto.
if (PHP_SAPI !== 'cli' || getenv('CLINICA_PRUEBA') !== '1') exit(2);
require getcwd().'/loader.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;

function comprobar(string $id, string $dato, string $criterio, mixed $esperado, mixed $obtenido): void {
    $igual = is_numeric($esperado) && is_numeric($obtenido)
        ? abs((float)$esperado-(float)$obtenido) < 0.00001 : $esperado === $obtenido;
    fputcsv(STDOUT, [$id,$dato,$criterio,$esperado,$obtenido,$igual?'Coincide':'Diferencia'], ',', '"', '');
    if (!$igual) throw new RuntimeException("Revisar $id");
}

function columna(Spreadsheet $libro, string $aspecto, string $columna): string {
    foreach ($libro->getSheet(1)->toArray() as $i=>$fila) {
        if (str_contains((string)$fila[0],$aspecto))
            return (string)$libro->getSheet(1)->getCell($columna.($i+1))->getValue();
    }
    throw new RuntimeException("Falta la fila de $aspecto");
}
echo "Caso,Entrada,Control,Esperado,Obtenido,Resultado\n";
$metodo = new ReflectionMethod(ReportesC::class,'generarKpisPersonalizados');
$controlador = new ReportesC();
$datos = [
    'widgets'=>['total_citas'=>20,'citas_completadas'=>17,'tasa_cancelacion'=>5],
    'eficiencia_doctores'=>[['eficiencia'=>90,'minutos_ocupados'=>90,'doctor'=>'A'],['eficiencia'=>60,'minutos_ocupados'=>120,'doctor'=>'B']],
    'tasa_ausentismo'=>[['ausentismo_total'=>0,'total_citas'=>5],['ausentismo_total'=>2,'total_citas'=>15]],
    'tiempo_espera_sala'=>[['espera_promedio'=>8,'citas_medidas'=>3,'espera_p90'=>11],['espera_promedio'=>20,'citas_medidas'=>1,'espera_p90'=>20]],
    'mix_cobertura'=>[['detalle'=>[['cobertura'=>'Particular','pct'=>40]]],['detalle'=>[['cobertura'=>'Particular','pct'=>70]]]],
    'ocupacion_agenda'=>['global'=>['ocupacion_pct'=>80]]
];
$kpi = $metodo->invoke($controlador,$datos);
foreach ([
    ['17 de 20','tasa_completacion',85], ['1 de 20','tasa_cancelacion',5],
    ['0 de 5 y 2 de 15','tasa_ausentismo',10], ['90 y 60','eficiencia_promedio_doctores',75],
    ['3 a 8 min y 1 a 20 min','espera_promedio_min',11], ['P90 por año de 11 y 20','espera_p90_min',20],
    ['Último año 40 y anterior 70','pct_particular',40], ['90 y 120 min','minutos_totales_ocupados',210],
    ['Ocupación global 80','ocupacion_agenda_pct',80], ['A primero y B segundo','doctor_mas_eficiente','A']
] as $i=>[$dato,$clave,$valor]) comprobar('AG'.($i+1),$dato,$clave,$valor,$kpi[$clave]);
$vacio=$metodo->invoke($controlador,[]);
foreach (['tasa_completacion','tasa_ausentismo','espera_promedio_min','eficiencia_promedio_doctores','pct_particular'] as $i=>$clave)
    comprobar('VA'.($i+1),'Sin registros',$clave,0,$vacio[$clave]);

$crear = new ReflectionMethod(ExcelHelper::class,'crearHojaKPIs');
foreach ([
    ['tasa_completacion',74.99,'Tasa de Completación','Implementar plan de mejora'],
    ['tasa_completacion',75,'Tasa de Completación','Revisar causas de cancelaciones'],
    ['tasa_completacion',84.99,'Tasa de Completación','Revisar causas de cancelaciones'],
    ['tasa_completacion',85,'Tasa de Completación','Mantener el desempeño actual'],
    ['eficiencia_promedio_doctores',74.99,'Eficiencia Promedio','Capacitación y seguimiento recomendado'],
    ['eficiencia_promedio_doctores',75,'Eficiencia Promedio','Excelente desempeño del equipo'],
    ['tasa_ausentismo',10,'Tasa de Ausentismo','Políticas de recordatorio efectivas'],
    ['tasa_ausentismo',10.01,'Tasa de Ausentismo','Reforzar recordatorios y confirmación']
] as $i=>[$clave,$dato,$fila,$esperado]) {
    $libro = new Spreadsheet();
    $crear->invoke(null,$libro,['kpis_personalizados'=>[$clave=>$dato]]);
    $filas = $libro->getSheet(1)->toArray();
    $ultima = null;
    foreach ($filas as $linea) if(str_contains((string)$linea[0],$fila)) $ultima=$linea[2];
    comprobar('RE'.($i+1),$fila.' '.$dato.' %','Recomendación en columna C',$esperado,$ultima);
    $libro->disconnectWorksheets();
}
$crear = new ReflectionMethod(ExcelHelper::class,'crearHojaConsultorios');
$libro = new Spreadsheet();
$crear->invoke(null,$libro,['grafico_eficiencia_consultorios'=>[
    'labels'=>['Sede A','Sede B','Sede C','Sede D'],'data'=>[59.99,60,79.99,80]]]);
foreach ([['Sede A','59,99','✗ Requiere atención'],['Sede B','60','⚠ Bueno'],
          ['Sede C','79,99','⚠ Bueno'],['Sede D','80','✓ Óptimo']] as $i=>[$sede,$valor,$estado])
    comprobar('SE'.($i+1),$valor.' %','Clasificación de sede',$estado,columna($libro,$sede,'C'));
$libro->disconnectWorksheets();
