<?php

use PHPUnit\Framework\Attributes\DataProvider;

// Abre todas as telas, com dados, e confere se nenhuma mostra erro do PHP.
final class PaginasTest extends CasoDeTeste
{
    private const AVISO_PHP = '~<b>(?:Warning|Notice|Deprecated|Fatal error|Parse error)</b>:.{0,300}~s';

    #[DataProvider('papeis')]
    public function testTelasAbremSemErro(?string $apelido, array $pastas): void
    {
        $passado = $this->agendar('10:00', dia: date('Y-m-d', strtotime('-7 days')), status: 'concluido');
        $futuro = $this->agendar('10:00');
        $parametros = [
            'agendamento' => "id_negocio=$this->negocio", 'perfil_negocio' => "id=$this->negocio",
            'avaliar' => "id=$passado", 'chat' => "id=$futuro", 'alterar_agendamento' => "id=$futuro", 'denunciar' => "id=$this->negocio",
            'detalhe_cliente' => "id=$this->cliente", 'editar_servico' => "id=$this->servico",
        ];
        $navegador = $apelido === null ? new Navegador() : $this->entrar($apelido);

        $abertas = 0;
        foreach ($pastas as $pasta) {
            foreach (glob(APP_ROOT . "/$pasta/*.php") as $arquivo) {
                $nome = basename($arquivo, '.php');
                if (preg_match('/^(processar_|buscar_|topo$|fim$|footer$|usuario_topo$|painel_menu$|popup_completar$|perfil_formulario$)/', $nome)) {
                    continue; // Acoes e pedacos de tela
                }
                $tela = "$pasta/$nome.php";
                $navegador->abrir($tela . '?' . ($parametros[$nome] ?? ''));
                $this->assertSame(200, $navegador->status, $tela);
                preg_match(self::AVISO_PHP, $navegador->corpo, $aviso);
                $this->assertSame([], $aviso, $tela);
                $this->assertTrue(str_contains($navegador->corpo, '</html>'), "$tela parou no meio");
                $abertas++;
            }
        }
        $this->assertGreaterThan(5, $abertas);
    }

    public static function papeis(): array
    {
        $comuns = ['public', 'cadastro', 'views/login', 'views/institucional'];
        return [
            'visitante' => [null, $comuns],
            'cliente' => ['cliente', ['views/cliente', 'views/negocio', ...$comuns]],
            'profissional' => ['ana', ['views', 'views/painel_funcionario', ...$comuns]],
            'dono' => ['dono', ['views', 'views/painel_dono', ...$comuns]],
        ];
    }

    #[DataProvider('telasFechadas')]
    public function testPainelFechadoParaQuemNaoPode(?string $apelido, string $painel): void
    {
        $navegador = $apelido === null ? new Navegador() : $this->entrar($apelido);
        foreach (glob(APP_ROOT . "/views/$painel/*.php") as $arquivo) {
            if ($apelido === 'ana' && str_contains(file_get_contents($arquivo), "'/painel_funcionario/")) {
                continue; // Telas que o dono e o profissional dividem: cada um ve so os proprios dados
            }
            $tela = "views/$painel/" . basename($arquivo);
            str_contains($tela, '/processar_') ? $navegador->enviar($tela, []) : $navegador->abrir($tela);
            $this->assertTrue($navegador->pagina !== $tela || str_contains($navegador->corpo, 'Acesso negado'), $tela);
        }
    }

    public static function telasFechadas(): array
    {
        return [
            'visitante no painel do dono' => [null, 'painel_dono'],
            'cliente no painel do dono' => ['cliente', 'painel_dono'],
            'profissional no painel do dono' => ['ana', 'painel_dono'],
            'visitante no painel do profissional' => [null, 'painel_funcionario'],
            'cliente no painel do profissional' => ['cliente', 'painel_funcionario'],
        ];
    }
}
