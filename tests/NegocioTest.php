<?php

use PHPUnit\Framework\Attributes\DataProvider;

final class NegocioTest extends CasoDeTeste
{
    private const CRIAR = 'controllers/NegocioController.php?action=criar';
    private const DOCUMENTO = 'views/painel_dono/processar_verificacao.php';
    private const ADMIN = 'controllers/processar_admin.php';

    private function naBusca(): bool
    {
        return str_contains($this->entrar('cliente')->abrir('public/index.php')->corpo, 'Salão Central');
    }

    private function criar(string $apelido, string $documento, array $dados = []): Navegador
    {
        return $this->entrar($apelido)->enviar(self::CRIAR, $dados + [
            'nome_negocio' => 'Barbearia Nova', 'id_tipo_negocio' => $this->valor('SELECT MIN(id) FROM tipos_negocio'),
            'endereco_texto' => 'Rua B, 2', 'documento' => $documento
        ]);
    }

    private function admin(): Navegador
    {
        $this->criarUsuario('Alice Admin', 'admin');
        return $this->entrar('admin');
    }

    private function verificacao(): ?string
    {
        return $this->valor('SELECT verificacao FROM negocios WHERE id = ?', [$this->negocio]);
    }

    #[DataProvider('faltas')]
    public function testNegocioIncompletoNaoApareceNaBusca(string $sql, string $falta): void
    {
        $this->assertTrue($this->naBusca());
        Ambiente::$pdo->exec($sql);
        $this->assertFalse($this->naBusca());
        $this->assertStringContainsString($falta, $this->entrar('dono')->corpo, 'O painel mostra o que falta');
    }

    public static function faltas(): array
    {
        return [
            'servico' => ['UPDATE servicos SET ativo = 0', 'Cadastrar um serviço'],
            'horario' => ['UPDATE horarios_funcionamento SET aberto = 0', 'Definir os horários'],
            'endereco' => ["UPDATE negocios SET endereco_texto = ' '", 'Informar o endereço'],
            'equipe' => ["DELETE FROM negocio_membros WHERE funcao = 'funcionario'", 'Adicionar um profissional'],
            'e-mail' => ["UPDATE usuarios SET email_confirmado_em = NULL WHERE email = 'dono@example.com'", 'Confirmar seu e-mail'],
            'documento' => ["UPDATE usuarios SET cpf_hash = NULL WHERE email = 'dono@example.com'", 'Informar seu CPF'],
        ];
    }

    public function testCriarNegocioExigeDocumentoValido(): void
    {
        foreach (['', '111.111.111-11', '529.982.247-24', '11.222.333/0001-80', '19.131.243/0001-97'] as $documento) {
            $resposta = $this->criar('cliente', $documento);
            $this->assertSame('views/negocio/criar_negocio.php', $resposta->pagina, $documento);
            $this->assertStringContainsString('error-message', $resposta->corpo);
        }
        $this->criar('cliente', '529.982.247-25', ['nome_negocio' => ' ']);
        $this->criar('cliente', '529.982.247-25', ['id_tipo_negocio' => 0]);
        $this->assertEquals(1, $this->valor('SELECT COUNT(*) FROM negocios'));
    }

    public function testMesmoCpfNaoServeParaDuasContas(): void
    {
        $this->assertSame('views/painel_dono/index.php', $this->criar('cliente', '529.982.247-25')->pagina);
        $this->assertStringContainsString('já está em outra conta', $this->criar('bruno', '52998224725')->corpo);
        $this->assertEquals(2, $this->valor('SELECT COUNT(*) FROM negocios'));

        $usuario = Ambiente::$pdo->query("SELECT * FROM usuarios WHERE email = 'cliente@example.com'")->fetch();
        $this->assertSame('***.982.247-**', $usuario['cpf_mascara']);
        $this->assertStringNotContainsString('52998224725', implode(' ', $usuario), 'O CPF não pode ficar guardado');
    }

    public function testMesmoCpfAoMesmoTempo(): void
    {
        $envios = [];
        foreach (['cliente', 'bruno', 'ana'] as $apelido) {
            $envios[] = [$this->entrar($apelido), self::CRIAR, [
                'nome_negocio' => 'Barbearia Nova', 'id_tipo_negocio' => $this->valor('SELECT MIN(id) FROM tipos_negocio'),
                'endereco_texto' => 'Rua B, 2', 'documento' => '52998224725'
            ]];
        }
        Navegador::enviarJuntos($envios);
        $this->assertEquals(2, $this->valor('SELECT COUNT(*) FROM negocios'));
    }

