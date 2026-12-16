<?php

namespace Fx\Dominio\Financeiro\Cobranca\Remessa;

use Fx\Dominio\Financeiro\Cobranca\Cnab;

/**
 * Remessa Santander CNAB 400, porte de bibliotecas/layouts_remessa/033/remessa_033_com_registro.php:
 * código de transmissão (agência + conta movimento + conta cobrança, ou os 20 dígitos do código do
 * cedente), carteira 5, ocorrência 01, multa em percentual, complemento da conta e dias de protesto.
 */
final class Santander400 implements LayoutDeRemessa
{
    public function avancaSequencialDaConta(): bool
    {
        return false;
    }

    public function problemaNaConta(array $conta): ?string
    {
        $agencia = (string) ($conta['D007_Numero_Agencia'] ?? '');
        return match (true) {
            strlen($agencia) <= 0 => 'Não informado o número da agência no cadastro de contas.',
            strlen($agencia) > 4 => 'O número da agência deve ter no máximo 4 caracteres.',
            strlen((string) ($conta['D007_Numero_Conta'] ?? '')) <= 0 => 'Não informado o número da conta no cadastro de contas.',
            strlen((string) ($conta['D007_Digito_Verificador_Conta'] ?? '')) > 2 => 'O dígito verificador da conta deve ter no máximo 2 caracteres.',
            default => null,
        };
    }

    public function gerar(array $conta, array $boletos, int $remessa, \DateTimeImmutable $hoje): string
    {
        $c = static fn (string $k): string => (string) ($conta[$k] ?? '');
        $dadosConta = self::dadosDaConta($conta);
        $seq = 1;
        $s = Cnab::num('Tipo de Registro', 1, 0, '0')
            . Cnab::num('Operação', 1, 0, '1')
            . Cnab::alfa(7, 'REMESSA')
            . Cnab::num('Código do Serviço', 2, 0, '01')
            . Cnab::alfa(15, 'COBRANCA')
            . Cnab::num('Código de Transmissão', 20, 0, self::codigoDeTransmissao($conta, $dadosConta))
            . Cnab::alfa(30, substr($c('C004_Nome_Empresa'), 0, 30))
            . Cnab::num('Código do Banco', 3, 0, '033')
            . Cnab::alfa(15, 'SANTANDER')
            . Cnab::num('Data de Gravação', 6, 0, $hoje->format('dmy'))
            . Cnab::num('Zeros', 16, 0, '')
            . Cnab::alfa(275, '')
            . Cnab::num('Versão', 3, 0, '')
            . Cnab::num('Sequencial', 6, 0, '000001')
            . Cnab::LINHA;
        $total = 0.0;
        foreach ($boletos as $b) {
            $v = static fn (string $k): string => (string) ($b[$k] ?? '');
            $total += (float) $v('T117_Valor_Total');
            $seq++;
            [$tipo, $documento] = Itau400::inscricao($b);
            $protesto1 = $protesto2 = '';
            if ($v('D024_Flag_Protestar') !== 'N') {
                $protesto1 = $c('D007_Instrucao_Protesto_1');
                $protesto2 = $c('D007_Instrucao_Protesto_2');
            }
            $cep = str_replace(array('.', '-', ' '), '', trim($v('D024_Cep')));
            $multa = (float) $v('T117_Percentual_Multa');
            $cidade = Cnab::limpo($v('D020_Nome_Cidade'));
            $s .= Cnab::num('Tipo de Registro', 1, 0, '1')
                . Cnab::num('Tipo de inscrição do cedente', 2, 0, '02')
                . Cnab::num('CNPJ do cedente', 14, 0, Cnab::digitos($c('D007_CNPJ')))
                . Cnab::num('Agência', 4, 0, $c('D007_Numero_Agencia'))
                . Cnab::num('Conta Movimento', 8, 0, $c('D007_Codigo_Cedente'))
                . Cnab::num('Conta Cobrança', 8, 0, $dadosConta['conta_cobranca'])
                . Cnab::alfa(25, $v('T002_Numero_Duplicata'))
                . Cnab::num('Nosso Número', 8, 0, substr($v('T117_Nosso_Numero'), -8))
                . Cnab::num('Data do segundo desconto', 6, 0, '0')
                . Cnab::alfa(1, '')
                . Cnab::num('Informação de multa', 1, 0, $multa > 0 ? 4 : 0)
                . Cnab::num('Multa', 4, 0, number_format($multa, 2, '', ''))
                . Cnab::num('Moeda', 2, 0, '00')
                . Cnab::num('Valor em outra unidade', 13, 0, '0')
                . Cnab::alfa(4, '')
                . Cnab::num('Data da multa', 6, 0, '0')
                . Cnab::num('Carteira', 1, 0, '5')
                . Cnab::num('Ocorrência', 2, 0, '01')
                . Cnab::num('Seu Número', 10, 0, $v('T002_Numero_Duplicata'))
                . Cnab::data('Vencimento', 6, $v('T117_Data_Vencimento'))
                . Cnab::num('Valor do Título', 13, 2, $v('T117_Valor_Total'))
                . Cnab::num('Código do Banco', 3, 0, '033')
                . Cnab::num('Agência Cobradora', 5, 0, '')
                . Cnab::num('Espécie', 2, 0, '01')
                . Cnab::alfa(1, 'N')
                . Cnab::data('Data de Emissão', 6, $v('T117_Data_Emissao'))
                . Cnab::num('Instrução 1', 2, 0, $protesto1)
                . Cnab::num('Instrução 2', 2, 0, $protesto2)
                . Cnab::num('Juros de 1 dia', 13, 2, Cnab::jurosDoDia((float) $v('T117_Percentual_Juros_Dia'), (float) $v('T002_Valor_Total')))
                . Cnab::data('Desconto até', 6, '')
                . Cnab::num('Valor do desconto', 13, 2, '')
                . Cnab::num('Valor do IOF', 13, 2, '')
                . Cnab::num('Abatimento', 13, 2, '')
                . Cnab::num('Código de Inscrição', 2, 0, $tipo)
                . Cnab::num('Número de Inscrição', 14, 0, $documento)
                . Cnab::alfa(40, Cnab::limpo($v('D024_Nome_Empresa')))
                . Cnab::alfa(40, Cnab::limpo($v('D024_Endereco')) . ', ' . $v('D024_Numero') . ' ' . $cidade . ' ' . $v('D018_UF'))
                . Cnab::alfa(12, Cnab::limpo($v('D024_Bairro')))
                . Cnab::num('CEP', 5, 0, substr($cep, 0, 5))
                . Cnab::num('Sufixo do CEP', 3, 0, substr($cep, 5, 8))
                . Cnab::alfa(15, $cidade)
                . Cnab::alfa(2, $v('D018_UF'))
                . Cnab::alfa(30, '')
                . Cnab::alfa(1, '')
                . Cnab::alfa(1, $dadosConta['identificador'])
                . Cnab::num('Complemento', 2, 0, $dadosConta['complemento'])
                . Cnab::alfa(6, '')
                . Cnab::num('Dias para protesto', 2, 0, $c('D007_Instrucao_Protesto_1') === '06' ? $c('D007_Instrucao_Protesto_2') : 0)
                . Cnab::alfa(1, '')
                . Cnab::num('Sequencial', 6, 0, $seq)
                . Cnab::LINHA;
        }
        $seq++;
        return $s . Cnab::num('Tipo de Registro', 1, 0, '9')
            . Cnab::num('Quantidade de linhas', 6, 0, $seq)
            . Cnab::num('Valor total', 13, 2, $total)
            . Cnab::num('Brancos', 374, 0, '')
            . Cnab::num('Sequencial', 6, 0, $seq)
            . Cnab::LINHA;
    }

