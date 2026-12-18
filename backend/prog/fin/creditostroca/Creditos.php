<?php

namespace Fx\Prog\Fin\Creditostroca;

use Fx\Framework\Contexto;
use Fx\Prog\Fin\Receber\Titulos;

/**
 * O crédito troca do cliente, como o fin001GridCreditoTrocaCentral do legado: o gerado são os
 * títulos (a receber e a pagar) de portador com D027/D031_Flag_Credito_Antecipado 2, o utilizado
 * os de flag 4, fora os cancelados e os agrupados; o saldo é a diferença. O Recalcular é o
 * CALL D024_Gravar_Totalizacao que o legado roda ao abrir o cliente e em volta do abatimento:
 * refaz D024_Valor_Credito_Troca e o saldo de crédito dos títulos.
 */
final class Creditos
{
    public const PERMISSAO = 35;
    public const RECALCULAR = 'recalcularCreditoTroca';

    /** O gerado e o utilizado por cliente, juntado à D024 como CreditoTroca. */
    public const JUNCAO = "INNER JOIN (SELECT Movimento.D024_Id AS Cliente_Id,"
        . " SUM(IF(Movimento.Flag_Credito = '2', Movimento.Valor, 0)) AS Credito_Gerado,"
        . " SUM(IF(Movimento.Flag_Credito = '4', Movimento.Valor, 0)) AS Credito_Utilizado FROM ("
        . "SELECT T002_D024_Id AS D024_Id, D027_Flag_Credito_Antecipado AS Flag_Credito, " . self::VALOR_T002 . " AS Valor"
        . " FROM T002 INNER JOIN D027 ON D027_Id = T002_D027_Id WHERE " . self::DO_CREDITO_T002
        . " UNION ALL SELECT T015_D024_Id AS D024_Id, D031_Flag_Credito_Antecipado AS Flag_Credito, " . self::VALOR_T015 . " AS Valor"
        . " FROM T015 INNER JOIN D031 ON D031_Id = T015_D031_Id WHERE " . self::DO_CREDITO_T015
        . ") Movimento GROUP BY Movimento.D024_Id) CreditoTroca ON CreditoTroca.Cliente_Id = D024_Id";
    public const GERADO = 'IFNULL(CreditoTroca.Credito_Gerado, 0)';
    public const UTILIZADO = 'IFNULL(CreditoTroca.Credito_Utilizado, 0)';

    private const VALOR_T002 = '(IFNULL(T002_Valor_Duplicata, 0) + IFNULL(T002_Valor_Juros, 0) - IFNULL(T002_Valor_Desconto, 0))';
    private const VALOR_T015 = '(IFNULL(T015_Valor_Duplicata, 0) + IFNULL(T015_Valor_Juros, 0) - IFNULL(T015_Valor_Desconto, 0))';
    private const DO_CREDITO_T002 = "D027_Flag_Credito_Antecipado IN ('2', '4') AND T002_Flag_Cancelada != 'S'"
        . " AND (T002_T002_Id_Agrupado = 0 OR T002_T002_Id_Agrupado = '' OR T002_T002_Id_Agrupado IS NULL)";
    private const DO_CREDITO_T015 = "D031_Flag_Credito_Antecipado IN ('2', '4') AND T015_Flag_Cancelada != 'S'"
        . " AND (T015_T015_Id_Agrupado = 0 OR T015_T015_Id_Agrupado = '' OR T015_T015_Id_Agrupado IS NULL)";

    /** @return list<string> os clientes da lista: ativos e, com separarClientePorEmpresa, da empresa ou sem empresa */
    public static function condicoes(Contexto $contexto): array
    {
        $condicoes = array("D024_Flag_Ativo = 'S'", "D024_Flag_Cliente = 'S'");
        if ($contexto->configuracao('separarClientePorEmpresa') === 'S') {
            $condicoes[] = "(IFNULL(D024_C004_Id,0) = '" . $contexto->empresa . "' OR IFNULL(D024_C004_Id,0) = 0)";
        }
        return $condicoes;
    }

    /**
     * O cliente da janela e do Recalcular. LEFT JOIN: quem teve os títulos de crédito cancelados
     * sai da lista, mas ainda abre e recalcula o saldo gravado que ficou velho.
     */
    public static function cliente(Contexto $contexto, string $id): ?array
    {
        if (!ctype_digit($id) || $contexto->banco === null) {
            return null;
        }
        $linhas = $contexto->banco->consultar(
            "SELECT D024_Id, D024_Nome_Empresa, D024_Nome_Fantasia, IF(D024_Cnpj != '', D024_Cnpj, D024_Cpf) AS Documento, D024_Valor_Credito_Troca,"
            . ' ' . self::GERADO . ' AS Credito_Gerado, ' . self::UTILIZADO . ' AS Credito_Utilizado FROM D024 LEFT' . substr(self::JUNCAO, strlen('INNER'))
            . ' WHERE D024_Id = ' . $id . ' AND ' . implode(' AND ', self::condicoes($contexto))
        );
        return is_array($linhas) && isset($linhas[0]) ? $linhas[0] : null;
    }

