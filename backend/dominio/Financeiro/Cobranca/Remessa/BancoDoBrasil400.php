<?php

namespace Fx\Dominio\Financeiro\Cobranca\Remessa;

use Fx\Dominio\Financeiro\Cobranca\Cnab;

/**
 * Remessa Banco do Brasil CNAB 400 (convênio de 7 dígitos, registro 7), porte de
 * bibliotecas/layouts_remessa/001/remessa_001_com_registro.php: comando 01, espécie 01, juros do dia,
 * mensagem do boleto no campo de 40 e registro 5 de multa quando a conta tem multa.
 */
final class BancoDoBrasil400 implements LayoutDeRemessa
{
    public function avancaSequencialDaConta(): bool
    {
        return false;
    }

    public function problemaNaConta(array $conta): ?string
    {
        $agencia = (string) ($conta['D007_Numero_Agencia'] ?? '');
        $numero = (string) ($conta['D007_Numero_Conta'] ?? '');
        $dv = (string) ($conta['D007_Digito_Verificador_Conta'] ?? '');
        return match (true) {
            strlen($agencia) <= 0 => 'Não informado o número da agência no cadastro de contas.',
            strlen($agencia) > 4 => 'O número da agência deve ter no máximo 4 caracteres.',
            strlen($numero) <= 0 => 'Não informado o número da conta no cadastro de contas.',
            strlen($numero) > 8 => 'O número da conta deve ter no máximo 8 caracteres.',
            strlen($dv) <= 0 => 'Não informado o dígito verificador da conta no cadastro de contas.',
            strlen($dv) > 2 => 'O dígito verificador da conta deve ter no máximo 2 caracteres.',
            default => null,
        };
    }

