<?php

// CPF ou CNPJ de quem cria um negocio. O calculo dos digitos so mostra que o numero existe, e a consulta
// publica do CNPJ so mostra que a empresa esta ativa. Nenhum dos dois prova que o documento e da pessoa:
// por isso o selo so sai para CNPJ, depois que o administrador confere (views/admin).

const CPF_REPETIDO = 'Este CPF já está em outra conta. Se ele é seu, fale com a gente pela página de contato.';

// So letras e numeros, em maiusculas.
function limpar_documento(string $documento): string
{
    return strtoupper(preg_replace('/[\s.\/-]/', '', $documento) ?? '');
}

// Digitos verificadores pelo modulo 11. Desde julho de 2026 os 12 primeiros podem ter letras,
// e cada uma vale o codigo ASCII menos 48 (A = 17). Os 2 ultimos sao sempre numeros.
function cnpj_valido(string $cnpj): bool
{
    if (!preg_match('/^[0-9A-Z]{12}\d{2}$/D', $cnpj) || preg_match('/^(.)\1+$/', $cnpj)) {
        return false;
    }
    foreach ([12, 13] as $tamanho) {
        $soma = 0;
        for ($i = 0; $i < $tamanho; $i++) {
            $soma += (ord($cnpj[$tamanho - 1 - $i]) - 48) * (2 + $i % 8);
        }
        $resto = $soma % 11;
        if ((int)$cnpj[$tamanho] !== ($resto < 2 ? 0 : 11 - $resto)) {
            return false;
        }
    }
    return true;
}

function formatar_cnpj(string $cnpj): string
{
    return vsprintf('%s.%s.%s/%s-%s', [substr($cnpj, 0, 2), substr($cnpj, 2, 3), substr($cnpj, 5, 3), substr($cnpj, 8, 4), substr($cnpj, 12)]);
}

// Consulta publica da BrasilAPI. Retorna ['ativa' => true, false ou null (nao deu para saber), 'dados' => [...]].
function consultar_cnpj(string $cnpj): array
{
    $contexto = stream_context_create(['http' => [
        'timeout' => 10, 'ignore_errors' => true, 'follow_location' => 0, 'header' => "Accept: application/json\r\nUser-Agent: Agiliza"
    ]]);
    $resposta = @file_get_contents(env('CNPJ_API_URL', 'https://brasilapi.com.br/api/cnpj/v1/') . $cnpj, false, $contexto);
    $status = preg_match('~^HTTP/\S+ (\d{3})~', $http_response_header[0] ?? '', $partes) ? (int)$partes[1] : 0;
    $empresa = is_string($resposta) ? json_decode($resposta, true) : null;
    if ($status !== 200 || !is_array($empresa) || !isset($empresa['descricao_situacao_cadastral'])) {
        // Empresa recem-aberta pode demorar a entrar na consulta, entao isto nao recusa ninguem
        return ['ativa' => null, 'dados' => ['consulta' => $status === 404 ? 'CNPJ não encontrado na consulta' : 'A consulta não respondeu']];
    }

    $texto = fn(string $campo) => is_scalar($empresa[$campo] ?? null) ? mb_substr(trim((string)$empresa[$campo]), 0, 200) : '';
    $socios = array_filter(array_map(
        fn($socio) => is_string($socio['nome_socio'] ?? null) ? $socio['nome_socio'] : '',
        array_slice(is_array($empresa['qsa'] ?? null) ? $empresa['qsa'] : [], 0, 10)
    ));
    // So o que ajuda a conferir
    return ['ativa' => $texto('descricao_situacao_cadastral') === 'ATIVA', 'dados' => array_filter([
        'consulta' => 'Situação: ' . $texto('descricao_situacao_cadastral'),
        'razao_social' => $texto('razao_social'),
        'nome_fantasia' => $texto('nome_fantasia'),
        'socios' => implode(', ', $socios),
        'telefone' => $texto('ddd_telefone_1'),
        'endereco' => implode(', ', array_filter([$texto('logradouro'), $texto('numero'), $texto('bairro'), $texto('municipio'), $texto('uf')])),
    ])];
}