    public static function janela(Contexto $contexto, string $id): ?array
    {
        $c = self::cliente($contexto, $id);
        if ($c === null) {
            return null;
        }
        $gerado = (float) ($c['Credito_Gerado'] ?? 0);
        $utilizado = (float) ($c['Credito_Utilizado'] ?? 0);
        $lancamentos = $contexto->banco?->consultar(
            "SELECT 'R' AS Origem, T002_Id AS Id, T002_Numero_Duplicata AS Duplicata, CONCAT(T002_Numero_Parcela, '/', T002_Total_Parcelas) AS Parcela,"
            . ' T002_Data_Emissao AS Emissao, T002_Data_Vencimento AS Vencimento, T002_Data_Recebimento AS Baixa, ' . self::VALOR_T002 . ' AS Total,'
            . ' T002_Valor_Saldo AS Saldo, T002_Valor_Saldo_Credito AS Saldo_Credito, D027_Portador AS Portador, D027_Flag_Credito_Antecipado AS Flag_Credito, C004_Nome_Abreviado AS Empresa, T002_Observacao AS Observacao'
            . ' FROM T002 INNER JOIN D027 ON D027_Id = T002_D027_Id LEFT JOIN C004 ON C004_Id = T002_C004_Id'
            . ' WHERE T002_D024_Id = ' . $id . ' AND ' . self::DO_CREDITO_T002
            . " UNION ALL SELECT 'P', T015_Id, T015_Numero_Duplicata, CONCAT(T015_Numero_Parcela, '/', T015_Total_Parcelas),"
            . ' T015_Data_Emissao, T015_Data_Vencimento, T015_Data_Pagamento, ' . self::VALOR_T015 . ','
            . ' T015_Valor_Saldo, T015_Valor_Saldo_Credito, D031_Portador, D031_Flag_Credito_Antecipado, C004_Nome_Abreviado, T015_Observacao'
            . ' FROM T015 INNER JOIN D031 ON D031_Id = T015_D031_Id LEFT JOIN C004 ON C004_Id = T015_C004_Id'
            . ' WHERE T015_D024_Id = ' . $id . ' AND ' . self::DO_CREDITO_T015
            // shortcut: só os 500 primeiros lançamentos, sem aviso; paginar se algum cliente passar disso.
            . ' ORDER BY Emissao, Origem, Id LIMIT 500'
        );
        $data = static fn (mixed $valor): string => Titulos::data(trim((string) $valor));
        return array(
            'id' => (string) $c['D024_Id'],
            'nome' => trim((string) $c['D024_Nome_Empresa']),
            'fantasia' => trim((string) ($c['D024_Nome_Fantasia'] ?? '')),
            'documento' => trim((string) ($c['Documento'] ?? '')),
            'gerado' => Titulos::valor($gerado),
            'utilizado' => Titulos::valor($utilizado),
            'saldo' => Titulos::valor($gerado - $utilizado),
            'saldoNegativo' => $gerado - $utilizado < -0.004,
            'gravado' => Titulos::valor($c['D024_Valor_Credito_Troca'] ?? 0),
            'lancamentos' => array_map(static fn (array $l): array => array(
                'id' => $l['Origem'] . $l['Id'],
                'origem' => $l['Origem'] === 'P' ? 'Pagar' : 'Receber',
                'movimento' => (string) $l['Flag_Credito'] === '2' ? 'Gerado' : 'Utilizado',
                'duplicata' => trim((string) ($l['Duplicata'] ?? '')),
                'parcela' => trim((string) ($l['Parcela'] ?? '')),
                'emissao' => $data($l['Emissao'] ?? ''),
                'vencimento' => $data($l['Vencimento'] ?? ''),
                'baixa' => $data($l['Baixa'] ?? ''),
                'total' => Titulos::valor($l['Total'] ?? 0),
                'saldo' => Titulos::valor($l['Saldo'] ?? 0),
                'saldoCredito' => Titulos::valor($l['Saldo_Credito'] ?? 0),
                'portador' => trim((string) ($l['Portador'] ?? '')),
                'empresa' => trim((string) ($l['Empresa'] ?? '')),
                'observacao' => trim((string) ($l['Observacao'] ?? '')),
            ), is_array($lancamentos) ? $lancamentos : array()),
        );
    }

    public static function comando(): array
    {
        return array(
            'nome' => self::RECALCULAR,
            'rotulo' => 'Recalcular',
            'permissao' => self::PERMISSAO,
            'descricao' => 'Refaz o saldo de crédito troca gravado no cliente e nos títulos, depois de lançamento feito fora desta tela.',
        );
    }

    public static function recalcular(Contexto $contexto, array $dados): array
    {
        $id = trim((string) ($dados['chave'] ?? ''));
        if (self::cliente($contexto, $id) === null) {
            return array('ok' => false, 'geral' => 'Cliente não encontrado na lista de Créditos Troca.');
        }
        if ($contexto->banco->executar("CALL D024_Gravar_Totalizacao('" . $id . "')") === false) {
            error_log('[fx financeiro] o banco recusou o recalculo do credito troca: ' . $contexto->banco->erro());
            return array('ok' => false, 'geral' => 'Não foi possível recalcular o saldo de crédito troca.');
        }
        return array('ok' => true, 'chave' => $id, 'mensagem' => 'Saldo de crédito troca recalculado.');
    }
}