    public function gerar(array $conta, array $boletos, int $remessa, \DateTimeImmutable $hoje): string
    {
        $c = static fn (string $k): string => (string) ($conta[$k] ?? '');
        $seq = 1;
        $s = Cnab::num('Tipo de Registro', 1, 0, '0')
            . Cnab::num('Operação', 1, 0, '1')
            . Cnab::alfa(7, 'REMESSA')
            . Cnab::num('Código do Serviço', 2, 0, '01')
            . Cnab::alfa(8, 'COBRANCA')
            . Cnab::alfa(7, '')
            . Cnab::num('Agência', 4, 0, $c('D007_Numero_Agencia'))
            . Cnab::num('DV Agência', 1, 0, $c('D007_Digito_Verificador_Agencia'))
            . Cnab::num('Conta', 8, 0, $c('D007_Numero_Conta'))
            . Cnab::num('Dac', 1, 0, $c('D007_Digito_Verificador_Conta'))
            . Cnab::num('Brancos', 6, 0, '000000')
            . Cnab::alfa(30, Cnab::limpo($c('C004_Nome_Empresa')))
            . Cnab::alfa(18, '001BANCODOBRASIL')
            . Cnab::num('Data de Geração', 6, 0, $hoje->format('dmy'))
            . Cnab::num('Sequencial da Remessa', 7, 0, $remessa)
            . Cnab::alfa(22, '')
            . Cnab::num('Convênio', 7, 0, $c('D007_Numero_Convenio'))
            . Cnab::alfa(258, '')
            . Cnab::num('Sequencial', 6, 0, $seq)
            . Cnab::LINHA;
        $cnpjEmpresa = Cnab::digitos($c('C004_Cnpj'));
        foreach ($boletos as $b) {
            $v = static fn (string $k): string => (string) ($b[$k] ?? '');
            $seq++;
            [$tipo, $documento] = Itau400::inscricao($b);
            $protesto1 = $v('D024_Flag_Protestar') !== 'N' ? $c('D007_Instrucao_Protesto_1') : '';
            $cep = str_replace(array('.', '-', ' '), '', trim($v('D024_Cep')));
            $s .= Cnab::num('Tipo de Registro', 1, 0, '7')
                . Cnab::num('Código de Inscrição', 2, 0, $tipo)
                . Cnab::num('CPF/CNPJ', 14, 0, $cnpjEmpresa)
                . Cnab::num('Agência', 4, 0, $c('D007_Numero_Agencia'))
                . Cnab::num('DV Agência', 1, 0, $c('D007_Digito_Verificador_Agencia'))
                . Cnab::num('Conta', 8, 0, $c('D007_Numero_Conta'))
                . Cnab::num('Dígito da Conta', 1, 0, $c('D007_Digito_Verificador_Conta'))
                . Cnab::num('Convênio', 7, 0, $c('D007_Numero_Convenio'))
                . Cnab::alfa(25, '')
                . Cnab::num('Nosso Número', 17, 0, $v('T117_Nosso_Numero'))
                . Cnab::num('Número da Prestação', 2, 0, '')
                . Cnab::num('Grupo de Valor', 2, 0, '')
                . Cnab::alfa(3, '')
                . Cnab::alfa(1, '')
                . Cnab::alfa(3, '')
                . Cnab::num('Variação da carteira', 3, 0, $c('D007_Variacao_Carteira'))
                . Cnab::num('Conta Caução', 1, 0, '0')
                . Cnab::num('Borderô', 6, 0, '000000')
                . Cnab::alfa(5, $c('D007_Tipo_Cobranca'))
                . Cnab::num('Carteira', 2, 0, $c('D007_Tipo_Carteira_Banco_Brasil'))
                . Cnab::num('Comando', 2, 0, '01')
                . Cnab::alfa(10, $v('T002_Numero_Duplicata'))
                . Cnab::data('Vencimento', 6, $v('T117_Data_Vencimento'))
                . Cnab::num('Valor do Título', 13, 2, $v('T117_Valor_Total'))
                . Cnab::num('Código do Banco', 3, 0, '001')
                . Cnab::num('Agência Cobradora', 4, 0, '')
                . Cnab::alfa(1, '')
                . Cnab::num('Espécie', 2, 0, '01')
                . Cnab::alfa(1, 'N')
                . Cnab::data('Data de Emissão', 6, $v('T117_Data_Emissao'))
                . Cnab::num('Instrução 1', 2, 0, $protesto1)
                . Cnab::num('Instrução 2', 2, 0, $c('D007_Instrucao_Protesto_2'))
                . Cnab::num('Juros de 1 dia', 13, 2, Cnab::jurosDoDia((float) $v('T117_Percentual_Juros_Dia'), (float) $v('T002_Valor_Total')))
                . Cnab::data('Desconto até', 6, '')
                . Cnab::num('Valor do desconto', 13, 2, '')
                . Cnab::num('Valor do IOF', 13, 2, '')
                . Cnab::num('Abatimento', 13, 2, '')
                . Cnab::num('Código de Inscrição', 2, 0, $tipo)
                . Cnab::num('Número de Inscrição', 14, 0, $documento)
                . Cnab::alfa(37, Cnab::limpo($v('D024_Nome_Empresa')))
                . Cnab::alfa(3, '')
                . Cnab::alfa(40, Cnab::limpo($v('D024_Endereco')) . ', ' . $v('D024_Numero'))
                . Cnab::alfa(12, Cnab::limpo($v('D024_Bairro')))
                . Cnab::num('CEP', 8, 0, $cep)
                . Cnab::alfa(15, Cnab::limpo($v('D020_Nome_Cidade')))
                . Cnab::alfa(2, $v('D018_UF'))
                . Cnab::alfa(40, Cnab::limpo($v('T117_Instrucoes')))
                . Cnab::alfa(2, '')
                . Cnab::alfa(1, '')
                . Cnab::num('Sequencial', 6, 0, $seq)
                . Cnab::LINHA;
            $multa = (float) $c('D007_Percentual_Multa');
            if ($multa > 0) {
                $seq++;
                $inicio = (new \DateTimeImmutable($v('T117_Data_Vencimento')))->modify('+1 day')->format('Y-m-d');
                $s .= Cnab::num('Registro', 1, 0, '5')
                    . Cnab::alfa(2, '99')
                    . Cnab::num('Tipo da Multa', 1, 0, '2')
                    . Cnab::data('Início da multa', 6, $inicio)
                    . Cnab::num('Percentual da Multa', 12, 2, $c('D007_Percentual_Multa'))
                    . Cnab::num('Brancos', 3, 0, '90')
                    . Cnab::alfa(369, '')
                    . Cnab::num('Sequencial', 6, 0, $seq)
                    . Cnab::LINHA;
            }
        }
        $seq++;
        return $s . Cnab::num('Tipo de Registro', 1, 0, '9') . Cnab::alfa(393, '') . Cnab::num('Sequencial', 6, 0, $seq) . Cnab::LINHA;
    }
}
