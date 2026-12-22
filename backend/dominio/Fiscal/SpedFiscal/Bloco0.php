<?php

namespace Fx\Dominio\Fiscal\SpedFiscal;

/** Bloco 0: a abertura, a empresa, o contador e os participantes das notas (bloco_0.php). */
final class Bloco0
{
    public static function linhas(Arquivo $arquivo): array
    {
        $linhas = array(...self::empresa($arquivo), self::contador($arquivo), ...self::participantes($arquivo));
        $linhas[] = '|0990|' . (count($linhas) + 1) . '|';
        return $linhas;
    }

    private static function empresa(Arquivo $arquivo): array
    {
        $empresa = $arquivo->ler(
            'SELECT C004_Numero_Suframa, C004_Flag_Tipo_Atividade, C004_Nome_Empresa, C004_Cnpj, D018_UF, C004_Inscricao_Estadual, D020_Codigo_IBGE,'
            . ' C004_Inscricao_Municipal, C004_Telefone, C004_Fax, C004_Nome_Abreviado, C004_Cep, C004_Logradouro, C004_Numero, C004_Complemento, C004_Bairro,'
            . ' C004_DDD_Fax, C004_E_Mail, C004_DDD_Telefone, C004_Classificacao_Contribuinte'
            . ' FROM C004 LEFT JOIN D018 ON D018_Id = C004_D018_Id LEFT JOIN D020 ON D020_Id = C004_D020_Id WHERE C004_Id = ?',
            array($arquivo->empresa),
        )[0] ?? throw new LeituraFalhou();
        $suframa = (string) $empresa['C004_Numero_Suframa'];
        // 0 é indústria ou equiparado; todo o resto é 1.
        $atividade = (string) $empresa['C004_Flag_Tipo_Atividade'] === '0' ? '0' : '1';
        $linhas = array(
            Texto::registro(array(
                '0000',
                trim($arquivo->opcoes['CodigoLayoutSPED'] ?? ''),
                $arquivo->pedido['tipoEscrituracao'],
                Texto::data($arquivo->pedido['dataInicial']),
                Texto::data($arquivo->pedido['dataFinal']),
                Texto::limpo($empresa['C004_Nome_Empresa']),
                Texto::codigo($empresa['C004_Cnpj']),
                '',
                trim((string) $empresa['D018_UF']),
                Texto::codigo($empresa['C004_Inscricao_Estadual']),
                trim((string) $empresa['D020_Codigo_IBGE']),
                Texto::codigo($empresa['C004_Inscricao_Municipal']),
                strlen($suframa) === 9 ? $suframa : '',
                trim($arquivo->opcoes['PerfilSPEDFiscal'] ?? ''),
                $atividade,
            )),
            '|0001|0|',
        );
        if ($atividade === '0') {
            $linhas[] = Texto::registro(array('0002', trim((string) $empresa['C004_Classificacao_Contribuinte'])));
        }
        $linhas[] = Texto::registro(array(
            '0005',
            Texto::limpo($empresa['C004_Nome_Abreviado']),
            Texto::codigo($empresa['C004_Cep']),
            Texto::limpo($empresa['C004_Logradouro']),
            trim((string) $empresa['C004_Numero']),
            Texto::limpo($empresa['C004_Complemento']),
            Texto::limpo($empresa['C004_Bairro']),
            Texto::codigo($empresa['C004_DDD_Telefone']) . Texto::codigo($empresa['C004_Telefone']),
            Texto::codigo($empresa['C004_DDD_Fax']) . Texto::codigo($empresa['C004_Fax']),
            Texto::limpo($empresa['C004_E_Mail']),
        ));
        return $linhas;
    }

