<?php

use PHPUnit\Framework\Attributes\DataProvider;

final class AgendamentoTest extends CasoDeTeste
{
    private function reservar(Navegador $navegador, string $hora, int $profissional, ?string $dia = null): array
    {
        return $navegador->enviar(self::AGENDA . '?action=processar', $this->reserva($hora, $profissional, $dia))->json();
    }

    private function livres(int $profissional): array
    {
        return (new Navegador())->abrir(self::AGENDA . '?' . http_build_query([
            'action' => 'dados', 'subaction' => 'horarios', 'id_negocio' => $this->negocio,
            'id_servico' => $this->servico, 'id_funcionario' => $profissional, 'data' => $this->dia
        ]))->json();
    }

    private function remarcar(Navegador $navegador, int $id, string $hora, int $profissional): Navegador
    {
        return $navegador->enviar(self::AGENDA, [
            'action' => 'remarcar', 'id' => $id, 'id_funcionario' => $profissional, 'data_hora_inicio' => "$this->dia $hora"
        ]);
    }

    public function testClienteReserva(): void
    {
        $this->assertSame(['sucesso' => true], $this->reservar($this->entrar('cliente'), '10:00', $this->ana));
        $id = (int)$this->valor('SELECT id FROM agendamentos');
        $agendamento = $this->agendamento($id);
        $this->assertSame("$this->dia 10:00:00", $agendamento['data_hora_inicio']);
        $this->assertSame("$this->dia 11:00:00", $agendamento['data_hora_fim']);
        $this->assertEquals([$this->cliente, $this->ana], [$agendamento['id_cliente'], $agendamento['id_funcionario']]);

        Ambiente::$pdo->exec('UPDATE servicos SET preco = 80');
        $this->assertEquals(50, $this->agendamento($id)['preco'], 'Mudar o preço não altera o que já foi reservado');
    }

    public function testHorarioOcupadoSomeDaLista(): void
    {
        $this->agendar('10:00');
        $livres = $this->livres($this->ana);
        $this->assertContains('09:00', $livres);
        $this->assertContains('11:00', $livres);
        $this->assertContains('17:00', $livres);
        foreach (['09:30', '10:00', '10:30', '17:30'] as $hora) {
            $this->assertNotContains($hora, $livres);
        }
        $this->assertContains('10:00', $this->livres($this->bruno));
    }

    public function testNaoReservaHorarioOcupado(): void
    {
        $this->agendar('10:00');
        $cliente = $this->entrar('cliente');
        $this->assertFalse($this->reservar($cliente, '10:30', $this->ana)['sucesso']);
        $this->assertTrue($this->reservar($cliente, '11:00', $this->ana)['sucesso']);
    }

    public function testNaoReservaHorarioBloqueado(): void
    {
        $this->inserir('horarios_bloqueados', [
            'id_funcionario' => $this->ana, 'id_negocio' => $this->negocio,
            'data_hora_inicio' => "$this->dia 10:00", 'data_hora_fim' => "$this->dia 12:00"
        ]);
        $this->assertFalse($this->reservar($this->entrar('cliente'), '10:00', $this->ana)['sucesso']);
    }

    public function testReservasAoMesmoTempoNaoDuplicam(): void
    {
        $envios = [];
        for ($i = 0; $i < 5; $i++) {
            $envios[] = [$this->entrar('cliente'), self::AGENDA . '?action=processar', $this->reserva('10:00', $this->ana)];
        }
        Navegador::enviarJuntos($envios);
        $this->assertCount(1, array_filter($envios, fn($envio) => $envio[0]->json()['sucesso']));
        $this->assertEquals(1, $this->valor('SELECT COUNT(*) FROM agendamentos'));
    }

    #[DataProvider('horariosRecusados')]
    public function testHorarioRecusado(string $hora, ?string $dia): void
    {
        $dia = $dia === null ? null : date('Y-m-d', strtotime($dia, strtotime($this->dia)));
        $this->assertFalse($this->reservar($this->entrar('cliente'), $hora, $this->ana, $dia)['sucesso']);
        $this->assertEquals(0, $this->valor('SELECT COUNT(*) FROM agendamentos'));
    }

    public static function horariosRecusados(): array
    {
        return [
            'antes de abrir' => ['08:30', null],
            'termina depois de fechar' => ['17:30', null],
            'domingo' => ['10:00', '-1 day'],
            'passado' => ['10:00', '-52 weeks'], // Tambem uma segunda-feira
            'hora que nao existe' => ['25:00', null],
        ];
    }

    public function testFeriadoFechaODia(): void
    {
        $this->inserir('feriados_personalizados', ['id_negocio' => $this->negocio, 'data' => $this->dia, 'descricao' => 'Aniversário']);
        $this->assertArrayHasKey('erro', $this->livres($this->ana));

        // Natal do ano que vem, ou do seguinte se cair no domingo, quando o negocio ja nao abre
        $ano = (int)date('Y') + 1;
        $natal = date('w', strtotime("$ano-12-25")) === '0' ? ($ano + 1) . '-12-25' : "$ano-12-25";
        $cliente = $this->entrar('cliente');
        Ambiente::$pdo->exec('UPDATE negocios SET bloquear_feriados_auto = 1');
        $this->assertStringContainsString('Feriado Nacional', $this->reservar($cliente, '10:00', $this->ana, $natal)['erro']);
        Ambiente::$pdo->exec('UPDATE negocios SET bloquear_feriados_auto = 0');
        $this->assertTrue($this->reservar($cliente, '10:00', $this->ana, $natal)['sucesso']);
    }