    /** montarDadosContaSantander do legado: conta cobrança, identificador e complemento. */
    public static function dadosDaConta(array $conta): array
    {
        $numero = preg_replace('/\D+/', '', (string) ($conta['D007_Numero_Conta'] ?? '')) ?? '';
        $digito = preg_replace('/\D+/', '', (string) ($conta['D007_Digito_Verificador_Conta'] ?? '')) ?? '';
        $dados = array('conta_cobranca' => str_pad(substr($numero, -8), 8, '0', STR_PAD_LEFT), 'identificador' => '', 'complemento' => '');
        if (strlen($numero) > 8 && $digito !== '') {
            $base = str_pad(substr($numero, -9), 9, '0', STR_PAD_LEFT);
            $dados['conta_cobranca'] = substr($base, 0, 8);
            $dados['identificador'] = 'I';
            $dados['complemento'] = substr($base, -1) . substr($digito, 0, 1);
            return $dados;
        }
        if ($digito !== '') {
            $dados['identificador'] = 'I';
            $dados['complemento'] = self::complemento($dados['conta_cobranca']) . substr($digito, 0, 1);
        }
        return $dados;
    }

    public static function codigoDeTransmissao(array $conta, array $dados): string
    {
        $codigo = preg_replace('/\D+/', '', (string) ($conta['D007_Codigo_Cedente'] ?? '')) ?? '';
        if (strlen($codigo) === 20) {
            return $codigo;
        }
        $agencia = str_pad(preg_replace('/\D+/', '', (string) ($conta['D007_Numero_Agencia'] ?? '')) ?? '', 4, '0', STR_PAD_LEFT);
        return $agencia . str_pad(substr($codigo, -8), 8, '0', STR_PAD_LEFT) . $dados['conta_cobranca'];
    }

    /** calcularComplementoContaSantander: módulo 11, pesos 2 a 7. */
    public static function complemento(string $contaCobranca): int
    {
        $contaCobranca = str_pad(preg_replace('/\D+/', '', $contaCobranca) ?? '', 8, '0', STR_PAD_LEFT);
        $soma = 0;
        $fator = 2;
        for ($i = strlen($contaCobranca) - 1; $i >= 0; $i--) {
            $soma += (int) $contaCobranca[$i] * $fator;
            $fator = $fator === 7 ? 2 : $fator + 1;
        }
        $resto = $soma % 11;
        return $resto > 9 ? 0 : $resto;
    }
}
