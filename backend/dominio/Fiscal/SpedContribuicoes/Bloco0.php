<?php

namespace Fx\Dominio\Fiscal\SpedContribuicoes;

use Fx\Dominio\Fiscal\SpedFiscal\LeituraFalhou;
use Fx\Dominio\Fiscal\SpedFiscal\Texto;

/** Bloco 0: a abertura e os cadastros que os outros blocos citam (bloco_0.php). */
final class Bloco0
{
    private const COM_IMPOSTO_EMITIDA = '(T007_Valor_Total_PIS > 0 OR T007_Valor_Total_COFINS > 0)';
    private const COM_IMPOSTO_RECEBIDA = '(T013_Valor_Total_PIS > 0 OR T013_Valor_Total_COFINS > 0)';
    private const AUTORIZADA = "((T007_Numero_Protocolo_Nfe > 0 AND T007_Flag_ACP IN ('6', '8')) OR (T007_Flag_ACP = '7' AND T007_Flag_Travar_Nota = 'S'))";
    private const DA_EMITIDA = ' LEFT JOIN T007A ON T007A_T007_Id = T007_Id';
    private const DA_RECEBIDA = ' LEFT JOIN T013A ON T013A_T013_Id = T013_Id';

    private const PARTICIPANTE = 'SELECT D024_Id, D024_Flag_Pessoa_Fisica_Juridica, D024_Cnpj, D024_Cpf, D024_Inscricao_Estadual, D024_Nome_Empresa, D030_Codigo_Pais, D020_Codigo_IBGE, D024_Endereco, D024_Numero, D024_Complemento, D024_Bairro';
    private const PRODUTO = 'SELECT D001_Id AS id, D001_Codigo_Produto AS codigo, D001_Descricao_Produto AS descricao, D037_Id AS unidade_id, D037_Unidade AS unidade, D001_Flag_Tipo_Item AS tipo, D005_Classificacao_Fiscal AS ncm';
    private const CONTA = 'SELECT D014_Id AS id, D014_Codigo_Plano_Conta_Fiscal AS codigo, D014_SubConta AS nome, D014_Data_Inclusao AS data, D014_Codigo_Natureza_Conta_Corrente AS natureza,'
        . ' D014_Codigo_Indicador_Conta_Corrente AS indicador, D014_Mascara_Plano_Conta_Fiscal AS referencial';

    public static function linhas(Arquivo $arquivo): array
    {
        $empresa = $arquivo->matriz;
        $cnpj = $arquivo->cnpj;
        $suframa = (string) $empresa['C004_Numero_Suframa'];
        $movimento = self::temMovimento($arquivo);
        $linhas = array(
            Texto::registro(array(
                '0000', '006', $arquivo->pedido['tipoEscrituracao'], $arquivo->pedido['situacaoEspecial'], $arquivo->pedido['tipoEscrituracao'] === '1' ? $arquivo->pedido['numeroRecibo'] : '',
                Texto::data($arquivo->pedido['dataInicial']), Texto::data($arquivo->pedido['dataFinal']), $empresa['C004_Nome_Empresa'], $cnpj, $empresa['D018_UF'], $empresa['D020_Codigo_IBGE'],
                strlen($suframa) === 9 ? $suframa : '', $empresa['C004_Flag_Natureza_Pessoa_Juridica'], $empresa['C004_Flag_Tipo_Atividade'],
            )),
            $movimento ? '|0001|0|' : '|0001|1|',
        );
        if ($movimento) {
            $contas = self::contas($arquivo);
            array_push(
                $linhas,
                self::contador($arquivo),
                ...self::regime($arquivo, $empresa),
                ...array(Texto::registro(array('0140', $empresa['C004_Id'], $empresa['C004_Nome_Empresa'], $cnpj, $empresa['D018_UF'], '', $empresa['D020_Codigo_IBGE'], '', ''))),
                ...self::participantes($arquivo),
                ...self::produtos($arquivo),
                ...self::naturezas($arquivo),
                ...self::planoDeContas($arquivo, $contas, $cnpj),
                ...self::centrosDeCusto($arquivo, $contas),
            );
        }
        if (!$movimento && $arquivo->temDocumento) {
            $arquivo->pendencias[] = 'Há nota no período, mas nenhuma que abra o bloco 0: os cadastros que ela cita não saem.';
        }
        $linhas[] = '|0990|' . (count($linhas) + 1) . '|';
        return $linhas;
    }

