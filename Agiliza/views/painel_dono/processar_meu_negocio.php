<?php
session_start();
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';
require_once APP_ROOT . '/config/upload.php';
require_once APP_ROOT . '/config/cadastro.php';
require_once APP_ROOT . '/config/negocio.php';

// --- Porteiro ---
if (!isset($_SESSION['usuario_id']) || $_SESSION['funcao'] != 'dono') {
    die("Acesso negado.");
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id_negocio = $_SESSION['id_negocio'];
    
    // 1. Captura os dados do formulário
    $nome_negocio = texto_enviado('nome_negocio');
    $endereco_texto = texto_enviado('endereco_texto');
    $ponto_referencia = texto_enviado('ponto_referencia');
    try {
        $travado = (bool)pendencias_obrigatorias($pdo, (int)$id_negocio);
    } catch (PDOException $e) {
        $_SESSION['erro_negocio'] = mensagem_erro($e);
        header("Location: meu_negocio.php");
        exit();
    }
    if ($travado) { // A pagina abre o pop-up com o que falta
        header("Location: meu_negocio.php");
        exit();
    }
    if ($erro = erro_do_negocio($nome_negocio, $endereco_texto, $ponto_referencia)) {
        $_SESSION['erro_negocio'] = $erro;
        header("Location: meu_negocio.php");
        exit();
    }
    
    // [A CORREÇÃO] Captura os novos campos que estavam faltando
    $link_maps = $_POST['link_maps'] ?? null;
    $whatsapp = $_POST['whatsapp'] ?? null;
    $instagram = $_POST['instagram'] ?? null;
    $facebook = $_POST['facebook'] ?? null;

    foreach (['Google Maps' => $link_maps, 'Instagram' => $instagram, 'Facebook' => $facebook] as $campo => $link) {
        if (trim((string)$link) !== '' && url_externa($link) === '') {
            $_SESSION['erro_negocio'] = "O link do $campo não é válido. Cole o endereço completo, começando com https://";
            header("Location: meu_negocio.php");
            exit();
        }
    }

    // --- LÓGICA DE UPLOAD (Mantida) ---

    // 2. Puxa os dados atuais para manter as imagens se não forem trocadas
    try {
        $stmt_current = $pdo->prepare("SELECT foto_perfil_url, capa_url FROM negocios WHERE id = :id_negocio");
        $stmt_current->execute(['id_negocio' => $id_negocio]);
        $current_images = $stmt_current->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $_SESSION['erro_negocio'] = "Erro ao ler dados: " . mensagem_erro($e);
        header("Location: meu_negocio.php");
        exit();
    }

    $foto_perfil_url = $current_images['foto_perfil_url'];
    $capa_url = $current_images['capa_url'];

    // 3. Processa Foto de Perfil e Capa
    try {
        $arquivo = salvarImagem('foto_perfil', 'perfil_' . $id_negocio . '_');
        if ($arquivo !== null) {
            $foto_perfil_url = PUBLIC_URL . '/uploads/' . $arquivo;
        }
        $arquivo = salvarImagem('capa', 'capa_' . $id_negocio . '_');
        if ($arquivo !== null) {
            $capa_url = PUBLIC_URL . '/uploads/' . $arquivo;
        }
    } catch (RuntimeException $e) {
        $_SESSION['erro_negocio'] = mensagem_erro($e);
        header("Location: meu_negocio.php");
        exit();
    }

    
    // 4. Atualiza o banco de dados com TODOS os campos
    try {
        $stmt = $pdo->prepare(
            // Com nome novo, o selo volta para a conferencia: senao daria para verificar um nome e usar outro
            "UPDATE negocios SET 
                verificacao = IF(verificacao = 'verificado' AND nome_negocio <> :nome_atual, 'pendente', verificacao),
                nome_negocio = :nome,
                endereco_texto = :endereco,
                ponto_referencia = :ponto,
                link_maps = :link_maps,       -- [SALVANDO O LINK]
                whatsapp = :whatsapp,
                instagram = :instagram,
                facebook = :facebook,
                foto_perfil_url = :foto_perfil_url,
                capa_url = :capa_url
             WHERE id = :id_negocio"
        );
        
        $stmt->execute([
            'nome' => $nome_negocio,
            'nome_atual' => $nome_negocio,
            'endereco' => $endereco_texto,
            'ponto' => $ponto_referencia,
            'link_maps' => $link_maps,    // Passando a variável capturada
            'whatsapp' => $whatsapp,
            'instagram' => $instagram,
            'facebook' => $facebook,
            'foto_perfil_url' => $foto_perfil_url,
            'capa_url' => $capa_url,
            'id_negocio' => $id_negocio
        ]);

        $_SESSION['sucesso_negocio'] = "Informações atualizadas com sucesso!";
        header("Location: meu_negocio.php");
        exit();

    } catch (PDOException $e) {
        $_SESSION['erro_negocio'] = "Erro ao salvar: " . mensagem_erro($e);
        header("Location: meu_negocio.php");
        exit();
    }
} else {
    header("Location: meu_negocio.php");
    exit();
}
?>