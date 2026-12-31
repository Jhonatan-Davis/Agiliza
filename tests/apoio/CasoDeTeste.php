<?php

use PHPUnit\Framework\TestCase;

// Base dos testes que usam o site: cada teste comeca com um negocio pronto e sem agendamentos.
abstract class CasoDeTeste extends TestCase
{
    protected const AGENDA = 'controllers/AgendamentoController.php';

    protected int $dono;
    protected int $ana;    // Profissional
    protected int $bruno;  // Profissional
    protected int $cliente;
    protected int $negocio;
    protected int $servico; // 60 minutos, R$ 50
    protected string $dia;  // Uma segunda-feira futura; o negocio abre das 9h as 18h, menos no domingo

    protected function setUp(): void
    {
        Ambiente::apagarEmail();
        $pdo = Ambiente::$pdo;
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        // DELETE, e nao TRUNCATE: os ids altos precisam continuar (ver Ambiente)
        foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $tabela) {
            if (!in_array($tabela, ['categorias_negocio', 'tipos_negocio'], true)) {
                $pdo->exec("DELETE FROM $tabela");
            }
        }
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

        $this->dono = $this->criarUsuario('Diego Souza Dono', 'dono');
        $this->ana = $this->criarUsuario('Ana Lima', 'ana');
        $this->bruno = $this->criarUsuario('Bruno Reis', 'bruno');
        $this->cliente = $this->criarUsuario('Carla Dias', 'cliente');
        $this->negocio = $this->criarNegocio($this->dono, 'Salão Central');
        foreach ([$this->ana, $this->bruno] as $id) {
            $this->inserir('negocio_membros', ['id_usuario' => $id, 'id_negocio' => $this->negocio, 'funcao' => 'funcionario']);
        }
        $this->servico = $this->inserir('servicos', [
            'id_negocio' => $this->negocio, 'nome_servico' => 'Corte', 'preco' => 50, 'duracao_minutos' => 60
        ]);
        // O negocio comeca completo, entao aparece na busca
        for ($dia = 0; $dia < 7; $dia++) {
            $this->inserir('horarios_funcionamento', [
                'id_negocio' => $this->negocio, 'dia_semana' => $dia, 'aberto' => (int)($dia > 0),
                'hora_abertura_manha' => '09:00', 'hora_fechamento_tarde' => '18:00'
            ]);
        }
        $this->dia = date('Y-m-d', strtotime('monday +2 weeks'));
    }

    protected function inserir(string $tabela, array $dados): int
    {
        $colunas = array_keys($dados);
        Ambiente::$pdo->prepare(
            "INSERT INTO $tabela (" . implode(', ', $colunas) . ') VALUES (:' . implode(', :', $colunas) . ')'
        )->execute($dados);
        return (int)Ambiente::$pdo->lastInsertId();
    }

    protected function valor(string $sql, array $dados = []): mixed
    {
        $stmt = Ambiente::$pdo->prepare($sql);
        $stmt->execute($dados);
        return $stmt->fetchColumn();
    }

    protected function criarUsuario(string $nome, string $apelido): int
    {
        static $senha = null;
        $senha ??= password_hash(Ambiente::SENHA, PASSWORD_BCRYPT, ['cost' => 4]);
        return $this->inserir('usuarios', [
            'nome' => $nome, 'email' => "$apelido@example.com", 'senha' => $senha, 'telefone' => '(11) 99999-0000',
            'email_confirmado_em' => date('Y-m-d H:i:s'), 'cpf_hash' => hash('sha256', $apelido), 'cpf_mascara' => '***.000.000-**'
        ]);
    }

    protected function criarNegocio(int $dono, string $nome): int
    {
        $tipo = $this->valor('SELECT MIN(id) FROM tipos_negocio');
        $id = $this->inserir('negocios', [
            'id_dono' => $dono, 'nome_negocio' => $nome, 'id_tipo_negocio' => $tipo, 'endereco_texto' => 'Rua A, 1',
            'bloquear_feriados_auto' => 0 // Senao os testes falhariam quando $dia caisse em um feriado
        ]);
        $this->inserir('negocio_membros', ['id_usuario' => $dono, 'id_negocio' => $id, 'funcao' => 'dono']);
        return $id;
    }

    protected function agendar(string $hora, ?int $profissional = null, ?string $dia = null, string $status = 'confirmado'): int
    {
        $inicio = ($dia ?? $this->dia) . " $hora";
        return $this->inserir('agendamentos', [
            'id_negocio' => $this->negocio, 'id_cliente' => $this->cliente, 'id_funcionario' => $profissional ?? $this->ana,
            'id_servico' => $this->servico, 'preco' => 50, 'data_hora_inicio' => $inicio,
            'data_hora_fim' => date('Y-m-d H:i', strtotime("$inicio +60 minutes")), 'status' => $status
        ]);
    }

    protected function agendamento(int $id): array
    {
        $stmt = Ambiente::$pdo->prepare('SELECT * FROM agendamentos WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    protected function entrar(string $apelido, string $senha = Ambiente::SENHA): Navegador
    {
        $navegador = new Navegador();
        return $navegador->enviar('views/login/processar_login.php', ['email' => "$apelido@example.com", 'senha' => $senha]);
    }

    // Dados do pedido que o cliente envia no ultimo passo do agendamento.
    protected function reserva(string $hora, int $profissional, ?string $dia = null): array
    {
        return [
            'id_negocio' => $this->negocio, 'id_servico' => $this->servico, 'id_funcionario' => $profissional,
            'data_hora_inicio' => ($dia ?? $this->dia) . " $hora"
        ];
    }
}
