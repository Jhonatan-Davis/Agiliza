<?php
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';
require_once APP_ROOT . '/config/negocio.php';
require_once APP_ROOT . '/config/documento.php';

if (!usuario_e_admin($pdo)) {
    http_response_code(404); // Nao conta para ninguem que a pagina existe
    exit('Página não encontrada.');
}

try {
    $pedidos = $pdo->query(
        "SELECT n.id, n.nome_negocio, n.endereco_texto, n.cnpj, n.cnpj_dados, n.verificacao_em,
                u.nome AS dono, u.email, u.telefone, u.cpf_mascara,
                (SELECT COUNT(*) FROM negocios o WHERE o.cnpj = n.cnpj AND o.id <> n.id AND o.encerrado_em IS NULL) AS repetidos
         FROM negocios n JOIN usuarios u ON u.id = n.id_dono
         WHERE n.verificacao = 'pendente' AND n.encerrado_em IS NULL ORDER BY n.verificacao_em"
    )->fetchAll(PDO::FETCH_ASSOC);
    $denuncias = $pdo->query(
        'SELECT d.id_negocio, n.nome_negocio, d.motivo, d.detalhes, d.criado_em
         FROM denuncias d JOIN negocios n ON n.id = d.id_negocio
         WHERE d.resolvida_em IS NULL AND n.encerrado_em IS NULL AND n.suspenso_em IS NULL ORDER BY d.criado_em'
    )->fetchAll(PDO::FETCH_ASSOC);
    $suspensos = $pdo->query(
        'SELECT id, nome_negocio, suspenso_em FROM negocios WHERE suspenso_em IS NOT NULL AND encerrado_em IS NULL ORDER BY suspenso_em DESC'
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    exit(mensagem_erro($e));
}
$por_negocio = [];
foreach ($denuncias as $denuncia) {
    $por_negocio[$denuncia['id_negocio']][] = $denuncia;
}

$e = fn($texto) => htmlspecialchars((string)$texto);
$acao = BASE_URL . '/controllers/processar_admin.php';
$perfil = fn($id) => BASE_URL . '/views/cliente/perfil_negocio.php?id=' . (int)$id;
$aviso = $_SESSION['aviso_admin'] ?? '';
unset($_SESSION['aviso_admin']);

$titulo = 'Administração';
require APP_ROOT . '/views/institucional/topo.php';
?>
        <?php if ($aviso): ?>
            <p class="aviso-email" role="status"><?= $e($aviso) ?></p>
        <?php endif; ?>

        <h2>Denúncias (<?= count($denuncias) ?>)</h2>
        <?php if (!$por_negocio): ?>
            <p>Nenhuma denúncia para conferir.</p>
        <?php endif; ?>
        <?php foreach ($por_negocio as $id => $lista): ?>
            <section class="admin-item">
                <h3><a href="<?= $perfil($id) ?>"><?= $e($lista[0]['nome_negocio']) ?></a></h3>
                <ul>
                    <?php foreach ($lista as $denuncia): ?>
                        <li><?= date('d/m/Y', strtotime($denuncia['criado_em'])) ?>: <?= $e(MOTIVOS_DENUNCIA[$denuncia['motivo']] ?? $denuncia['motivo']) ?><?= $denuncia['detalhes'] !== '' ? '. "' . $e($denuncia['detalhes']) . '"' : '' ?></li>
                    <?php endforeach; ?>
                </ul>
                <div class="acoes-exclusao">
                    <?= botao_post($acao, ['action' => 'suspender', 'id' => $id], 'admin-recusar', 'Suspender negócio', 'Suspender? Ele sai da busca e para de receber agendamentos.', 'Suspender negócio') ?>
                    <?= botao_post($acao, ['action' => 'arquivar', 'id' => $id], 'admin-botao', 'Arquivar denúncias', 'Arquivar sem suspender o negócio?', 'Arquivar denúncias') ?>
                </div>
            </section>
        <?php endforeach; ?>

        <h2>CNPJ para conferir (<?= count($pedidos) ?>)</h2>
        <p>Para ter certeza de que a pessoa é a dona, ligue para o telefone <strong>da empresa</strong> e pergunte pelo responsável. Um nome igual não basta: ele é público, e qualquer um pode se cadastrar com ele.</p>
        <?php foreach ($pedidos as $pedido): ?>
            <?php $dados = json_decode((string)$pedido['cnpj_dados'], true) ?: []; ?>
            <section class="admin-item">
                <h3><a href="<?= $perfil($pedido['id']) ?>"><?= $e($pedido['nome_negocio']) ?></a></h3>
                <?php if ($pedido['repetidos']): ?>
                    <p class="aviso-exclusao">Outro negócio do site informou este mesmo CNPJ.</p>
                <?php endif; ?>
                <div class="admin-comparar">
                    <div>
                        <h4>Informado no Agiliza</h4>
                        <p><?= $e($pedido['dono']) ?><br><?= $e($pedido['email']) ?><br><?= $e($pedido['telefone']) ?><br><?= $pedido['cpf_mascara'] ? 'CPF ' . $e($pedido['cpf_mascara']) . '<br>' : '' ?><?= $e($pedido['endereco_texto']) ?></p>
                    </div>
                    <div>
                        <h4>CNPJ <?= $e(formatar_cnpj($pedido['cnpj'])) ?></h4>
                        <p>
                            <?php foreach (['consulta' => '', 'razao_social' => 'Razão social: ', 'nome_fantasia' => 'Nome fantasia: ',
                                'socios' => 'Sócios: ', 'telefone' => 'Telefone: ', 'endereco' => 'Endereço: '] as $campo => $rotulo): ?>
                                <?= isset($dados[$campo]) ? $rotulo . $e($dados[$campo]) . '<br>' : '' ?>
                            <?php endforeach; ?>
                            <a href="https://solucoes.receita.fazenda.gov.br/servicos/cnpjreva/cnpjreva_solicitacao.asp" target="_blank" rel="noopener">Consultar na Receita Federal</a>
                        </p>
                    </div>
                </div>
                <?php $campos = ['id' => $pedido['id'], 'cnpj' => $pedido['cnpj'], 'nome' => $pedido['nome_negocio']]; ?>
                <div class="acoes-exclusao">
                    <?= botao_post($acao, ['action' => 'aprovar'] + $campos, 'admin-botao', 'Dar o selo', 'Você confirmou que a pessoa é responsável pela empresa?', 'Dar o selo') ?>
                    <?= botao_post($acao, ['action' => 'recusar'] + $campos, 'admin-recusar', 'Recusar', 'Recusar este pedido?', 'Recusar') ?>
                </div>
            </section>
        <?php endforeach; ?>
        <?php if (!$pedidos): ?>
            <p>Nenhum pedido no momento.</p>
        <?php endif; ?>

        <?php if ($suspensos): ?>
            <h2>Negócios suspensos (<?= count($suspensos) ?>)</h2>
            <?php foreach ($suspensos as $negocio): ?>
                <section class="admin-item">
                    <h3><a href="<?= $perfil($negocio['id']) ?>"><?= $e($negocio['nome_negocio']) ?></a></h3>
                    <p>Suspenso em <?= date('d/m/Y', strtotime($negocio['suspenso_em'])) ?>.</p>
                    <div class="acoes-exclusao">
                        <?= botao_post($acao, ['action' => 'reativar', 'id' => $negocio['id']], 'admin-botao', 'Reativar', 'Colocar o negócio no ar de novo?', 'Reativar') ?>
                    </div>
                </section>
            <?php endforeach; ?>
        <?php endif; ?>
<?php require APP_ROOT . '/views/institucional/fim.php'; ?>
