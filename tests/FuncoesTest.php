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
