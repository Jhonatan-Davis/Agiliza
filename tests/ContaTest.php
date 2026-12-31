<?php

final class ContaTest extends CasoDeTeste
{
    private const LOGIN = 'views/login/login.php';
    private const RECUPERAR = 'views/login/processar_esqueci_senha.php';
    private const REDEFINIR = 'views/login/redefinir_senha.php';
    private const EXCLUIR = 'controllers/excluir_conta.php';

    private function cadastrar(array $dados = []): Navegador
    {
        return (new Navegador())->enviar('cadastro/processar_cadastro.php', $dados + [
            'nome' => 'Nova Pessoa', 'email' => 'nova@example.com', 'telefone' => '11988887777',
            'senha' => 'Teste123', 'confirma_senha' => 'Teste123', 'tipo_usuario' => 'cliente'
        ]);
    }

    public function testCadastroDeClienteJaEntraNaConta(): void
    {
        $navegador = $this->cadastrar();
        $this->assertSame('public/index.php', $navegador->pagina);
        $this->assertSame('views/cliente/meu_perfil.php', $navegador->abrir('views/cliente/meu_perfil.php')->pagina);
        $senha = $this->valor("SELECT senha FROM usuarios WHERE email = 'nova@example.com'");
        $this->assertTrue(password_verify('Teste123', $senha), 'A senha precisa ser guardada como hash');
    }

    public function testCadastroDeDonoCriaONegocio(): void
    {
        $navegador = $this->cadastrar(['tipo_usuario' => 'dono']);
        $this->assertSame('views/negocio/criar_negocio.php', $navegador->pagina);
        $navegador->enviar('controllers/NegocioController.php?action=criar', [
            'nome_negocio' => 'Barbearia Nova', 'id_tipo_negocio' => $this->valor('SELECT MIN(id) FROM tipos_negocio'),
            'endereco_texto' => 'Rua B, 2', 'documento' => '529.982.247-25'
        ]);
        $this->assertSame('views/painel_dono/index.php', $navegador->pagina);
        $this->assertSame('dono', $this->valor(
            "SELECT m.funcao FROM negocio_membros m JOIN negocios n ON n.id = m.id_negocio
             JOIN usuarios u ON u.id = m.id_usuario AND u.id = n.id_dono
             WHERE n.nome_negocio = 'Barbearia Nova' AND u.email = 'nova@example.com'"
        ));
    }

    public function testCadastroRecusado(): void
    {
        $antes = $this->valor('SELECT COUNT(*) FROM usuarios');
        foreach ([
            ['email' => 'CLIENTE@example.com'], ['email' => 'sem-arroba'], ['email' => ['lista']],
            ['confirma_senha' => 'Outra123'], ['senha' => 'fraca1', 'confirma_senha' => 'fraca1'],
            ['nome' => 'Sozinho'], ['nome' => '<b>Ana</b> Lima'], ['telefone' => '123'], ['telefone' => '(00) 99999-9999'],
        ] as $dados) {
            $resposta = $this->cadastrar($dados);
            $this->assertStringStartsWith('cadastro/cadastro.php', $resposta->pagina, json_encode($dados));
            $this->assertStringContainsString('error-message', $resposta->corpo);
        }
        $this->assertStringContainsString('value="Ana Só"', $this->cadastrar(['nome' => 'Ana Só', 'telefone' => '1'])->corpo, 'O que foi digitado volta');
        $this->assertSame($antes, $this->valor('SELECT COUNT(*) FROM usuarios'));
    }