    private static function contador(Arquivo $arquivo): string
    {
        $contador = $arquivo->ler(
            'SELECT C007_Nome, C007_Cpf, C007_Crc, C007_Cnpj, C007_Cep, C007_Endereco, C007_Numero, C007_Complemento, C007_Bairro, C007_DDD_Telefone, C007_Telefone, C007_Email, D020_Codigo_IBGE'
            . ' FROM C007 LEFT JOIN D020 ON D020_Id = C007_D020_Id WHERE C007_Id = ?',
            array($arquivo->pedido['contador']),
        )[0] ?? throw new LeituraFalhou();
        $campos = array(
            '0100',
            Texto::limpo($contador['C007_Nome']),
            Texto::codigo($contador['C007_Cpf']),
            Texto::codigo($contador['C007_Crc']),
            Texto::codigo($contador['C007_Cnpj']),
            Texto::codigo($contador['C007_Cep']),
            trim((string) $contador['C007_Endereco']),
            trim((string) $contador['C007_Numero']),
            trim((string) $contador['C007_Complemento']),
            trim((string) $contador['C007_Bairro']),
            Texto::codigo($contador['C007_DDD_Telefone']) . Texto::codigo($contador['C007_Telefone']),
            '',
            trim((string) $contador['C007_Email']),
            trim((string) $contador['D020_Codigo_IBGE']),
        );
        // bloco_0.php:175-189: o Hardness junta estas faltas e nunca as mostra.
        foreach (array(1 => 'Nome', 2 => 'CPF', 3 => 'CRC', 12 => 'E-mail', 13 => 'Cidade') as $posicao => $campo) {
            if ($campos[$posicao] === '') {
                $arquivo->pendencias[] = 'Falta ' . $campo . ' do contador no cadastro.';
            }
        }
        return Texto::registro($campos);
    }

