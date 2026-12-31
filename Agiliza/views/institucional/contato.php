<?php
$titulo = 'Contato';
require __DIR__ . '/topo.php';
?>
        <h2>Dúvida sobre um horário marcado</h2>
        <p>Fale direto com o profissional: abra <a href="<?= BASE_URL ?>/views/cliente/meus_agendamentos.php">Meus Agendamentos</a> e toque em Chat. Lá você também pode cancelar.</p>

        <h2>Esqueceu a senha</h2>
        <p>Crie uma nova em <a href="<?= BASE_URL ?>/views/login/esqueci_senha.php">Recuperar senha</a>.</p>

        <h2>Quer excluir a conta</h2>
        <p>Faça isso em <a href="excluir_conta.php">Excluir conta</a>. É preciso entrar com a sua senha.</p>

        <h2>Falar com o Agiliza</h2>
        <?php if ($email_contato !== ''): ?>
            <p>Para problemas no site, sugestões ou pedidos sobre os seus dados, escreva para <a href="mailto:<?= htmlspecialchars($email_contato) ?>"><?= htmlspecialchars($email_contato) ?></a>.</p>
            <p>Para pedidos sobre a conta, escreva do mesmo e-mail que você usa no Agiliza. Nunca envie a sua senha.</p>
        <?php else: ?>
            <p>Nosso e-mail de atendimento ainda não está disponível. Volte a esta página em breve.</p>
        <?php endif; ?>
<?php require __DIR__ . '/fim.php'; ?>
