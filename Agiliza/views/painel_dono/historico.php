<?php
session_start();
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

// --- Porteiro ---
if (!isset($_SESSION['usuario_id']) || $_SESSION['funcao'] != 'dono') {
    header("Location: " . BASE_URL . "/views/login/login.php");
    exit();
}

$id_dono = $_SESSION['usuario_id'];
$id_negocio = $_SESSION['id_negocio'];

?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <link rel="icon" type="image/svg+xml" sizes="any" href="<?= PUBLIC_URL ?>/img/agiliza-icon.svg">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Histórico e Vendas - Agiliza</title>
    <link rel="stylesheet" href="<?= arquivo_url('views/painel_dono/style_painel.css') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        /* Layout Específico desta Página */
        .grid-graficos {
            display: grid;
            grid-template-columns: 2fr 1fr; /* 2/3 para Vendas, 1/3 para Dias */
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }
        .grafico-container {
            background-color: #ffffff;
            padding: 1.5rem;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            display: flex;
            flex-direction: column;
            border: 1px solid #eee;
        }
        .grafico-container h3 {
            margin-top: 0;
            color: #333;
            flex-shrink: 0;
        }
        
        /* Wrapper essencial para o Chart.js não travar */
        .grafico-wrapper {
            position: relative;
            flex-grow: 1;
            min-height: 250px;
            width: 100%;
        }
        
        .no-data-message {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100%;
            min-height: 200px;
            color: #888;
            font-style: italic;
            text-align: center;
            padding: 1rem;
        }
        
        @media (max-width: 900px) {
            .grid-graficos {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="painel-container">
        <?php require APP_ROOT . '/views/painel_menu.php'; ?>

        <main class="main-content">
            <div class="pagina">
                <h2>Histórico e Vendas</h2>
                <p>Conta só os atendimentos concluídos. Valores em R$.</p>

                <div class="graficos">
                    <?php foreach ([
                        'lucro_mensal' => ['Lucro por mês', 'Vendas menos despesas', 'larga'],
                        'vendas_30_dias' => ['Vendas por dia', 'Últimos 30 dias, só dias com venda', ''],
                        'dias_mais_movimentados' => ['Dias mais movimentados', 'Atendimentos por dia da semana', ''],
                        'rendimento_funcionarios' => ['Vendas por profissional', 'Quem mais vendeu', 'larga'],
                    ] as $grafico => [$titulo, $explicacao, $classe]): ?>
                        <section class="grafico <?= $classe ?>">
                            <h3><?= $titulo ?></h3>
                            <p><?= $explicacao ?></p>
                            <div class="grafico-area" data-grafico="<?= $grafico ?>"><canvas role="img" aria-label="<?= $titulo ?>"></canvas></div>
                        </section>
                    <?php endforeach; ?>
                </div>
            </div>
        </main>
    </div>

<script>
    Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
    Chart.defaults.color = '#60747b';

    document.querySelectorAll('[data-grafico]').forEach(async (area) => {
        const nome = area.dataset.grafico;
        const mensagem = (texto) => { area.className = 'grafico-vazio'; area.textContent = texto; };
        try {
            const { labels, valores: textos } = await (await fetch('buscar_dados_graficos.php?grafico=' + nome)).json();
            const valores = (textos || []).map(Number);
            if (!valores.some((v) => v !== 0)) {
                return mensagem('Aparece aqui depois do primeiro atendimento concluído.');
            }
            const deitado = nome === 'rendimento_funcionarios';
            const dinheiro = nome !== 'dias_mais_movimentados';
            const grade = { grid: { color: '#e8f0f0' }, border: { display: false }, beginAtZero: true, ticks: { precision: 0, maxTicksLimit: 6 } };
            const rotulos = { grid: { display: false } };
            new Chart(area.querySelector('canvas'), {
                type: 'bar',
                data: { labels, datasets: [{
                    data: valores,
                    backgroundColor: valores.map((v) => v < 0 ? '#b3372f' : '#087f8c'), // Prejuizo em vermelho
                    borderRadius: 4,
                    maxBarThickness: 40
                }] },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    indexAxis: deitado ? 'y' : 'x',
                    scales: deitado ? { x: grade, y: rotulos } : { x: rotulos, y: grade },
                    plugins: {
                        legend: { display: false },
                        tooltip: { callbacks: { label: ({ dataIndex: i }) => dinheiro
                            ? valores[i].toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' })
                            : `Atendimentos: ${valores[i]}` } }
                    }
                }
            });
        } catch (erro) {
            console.error(erro);
            mensagem('Não foi possível carregar este gráfico. Atualize a página.');
        }
    });
</script>
</body>
</html>