    public function testConfirmacaoDoEmail(): void
    {
        $navegador = $this->cadastrar();
        $this->assertStringContainsString('Confirme seu e-mail', $navegador->corpo);
        preg_match('/href="([^"]+token=[^"]+)"/', Ambiente::emailPara('nova@example.com'), $link);
        $confirmado = fn() => $this->valor("SELECT email_confirmado_em FROM usuarios WHERE telefone = '(11) 98888-7777'");

        $visitante = (new Navegador())->abrir($link[1]);
        $this->assertNull($confirmado(), 'Só abrir o link não confirma');
        $visitante->enviarFormulario([]);
        $this->assertNotNull($confirmado());
        $this->assertStringNotContainsString('Confirme seu e-mail', $navegador->abrir('public/index.php')->corpo);
        $this->assertStringContainsString('venceu ou já foi usado', (new Navegador())->abrir($link[1])->corpo);

        // Trocar o e-mail exige confirmar de novo
        $navegador->enviar('controllers/processar_perfil.php', ['nome' => 'Nova Pessoa', 'email' => 'outra@example.com']);
        $this->assertSame('outra@example.com', $this->valor("SELECT email FROM usuarios WHERE telefone = '(11) 98888-7777'"));
        $this->assertNull($confirmado());
    }

    public function testTrocaDeEmailCancelaOLinkAnterior(): void
    {
        $navegador = $this->cadastrar();
        preg_match('/href="([^"]+token=[^"]+)"/', Ambiente::emailPara('nova@example.com'), $link);
        $navegador->enviar('controllers/processar_perfil.php', ['nome' => 'Nova Pessoa', 'email' => 'vitima@example.com']);
        $this->assertStringContainsString('venceu ou já foi usado', (new Navegador())->abrir($link[1])->corpo);
    }

    public function testCadaPessoaEntraNaSuaTela(): void
    {
        $this->assertStringStartsWith('views/painel_dono/', $this->entrar('dono')->pagina);
        $this->assertStringStartsWith('views/painel_funcionario/', $this->entrar('ana')->pagina);
        $this->assertSame('public/index.php', $this->entrar('cliente')->pagina);
        $this->assertSame(self::LOGIN, $this->entrar('cliente', 'Errada123')->pagina);
    }

