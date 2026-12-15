<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Services\Legado;

use Generator;
use RuntimeException;

/**
 * Lê um arquivo .sql exportado pelo phpMyAdmin (ou mysqldump) sem precisar de banco:
 * devolve as linhas de uma tabela como arrays coluna => valor, lendo o arquivo aos poucos
 * (funciona com arquivos grandes em hospedagem compartilhada).
 */
class SqlDumpReader
{
    public function __construct(private readonly string $path)
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new RuntimeException('Arquivo .sql não encontrado: '.$path);
        }
    }

    /** @return Generator<int, array<string, mixed>> */
    public function rows(string $table): Generator
    {
        $fh = fopen($this->path, 'rb');
        if ($fh === false) {
            throw new RuntimeException('Não foi possível abrir '.$this->path);
        }
        try {
            $columns = null;
            $buffer = '';
            while (($line = fgets($fh)) !== false) {
                if ($columns === null) {
                    if (preg_match('/^INSERT INTO `'.preg_quote($table, '/').'` \(([^)]*)\) VALUES\s*(.*)$/s', $line, $m)) {
                        preg_match_all('/`([^`]+)`/', $m[1], $c);
                        $columns = $c[1];
                        $buffer = $m[2];
                    } else {
                        continue;
                    }
                } else {
                    $buffer .= $line;
                }
                // uma linha de dados termina com "),", ou com ");" no fim do INSERT
                while (($parsed = $this->takeRow($buffer)) !== null) {
                    [$values, $buffer, $end] = $parsed;
                    if ($values !== []) {
                        yield array_combine($columns, array_pad($values, count($columns), null));
                    }
                    if ($end) {
                        $columns = null;
                        $buffer = '';
                        break;
                    }
                }
            }
        } finally {
            fclose($fh);
        }
    }

    /**
     * Tenta tirar uma linha "(...)" do começo do texto.
     *
     * @return array{0: list<mixed>, 1: string, 2: bool}|null valores, resto do texto, se o INSERT acabou
     */
    private function takeRow(string $s): ?array
    {
        $i = 0;
        $n = strlen($s);
        while ($i < $n && strpos(" \r\n\t,", $s[$i]) !== false) {
            $i++;
        }
        if ($i >= $n) {
            return null;
        }
        if ($s[$i] === ';') {
            return [[], '', true];
        }
        if ($s[$i] !== '(') {
            return [[], '', true];
        }
        $i++;
        $values = [];
        while (true) {
            while ($i < $n && strpos(" \r\n\t", $s[$i]) !== false) {
                $i++;
            }
            if ($i >= $n) {
                return null;
            }
            if ($s[$i] === "'") {
                $i++;
                $out = '';
                while (true) {
                    if ($i >= $n) {
                        return null;
                    }
                    $c = $s[$i];
                    if ($c === '\\') {
                        if ($i + 1 >= $n) {
                            return null;
                        }
                        $next = $s[$i + 1];
                        $out .= match ($next) {
                            'n' => "\n", 'r' => "\r", 't' => "\t", '0' => "\0", 'Z' => "\x1a", default => $next,
                        };
                        $i += 2;
                    } elseif ($c === "'") {
                        if ($i + 1 < $n && $s[$i + 1] === "'") {
                            $out .= "'";
                            $i += 2;
                        } elseif ($i + 1 >= $n) {
                            return null;
                        } else {
                            $i++;
                            break;
                        }
                    } else {
                        // copia de uma vez até a próxima barra ou aspa
                        $len = strcspn($s, "\\'", $i);
                        $out .= substr($s, $i, $len);
                        $i += $len;
                    }
                }
                $values[] = $out;
            } else {
                $len = strcspn($s, ',)', $i);
                if ($i + $len >= $n) {
                    return null;
                }
                $raw = trim(substr($s, $i, $len));
                $i += $len;
                $values[] = strtoupper($raw) === 'NULL' ? null : (preg_match('/^-?\d+$/', $raw) ? (int) $raw : $raw);
            }
            while ($i < $n && strpos(" \r\n\t", $s[$i]) !== false) {
                $i++;
            }
            if ($i >= $n) {
                return null;
            }
            if ($s[$i] === ',') {
                $i++;

                continue;
            }
            if ($s[$i] === ')') {
                $i++;
                break;
            }

            return null;
        }
        while ($i < $n && strpos(" \r\n\t", $s[$i]) !== false) {
            $i++;
        }
        if ($i < $n && $s[$i] === ';') {
            return [$values, '', true];
        }
        if ($i < $n && $s[$i] === ',') {
            return [$values, substr($s, $i + 1), false];
        }

        return $i >= $n ? null : [$values, substr($s, $i), false];
    }
}
