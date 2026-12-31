<?php

// Um navegador simples: guarda os cookies, segue redirecionamentos e envia formularios.
final class Navegador
{
    public int $status = 0;
    public string $pagina = ''; // Caminho final, sem o endereco do servidor
    public string $corpo = '';
    private CurlHandle $curl;

    public function __construct()
    {
        $this->curl = curl_init();
        curl_setopt_array($this->curl, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_COOKIEFILE => '', CURLOPT_TIMEOUT => 30,
        ]);
    }

    public function abrir(string $caminho): self
    {
        curl_setopt_array($this->curl, [CURLOPT_HTTPGET => true, CURLOPT_URL => self::endereco($caminho)]);
        return $this->receber(curl_exec($this->curl));
    }

    public function enviar(string $caminho, array $dados, bool $comToken = true): self
    {
        $this->prepararEnvio($caminho, $dados, $comToken);
        return $this->receber(curl_exec($this->curl));
    }

    // Envia o primeiro formulario POST da pagina aberta, mantendo os campos escondidos.
    public function enviarFormulario(array $dados): self
    {
        if (!preg_match('~<form action="([^"]+)" method="POST"[^>]*>(.*?)</form>~s', $this->corpo, $form)) {
            throw new RuntimeException('Formulário não encontrado em ' . $this->pagina);
        }
        preg_match_all('/<input type="hidden" name="([^"]+)" value="([^"]*)"/', $form[2], $escondidos);
        $dados += array_combine($escondidos[1], array_map('html_entity_decode', $escondidos[2]));
        $acao = html_entity_decode($form[1]);
        return $this->enviar(str_contains($acao, '/') ? $acao : dirname($this->pagina) . "/$acao", $dados, comToken: false);
    }

    public function json(): array
    {
        return json_decode($this->corpo, true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * Envia tudo ao mesmo tempo.
     * @param array<array{Navegador, string, array}> $envios
     */
    public static function enviarJuntos(array $envios): void
    {
        $multi = curl_multi_init();
        foreach ($envios as [$navegador, $caminho, $dados]) {
            $navegador->prepararEnvio($caminho, $dados, true);
        }
        foreach ($envios as [$navegador]) {
            curl_multi_add_handle($multi, $navegador->curl);
        }
        do {
            curl_multi_exec($multi, $ativos);
            curl_multi_select($multi, 0.1);
        } while ($ativos);
        foreach ($envios as [$navegador]) {
            $navegador->receber(curl_multi_getcontent($navegador->curl));
            curl_multi_remove_handle($multi, $navegador->curl);
        }
    }

    private function prepararEnvio(string $caminho, array $dados, bool $comToken): void
    {
        if ($comToken) {
            $dados['csrf_token'] = $this->token();
        }
        curl_setopt_array($this->curl, [CURLOPT_URL => self::endereco($caminho), CURLOPT_POSTFIELDS => http_build_query($dados)]);
    }

    // A tela de recuperar senha abre com e sem login
    private function token(): string
    {
        $this->abrir('views/login/esqueci_senha.php');
        if (!str_contains($this->corpo, 'csrf_token')) { // Logo depois de um pedido aparece so a mensagem, uma vez
            $this->abrir('views/login/esqueci_senha.php');
        }
        if (!preg_match('/name="csrf_token" value="([0-9a-f]{64})"/', $this->corpo, $achado)) {
            throw new RuntimeException('Token não encontrado em ' . $this->pagina);
        }
        return $achado[1];
    }

    private function receber(string|bool|null $corpo): self
    {
        if (!is_string($corpo)) {
            throw new RuntimeException('Sem resposta: ' . curl_error($this->curl));
        }
        $this->corpo = $corpo;
        $this->status = curl_getinfo($this->curl, CURLINFO_RESPONSE_CODE);
        $this->pagina = str_replace(Ambiente::$url . '/', '', curl_getinfo($this->curl, CURLINFO_EFFECTIVE_URL));
        return $this;
    }

    private static function endereco(string $caminho): string
    {
        return str_starts_with($caminho, 'http') ? $caminho : Ambiente::$url . '/' . $caminho;
    }
}
