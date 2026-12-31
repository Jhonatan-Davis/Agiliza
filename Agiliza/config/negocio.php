<?php

// O que um negocio precisa ter para aparecer na busca. Unico lugar com esta regra:
// a busca e a lista de pendencias do painel usam as mesmas condicoes. Em SQL, com o negocio como "n".
function condicoes_para_aparecer(): array
{
    require_once APP_ROOT . '/config/confirmacao.php';
    $condicoes = [
        'endereco' => "TRIM(COALESCE(n.endereco_texto, '')) <> ''",
        'servico' => 'EXISTS (SELECT 1 FROM servicos s WHERE s.id_negocio = n.id AND s.ativo = 1)',
        'horario' => 'EXISTS (SELECT 1 FROM horarios_funcionamento h WHERE h.id_negocio = n.id AND h.aberto = 1)',
        'equipe' => "EXISTS (SELECT 1 FROM negocio_membros e WHERE e.id_negocio = n.id AND e.funcao = 'funcionario')",
    ];
    // CNPJ recusado na conferencia nao conta
    $condicoes['documento'] = "((n.cnpj IS NOT NULL AND n.verificacao <> 'recusado')
        OR EXISTS (SELECT 1 FROM usuarios c WHERE c.id = n.id_dono AND c.cpf_hash IS NOT NULL))";
    if (confirmacao_disponivel()) {
        $condicoes['email'] = 'EXISTS (SELECT 1 FROM usuarios d WHERE d.id = n.id_dono AND d.email_confirmado_em IS NOT NULL)';
    }
    return $condicoes;
}

function sql_negocio_na_busca(): string
{
    return 'n.encerrado_em IS NULL AND n.suspenso_em IS NULL AND ' . implode(' AND ', condicoes_para_aparecer());
}

// O que ainda falta neste negocio. Retorna as chaves de condicoes_para_aparecer().
function pendencias_do_negocio(PDO $pdo, int $id_negocio): array
{
    $colunas = [];
    foreach (condicoes_para_aparecer() as $chave => $condicao) {
        $colunas[] = "$condicao AS $chave";
    }
    $stmt = $pdo->prepare('SELECT ' . implode(', ', $colunas) . ' FROM negocios n WHERE n.id = :id');
    $stmt->execute(['id' => $id_negocio]);
    return array_keys(array_filter($stmt->fetch(PDO::FETCH_ASSOC) ?: [], fn($pronto) => !$pronto));
}

// O que o dono precisa preencher antes de editar o negocio, na ordem dos passos do pop-up.
// O e-mail fica de fora: ele depende de uma mensagem chegar, e nao de preencher um campo.
function pendencias_obrigatorias(PDO $pdo, int $id_negocio): array
{
    return array_values(array_intersect(
        ['documento', 'endereco', 'servico', 'horario', 'equipe'], pendencias_do_negocio($pdo, $id_negocio)
    ));
}

// Lista do que falta, com o link de cada passo. Fica no painel e nas telas onde se resolve cada item,
// para o dono seguir ate o fim sem voltar ao inicio. Quando o ultimo termina, avisa uma vez.
function mostrar_pendencias(PDO $pdo, int $id_negocio): void
{
    $faltam = pendencias_do_negocio($pdo, $id_negocio);
    if (!$faltam) {
        if (!empty($_SESSION['tinha_pendencias'])) {
            unset($_SESSION['tinha_pendencias']);
            echo '<div class="aviso-painel" role="status"><strong>Pronto! Seu negócio já aparece na busca.</strong></div>';
        }
        return;
    }
    $_SESSION['tinha_pendencias'] = true;

    $passos = [
        'documento' => ['Informar seu CPF ou o CNPJ', 'meu_negocio.php'],
        'endereco' => ['Informar o endereço', 'meu_negocio.php'],
        'servico' => ['Cadastrar um serviço', 'meus_servicos.php'],
        'horario' => ['Definir os horários de atendimento', 'meus_horarios.php'],
        'equipe' => ['Adicionar um profissional, ou você mesmo', 'minha_equipe.php'],
        'email' => ['Confirmar seu e-mail', null], // O botao de reenviar fica no aviso do inicio do painel
    ];
    $aqui = basename($_SERVER['SCRIPT_NAME']);
    echo '<div class="aviso-painel pendencias"><strong>Seu negócio ainda não aparece na busca. Falta:</strong><ul>';
    foreach (array_intersect_key($passos, array_flip($faltam)) as [$texto, $destino]) {
        $nesta_tela = $destino !== null && strtok($destino, '#') === $aqui;
        echo '<li>' . match (true) {
            $nesta_tela => "<strong>$texto</strong> (nesta tela)",
            $destino !== null => "<a href=\"$destino\">$texto</a>",
            $aqui !== 'index.php' => "<a href=\"index.php\">$texto</a>",
            default => $texto,
        } . '</li>';
    }
    echo '</ul></div>';
}

// Confere os dados do negocio. Retorna a mensagem de erro, ou null se estiver tudo certo.
function erro_do_negocio(string $nome, string $endereco, string $referencia): ?string
{
    if (mb_strlen($nome) < 2 || mb_strlen($nome) > 180 || !preg_match('/\p{L}/u', $nome)) {
        return 'Digite o nome do negócio, com 2 a 180 letras.';
    }
    if (mb_strlen($endereco) < 5 || mb_strlen($endereco) > 255) {
        return 'Digite o endereço completo, com no máximo 255 letras.';
    }
    return mb_strlen($referencia) > 255 ? 'O ponto de referência pode ter no máximo 255 letras.' : null;
}

function selo_verificado(array $negocio): string
{
    return ($negocio['verificacao'] ?? null) === 'verificado'
        ? '<span class="selo-verificado" title="O Agiliza conferiu o CNPJ com o responsável"><i class="fas fa-check-circle" aria-hidden="true"></i> Negócio verificado</span>'
        : '';
}

const MOTIVOS_DENUNCIA = [
    'falso' => 'O negócio não existe ou é falso',
    'outra_pessoa' => 'Está usando o nome de outro negócio',
    'dados' => 'Endereço, preço ou serviço errado',
    'conduta' => 'Ofensa, golpe ou conduta inadequada',
    'outro' => 'Outro motivo',
];