    /** A nota sem protocolo (serviço contratado, modelo 1, energia), sozinha, não abre o bloco 0 (bloco_0.php:33-66). */
    private static function temMovimento(Arquivo $arquivo): bool
    {
        return $arquivo->ler(
            'SELECT 1 AS movimento FROM T007' . self::DA_EMITIDA . ' LEFT JOIN D006 ON D006_Id = T007_D006_Id WHERE ' . Arquivo::emitida() . ' AND T007_Numero_Protocolo_Nfe > 0'
            . ' AND (' . self::COM_IMPOSTO_EMITIDA . ' OR D006_Situacao_Tributaria_PIS IN (6, 8, 9) OR D006_Situacao_Tributaria_COFINS IN (6, 8, 9))'
            . ' UNION SELECT 1 FROM T013' . self::DA_RECEBIDA . ' WHERE ' . $arquivo->recebida() . ' AND T013_Numero_Protocolo_Nfe > 0 AND ' . self::COM_IMPOSTO_RECEBIDA,
            array(...$arquivo->dias(), ...$arquivo->horas()),
        ) !== array();
    }

    private static function contador(Arquivo $arquivo): string
    {
        $contador = $arquivo->ler(
            'SELECT C007_Nome, C007_Cpf, C007_Crc, C007_Cnpj, C007_Cep, C007_Endereco, C007_Numero, C007_Complemento, C007_Bairro, C007_DDD_Telefone, C007_Telefone, C007_Email, D020_Codigo_IBGE'
            . ' FROM C007 LEFT JOIN D020 ON D020_Id = C007_D020_Id WHERE C007_Id = ?',
            array($arquivo->pedido['contador']),
        )[0] ?? throw new LeituraFalhou();
        $numeros = static fn (?string $texto): string => (string) preg_replace('/[^0-9]/', '', (string) $texto);
        $campos = array(
            '0100', $contador['C007_Nome'], $numeros($contador['C007_Cpf']), Texto::codigo($contador['C007_Crc']), $numeros($contador['C007_Cnpj']), $numeros($contador['C007_Cep']), $contador['C007_Endereco'], $contador['C007_Numero'],
            $contador['C007_Complemento'], $contador['C007_Bairro'], $numeros($contador['C007_DDD_Telefone'] . $contador['C007_Telefone']), '', $contador['C007_Email'], $contador['D020_Codigo_IBGE'],
        );
        foreach (array(1 => 'Nome', 2 => 'CPF', 3 => 'CRC') as $posicao => $campo) {
            if ((string) $campos[$posicao] === '') {
                $arquivo->pendencias[] = 'Falta ' . $campo . ' do contador no cadastro.';
            }
        }
        return Texto::registro($campos);
    }

    /** 0110, 0111 e 0120 (bloco_0.php:137-172). O 0111 sai zerado e o 0120 sai vazio em todo dezembro, como no Hardness. */
    private static function regime(Arquivo $arquivo, array $empresa): array
    {
        $incidencia = (string) $empresa['C004_Flag_Incidencia_Tributaria'];
        $metodo = (int) $empresa['C004_Flag_Metodo_Apropriacao_Credito'] > 0 ? (string) $empresa['C004_Flag_Metodo_Apropriacao_Credito'] : '';
        $linhas = array(Texto::registro(array('0110', $incidencia, $metodo, $empresa['C004_Flag_Tipo_Contribuicao'], $incidencia === '2' ? '9' : '')));
        if ($metodo === '2' && in_array($incidencia, array('1', '3'), true)) {
            $linhas[] = '|0111|0000|0000|0000|0000|0000|';
        }
        if (substr($arquivo->pedido['dataInicial'], 5, 2) === '12') {
            $linhas[] = '|0120|||';
        }
        return $linhas;
    }