    public function testSeloSoDepoisDaConferencia(): void
    {
        $dono = $this->entrar('dono')->enviar(self::DOCUMENTO, ['documento' => '11.222.333/0001-81']);
        $this->assertStringContainsString('CNPJ salvo', $dono->corpo);
        $this->assertSame('pendente', $this->verificacao());
        $perfil = "views/cliente/perfil_negocio.php?id=$this->negocio";
        $this->assertStringNotContainsString('selo-verificado', (new Navegador())->abrir($perfil)->corpo);

        $admin = $this->admin()->abrir('views/admin/index.php');
        $this->assertStringContainsString('EMPRESA &lt;b&gt;TESTE', $admin->corpo);
        $pedido = ['action' => 'aprovar', 'id' => $this->negocio, 'cnpj' => '11222333000181', 'nome' => 'Salão Central'];
        $admin->enviar(self::ADMIN, ['nome' => 'Nome antigo'] + $pedido);
        $this->assertSame('pendente', $this->verificacao(), 'O dono mudou o nome com a página aberta');
        $admin->enviar(self::ADMIN, $pedido);
        $this->assertSame('verificado', $this->verificacao());
        $this->assertStringContainsString('selo-verificado', (new Navegador())->abrir($perfil)->corpo);

        // Com outro nome, o selo sai ate conferir de novo
        $dono->enviar('views/painel_dono/processar_meu_negocio.php', ['nome_negocio' => 'Salão Famoso', 'endereco_texto' => 'Rua A, 1']);
        $this->assertSame('pendente', $this->verificacao());
        $this->assertStringNotContainsString('selo-verificado', (new Navegador())->abrir($perfil)->corpo);
    }

    public function testCnpjRecusadoTiraDaBusca(): void
    {
        Ambiente::$pdo->exec("UPDATE usuarios SET cpf_hash = NULL WHERE email = 'dono@example.com'");
        Ambiente::$pdo->exec("UPDATE negocios SET cnpj = '12ABC34501DE35', verificacao = 'pendente'");
        $this->assertTrue($this->naBusca());
        $this->admin()->enviar(self::ADMIN, ['action' => 'recusar', 'id' => $this->negocio, 'cnpj' => '12ABC34501DE35', 'nome' => 'Salão Central']);
        $this->assertSame('recusado', $this->verificacao());
        $this->assertFalse($this->naBusca());
    }

    public function testDenunciaESuspensao(): void
    {
        $denuncia = ['id_negocio' => $this->negocio, 'motivo' => 'falso', 'detalhes' => '<script>x</script>'];
        $cliente = $this->entrar('cliente')->enviar('controllers/processar_denuncia.php', $denuncia);
        $this->assertStringContainsString('Denúncia enviada', $cliente->corpo);
        $cliente->enviar('controllers/processar_denuncia.php', $denuncia);
        $this->entrar('ana')->enviar('controllers/processar_denuncia.php', $denuncia);
        $this->entrar('bruno')->enviar('controllers/processar_denuncia.php', ['motivo' => 'inventado'] + $denuncia);
        $this->assertEquals(1, $this->valor('SELECT COUNT(*) FROM denuncias'), 'Uma por pessoa, e a equipe não denuncia');
        $this->assertTrue($this->naBusca(), 'Só a denúncia não tira ninguém do ar');

        $marcado = $this->agendar('10:00');
        $admin = $this->admin()->abrir('views/admin/index.php');
        $this->assertStringContainsString('&lt;script&gt;x', $admin->corpo);
        $admin->enviar(self::ADMIN, ['action' => 'suspender', 'id' => $this->negocio]);

        $this->assertFalse($this->naBusca());
        $this->assertStringContainsString('não encontrado', $cliente->abrir("views/cliente/perfil_negocio.php?id=$this->negocio")->corpo);
        $this->assertFalse($cliente->enviar(self::AGENDA . '?action=processar', $this->reserva('14:00', $this->ana))->json()['sucesso']);
        $this->assertSame('confirmado', $this->agendamento($marcado)['status']);
        $this->assertStringContainsString('está suspenso', $this->entrar('dono')->corpo);

        $admin->enviar(self::ADMIN, ['action' => 'reativar', 'id' => $this->negocio]);
        $this->assertTrue($this->naBusca());
    }

    public function testAdministracaoSoParaQuemConfirmouOEmail(): void
    {
        $this->criarUsuario('Falsa Admin', 'admin');
        Ambiente::$pdo->exec("UPDATE usuarios SET email_confirmado_em = NULL WHERE email = 'admin@example.com'");
        foreach (['admin', 'dono', 'cliente'] as $apelido) {
            $navegador = $this->entrar($apelido);
            $this->assertSame(404, $navegador->abrir('views/admin/index.php')->status, $apelido);
            $this->assertSame(404, $navegador->enviar(self::ADMIN, ['action' => 'suspender', 'id' => $this->negocio])->status, $apelido);
        }
        $this->assertTrue($this->naBusca());
        Ambiente::$pdo->exec("UPDATE usuarios SET email_confirmado_em = NOW() WHERE email = 'admin@example.com'");
        $this->assertSame(200, $this->entrar('admin')->abrir('views/admin/index.php')->status);
    }
}