function cpf_valido(string $cpf): bool
{
    if (!preg_match('/^\d{11}$/D', $cpf) || preg_match('/^(\d)\1+$/', $cpf)) {
        return false;
    }
    foreach ([9, 10] as $tamanho) {
        $soma = 0;
        for ($i = 0; $i < $tamanho; $i++) {
            $soma += (int)$cpf[$i] * ($tamanho + 1 - $i);
        }
        if ((int)$cpf[$tamanho] !== $soma * 10 % 11 % 10) {
            return false;
        }
    }
    return true;
}

// Confere o CPF ou CNPJ digitado pelo dono. Retorna ['erro' => ...] ou o que salvar_documento() precisa.
function conferir_documento(PDO $pdo, int $id_usuario, string $texto): array
{
    $documento = limpar_documento($texto);
    if (strlen($documento) === 11) {
        if (!cpf_valido($documento)) {
            return ['erro' => 'Este CPF não é válido. Confira os números.'];
        }
        if (strlen(env('APP_KEY')) < 32) {
            error_log('Agiliza: preencha APP_KEY no .env para aceitar CPF.');
            return ['erro' => 'O cadastro com CPF está indisponível no momento. Tente mais tarde ou use um CNPJ.'];
        }
        // O numero nao e guardado: o codigo so permite saber se o mesmo CPF aparece em outra conta
        $hash = hash_hmac('sha256', $documento, env('APP_KEY'));
        $stmt = $pdo->prepare('SELECT 1 FROM usuarios WHERE cpf_hash = :hash AND id <> :id');
        $stmt->execute(['hash' => $hash, 'id' => $id_usuario]);
        return $stmt->fetchColumn()
            ? ['erro' => CPF_REPETIDO]
            : ['cpf_hash' => $hash, 'cpf_mascara' => '***.' . substr($documento, 3, 3) . '.' . substr($documento, 6, 3) . '-**'];
    }

    if (!cnpj_valido($documento)) {
        return ['erro' => 'Digite um CPF ou CNPJ válido.'];
    }
    $stmt = $pdo->prepare(
        "SELECT 1 FROM negocios WHERE cnpj = :cnpj AND verificacao = 'verificado' AND encerrado_em IS NULL AND id_dono <> :id"
    );
    $stmt->execute(['cnpj' => $documento, 'id' => $id_usuario]);
    if ($stmt->fetchColumn()) {
        return ['erro' => 'Este CNPJ já foi verificado em outra conta. Se ele é seu, fale com a gente pela página de contato.'];
    }
    $consulta = consultar_cnpj($documento);
    return $consulta['ativa'] === false
        ? ['erro' => 'Este CNPJ não está ativo na Receita Federal.']
        : ['cnpj' => $documento, 'dados' => $consulta['dados']];
}

// CPF fica na conta do dono; CNPJ fica no negocio e entra na fila de conferencia do selo.
function salvar_documento(PDO $pdo, int $id_usuario, int $id_negocio, array $documento): void
{
    if (isset($documento['cpf_hash'])) {
        $pdo->prepare('UPDATE usuarios SET cpf_hash = :hash, cpf_mascara = :mascara WHERE id = :id')
            ->execute(['hash' => $documento['cpf_hash'], 'mascara' => $documento['cpf_mascara'], 'id' => $id_usuario]);
        return;
    }
    $pdo->prepare(
        "UPDATE negocios SET cnpj = :cnpj, cnpj_dados = :dados, verificacao = 'pendente', verificacao_em = NOW()
         WHERE id = :id AND encerrado_em IS NULL"
    )->execute([
        'cnpj' => $documento['cnpj'],
        'dados' => json_encode($documento['dados'], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
        'id' => $id_negocio
    ]);
}

// Dois envios do mesmo CPF ao mesmo tempo: o banco aceita um so
function erro_ao_salvar_documento(PDOException $e): string
{
    return ($e->errorInfo[1] ?? 0) == 1062 ? CPF_REPETIDO : mensagem_erro($e);
}
