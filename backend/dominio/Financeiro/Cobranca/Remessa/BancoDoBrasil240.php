<?php

namespace Fx\Dominio\Financeiro\Cobranca\Remessa;

use Fx\Dominio\Financeiro\Cobranca\Cnab;

/**
 * Remessa Banco do Brasil CNAB 240 (layout 060/300), porte de
 * bibliotecas/layouts_remessa/001/remessa_001_com_registro_CNAB240.php: segmentos P, Q e R por
 * boleto, convênio no código do cedente, sequencial do arquivo na conta (D007_Numero_Sequencial_Remessa).
 */
final class BancoDoBrasil240 implements LayoutDeRemessa
{
    public function avancaSequencialDaConta(): bool
    {
        return true;
    }

    public function problemaNaConta(array $conta): ?string
    {
        return (new BancoDoBrasil400())->problemaNaConta($conta);
    }

    public function gerar(array $conta, array $boletos, int $remessa, \DateTimeImmutable $hoje): string
    {
        $c = static fn (string $k): string => (string) ($conta[$k] ?? '');
        $cnpj = Cnab::digitos($c('D007_CNPJ'));
        $nome = Cnab::limpo($c('C004_Nome_Empresa'));
        $sequencial = (int) $c('D007_Numero_Sequencial_Remessa') + 1;
        $data = $hoje->format('Y-m-d');
        $agencia = static fn (): string => Cnab::num('Agência', 5, 0, $c('D007_Numero_Agencia'))
            . Cnab::num('DV Agência', 1, 0, $c('D007_Digito_Verificador_Agencia'))
            . Cnab::num('Conta', 12, 0, $c('D007_Numero_Conta'))
            . Cnab::num('DV Conta', 1, 0, $c('D007_Digito_Verificador_Conta'));
        $registrosArquivo = 1;
        $s = Cnab::num('Banco', 3, 0, '001')
            . Cnab::num('Lote', 4, 0, '0000')
            . Cnab::alfa(1, '0')
            . Cnab::alfa(9, '')
            . Cnab::alfa(1, '2')
            . Cnab::num('CNPJ da empresa', 14, 0, $cnpj)
            . Cnab::num('Convênio', 9, 0, $c('D007_Codigo_Cedente'))
            . Cnab::num('Cobrança', 4, 0, '0014')
            . Cnab::num('Carteira', 2, 0, $c('D007_Tipo_Carteira_Banco_Brasil'))
            . Cnab::num('Variação', 3, 0, $c('D007_Variacao_Carteira'))
            . Cnab::alfa(2, '')
            . $agencia()
            . Cnab::num('DV Ag/Conta', 1, 0, '0')
            . Cnab::alfa(30, $nome)
            . Cnab::alfa(30, 'BANCO DO BRASIL')
            . Cnab::alfa(10, '')
            . Cnab::num('Código Remessa', 1, 0, '1')
            . Cnab::data('Data do arquivo', 8, $data)
            . Cnab::num('Hora do arquivo', 6, 0, $hoje->format('His'))
            . Cnab::num('Sequencial do arquivo', 6, 0, $sequencial)
            . Cnab::num('Versão do layout', 3, 0, '300')
            . Cnab::num('Densidade', 5, 0, '00000')
            . Cnab::alfa(19, '')
            . Cnab::alfa(20, '')
            . Cnab::alfa(30, '')
            . Cnab::LINHA;
        $registrosLote = 1;
        $registrosArquivo++;
        $s .= Cnab::num('Banco', 3, 0, '001')
            . Cnab::num('Lote', 4, 0, '0001')
            . Cnab::num('Tipo de Registro', 1, 0, '1')
            . Cnab::alfa(1, 'R')
            . Cnab::num('Tipo de Serviço', 2, 0, '01')
            . Cnab::alfa(2, '')
            . Cnab::num('Versão do lote', 3, 0, '060')
            . Cnab::alfa(1, '')
            . Cnab::num('Tipo de inscrição', 1, 0, '2')
            . Cnab::num('CNPJ da empresa', 15, 0, $cnpj)
            . Cnab::num('Convênio', 9, 0, $c('D007_Codigo_Cedente'))
            . Cnab::num('Cobrança', 4, 0, '0014')
            . Cnab::num('Carteira', 2, 0, $c('D007_Tipo_Carteira_Banco_Brasil'))
            . Cnab::num('Variação', 3, 0, $c('D007_Variacao_Carteira'))
            . Cnab::alfa(2, '')
            . $agencia()
            . Cnab::num('DV Ag/Conta', 1, 0, '0')
            . Cnab::alfa(30, $nome)
            . Cnab::alfa(40, '')
            . Cnab::alfa(40, '')
            . Cnab::num('Número da remessa', 8, 0, '1')
            . Cnab::data('Data do arquivo', 8, $data)
            . Cnab::num('Data do crédito', 8, 0, '')
            . Cnab::alfa(33, '')
            . Cnab::LINHA;
        $seq = 0;
        $cabecalho = static function (string $segmento) use (&$seq, &$registrosLote, &$registrosArquivo): string {
            $seq++;
            $registrosLote++;
            $registrosArquivo++;
            return Cnab::num('Banco', 3, 0, '001') . Cnab::num('Lote', 4, 0, '0001') . Cnab::num('Tipo de Registro', 1, 0, '3')
                . Cnab::num('Sequencial no lote', 5, 0, $seq) . Cnab::alfa(1, $segmento) . Cnab::alfa(1, '') . Cnab::num('Movimento', 2, 0, '01');
        };
        foreach ($boletos as $b) {
            $v = static fn (string $k): string => (string) ($b[$k] ?? '');
            $pessoa = $v('D024_Flag_Pessoa_Fisica_Juridica');
            [$tipo, $documento] = $pessoa === 'F' ? array('1', Cnab::digitos($v('D024_Cpf'))) : ($pessoa === 'J' ? array('2', Cnab::digitos($v('D024_Cnpj'))) : array('', ''));
            $protesto1 = $v('D024_Flag_Protestar') !== 'N' ? $c('D007_Instrucao_Protesto_1') : '';
            $cep = str_replace(array('.', '-', ' '), '', trim($v('D024_Cep')));
            $dia = (new \DateTimeImmutable($v('T117_Data_Vencimento')))->modify('+1 day')->format('Y-m-d');
            $s .= $cabecalho('P')
                . $agencia()
                . Cnab::alfa(1, '')
                . Cnab::alfa(20, $v('T117_Nosso_Numero'))
                . Cnab::num('Carteira', 1, 0, '1')
                . Cnab::num('Forma de cadastro', 1, 0, '1')
                . Cnab::alfa(1, '2')
                . Cnab::num('Emissão do boleto', 1, 0, '2')
                . Cnab::alfa(1, '2')
                . Cnab::alfa(15, $v('T002_Numero_Duplicata'))
                . Cnab::data('Vencimento', 8, $v('T117_Data_Vencimento'))
                . Cnab::num('Valor', 15, 2, $v('T117_Valor_Total'))
                . Cnab::num('Agência cobradora', 5, 0, '00000')
                . Cnab::alfa(1, '')
                . Cnab::num('Espécie', 2, 0, '02')
                . Cnab::alfa(1, $c('D007_Aceite'))
                . Cnab::data('Emissão', 8, $v('T117_Data_Emissao'))
                . Cnab::num('Código do juros', 1, 0, '1')
                . Cnab::data('Data do juros', 8, $dia)
                . Cnab::num('Juros do dia', 15, 2, Cnab::jurosDoDia((float) $v('T117_Percentual_Juros_Dia'), (float) $v('T002_Valor_Total')))
                . Cnab::num('Código do desconto 1', 1, 0, '0')
                . Cnab::num('Data do desconto 1', 8, 0, '')
                . Cnab::num('Desconto 1', 15, 2, '')
                . Cnab::num('IOF', 15, 2, '')
                . Cnab::num('Abatimento', 15, 2, '')
                . Cnab::alfa(25, '')
                . Cnab::num('Código para protesto', 1, 0, $protesto1 === '' ? '3' : $protesto1)
                . Cnab::num('Dias para protesto', 2, 0, $c('D007_Instrucao_Protesto_2'))
                . Cnab::num('Código para baixa', 1, 0, '')
                . Cnab::num('Dias para baixa', 3, 0, '')
                . Cnab::num('Moeda', 2, 0, '09')
                . Cnab::num('Contrato', 10, 0, '')
                . Cnab::alfa(1, '1')
                . Cnab::LINHA;
            // O legado manda o sufixo do CEP de uma variável que não existe: sai sempre 000.
            $s .= $cabecalho('Q')
                . Cnab::num('Tipo de inscrição do pagador', 1, 0, $tipo)
                . Cnab::num('Inscrição do pagador', 15, 0, $documento)
                . Cnab::alfa(40, Cnab::limpo($v('D024_Nome_Empresa')))
                . Cnab::alfa(40, Cnab::limpo($v('D024_Endereco')))
                . Cnab::alfa(15, Cnab::limpo($v('D024_Bairro')))
                . Cnab::num('CEP', 5, 0, substr($cep, 0, 5))
                . Cnab::num('Sufixo do CEP', 3, 0, '')
                . Cnab::alfa(15, Cnab::limpo($v('D020_Nome_Cidade')))
                . Cnab::alfa(2, $v('D018_UF'))
                . Cnab::num('Tipo do avalista', 1, 0, '')
                . Cnab::num('Inscrição do avalista', 15, 0, '')
                . Cnab::alfa(40, '')
                . Cnab::num('Brancos', 3, 0, '')
                . Cnab::alfa(20, '')
                . Cnab::alfa(8, '')
                . Cnab::LINHA;
            $codigoMulta = $c('D007_Flag_Tipo_Multa') === 'V' ? 1 : 2;
            $multa = $codigoMulta === 1
                ? round(((float) $v('T117_Percentual_Multa') / 100) * (float) $v('T117_Valor_Total'), 2)
                : $v('T117_Percentual_Multa');
            $s .= $cabecalho('R')
                . Cnab::num('Código do desconto 2', 1, 0, '0')
                . Cnab::num('Data do desconto 2', 8, 0, '')
                . Cnab::num('Desconto 2', 15, 2, '')
                . Cnab::num('Código do desconto 3', 1, 0, '0')
                . Cnab::num('Data do desconto 3', 8, 0, '')
                . Cnab::num('Desconto 3', 15, 2, '')
                . Cnab::num('Código da multa', 1, 0, $codigoMulta)
                . Cnab::data('Data da multa', 8, $dia)
                . Cnab::num('Multa', 15, 2, $multa)
                . Cnab::alfa(10, '')
                . Cnab::alfa(40, '')
                . Cnab::alfa(40, '')
                . Cnab::alfa(20, '')
                . Cnab::num('Ocorrência do pagador', 8, 0, '')
                . Cnab::num('Banco do débito', 3, 0, '')
                . Cnab::num('Agência do débito', 5, 0, '')
                . Cnab::num('DV agência do débito', 1, 0, '')
                . Cnab::num('Conta do débito', 12, 0, '')
                . Cnab::alfa(1, '')
                . Cnab::alfa(1, '')
                . Cnab::num('Aviso de débito automático', 1, 0, '2')
                . Cnab::alfa(9, '')
                . Cnab::LINHA;
        }
        $registrosLote++;
        $registrosArquivo++;
        $s .= Cnab::num('Banco', 3, 0, '001') . Cnab::num('Lote', 4, 0, '0001') . Cnab::num('Tipo', 1, 0, '5')
            . Cnab::alfa(9, '')
            . Cnab::num('Registros do lote', 6, 0, $registrosLote)
            . Cnab::num('Soma dos valores', 18, 2, '')
            . Cnab::num('Soma das moedas', 18, 5, '')
            . Cnab::num('Aviso de débito', 6, 0, '')
            . Cnab::alfa(165, '')
            . Cnab::alfa(10, '')
            . Cnab::LINHA;
        $registrosArquivo++;
        return $s . Cnab::num('Banco', 3, 0, '001') . Cnab::num('Lote', 4, 0, '9999') . Cnab::num('Tipo', 1, 0, '9')
            . Cnab::alfa(9, '')
            . Cnab::num('Lotes', 6, 0, '1')
            . Cnab::num('Registros do arquivo', 6, 0, $registrosArquivo)
            . Cnab::num('Contas', 6, 0, '')
            . Cnab::alfa(205, '')
            . Cnab::LINHA;
    }
}
