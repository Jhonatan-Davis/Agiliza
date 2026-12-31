<?php

// Excluir a conta apaga os dados pessoais. Os agendamentos continuam no historico e no
// faturamento dos negocios, ligados a um usuario sem nome, e-mail, telefone nem foto.

// O que vai acontecer, para mostrar antes de confirmar.
function resumo_da_exclusao(PDO $pdo, int $id): array
{
    $contar = function (string $sql) use ($pdo, $id): int {
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['id' => $id]);
        return (int)$stmt->fetchColumn();
    };
    $stmt = $pdo->prepare('SELECT nome_negocio FROM negocios WHERE id_dono = :id AND encerrado_em IS NULL ORDER BY id');
    $stmt->execute(['id' => $id]);

    $futuros = "SELECT COUNT(*) FROM agendamentos a JOIN negocios n ON n.id = a.id_negocio
                WHERE a.status = 'confirmado' AND a.data_hora_inicio > NOW()";
    return [
        'negocios' => $stmt->fetchAll(PDO::FETCH_COLUMN),
        'como_cliente' => $contar("$futuros AND a.id_cliente = :id"),
        'nos_negocios' => $contar("$futuros AND n.id_dono = :id"),
        'como_profissional' => $contar("$futuros AND a.id_funcionario = :id AND n.id_dono <> a.id_funcionario"),
    ];
}

