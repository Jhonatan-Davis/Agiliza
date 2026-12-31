<?php

// Prepara um banco separado e sobe o site em uma porta livre. Nada aqui usa o .env nem o banco de verdade.
require dirname(__DIR__) . '/vendor/autoload.php';

date_default_timezone_set('America/Sao_Paulo');
Ambiente::iniciar();
register_shutdown_function([Ambiente::class, 'encerrar']);

// Funcoes do site chamadas direto pelos testes. A conexao tambem usa o banco de teste (AGILIZA_ENV)
require dirname(__DIR__) . '/Agiliza/config/bootstrap.php';
require_once APP_ROOT . '/config/senha.php';
require_once APP_ROOT . '/config/cadastro.php';
require_once APP_ROOT . '/config/documento.php';