    public function testTelaDeAgendarMarcaOsDiasFechados(): void
    {
        $feriado = date('Y-m-d', strtotime('wednesday next week')); // Domingo ja e fechado
        $this->inserir('feriados_personalizados', ['id_negocio' => $this->negocio, 'data' => $feriado, 'descricao' => 'Reforma']);
        $tela = $this->entrar('cliente')->abrir("views/cliente/agendamento.php?id_negocio=$this->negocio")->corpo;
        preg_match_all('~<button type="button" data-dia="([\d-]+)"[^>]*?(disabled)?>~', $tela, $dias, PREG_SET_ORDER);
        $this->assertCount(14, $dias);
        foreach ($dias as $dia) {
            $fechado = $dia[1] === $feriado || date('w', strtotime($dia[1])) === '0';
            $this->assertSame($fechado, isset($dia[2]), $dia[1]);
        }
        $this->assertContains($feriado, array_column($dias, 1));
    }

    public function testVisitanteNaoReserva(): void
    {
        $this->assertFalse($this->reservar(new Navegador(), '10:00', $this->ana)['sucesso']);
    }

    public function testClienteCancelaSoOSeu(): void
    {
        $id = $this->agendar('10:00');
        $this->criarUsuario('Outra Pessoa', 'outra');
        $this->entrar('outra')->enviar(self::AGENDA, ['action' => 'cancelar', 'id' => $id]);
        $this->assertSame('confirmado', $this->agendamento($id)['status']);
        $this->entrar('cliente')->enviar(self::AGENDA, ['action' => 'cancelar', 'id' => $id]);
        $this->assertSame('cancelado', $this->agendamento($id)['status']);
        $this->assertContains('10:00', $this->livres($this->ana));
    }

    public function testClienteNaoCancelaOQueJaPassou(): void
    {
        $id = $this->agendar('10:00', dia: date('Y-m-d', strtotime('-7 days')));
        $this->entrar('cliente')->enviar(self::AGENDA, ['action' => 'cancelar', 'id' => $id]);
        $this->assertNotSame('cancelado', $this->agendamento($id)['status']);
    }

    public function testDonoRemarcaEOClienteEAvisado(): void
    {
        $id = $this->agendar('10:00');
        $dono = $this->remarcar($this->entrar('dono'), $id, '14:00', $this->bruno);
        $this->assertStringContainsString('remarcado para', $dono->corpo);
        $agendamento = $this->agendamento($id);
        $this->assertSame("$this->dia 14:00:00", $agendamento['data_hora_inicio']);
        $this->assertEquals($this->bruno, $agendamento['id_funcionario']);
        $avisos = $this->entrar('cliente')->abrir('controllers/buscar_notificacoes_cliente.php')->json();
        $this->assertEquals(1, $avisos['count']);
    }

    public function testNaoRemarcaParaHorarioOcupado(): void
    {
        $id = $this->agendar('10:00');
        $this->agendar('14:00');
        $this->remarcar($this->entrar('dono'), $id, '14:00', $this->ana);
        $this->assertSame("$this->dia 10:00:00", $this->agendamento($id)['data_hora_inicio']);
    }

    public function testQuemNaoPodeAlterarRecebe403(): void
    {
        $id = $this->agendar('10:00');
        $this->criarNegocio($this->criarUsuario('Ivo Rival', 'rival'), 'Outro Salão');
        foreach (['cliente', 'bruno', 'rival'] as $apelido) {
            $navegador = $this->entrar($apelido);
            $this->assertSame(403, $this->remarcar($navegador, $id, '14:00', $this->ana)->status, $apelido);
            $navegador->enviar(self::AGENDA, ['action' => 'cancelar_equipe', 'id' => $id]);
            $this->assertSame(403, $navegador->status, $apelido);
        }
        $this->assertSame('confirmado', $this->agendamento($id)['status']);
        $this->assertSame("$this->dia 10:00:00", $this->agendamento($id)['data_hora_inicio']);
    }

    public function testProfissionalCancelaDaPropriaAgenda(): void
    {
        $id = $this->agendar('10:00');
        $this->entrar('ana')->enviar(self::AGENDA, ['action' => 'cancelar_equipe', 'id' => $id, 'motivo' => 'Imprevisto']);
        $this->assertSame('cancelado', $this->agendamento($id)['status']);
        $this->assertStringContainsString('Imprevisto', $this->agendamento($id)['aviso_cliente']);
    }

    public function testMeusClientesContaSoVisitasQueAconteceram(): void
    {
        $this->agendar('10:00', dia: date('Y-m-d', strtotime('-14 days')), status: 'concluido');
        $this->agendar('10:00', dia: date('Y-m-d', strtotime('-3 days')), status: 'cancelado');
        $this->agendar('10:00', dia: date('Y-m-d', strtotime('+3 days')));
        $tela = $this->entrar('dono')->abrir('views/painel_dono/meus_clientes.php')->corpo;

        $this->assertStringContainsString('1 visita<', $tela);
        $this->assertStringContainsString('Última em ' . date('d/m/Y', strtotime('-14 days')), $tela);
        $this->assertStringContainsString('Próximo em ' . date('d/m/Y', strtotime('+3 days')), $tela);
    }
}
