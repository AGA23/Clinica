"""Verificación de las dos descargas del ensayo analitica.sh. Requiere openpyxl."""
from pathlib import Path
import csv
import sys
from openpyxl import load_workbook

base = Path(sys.argv[1])
hojas = ('Dashboard', 'Doctores', 'Pacientes', 'Tratamientos', 'Consultorios', 'KPIs')
# Oráculo independiente para los ocho turnos de demo.php con la última reserva cancelada.
casos = [
    {'A5': 8, 'C5': 2, 'E5': 1, 'G5': '12.5%', 'B15': '60 min', 'B16': '30 min',
     'B17': '66.67%', 'B18': '30 min', 'B23': '12.5%', 'B24': '0 min', 'B25': '14.29%', 'B26': '25%'},
    {'B7': 9.52, 'C7': 60, 'D7': 630, 'B12': 9.52, 'C12': 60, 'D12': 30, 'E12': 630},
    {'B7': 3, 'C7': '37.5%', 'B8': 2, 'B9': 2, 'B10': 1, 'C10': '12.5%'},
    {'B13': 0, 'C13': 630, 'D13': '0%', 'C19': 1, 'D19': 1},
    {'A7': 'Consultorio Norte', 'B7': 66.67, 'C7': '⚠ Bueno'},
    {'B7': '25%', 'B8': '12.5%', 'B9': '12.5%', 'B10': 8, 'B15': '9.52%', 'B16': '14.29%',
     'B17': '0 min', 'B18': '0 min', 'B19': '25%', 'C24': 'Implementar plan de mejora',
     'C25': 'Capacitación y seguimiento recomendado', 'C26': 'Reforzar recordatorios y confirmación'}
]
doc = load_workbook(base/'dia.xlsx')
mes = load_workbook(base/'mes.xlsx')
if any(len(libro.worksheets) != 6 for libro in [doc, mes]):
    raise ValueError('Cantidad de hojas inesperada')
salida = csv.writer(sys.stdout, lineterminator='\n')
salida.writerow(['Hoja', 'Celda', 'Esperado en el día', 'Obtenido en el día', 'Obtenido en el mes', 'Estado del día'])
fallos = 0
for i, (titulo, plan) in enumerate(zip(hojas, casos)):
    h = doc.worksheets[i]
    m = mes.worksheets[i]
    if not h.title.endswith(titulo) or not m.title.endswith(titulo):
        raise ValueError('Orden de hojas inesperado')
    if i == 2:
        # Los empates del informe pueden cambiar de orden.
        mix = {h[f'A{n}'].value: h[f'B{n}'].value for n in range(7,11)}
        if mix != {'Salud Austral':3,'Particular':2,'Mutual del Río':2,'Vida Federal':1}:
            raise ValueError('La composición por cobertura cambió')
    for celda, esperado in plan.items():
        obtenido = h[celda].value
        igual = str(esperado) == str(obtenido)
        salida.writerow([titulo, celda, esperado, obtenido, m[celda].value, 'Coincide' if igual else 'Revisar'])
        fallos += int(not igual)
if fallos:
    raise SystemExit(f'Diferencias del día en {fallos} celdas')
