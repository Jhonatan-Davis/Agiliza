<?php

// Envia os formularios do painel e do perfil com os campos que a propria tela mostra, como o navegador faz.
final class PainelTest extends CasoDeTeste
{
    private const DONO = 'views/painel_dono/';
    private const FUNCIONARIO = 'views/painel_funcionario/';

    /** Preenche o formulario que tem todos os campos de $dados e envia o resto como veio. */
    private function salvar(Navegador $navegador, string $tela, array $dados): Navegador
    {
        $html = new DOMDocument();
        @$html->loadHTML('<?xml encoding="utf-8"?>' . $navegador->abrir($tela)->corpo);
        foreach ($html->getElementsByTagName('form') as $form) {
            $campos = $nomes = [];
            foreach ($form->getElementsByTagName('input') as $campo) {
                $nomes[] = $nome = $campo->getAttribute('name');
                if ($campo->getAttribute('type') !== 'checkbox') {
                    $campos[$nome] = $campo->getAttribute('value');
                } elseif ($campo->hasAttribute('checked')) {
                    $campos[$nome] = $campo->getAttribute('value') ?: 'on';
                }
            }
            if (!array_diff(array_keys($dados), $nomes)) {
                $campos = array_filter($dados + $campos, fn($valor) => $valor !== null); // null desmarca
                $acao = $form->getAttribute('action');
                return $navegador->enviar(match (true) {
                    str_starts_with($acao, 'http') => $acao,
                    str_starts_with($acao, '/') => substr(Ambiente::$url, 0, strpos(Ambiente::$url, '/', 8)) . $acao,
                    default => dirname($tela) . "/$acao"
                }, $campos, comToken: false);
            }
        }
        $this->fail("$tela não tem um formulário com: " . implode(', ', array_keys($dados)));
    }

    public function testServicoEditadoMantemOLembrete(): void
    {
        $dono = $this->entrar('dono');
        $this->salvar($dono, self::DONO . 'meus_servicos.php', [
            'nome_servico' => 'Barba', 'preco' => '35.50', 'duracao_minutos' => '30', 'frequencia_retorno' => '45'
        ]);
        $id = $this->valor("SELECT id FROM servicos WHERE nome_servico = 'Barba'");
        $this->salvar($dono, self::DONO . "editar_servico.php?id=$id", ['preco' => '40']);
        $this->assertStringContainsString('Serviços atualizados.', $dono->corpo);
        $this->assertSame('Barba 40.00 30 45', $this->valor(
            "SELECT CONCAT_WS(' ', nome_servico, preco, duracao_minutos, frequencia_retorno_dias) FROM servicos WHERE id = ?", [$id]
        ));
    }

    public function testHorarios(): void
    {
        $dono = $this->entrar('dono');
        $tela = self::DONO . 'meus_horarios.php?editar=1';
        $segunda = "SELECT CONCAT_WS(' ', aberto, hora_abertura_manha, hora_fechamento_manha, hora_abertura_tarde, hora_fechamento_tarde)
                    FROM horarios_funcionamento WHERE dia_semana = 1";

        // Hora errada: nada e salvo e a tela volta com o que foi digitado
        $this->salvar($dono, $tela, ['abertura_manha[1]' => '19:00']);
        $this->assertStringContainsString('ainda não foram salvos', $dono->corpo);
        $this->assertStringContainsString('name="abertura_manha[1]" value="19:00"', $dono->corpo);
        $this->assertSame('1 09:00:00 18:00:00', $this->valor($segunda));

        // Almoco na segunda, terca fechada, o resto fica como estava
        $this->salvar($dono, $tela, [
            'fechamento_manha[1]' => '12:00', 'abertura_tarde[1]' => '13:30', 'aberto[2]' => null, 'bloquear_feriados' => 'on'
        ]);
        $this->assertStringContainsString('Horários atualizados.', $dono->corpo);
        $this->assertStringContainsString('09:00 às 12:00<br>13:30 às 18:00', $dono->corpo);
        $this->assertSame('1 09:00:00 12:00:00 13:30:00 18:00:00', $this->valor($segunda));
        $this->assertEquals(5, $this->valor('SELECT SUM(aberto) FROM horarios_funcionamento'));
        $this->assertEquals(1, $this->valor('SELECT bloquear_feriados_auto FROM negocios WHERE id = ?', [$this->negocio]));

        $this->salvar($dono, self::DONO . 'meus_horarios.php', ['data_feriado' => '2030-03-10', 'descricao_feriado' => 'Aniversário']);
        $this->assertStringContainsString('10/03/2030', $dono->corpo);
    }

    public function testDespesaEFuncionario(): void
    {
        $dono = $this->entrar('dono');
        $this->salvar($dono, self::DONO . 'financeiro.php', ['descricao' => 'Conta de luz', 'valor' => '187.35']);
        $this->assertStringContainsString('R$ 187,35', $dono->corpo);

        $this->salvar($dono, self::DONO . 'minha_equipe.php', ['nome' => 'Novo Barbeiro', 'email' => 'novo@example.com', 'senha' => 'Senha123']);
        $this->assertStringContainsString('Funcionário adicionado à equipe.', $dono->corpo);
        $this->assertStringContainsString('novo@example.com', $dono->corpo);
    }

    public function testBloqueioESenhaDoProfissional(): void
    {
        $ana = $this->entrar('ana');
        $this->salvar($ana, self::FUNCIONARIO . 'meus_bloqueios.php', [
            'motivo' => 'Dentista', 'data_bloqueio' => $this->dia, 'hora_inicio' => '14:00', 'hora_fim' => '15:30'
        ]);
        $this->assertStringContainsString(date('d/m/Y', strtotime($this->dia)) . ', 14:00 às 15:30', $ana->corpo);

        $tela = self::FUNCIONARIO . 'meu_perfil.php';
        $this->salvar($ana, $tela, ['senha_atual' => Ambiente::SENHA, 'nova_senha' => 'Outra456', 'confirmar_nova_senha' => 'Outra456']);
        $this->assertStringContainsString('Senha alterada com sucesso', $ana->corpo);
        $this->assertStringNotContainsString('Senha alterada com sucesso', $ana->abrir($tela)->corpo); // Aparece uma vez so
    }

    public function testPerfilDoCliente(): void
    {
        $tela = 'views/cliente/meu_perfil.php';
        $this->agendar('10:00');
        $cliente = $this->entrar('cliente');
        $this->salvar($cliente, $tela, ['nome' => 'Carla Dias Prado', 'email' => 'cliente@example.com']);
        $this->assertStringContainsString('Perfil atualizado.', $cliente->corpo);
        $this->assertStringContainsString('value="Carla Dias Prado"', $cliente->corpo);
        $this->assertStringContainsString(date('d/m/Y', strtotime($this->dia)) . ', 10:00', $cliente->corpo);
        $this->assertStringContainsString('Corte em Salão Central', $cliente->corpo);

        $nova = ['senha_atual' => 'errada', 'nova_senha' => 'Outra456', 'confirmar_nova_senha' => 'Outra456'];
        $this->salvar($cliente, $tela, $nova);
        $this->assertStringContainsString('Senha Atual está incorreta', $cliente->corpo);
        $this->assertStringContainsString('<details open>', $cliente->corpo);
        $this->salvar($cliente, $tela, ['senha_atual' => Ambiente::SENHA] + $nova);
        $this->assertStringContainsString('Senha alterada com sucesso', $cliente->corpo);
    }
}
