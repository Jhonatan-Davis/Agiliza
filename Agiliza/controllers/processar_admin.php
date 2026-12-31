<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_once APP_ROOT . '/config/mail.php';

if (!usuario_e_admin($pdo) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(404);
    exit('Página não encontrada.');
}

$id = (int)($_POST['id'] ?? 0);
$action = $_POST['action'] ?? '';
$mudar = function (string $sql, array $dados = []) use ($pdo, $id): bool {
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['id' => $id] + $dados);
    return $stmt->rowCount() > 0;
};
$feito = false;
$email = null; // [assunto, texto] para o dono

try {
    if ($action === 'aprovar' || $action === 'recusar') {
        // Confere CNPJ e nome: se o dono trocou algum depois que a pagina abriu, nada muda
        $feito = $mudar(
            "UPDATE negocios SET verificacao = :nova, verificacao_em = NOW(), cnpj_dados = NULL
             WHERE id = :id AND verificacao = 'pendente' AND cnpj = :cnpj AND nome_negocio = :nome",
            ['nova' => $action === 'aprovar' ? 'verificado' : 'recusado',
                'cnpj' => (string)($_POST['cnpj'] ?? ''), 'nome' => (string)($_POST['nome'] ?? '')]
        );
        $email = $action === 'aprovar'
            ? ['Seu negócio foi verificado', 'Conferimos o CNPJ, e o selo de negócio verificado já aparece no seu perfil.']
            : ['Não conseguimos verificar seu negócio', 'Não foi possível confirmar o CNPJ. Confira o número e envie de novo em Meu Negócio, ou informe seu CPF. Sem um documento aceito, o negócio não aparece na busca.'];
    } elseif ($action === 'suspender') {
        $feito = $mudar('UPDATE negocios SET suspenso_em = NOW() WHERE id = :id AND suspenso_em IS NULL AND encerrado_em IS NULL');
        $email = ['Seu negócio foi suspenso', 'Seu negócio saiu da busca e não recebe novos agendamentos, por causa de denúncias. Os horários já marcados continuam. Se for um engano, responda pela página de contato do site.'];
    } elseif ($action === 'reativar') {
        $feito = $mudar('UPDATE negocios SET suspenso_em = NULL WHERE id = :id AND suspenso_em IS NOT NULL');
        $email = ['Seu negócio está no ar de novo', 'A suspensão terminou, e seu negócio volta a receber agendamentos.'];
    }
    if ($action === 'arquivar' || ($action === 'suspender' && $feito)) {
        $arquivadas = $mudar('UPDATE denuncias SET resolvida_em = NOW() WHERE id_negocio = :id AND resolvida_em IS NULL');
        $feito = $feito || $arquivadas;
    }
    $_SESSION['aviso_admin'] = $feito ? 'Pronto, alteração salva.' : 'Nada mudou: este item já foi resolvido ou alterado pelo dono.';

    $stmt = $pdo->prepare('SELECT u.email FROM negocios n JOIN usuarios u ON u.id = n.id_dono WHERE n.id = :id');
    $stmt->execute(['id' => $id]);
    $dono = $stmt->fetchColumn();
} catch (PDOException $e) {
    $_SESSION['aviso_admin'] = mensagem_erro($e);
    $feito = false;
}

redirecionar_e_continuar(BASE_URL . '/views/admin/index.php');
if ($feito && $email && $dono) {
    enviar_email($dono, $email[0], '<p>' . $email[1] . '</p>');
}
