<?php

namespace Fx\Dominio\Financeiro\Cobranca\Remessa;

use Fx\Dominio\Financeiro\Cobranca\Cnab;

/**
 * Remessa Itaú CNAB 400 com registro, porte de bibliotecas/layouts_remessa/341/remessa_341_com_registro.php
 * (mesmos campos, mesma ordem, mesmas escolhas: carteira "I", ocorrência 01, espécie 01, juros do dia
 * sobre o valor do título, registro 2 de multa quando a conta manda multa na remessa).
 */
final class Itau400 implements LayoutDeRemessa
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
            strlen($numero) > 5 => 'O número da conta deve ter no máximo 5 caracteres.',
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
            . Cnab::num('Código do Serviço', 2, 0, '1')
            . Cnab::alfa(15, 'COBRANCA')
            . Cnab::num('Agência', 4, 0, $c('D007_Numero_Agencia'))
            . Cnab::num('Zeros', 2, 0, '')
            . Cnab::num('Conta', 5, 0, $c('D007_Numero_Conta'))
            . Cnab::num('Dac', 1, 0, $c('D007_Digito_Verificador_Conta'))
            . Cnab::alfa(8, '')
            . Cnab::alfa(30, $c('D007_Nome_Conta'))
            . Cnab::num('Código do Banco', 3, 0, '341')
            . Cnab::alfa(15, 'BANCO ITAU SA')
            . Cnab::num('Data de Geração', 6, 0, $hoje->format('dmy'))
            . Cnab::alfa(294, '')
            . Cnab::num('Sequencial', 6, 0, $seq)
            . Cnab::LINHA;

        foreach ($boletos as $b) {
            $v = static fn (string $k): string => (string) ($b[$k] ?? '');
            $seq++;
            [$tipo, $documento] = self::inscricao($b);
            $protesto1 = $protesto2 = '';
            if ($v('D024_Flag_Protestar') !== 'N') {
                $protesto1 = $c('D007_Instrucao_Protesto_1');
                $protesto2 = $c('D007_Instrucao_Protesto_2');
            }
            $cep = str_replace(array('.', '-', ' '), '', trim($v('D024_Cep')));
            $s .= Cnab::num('Tipo de Registro', 1, 0, '1')
                . Cnab::num('Código de Inscrição', 2, 0, $tipo)
                . Cnab::num('CPF/CNPJ', 14, 0, $documento)
                . Cnab::num('Agência', 4, 0, $c('D007_Numero_Agencia'))
                . Cnab::num('Zeros', 2, 0, '')
                . Cnab::num('Conta', 5, 0, $c('D007_Numero_Conta'))
                . Cnab::num('Dígito da Conta', 1, 0, $c('D007_Digito_Verificador_Conta'))
                . Cnab::alfa(4, '')
                . Cnab::num('Instrução/alegação', 4, 0, '')
                . Cnab::alfa(25, $v('T117_Id'))
                . Cnab::num('Nosso Número', 8, 0, $v('T117_Nosso_Numero'))
                . Cnab::num('Quantidade de moeda', 13, 5, '')
                . Cnab::num('Carteira', 3, 0, $c('D007_Tipo_Carteira_Banco_Brasil'))
                . Cnab::alfa(21, '')
                . Cnab::alfa(1, 'I')
                . Cnab::num('Código de Ocorrência', 2, 0, '01')
                . Cnab::alfa(10, $v('T002_Numero_Duplicata'))
                . Cnab::data('Vencimento', 6, $v('T117_Data_Vencimento'))
                . Cnab::num('Valor do Título', 13, 2, $v('T117_Valor_Total'))
                . Cnab::num('Código do Banco', 3, 0, '341')
                . Cnab::num('Agência Cobradora', 5, 0, '')
                . Cnab::alfa(2, '01')
                . Cnab::alfa(1, $v('T117_Aceite') === 'S' ? 'A' : 'N')
                . Cnab::data('Data de Emissão', 6, $v('T117_Data_Emissao'))
                . Cnab::alfa(2, $protesto1)
                . Cnab::alfa(2, $c('D007_Instrucao_Cobranca_2'))
                . Cnab::num('Juros de 1 dia', 13, 2, Cnab::jurosDoDia((float) $v('T117_Percentual_Juros_Dia'), (float) $v('T002_Valor_Total')))
                . Cnab::data('Desconto até', 6, '')
                . Cnab::num('Valor do desconto', 13, 2, '')
                . Cnab::num('Valor do IOF', 13, 2, '')
                . Cnab::num('Abatimento', 13, 2, '')
                . Cnab::num('Código de Inscrição', 2, 0, $tipo)
                . Cnab::num('Número de Inscrição', 14, 0, $documento)
                . Cnab::alfa(30, Cnab::limpo($v('D024_Nome_Empresa')))
                . Cnab::alfa(10, '')
                . Cnab::alfa(40, Cnab::limpo($v('D024_Endereco')) . ', ' . $v('D024_Numero') . ' ' . Cnab::limpo($v('D024_Complemento')))
                . Cnab::alfa(12, Cnab::limpo($v('D024_Bairro')))
                . Cnab::num('CEP', 8, 0, $cep)
                . Cnab::alfa(15, Cnab::limpo($v('D020_Nome_Cidade')))
                . Cnab::alfa(2, $v('D018_UF'))
                . Cnab::alfa(30, '')
                . Cnab::alfa(4, '')
                . Cnab::data('Data de Mora', 6, '')
                . Cnab::num('Prazo', 2, 0, $protesto2)
                . Cnab::alfa(1, '')
                . Cnab::num('Sequencial', 6, 0, $seq)
                . Cnab::LINHA;
            if ((float) $v('T117_Percentual_Multa') > 0 && $c('D007_Flag_Enviar_Multa_Remessa') === 'S') {
                $seq++;
                $codigo = $c('D007_Flag_Tipo_Multa') === 'V' ? 1 : 2;
                $multa = $codigo === 1
                    ? round(((float) $v('T117_Percentual_Multa') / 100) * (float) $v('T117_Valor_Total'), 2)
                    : $v('T117_Percentual_Multa');
                $s .= Cnab::num('Tipo de Registro', 1, 0, '2')
                    . Cnab::num('Código da multa', 1, 0, $codigo)
                    . Cnab::data('Data da multa', 8, $v('T117_Data_Vencimento'))
                    . Cnab::num('Multa', 13, 2, $multa)
                    . Cnab::alfa(371, '')
                    . Cnab::num('Sequencial', 6, 0, $seq)
                    . Cnab::LINHA;
            }
        }
        $seq++;
        return $s . Cnab::num('Tipo de Registro', 1, 0, '9') . Cnab::alfa(393, '') . Cnab::num('Sequencial', 6, 0, $seq) . Cnab::LINHA;
    }

    /** Tipo (01 CPF, 02 CNPJ) e documento do pagador, como os layouts do legado. */
    public static function inscricao(array $b): array
    {
        $pessoa = (string) ($b['D024_Flag_Pessoa_Fisica_Juridica'] ?? '');
        if ($pessoa === 'F') {
            return array('01', Cnab::digitos((string) ($b['D024_Cpf'] ?? '')));
        }
        if ($pessoa === 'J') {
            return array('02', Cnab::digitos((string) ($b['D024_Cnpj'] ?? '')));
        }
        return array('', '');
    }
}