    /** Quem aparece nas notas e nos conhecimentos do período (bloco_0.php:228-365). O Hardness não ordena; aqui a ordem é a do código. */
    private static function participantes(Arquivo $arquivo): array
    {
        $linhas = $arquivo->ler(
            self::PARTICIPANTE . ' FROM ('
            . 'SELECT T007_D024_Id AS id FROM T007' . self::DA_EMITIDA . ' WHERE ' . Arquivo::emitida() . ' AND ' . self::AUTORIZADA . ' AND ' . self::COM_IMPOSTO_EMITIDA
            . ' UNION SELECT T013_D024_Id FROM T013' . self::DA_RECEBIDA . ' WHERE ' . $arquivo->recebida() . ' AND ' . self::COM_IMPOSTO_RECEBIDA
            . " AND ((T013_Tipo = '1' AND T013_Numero_Protocolo_Nfe > 0) OR T013_Tipo IN ('5', '6', '7', '8', '10', '11'))"
            . ' UNION SELECT transportador.D024_Id FROM T084 INNER JOIN D022 ON D022_Id = T084_D022_Id INNER JOIN D024 AS transportador ON transportador.D024_Cnpj = D022_Cnpj'
            . ' WHERE T084_Data_Lancamento >= ? AND T084_Data_Lancamento <= ? AND T084_C004_Id = ? AND T084_Chave_Acesso_Cte > 0'
            . ') AS citados INNER JOIN D024 ON D024_Id = citados.id LEFT JOIN D020 ON D020_Id = D024_D020_Id LEFT JOIN D030 ON D030_Id = D024_D030_Id WHERE D024_Id > 0 ORDER BY D024_Id',
            array(...$arquivo->dias(), ...$arquivo->horas(), ...$arquivo->dias()),
        );
        // Depois, quem só os outros blocos citam, na ordem em que aparece.
        array_push($linhas, ...$arquivo->citados(
            self::PARTICIPANTE . ' FROM D024 LEFT JOIN D020 ON D020_Id = D024_D020_Id LEFT JOIN D030 ON D030_Id = D024_D030_Id WHERE D024_Id > 0 AND D024_Id IN (%1$s) ORDER BY FIELD(D024_Id, %1$s)',
            array_values(array_diff(array_keys($arquivo->participantes), array_column($linhas, 'D024_Id'))),
        ));
        return array_map(static function (array $linha): string {
            // I: estrangeiro, sem documento. F: só CPF. J: só CNPJ.
            $pessoa = $linha['D024_Flag_Pessoa_Fisica_Juridica'];
            $ie = trim((string) $linha['D024_Inscricao_Estadual']);
            return Texto::registro(array(
                '0150', $linha['D024_Id'], trim((string) $linha['D024_Nome_Empresa']), $linha['D030_Codigo_Pais'],
                in_array($pessoa, array('I', 'F'), true) ? '' : Texto::codigo($linha['D024_Cnpj']), in_array($pessoa, array('I', 'J'), true) ? '' : Texto::codigo($linha['D024_Cpf']),
                $pessoa === 'I' || $ie === 'ISENTO' ? '' : Texto::codigo($ie), $linha['D020_Codigo_IBGE'], '', trim((string) $linha['D024_Endereco']), $linha['D024_Numero'],
                Texto::espacos(substr(Texto::limpo($linha['D024_Complemento']), 0, 60)), trim((string) $linha['D024_Bairro']),
            ));
        }, $linhas);
    }

