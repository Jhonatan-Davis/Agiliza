<?php
// Pop-up de Meu Negocio: um passo por vez, ate o negocio poder aparecer na busca. Nao fecha antes disso.
// Pedaco de meu_negocio.php: usa $faltam e $negocio de la.
if (empty($faltam)) {
    die("Acesso negado.");
}
$total = 5;
$passo = $faltam[0];
$numero = $total - count($faltam) + 1;
$completar = $_SESSION['completar'] ?? null;
unset($_SESSION['completar']);
if (($completar['dados']['passo'] ?? null) !== $passo) {
    $completar = null; // O erro era de um passo que ja foi resolvido
}
$digitado = fn(string $campo) => is_string($completar['dados'][$campo] ?? null) ? htmlspecialchars($completar['dados'][$campo]) : '';
$dias_marcados = is_array($completar['dados']['dias'] ?? null) ? $completar['dados']['dias'] : ($completar ? [] : [1, 2, 3, 4, 5]);
$titulos = [
    'documento' => 'Informe seu CPF ou o CNPJ',
    'endereco' => 'Onde fica o seu negócio?',
    'servico' => 'Cadastre seu primeiro serviço',
    'horario' => 'Quando você atende?',
    'equipe' => 'Quem atende os clientes?',
];
?>
<dialog class="popup-completar" id="popup-completar" aria-labelledby="popup-titulo" open>
    <p class="popup-passo">Passo <?= $numero ?> de <?= $total ?> para aparecer na busca</p>
    <progress max="<?= $total ?>" value="<?= $numero - 1 ?>" aria-hidden="true"></progress>
    <h3 id="popup-titulo"><?= $titulos[$passo] ?></h3>

    <?php if ($completar): ?>
        <div class="aviso-painel aviso-erro" role="alert"><?= htmlspecialchars($completar['erro']) ?></div>
    <?php endif; ?>

    <form action="processar_completar.php" method="POST"><?= csrf_campo() ?>
        <input type="hidden" name="passo" value="<?= $passo ?>">

        <?php if ($passo === 'documento'): ?>
            <?php if ($negocio['verificacao'] === 'recusado'): ?>
                <p>Não conseguimos confirmar o CNPJ que você informou. Confira o número ou use seu CPF.</p>
            <?php endif; ?>
            <div class="form-group">
                <label for="popup-documento">Número do CPF ou CNPJ</label>
                <input type="text" id="popup-documento" name="documento" maxlength="18" autocomplete="off" required autofocus>
                <small>Os clientes não veem o número. Ainda não tem CNPJ? Use o CPF.</small>
            </div>

        <?php elseif ($passo === 'endereco'): ?>
            <div class="form-group">
                <label for="popup-endereco">Endereço completo</label>
                <input type="text" id="popup-endereco" name="endereco" value="<?= $digitado('endereco') ?>" maxlength="255" placeholder="Rua, número, bairro e cidade" required autofocus>
            </div>

        <?php elseif ($passo === 'servico'): ?>
            <div class="form-group">
                <label for="popup-nome">Nome do serviço</label>
                <input type="text" id="popup-nome" name="nome" value="<?= $digitado('nome') ?>" maxlength="150" placeholder="Ex: Corte masculino" required autofocus>
            </div>
            <div class="popup-lado">
                <div class="form-group">
                    <label for="popup-preco">Preço (R$)</label>
                    <input type="text" id="popup-preco" name="preco" value="<?= $digitado('preco') ?>" inputmode="decimal" placeholder="35,50" required>
                </div>
                <div class="form-group">
                    <label for="popup-duracao">Duração (minutos)</label>
                    <input type="number" id="popup-duracao" name="duracao" value="<?= $digitado('duracao') ?>" min="5" max="720" placeholder="30" required>
                </div>
            </div>

        <?php elseif ($passo === 'horario'): ?>
            <fieldset class="popup-dias">
                <legend>Dias em que abre</legend>
                <?php foreach ([1 => 'Seg', 2 => 'Ter', 3 => 'Qua', 4 => 'Qui', 5 => 'Sex', 6 => 'Sáb', 0 => 'Dom'] as $dia => $nome): ?>
                    <label><input type="checkbox" name="dias[]" value="<?= $dia ?>" <?= in_array($dia, $dias_marcados) ? 'checked' : '' ?>> <?= $nome ?></label>
                <?php endforeach; ?>
            </fieldset>
            <div class="popup-lado">
                <?php foreach (['abre' => 'Abre às', 'fecha' => 'Fecha às', 'almoco' => 'Sai para o almoço (opcional)', 'volta' => 'Volta do almoço (opcional)'] as $campo => $rotulo): ?>
                    <div class="form-group">
                        <label for="popup-<?= $campo ?>"><?= $rotulo ?></label>
                        <input type="time" id="popup-<?= $campo ?>" name="<?= $campo ?>" value="<?= $digitado($campo) ?>" <?= in_array($campo, ['abre', 'fecha'], true) ? 'required' : '' ?>>
                    </div>
                <?php endforeach; ?>
            </div>
            <p><small>Se algum dia tem horário diferente, você ajusta depois em Meus Horários.</small></p>

        <?php else: ?>
            <p>O cliente escolhe um profissional ao agendar. Se você também atende, entre na lista.</p>
        <?php endif; ?>

        <button type="submit" class="form-button"><?= $passo === 'equipe' ? 'Eu atendo os clientes' : ($numero === $total ? 'Salvar e concluir' : 'Salvar e continuar') ?></button>
    </form>
    <p class="popup-sair">
        <?php if ($passo === 'equipe'): ?><a href="minha_equipe.php">Adicionar outra pessoa</a><?php endif; ?>
        <a href="index.php">Voltar ao Dashboard</a>
    </p>
</dialog>
<script>
    // Aberto como janela modal, o resto da pagina fica bloqueado. A tecla Esc nao fecha
    (() => {
        const popup = document.getElementById('popup-completar');
        popup.close();
        popup.showModal();
        popup.addEventListener('cancel', (e) => e.preventDefault());
        popup.addEventListener('close', () => popup.showModal());
        popup.querySelector('form').addEventListener('submit', (e) => {
            e.target.querySelector('[type=submit]').disabled = true;
        });
    })();
</script>
