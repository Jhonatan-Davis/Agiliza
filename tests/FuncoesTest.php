<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class FuncoesTest extends TestCase
{
    #[DataProvider('nomes')]
    public function testNomeCurto(?string $nome, string $esperado): void
    {
        $this->assertSame($esperado, nome_curto($nome));
    }

    public static function nomes(): array
    {
        return [['Carla Maria Dias Souza', 'Carla Souza'], ['  José   Ávila ', 'José Ávila'], ['Ana', 'Ana'], [null, '']];
    }

    public function testLerDataRecusaDataQueNaoExiste(): void
    {
        $this->assertSame('2028-02-29', ler_data('2028-02-29')->format('Y-m-d'));
        foreach (['2027-02-29', '29/02/2028', '2028-2-9', '', null, ['2028-02-29']] as $invalida) {
            $this->assertNull(ler_data($invalida));
        }
    }

    public function testLinkExternoSoAceitaSites(): void
    {
        $this->assertSame('https://exemplo.com/a', url_externa('https://exemplo.com/a'));
        $this->assertSame('https://exemplo.com', url_externa('exemplo.com'));
        $this->assertSame('', url_externa('javascript:alert(1)'));
        $this->assertSame('', url_externa(null));
    }

    public function testCpfECnpj(): void
    {
        foreach (['52998224725', '11144477735'] as $cpf) {
            $this->assertTrue(cpf_valido($cpf), $cpf);
        }
        foreach (['52998224724', '11111111111', '123', "52998224725\n"] as $cpf) {
            $this->assertFalse(cpf_valido($cpf), $cpf);
        }
        // O com letras e o exemplo oficial da Receita Federal
        foreach (['11222333000181', '19131243000197', '12ABC34501DE35'] as $cnpj) {
            $this->assertTrue(cnpj_valido($cnpj), $cnpj);
        }
        foreach (['11222333000180', '12ABC34501DE34', '00000000000000', '12ABC34501DEAB', ''] as $cnpj) {
            $this->assertFalse(cnpj_valido($cnpj), $cnpj);
        }
        $this->assertSame('12ABC34501DE35', limpar_documento(' 12.abc.345/01de-35 '));
        $this->assertSame('12.ABC.345/01DE-35', formatar_cnpj('12ABC34501DE35'));
    }

    public function testTelefone(): void
    {
        $this->assertSame('(64) 99999-8888', formatar_telefone('64999998888'));
        $this->assertSame('(11) 2345-6789', formatar_telefone('(11) 23456-789'));
        $this->assertSame('(55) 99123-4567', formatar_telefone('+55 55 99123-4567'));
        foreach (['', '999998888', '(11) 89999-9999', '(20) 99999-8888', '(11) 99999-99999'] as $invalido) {
            $this->assertNull(formatar_telefone($invalido), $invalido);
        }
    }

    public function testNomeCompleto(): void
    {
        foreach (["Ana D'Ávila", 'João da Silva', 'Maria-Clara Souza', 'J. Pedro Lima'] as $nome) {
            $this->assertNull(erro_do_nome($nome), $nome);
        }
        foreach (['Ana', '', 'Ana 123', 'Ana <script>', str_repeat('Ana ', 50) . 'Lima'] as $nome) {
            $this->assertNotNull(erro_do_nome($nome), $nome);
        }
    }

    #[DataProvider('senhas')]
    public function testRegrasDaSenha(mixed $senha, mixed $confirmacao, bool $aceita): void
    {
        $this->assertSame($aceita, erro_da_senha($senha, $confirmacao) === null);
    }

    public static function senhas(): array
    {
        return [
            'certa' => ['Nova123', 'Nova123', true],
            'curta' => ['Ab1', 'Ab1', false],
            'sem maiuscula' => ['nova123', 'nova123', false],
            'sem numero' => ['Novasenha', 'Novasenha', false],
            'confirmacao diferente' => ['Nova123', 'Nova124', false],
            'lista no lugar do texto' => [['Nova123'], ['Nova123'], false],
        ];
    }

    #[DataProvider('horarios')]
    public function testHorarioDoDia(array $horas, ?array $turnos): void
    {
        $campos = ['hora_abertura_manha', 'hora_fechamento_manha', 'hora_abertura_tarde', 'hora_fechamento_tarde'];
        $horario = array_combine($campos, $horas);
        $this->assertSame($turnos === null, erro_do_horario($horario) !== null);
        if ($turnos !== null) {
            $this->assertSame($turnos, turnos_do_horario($horario));
        }
    }

    public static function horarios(): array
    {
        return [
            'com almoco' => [['09:00', '12:00', '13:00', '18:00'], [['09:00', '12:00'], ['13:00', '18:00']]],
            'so de manha' => [['09:00', '12:00', '', ''], [['09:00', '12:00']]],
            'so de tarde' => [['', '', '13:00', '18:00'], [['13:00', '18:00']]],
            'direto' => [['09:00', '', '', '18:00'], [['09:00', '18:00']]],
            'vazio' => [['', '', '', ''], null],
            'incompleto' => [['09:00', '12:00', '13:00', ''], null],
            'fecha antes de abrir' => [['18:00', '', '', '09:00'], null],
            'tarde antes do fim da manha' => [['09:00', '14:00', '13:00', '18:00'], null],
            'hora invalida' => [['25:00', '', '', '26:00'], null],
        ];
    }
}