    public function testLoginBloqueiaDepoisDeCincoErros(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->assertStringContainsString('inválidos', $this->entrar('cliente', 'Errada123')->corpo);
        }
        $this->assertStringContainsString('Muitas tentativas', $this->entrar('cliente')->corpo);
        $this->assertSame('public/index.php', $this->limparEEntrar('cliente')->pagina);
    }

    public function testEnvioSemTokenERecusado(): void
    {
        $navegador = $this->entrar('cliente');
        $id = $this->agendar('10:00');
        $navegador->enviar(self::AGENDA, ['action' => 'cancelar', 'id' => $id], comToken: false);
        $this->assertSame(403, $navegador->status);
        $navegador->enviar(self::AGENDA, ['action' => 'cancelar', 'id' => $id, 'csrf_token' => str_repeat('0', 64)], comToken: false);
        $this->assertSame(403, $navegador->status);
        $this->assertSame('confirmado', $this->agendamento($id)['status']);
    }

    public function testRecuperacaoDeSenha(): void
    {
        $aberta = $this->entrar('cliente');
        $link = $this->pedirLink('cliente');
        $this->assertStringStartsWith(Ambiente::$url . '/' . self::REDEFINIR, $link);

        $fraca = $this->trocarSenha($link, 'fraca');
        $this->assertStringContainsString('error-message', $fraca->corpo);

        $this->assertStringContainsString('Senha alterada', $this->trocarSenha($link, 'Nova1234')->corpo);
        $this->assertSame(self::LOGIN, $aberta->abrir('views/cliente/meu_perfil.php')->pagina, 'A sessão antiga deveria cair');
        $this->assertSame(self::LOGIN, $this->entrar('cliente')->pagina);
        $this->assertSame('public/index.php', $this->entrar('cliente', 'Nova1234')->pagina);
        $this->assertStringContainsString('venceu ou já foi usado', (new Navegador())->abrir($link)->corpo);
    }

    public function testLinkDeSenhaVence(): void
    {
        $link = $this->pedirLink('cliente');
        Ambiente::$pdo->exec('UPDATE recuperacoes_senha SET criado_em = NOW() - INTERVAL 61 MINUTE');
        $this->assertStringContainsString('venceu ou já foi usado', (new Navegador())->abrir($link)->corpo);
    }

    public function testRecuperacaoNaoRevelaSeAContaExiste(): void
    {
        $mensagem = function (string $email): string {
            $corpo = (new Navegador())->enviar(self::RECUPERAR, ['email' => $email])->corpo;
            $this->assertSame(1, preg_match('/success-message" role="status">([^<]+)/', $corpo, $achado));
            return $achado[1];
        };
        $this->assertSame($mensagem('cliente@example.com'), $mensagem('naoexiste@example.com'));
    }

    public function testClienteExcluiAConta(): void
    {
        $concluido = $this->agendar('10:00', dia: '2026-01-05', status: 'concluido');
        $futuro = $this->agendar('10:00');
        $outraSessao = $this->entrar('cliente');
        $navegador = $this->entrar('cliente');

        $navegador->enviar(self::EXCLUIR, ['senha' => 'Errada123', 'confirmo' => 1]);
        $this->assertStringContainsString('Senha incorreta', $navegador->corpo);
        $navegador->enviar(self::EXCLUIR, ['senha' => Ambiente::SENHA]);
        $this->assertStringContainsString('Marque a caixa', $navegador->corpo);
        $this->assertSame('Carla Dias', $this->valor('SELECT nome FROM usuarios WHERE id = ?', [$this->cliente]));

        $navegador->enviar(self::EXCLUIR, ['senha' => Ambiente::SENHA, 'confirmo' => 1]);
        $this->assertStringContainsString('Sua conta foi excluída', $navegador->corpo);
        $this->assertSame(self::LOGIN, $outraSessao->abrir('views/cliente/meu_perfil.php')->pagina);
        $this->assertSame(self::LOGIN, $this->entrar('cliente')->pagina);

        $stmt = Ambiente::$pdo->prepare('SELECT * FROM usuarios WHERE id = ?');
        $stmt->execute([$this->cliente]);
        $usuario = $stmt->fetch();
        $this->assertStringNotContainsString('Carla', implode(' ', $usuario));
        $this->assertStringNotContainsString('cliente@example.com', implode(' ', $usuario));
        $this->assertEmpty($usuario['telefone']);
        $this->assertSame('cancelado', $this->agendamento($futuro)['status']);
        $this->assertSame('concluido', $this->agendamento($concluido)['status'], 'O faturamento do negócio não pode mudar');
    }

    public function testDonoExcluiAContaEEncerraONegocio(): void
    {
        $id = $this->agendar('10:00');
        $dono = $this->entrar('dono')->enviar(self::EXCLUIR, ['senha' => Ambiente::SENHA, 'confirmo' => 1]);
        $this->assertStringContainsString('Sua conta foi excluída', $dono->corpo);
        $this->assertNotNull($this->valor('SELECT encerrado_em FROM negocios WHERE id = ?', [$this->negocio]));
        $this->assertSame('cancelado', $this->agendamento($id)['status']);
        $this->assertStringNotContainsString('Salão Central', (new Navegador())->abrir('public/index.php')->corpo);

        $resposta = $this->entrar('cliente')->enviar(self::AGENDA . '?action=processar', $this->reserva('11:00', $this->ana));
        $this->assertFalse($resposta->json()['sucesso']);
    }

    private function limparEEntrar(string $apelido): Navegador
    {
        Ambiente::$pdo->exec('DELETE FROM tentativas_login');
        return $this->entrar($apelido);
    }

    private function pedirLink(string $apelido): string
    {
        (new Navegador())->enviar(self::RECUPERAR, ['email' => "$apelido@example.com"]);
        $email = Ambiente::emailPara("$apelido@example.com");
        $this->assertSame(1, preg_match('/href="([^"]+token=[^"]+)"/', $email, $achado), 'O e-mail deveria ter o link');
        return html_entity_decode($achado[1]);
    }

    private function trocarSenha(string $link, string $senha): Navegador
    {
        $navegador = (new Navegador())->abrir($link);
        return $navegador->enviarFormulario(['nova_senha' => $senha, 'confirmar_nova_senha' => $senha]);
    }
}
