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
