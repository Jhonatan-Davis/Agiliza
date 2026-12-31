<?php

// Banco e servidor usados pelos testes.
final class Ambiente
{
    public const BANCO = 'agiliza_teste'; // Apagado e recriado a cada execucao
    public const SENHA = 'Teste123';

    public static PDO $pdo;
    public static string $url;
    private static string $pasta;
    /** @var resource[] */
    private static array $servidores = [];

    public static function iniciar(): void
    {
        self::criarBanco();

        self::$pasta = sys_get_temp_dir() . '/agiliza_teste_' . bin2hex(random_bytes(4));
        mkdir(self::$pasta);

        $porta = self::portaLivre();
        $porta_cnpj = self::portaLivre();
        self::$url = "http://127.0.0.1:$porta/Agiliza";
        file_put_contents(self::$pasta . '/env', implode("\n", [
            'DB_HOST=' . self::opcao('TESTE_DB_HOST', '127.0.0.1'),
            'DB_NAME=' . self::BANCO,
            'DB_USER=' . self::opcao('TESTE_DB_USER', 'root'),
            'DB_PASS=' . self::opcao('TESTE_DB_PASS', ''),
            'APP_URL=' . self::$url,
            'APP_DEBUG=1',    // Avisos do PHP aparecem na pagina, e o teste das paginas falha
            'APP_KEY=' . str_repeat('chave-de-teste-', 3),
            'ADMIN_EMAIL=admin@example.com',
            "CNPJ_API_URL=http://127.0.0.1:$porta_cnpj/",
            'MAIL_PASSWORD=', // Sem senha, nenhum e-mail sai: a mensagem vai para um arquivo
        ]));

        putenv('AGILIZA_ENV=' . self::$pasta . '/env');
        $ambiente = ['TMP' => self::$pasta, 'TEMP' => self::$pasta,
            'TMPDIR' => self::$pasta, 'PHP_CLI_SERVER_WORKERS' => '6'] + getenv();
        self::abrirServidor($porta, ['-t', dirname(__DIR__, 2)], $ambiente);
        self::abrirServidor($porta_cnpj, [__DIR__ . '/cnpj_falso.php'], $ambiente);
    }

    private static function abrirServidor(int $porta, array $opcoes, array $ambiente): void
    {
        $registro = self::$pasta . "/servidor_$porta.log";
        self::$servidores[] = proc_open(
            // Entre aspas: o caminho pode ter espacos
            [PHP_BINARY, '-d', 'session.save_path="' . self::$pasta . '"', '-d', 'sys_temp_dir="' . self::$pasta . '"',
                '-S', "127.0.0.1:$porta", ...$opcoes],
            [['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'r'], ['file', $registro, 'a'], ['file', $registro, 'a']],
            $canos, null, $ambiente, ['bypass_shell' => true]
        );
        for ($i = 0; $i < 50; $i++) {
            if ($conexao = @fsockopen('127.0.0.1', $porta, $numero, $erro, 0.2)) {
                fclose($conexao);
                return;
            }
            usleep(100_000);
        }
        throw new RuntimeException('O servidor de teste não abriu: ' . file_get_contents($registro));
    }

    public static function encerrar(): void
    {
        foreach (self::$servidores as $servidor) {
            proc_terminate($servidor, 2); // SIGINT: encerra tambem os processos auxiliares
            proc_close($servidor);
        }
        foreach (glob(self::$pasta . '/*') as $arquivo) {
            @unlink($arquivo);
        }
        @rmdir(self::$pasta);
    }

    // Ultimo e-mail que o site teria enviado para este endereco. Alguns saem depois da resposta, entao espera um pouco.
    public static function emailPara(string $endereco): string
    {
        for ($i = 0; $i < 50; $i++) {
            $email = (string)@file_get_contents(self::$pasta . '/agiliza_ultimo_email.html');
            if (str_contains($email, $endereco)) {
                return $email;
            }
            usleep(100_000);
        }
        return '';
    }

    public static function apagarEmail(): void
    {
        @unlink(self::$pasta . '/agiliza_ultimo_email.html');
    }

    private static function criarBanco(): void
    {
        self::$pdo = new PDO(
            'mysql:host=' . self::opcao('TESTE_DB_HOST', '127.0.0.1') . ';charset=utf8mb4',
            self::opcao('TESTE_DB_USER', 'root'),
            self::opcao('TESTE_DB_PASS', ''),
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
        );
        self::$pdo->exec("SET time_zone = '" . date('P') . "'");
        self::$pdo->exec('DROP DATABASE IF EXISTS ' . self::BANCO);

        $sql = file_get_contents(dirname(__DIR__, 2) . '/Agiliza/database.sql');
        $sql = str_replace(
            ['CREATE DATABASE IF NOT EXISTS agiliza', 'USE agiliza;'],
            ['CREATE DATABASE ' . self::BANCO, 'USE ' . self::BANCO . ';'],
            $sql, $trocas
        );
        if ($trocas !== 2) {
            throw new RuntimeException('database.sql mudou: confira o nome do banco antes de rodar os testes.');
        }
        $resultado = self::$pdo->query($sql);
        while ($resultado->nextRowset()); // Vai ate o fim, para um erro no meio do arquivo aparecer

        // As fotos sao apagadas pelo id do dono. Ids altos nunca alcancam as fotos do site de verdade.
        self::$pdo->exec('ALTER TABLE usuarios AUTO_INCREMENT = 900000001');
        self::$pdo->exec('ALTER TABLE negocios AUTO_INCREMENT = 900000001');
    }

    private static function opcao(string $nome, string $padrao): string
    {
        $valor = getenv($nome);
        return $valor === false ? $padrao : $valor;
    }

    private static function portaLivre(): int
    {
        $soquete = stream_socket_server('tcp://127.0.0.1:0');
        $porta = (int)substr(strrchr(stream_socket_get_name($soquete, false), ':'), 1);
        fclose($soquete);
        return $porta;
    }
}