    /** As unidades (0190), na ordem em que os produtos as citam, e os produtos (0200) das notas do período (bloco_0.php:435-665). */
    private static function produtos(Arquivo $arquivo): array
    {
        $produtos = $arquivo->ler(
            self::PRODUTO . ' FROM ('
            . 'SELECT T008_D009_Id AS id FROM T008 INNER JOIN T007 ON T007_Id = T008_T007_Id' . self::DA_EMITIDA . ' WHERE ' . Arquivo::emitida() . ' AND ' . self::AUTORIZADA . ' AND ' . self::COM_IMPOSTO_EMITIDA
            . ' UNION SELECT T014_D009_Id FROM T014 INNER JOIN T013 ON T013_Id = T014_T013_Id' . self::DA_RECEBIDA . ' WHERE ' . $arquivo->recebida() . ' AND ' . self::COM_IMPOSTO_RECEBIDA
            . " AND ((T013_Tipo = '1' AND T013_Numero_Protocolo_Nfe > 0) OR T013_Tipo IN ('5', '10'))"
            . ') AS produtos INNER JOIN D009 ON D009_Id = produtos.id INNER JOIN D049 ON D049_Id = D009_D049_Id INNER JOIN D001 ON D001_Id = D049_D001_Id LEFT JOIN D037 ON D037_Id = D001_D037_Id LEFT JOIN D005 ON D005_Id = D001_D005_Id'
            . ' GROUP BY D001_Id ORDER BY D001_Codigo_Produto, D001_Id',
            array(...$arquivo->dias(), ...$arquivo->horas()),
        );
        // Depois, os que só o bloco C cita.
        array_push($produtos, ...$arquivo->citados(
            self::PRODUTO . ' FROM D001 LEFT JOIN D037 ON D037_Id = D001_D037_Id LEFT JOIN D005 ON D005_Id = D001_D005_Id WHERE D001_Id IN (%1$s) ORDER BY FIELD(D001_Id, %1$s)',
            array_values(array_diff(array_keys($arquivo->produtos), array_column($produtos, 'id'))),
        ));
        // Primeiro as unidades dos itens das notas, e depois as do cadastro do produto.
        foreach ($produtos as $produto) {
            if ((int) $produto['unidade_id'] > 0) {
                $arquivo->unidades[$produto['unidade_id']] = true;
            }
        }
        $unidades = $arquivo->citados('SELECT D037_Id AS id, D037_Unidade AS unidade, D037_Descricao_Unidade AS descricao FROM D037 WHERE D037_Id IN (%1$s) ORDER BY FIELD(D037_Id, %1$s)', array_keys($arquivo->unidades));
        return array(
            ...array_map(static fn (array $unidade): string => Texto::registro(array('0190', $unidade['unidade'], $unidade['descricao'])), $unidades),
            ...array_map(static fn (array $produto): string => Texto::registro(array(
                '0200', $produto['codigo'], $produto['descricao'], '', '', $produto['unidade'], $produto['tipo'], $produto['ncm'], '', substr((string) $produto['ncm'], 0, 2), '', '',
            )), $produtos),
        );
    }

    /** O 0400 dos CFOPs que o bloco C cita, com a descrição da primeira natureza de cada um (bloco_0.php:668-692). */
    private static function naturezas(Arquivo $arquivo): array
    {
        $linhas = array();
        foreach ($arquivo->citados('SELECT D006_Id AS id, D006_Codigo_CFOP AS cfop, D006_Descricao AS descricao FROM D006 WHERE D006_Id IN (%1$s) ORDER BY FIELD(D006_Id, %1$s)', array_keys($arquivo->naturezas)) as $natureza) {
            $cfop = Texto::codigo($natureza['cfop']);
            $linhas[$cfop] ??= Texto::registro(array('0400', $cfop, $natureza['descricao']));
        }
        return array_values($linhas);
    }