    /**
     * Quem aparece nas notas emitidas e recebidas, nos conhecimentos, nos pagamentos eletrônicos e nas notas
     * referenciadas do período (bloco_0.php:201-417). O Hardness não ordena; aqui a ordem é a do código.
     */
    private static function participantes(Arquivo $arquivo): array
    {
        ['dataInicial' => $inicio, 'dataFinal' => $fim] = $arquivo->pedido;
        $emitida = static fn (string $nota): string => " $nota.T007_Data_Emissao >= ? AND $nota.T007_Data_Emissao <= ? AND $nota.T007_C004_Id = ? AND $nota.T007_Flag_Cancelada != 'S' AND $nota.T007_Numero_Protocolo_Nfe > 0";
        $data = $arquivo->dataDaNotaRecebida;
        $eletronico = " AND nota.T007_Flag_ACP IN ('6', '8') AND D027_Tipo_Forma_Pagamento_NFCE IN (" . Bloco1::MEIOS_ELETRONICOS . ')';
        // O Hardness parte da T008: nota sem item não conta.
        $pagamento = ' FROM T007 AS nota INNER JOIN D027 ON D027_Id = nota.T007_D027_Id INNER JOIN T008 ON T008_T007_Id = nota.T007_Id INNER JOIN D024 AS pago ON pago.D024_Cnpj = ';
        $dias = array($inicio, $fim, $arquivo->empresa);
        $horas = array($inicio . ' 00:00:00', $fim . ' 23:59:59', $arquivo->empresa);
        $origens = array(
            array('SELECT nota.T007_D024_Id AS id FROM T007 AS nota WHERE' . $emitida('nota') . " AND nota.T007_Flag_ACP = '6'", $dias),
            array("SELECT T013_D024_Id FROM T013 WHERE $data >= ? AND $data <= ? AND T013_C004_Id = ? AND T013_Flag_Cancelada != 'S' AND T013_Flag_Estoque_Finalizado = 'S'"
                . " AND ((T013_Tipo = '1' AND T013_Numero_Protocolo_Nfe > 0) OR T013_Tipo IN ('5', '6', '7', '8', '11', '12'))", $horas),
            array('SELECT transportador.D024_Id FROM T084 INNER JOIN D022 ON D022_Id = T084_D022_Id INNER JOIN D024 AS transportador ON transportador.D024_Cnpj = D022_Cnpj'
                . " WHERE T084_Data_Lancamento >= ? AND T084_Data_Lancamento <= ? AND T084_C004_Id = ? AND T084_Flag_Entrada_Saida = 'E' AND T084_Chave_Acesso_Cte > 0", $horas),
            array("SELECT T084_D024_Tomador_Id FROM T084 WHERE T084_Data_Emissao >= ? AND T084_Data_Emissao <= ? AND T084_C004_Id = ? AND T084_Flag_Entrada_Saida = 'S' AND T084_Chave_Acesso_Cte > 0", $horas),
            array('SELECT pago.D024_Id' . $pagamento . "D027_Cnpj_Instituicao_Pagamento AND D027_Cnpj_Instituicao_Pagamento != '' WHERE" . $emitida('nota') . $eletronico, $dias),
            array('SELECT pago.D024_Id' . $pagamento . "D027_Cnpj_Intermediador_Transacao AND D027_Cnpj_Intermediador_Transacao != '' WHERE" . $emitida('nota') . $eletronico, $dias),
            array('SELECT T013_D024_Id FROM T007 AS nota INNER JOIN T132 ON T132_T007_Id = nota.T007_Id INNER JOIN T013 ON T013_Chave_Acesso_Nfe = T132_Chave_Acesso WHERE' . $emitida('nota') . " AND nota.T007_Flag_ACP = '6'", $dias),
            array('SELECT citada.T007_D024_Id FROM T007 AS nota INNER JOIN T132 ON T132_T007_Id = nota.T007_Id INNER JOIN T007 AS citada ON citada.T007_Chave_Acesso_Nfe = T132_Chave_Acesso WHERE' . $emitida('nota') . " AND nota.T007_Flag_ACP = '6'", $dias),
        );
        $linhas = $arquivo->ler(
            'SELECT D024_Id, D024_Flag_Pessoa_Fisica_Juridica, D024_Cnpj, D024_Cpf, D024_Inscricao_Estadual, D024_Nome_Empresa, D030_Codigo_Pais, D020_Codigo_IBGE, D024_Endereco, D024_Numero, D024_Complemento, D024_Bairro'
            . ' FROM (' . implode(' UNION ', array_column($origens, 0)) . ') AS citados INNER JOIN D024 ON D024_Id = citados.id'
            . ' LEFT JOIN D020 ON D020_Id = D024_D020_Id LEFT JOIN D030 ON D030_Id = D024_D030_Id WHERE D024_Id > 0 ORDER BY D024_Id',
            array_merge(...array_column($origens, 1)),
        );
        return array_map(static fn (array $linha): string => self::participante($arquivo, $linha), $linhas);
    }

    private static function participante(Arquivo $arquivo, array $linha): string
    {
        // I: estrangeiro, sem documento. F: só CPF. J: só CNPJ.
        $pessoa = $linha['D024_Flag_Pessoa_Fisica_Juridica'];
        $ie = trim((string) $linha['D024_Inscricao_Estadual']);
        $numero = trim((string) $linha['D024_Numero']);
        $nome = Texto::limpo($linha['D024_Nome_Empresa']);
        if (strlen($numero) > 10) {
            $arquivo->pendencias[] = 'O número do endereço passa de 10 caracteres: ' . $linha['D024_Id'] . ' - ' . $nome . ' (' . $numero . ').';
        }
        return Texto::registro(array(
            '0150',
            $linha['D024_Id'],
            $nome,
            trim((string) $linha['D030_Codigo_Pais']),
            in_array($pessoa, array('I', 'F'), true) ? '' : Texto::codigo($linha['D024_Cnpj']),
            in_array($pessoa, array('I', 'J'), true) ? '' : Texto::codigo($linha['D024_Cpf']),
            $pessoa === 'I' || $ie === 'ISENTO' ? '' : Texto::codigo($ie),
            trim((string) $linha['D020_Codigo_IBGE']),
            '',
            Texto::limpo($linha['D024_Endereco']),
            $numero,
            Texto::limpo($linha['D024_Complemento']),
            Texto::limpo($linha['D024_Bairro']),
        ));
    }
}
