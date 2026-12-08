<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace Tests\Feature;

use Tests\TestCase;

class HospedagemTest extends TestCase
{
    public function test_time_and_memory_helpers_run_without_errors(): void
    {
        sem_limite_de_tempo(30);
        aumentar_memoria('512M');
        $this->assertTrue(function_exists('sem_limite_de_tempo') && function_exists('aumentar_memoria'));
    }

    public function test_code_does_not_call_functions_that_hosts_disable_without_checking(): void
    {
        $arquivos = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(app_path()));
        foreach ($arquivos as $arquivo) {
            if ($arquivo->getExtension() !== 'php' || str_ends_with($arquivo->getPathname(), 'helpers.php')) {
                continue;
            }
            $codigo = (string) file_get_contents($arquivo->getPathname());
            $this->assertDoesNotMatchRegularExpression('/@set_time_limit\(|@ini_set\(\'memory_limit\'/', $codigo, $arquivo->getPathname());
        }
    }
}