    /** As contas ativas da natureza de operação dos itens e dos conhecimentos, com o centro de custo (bloco_0.php:719-811). */
    private static function contas(Arquivo $arquivo): array
    {
        return $arquivo->ler(
            self::CONTA . ', D073_Id AS centro_id, D073_Nome AS centro FROM ('
            . 'SELECT T008_D006_Id AS natureza FROM T008 INNER JOIN T007 ON T007_Id = T008_T007_Id' . self::DA_EMITIDA . ' WHERE ' . Arquivo::emitida() . ' AND ' . self::AUTORIZADA . ' AND ' . self::COM_IMPOSTO_EMITIDA
            . ' UNION SELECT T014_D006_Id FROM T014 INNER JOIN T013 ON T013_Id = T014_T013_Id' . self::DA_RECEBIDA . ' WHERE ' . $arquivo->recebida() . " AND T013_Numero_Protocolo_Nfe > 0 AND T013_Tipo = '1' AND " . self::COM_IMPOSTO_RECEBIDA
            . " UNION SELECT T084_D006_Id FROM T084 INNER JOIN D006 ON D006_Id = T084_D006_Id WHERE T084_Data_Lancamento >= ? AND T084_Data_Lancamento <= ? AND T084_C004_Id = ? AND T084_Flag_Cancelado != 'S' AND T084_Flag_Entrada_Saida = 'E'"
            . " AND T084_Numero_Protocolo_Cte > 0 AND (D006_Flag_Isento_PIS != 'S' OR D006_Flag_Isento_COFINS != 'S') AND T084_Modelo IN ('07', '08', '8B', '09', '10', '11', '26', '27', '57', '67', '63')"
            . ") AS usadas INNER JOIN D006 ON D006_Id = usadas.natureza INNER JOIN D014 ON D014_Id = D006_D014_Id LEFT JOIN D073 ON D073_Id = D014_D073_Id WHERE D014_Flag_Ativo = 'S' GROUP BY D014_Id ORDER BY D014_Id",
            array(...$arquivo->dias(), ...$arquivo->horas(), ...$arquivo->dias()),
        );
    }

    /** O 0500 das contas usadas e, depois, das que só os outros blocos citam. A inativa vira pendência: no Hardness, sai um 0500 vazio. */
    private static function planoDeContas(Arquivo $arquivo, array $contas, string $cnpj): array
    {
        $faltam = array_values(array_diff(array_keys($arquivo->contas), array_column($contas, 'id')));
        if ($faltam !== array()) {
            $citadas = $arquivo->citados(self::CONTA . " FROM D014 WHERE D014_Flag_Ativo = 'S' AND D014_Id IN (%1\$s) ORDER BY FIELD(D014_Id, %1\$s)", $faltam);
            foreach (array_diff($faltam, array_column($citadas, 'id')) as $id) {
                $arquivo->pendencias[] = 'A conta ' . $arquivo->contas[$id] . ' está inativa e sai citada sem o cadastro.';
            }
            array_push($contas, ...$citadas);
        }
        return array_map(static fn (array $conta): string => Texto::registro(array(
            '0500', Texto::data((string) $conta['data']), $conta['natureza'], $conta['indicador'], '1', $conta['codigo'], $conta['nome'], $conta['referencial'], $cnpj,
        )), $contas);
    }

    /** A data fixa é a do Hardness (bloco_0.php:942). */
    private static function centrosDeCusto(Arquivo $arquivo, array $contas): array
    {
        $centros = array();
        foreach ($contas as $conta) {
            if ((int) $conta['centro_id'] > 0) {
                $centros[$conta['centro_id']] = Texto::registro(array('0600', '10102012', $conta['centro_id'], $conta['centro']));
            }
        }
        ksort($centros);
        // Depois, os que só o bloco C cita.
        foreach ($arquivo->citados('SELECT D073_Id AS id, D073_Nome AS centro FROM D073 WHERE D073_Id IN (%1$s) ORDER BY FIELD(D073_Id, %1$s)', array_keys(array_diff_key($arquivo->centros, $centros))) as $centro) {
            $centros[] = Texto::registro(array('0600', '10102012', $centro['id'], $centro['centro']));
        }
        return array_values($centros);
    }
}
