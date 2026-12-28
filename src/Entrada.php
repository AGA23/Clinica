<?php
declare(strict_types=1);
namespace Clinica;

use DomainException;

final class Entrada
{
    public function __construct(private array $datos) {}

    public function texto(string $campo, int $max, bool $obligatorio = false): ?string
    {
        $valor = $this->datos[$campo] ?? '';
        if (!is_string($valor) || !mb_check_encoding($valor,'UTF-8') || mb_strlen($valor)>$max || str_contains($valor,"\0")) {
            throw new DomainException("Revisá el campo $campo. Admite hasta $max caracteres.");
        }
        $valor = trim($valor);
        if ($valor === '' && $obligatorio) throw new DomainException("Completá el campo $campo.");
        return $valor === '' ? null : $valor;
    }

    // bcrypt admite hasta 72 bytes. No recortar espacios de la contraseña.
    public function claveNueva(string $campo, bool $opcional = false): string
    {
        $valor = $this->datos[$campo] ?? '';
        if ($opcional && $valor==='') return '';
        if (!is_string($valor) || str_contains($valor,"\0") || trim($valor)==='' ||
            strlen($valor)<12 || strlen($valor)>72) {
            throw new DomainException('Ingresá una contraseña de 12 a 72 bytes.');
        }
        return $valor;
    }

    public function id(string $campo = 'id', bool $obligatorio = true): ?int
    {
        $valor = $this->texto($campo,10,$obligatorio);
        if ($valor === null) return null;
        if (!ctype_digit($valor) || (int)$valor < 1 || (int)$valor > 2147483647) {
            throw new DomainException('La selección no es válida.');
        }
        return (int)$valor;
    }

    public function ids(string $campo): array
    {
        $valores = $this->datos[$campo] ?? [];
        if (!is_array($valores) || !array_is_list($valores)) {
            throw new DomainException('La selección no es válida.');
        }
        $ids = [];
        foreach ($valores as $valor) {
            $ids[] = (new self(['id'=>$valor]))->id();
        }
        return array_values(array_unique($ids));
    }

    public function fecha(string $campo, bool $obligatoria = true): ?string
    {
        $valor = $this->texto($campo,10,$obligatoria);
        if ($valor === null) return null;
        $fecha = \DateTimeImmutable::createFromFormat('!Y-m-d', $valor);
        if (!$fecha || $fecha->format('Y-m-d') !== $valor || $valor < '1900-01-01' || $valor > '2100-12-31') {
            throw new DomainException('Ingresá una fecha válida.');
        }
        return $valor;
    }

    public function opcion(string $campo, array $validos): string
    {
        $valor = $this->texto($campo,50,true);
        if (!in_array($valor,$validos,true)) throw new DomainException('La opción elegida no es válida.');
        return $valor;
    }

    public function cuit(): ?string
    {
        $cuit = $this->texto('cuit',13);
        if ($cuit === null) return null;
        if (preg_match('/^(?:\d{2}-\d{8}-\d|\d{11})$/D',$cuit)) {
            $n = str_replace('-','',$cuit);
            $suma = 0;
            foreach ([5,4,3,2,7,6,5,4,3,2] as $i=>$peso) $suma += (int)$n[$i] * $peso;
            if ($n !== '00000000000' && (11-$suma%11)%11 === (int)$n[10]) return $n;
        }
        throw new DomainException('Verificá los 11 dígitos del CUIT.');
    }
}