// Exclui a conta e encerra os negocios dela. Retorna os e-mails a enviar e as vagas que abriram.
function excluir_conta(PDO $pdo, int $id): array
{
    $rodar = function (string $sql, array $dados = []) use ($pdo): PDOStatement {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($dados);
        return $stmt;
    };
    $eu = ['id' => $id];
    $emails = [];
    $vagas = [];
    $fotos = [];
    $e = fn($texto) => htmlspecialchars((string)$texto);

    $pdo->beginTransaction();
    try {
        // Trava os negocios envolvidos na mesma ordem que uma reserva: primeiro o negocio, depois o usuario
        $rodar(
            'SELECT id FROM negocios WHERE id_dono = :id
                OR id IN (SELECT id_negocio FROM agendamentos WHERE id_cliente = :id2 OR id_funcionario = :id3)
             ORDER BY id FOR UPDATE',
            ['id' => $id, 'id2' => $id, 'id3' => $id]
        )->fetchAll();
        $usuario = $rodar(
            'SELECT nome, email FROM usuarios WHERE id = :id AND excluido_em IS NULL FOR UPDATE', $eu
        )->fetch(PDO::FETCH_ASSOC);
        if (!$usuario) {
            throw new RuntimeException('Esta conta já foi excluída.');
        }

        // 1. Negocios da pessoa: cancela o que estava marcado, avisa os clientes e tira do ar
        $negocios = $rodar('SELECT id, nome_negocio FROM negocios WHERE id_dono = :id AND encerrado_em IS NULL', $eu)
            ->fetchAll(PDO::FETCH_KEY_PAIR);
        foreach ($negocios as $id_negocio => $nome_negocio) {
            $neg = ['negocio' => $id_negocio];
            $marcados = $rodar(
                "SELECT c.email, a.data_hora_inicio FROM agendamentos a JOIN usuarios c ON c.id = a.id_cliente
                 WHERE a.id_negocio = :negocio AND a.status = 'confirmado' AND a.data_hora_inicio > NOW() AND c.id <> :id",
                $neg + $eu
            );
            foreach ($marcados->fetchAll(PDO::FETCH_ASSOC) as $marcado) {
                $emails[] = [$marcado['email'], 'Agendamento cancelado',
                    '<p>Seu horário de ' . date('d/m/Y H:i', strtotime($marcado['data_hora_inicio'])) . ' em ' .
                    $e($nome_negocio) . ' foi cancelado, porque o negócio saiu do Agiliza.</p>'];
            }
            $equipe = $rodar(
                'SELECT DISTINCT u.email FROM negocio_membros m JOIN usuarios u ON u.id = m.id_usuario
                 WHERE m.id_negocio = :negocio AND u.id <> :id',
                $neg + $eu
            );
            foreach ($equipe->fetchAll(PDO::FETCH_COLUMN) as $email) {
                $emails[] = [$email, 'Negócio encerrado no Agiliza',
                    '<p>' . $e($nome_negocio) . ' saiu do Agiliza, e os horários futuros foram cancelados. Sua conta continua ativa.</p>'];
            }

            $rodar(
                "UPDATE agendamentos SET status = 'cancelado', aviso_em = NOW(), aviso_lido = 0,
                        aviso_cliente = 'Cancelado, porque o negócio saiu do Agiliza.'
                 WHERE id_negocio = :negocio AND status = 'confirmado' AND data_hora_inicio > NOW()",
                $neg
            );
            $fotos = array_merge($fotos, $rodar('SELECT url_imagem FROM portfolio_fotos WHERE id_negocio = :negocio', $neg)
                ->fetchAll(PDO::FETCH_COLUMN));
            foreach (['negocio_membros', 'convites_equipe', 'horarios_funcionamento', 'feriados_personalizados',
                'horarios_bloqueados', 'portfolio_fotos', 'favoritos', 'lista_espera', 'despesas', 'anotacoes_clientes'] as $tabela) {
                $rodar("DELETE FROM $tabela WHERE id_negocio = :negocio", $neg);
            }
            $rodar('UPDATE servicos SET ativo = 0 WHERE id_negocio = :negocio', $neg);
            $rodar(
                'UPDATE negocios SET encerrado_em = NOW(), endereco_texto = NULL, ponto_referencia = NULL, latitude = NULL,
                        longitude = NULL, foto_perfil_url = NULL, capa_url = NULL, link_maps = NULL,
                        whatsapp = NULL, instagram = NULL, facebook = NULL,
                        cnpj = NULL, cnpj_dados = NULL, verificacao = NULL, verificacao_em = NULL
                 WHERE id = :negocio',
                $neg
            );
        }

        // 2. Como cliente: cancela os horarios futuros e abre as vagas
        $vagas = $rodar(
            "SELECT a.id, a.id_negocio, a.id_funcionario, a.data_hora_inicio, f.email
             FROM agendamentos a JOIN usuarios f ON f.id = a.id_funcionario
             WHERE a.id_cliente = :id AND a.status = 'confirmado' AND a.data_hora_inicio > NOW()",
            $eu
        )->fetchAll(PDO::FETCH_ASSOC);
        foreach ($vagas as $vaga) {
            if ($vaga['id_funcionario'] != $id) {
                $emails[] = [$vaga['email'], 'Cancelamento de agendamento',
                    '<p>O agendamento de ' . $e(nome_curto($usuario['nome'])) . ' em ' .
                    date('d/m/Y H:i', strtotime($vaga['data_hora_inicio'])) . ' foi cancelado, porque o cliente excluiu a conta.</p>'];
            }
        }
        $rodar(
            "UPDATE agendamentos SET status = 'cancelado'
             WHERE id_cliente = :id AND status = 'confirmado' AND data_hora_inicio > NOW()", $eu
        );
        $rodar('UPDATE agendamentos SET aviso_cliente = NULL WHERE id_cliente = :id', $eu);

        // 3. Como profissional de outro negocio: os horarios ficam para o dono remarcar ou cancelar
        $pendentes = $rodar(
            "SELECT d.email, COUNT(*) AS total FROM agendamentos a
             JOIN negocios n ON n.id = a.id_negocio JOIN usuarios d ON d.id = n.id_dono
             WHERE a.id_funcionario = :id AND a.status = 'confirmado' AND a.data_hora_inicio > NOW()
             GROUP BY n.id, d.email",
            $eu
        );
        foreach ($pendentes->fetchAll(PDO::FETCH_ASSOC) as $dono) {
            $emails[] = [$dono['email'], 'Um profissional saiu da sua equipe',
                '<p>' . $e(nome_curto($usuario['nome'])) . ' excluiu a conta no Agiliza. Horários futuros que precisam de outro profissional: ' .
                (int)$dono['total'] . '. Abra a Agenda Completa para remarcar ou cancelar.</p>'];
        }

        // 4. Dados pessoais. Os avisos de remarcacao citam o nome do profissional anterior
        $rodar(
            "UPDATE agendamentos SET aviso_cliente = REPLACE(aviso_cliente, :trecho, ' com outro profissional.')
             WHERE aviso_cliente IS NOT NULL AND id_negocio IN (
                 SELECT id_negocio FROM negocio_membros WHERE id_usuario = :id)",
            ['trecho' => ' com ' . nome_curto($usuario['nome']) . '.', 'id' => $id]
        );
        foreach (['chat_mensagens' => 'id_remetente', 'avaliacoes' => 'id_cliente', 'favoritos' => 'id_cliente',
            'anotacoes_clientes' => 'id_cliente', 'convites_equipe' => 'id_usuario', 'negocio_membros' => 'id_usuario',
            'horarios_bloqueados' => 'id_funcionario', 'portfolio_fotos' => 'id_funcionario',
            'denuncias' => 'id_usuario', 'recuperacoes_senha' => 'id_usuario'] as $tabela => $coluna) {
            $rodar("DELETE FROM $tabela WHERE $coluna = :id", $eu);
        }
        $rodar('DELETE FROM lista_espera WHERE id_cliente = :id OR id_funcionario = :id2', ['id' => $id, 'id2' => $id]);
        $rodar('DELETE FROM tentativas_login WHERE email = :email', ['email' => $usuario['email']]);
        $rodar('DELETE FROM recuperacoes_senha WHERE email = :email', ['email' => $usuario['email']]);

        // A senha aleatoria impede o login e derruba as outras sessoes (ver acesso.php)
        $rodar(
            "UPDATE usuarios SET nome = 'Conta excluída', email = :email, senha = :senha, telefone = '',
                    foto_perfil_url = NULL, excluido_em = NOW(),
                    email_confirmado_em = NULL, email_token_hash = NULL, cpf_hash = NULL, cpf_mascara = NULL
             WHERE id = :id",
            ['email' => "conta-excluida-$id@invalid", 'senha' => password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT), 'id' => $id]
        );
        $pdo->commit();
    } catch (Throwable $erro) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $erro;
    }

    // So depois de confirmar no banco: arquivo apagado nao volta
    apagar_fotos($id, array_keys($negocios), $fotos);

    $emails[] = [$usuario['email'], 'Sua conta no Agiliza foi excluída',
        '<p>Sua conta foi excluída, como você pediu. Se quiser voltar, é só criar uma nova.</p>'];
    return ['emails' => $emails, 'vagas' => $vagas];
}

// O nome do arquivo comeca com o tipo e o id, entao isto alcanca tambem as fotos antigas, ja trocadas.
function apagar_fotos(int $id_usuario, array $ids_negocios, array $urls): void
{
    $pasta = APP_ROOT . '/public/uploads/';
    $prefixos = ["user_{$id_usuario}_", "func_{$id_usuario}_"];
    foreach ($ids_negocios as $id) {
        array_push($prefixos, "perfil_{$id}_", "capa_{$id}_");
    }
    foreach (scandir($pasta) ?: [] as $arquivo) {
        foreach ($prefixos as $prefixo) {
            if (str_starts_with($arquivo, $prefixo)) {
                @unlink($pasta . $arquivo);
            }
        }
    }
    foreach ($urls as $url) {
        $arquivo = basename($url);
        if (str_starts_with($arquivo, 'func_') && is_file($pasta . $arquivo)) {
            @unlink($pasta . $arquivo);
        }
    }
}
