<?php

namespace Fx\Prog\Cad\D024;

use Fx\Framework\Contexto;
use Fx\Prog\Fin\Receber\Painel;
use Fx\Prog\Fin\Receber\Titulos;

/**
 * O cliente ou fornecedor no inspetor da bancada (modelo F, ADR 0053): CADASTRO e FINANCEIRO
 * (em aberto, vencido e, no cliente, o limite), e no painel os títulos em aberto e, no cliente,
 * os últimos pedidos. O registro já foi conferido (Base::registroDoNumero, com a carteira).
 */
final class Inspecao
{
    public const LINHAS = 50;

    /** @return array{secoes: list<array<string, mixed>>, tabelas: list<array<string, mixed>>}|null */
    public static function daPessoa(Contexto $contexto, Papel $papel, string $id): ?array
    {
        $r = Regras::registro($contexto, $id);
        if ($r === null || $contexto->banco === null) {
            return null;
        }
        $texto = static fn (string $coluna): string => trim((string) ($r[$coluna] ?? ''));
        $extra = $contexto->banco->consultar(
            'SELECT D020_Nome_Cidade AS cidade, D018_UF AS uf, C007_Primeiro_Nome AS vendedor FROM D024'
            . ' LEFT JOIN D020 ON D020_Id = D024_D020_Id LEFT JOIN D018 ON D018_Id = D024_D018_Id'
            . ' LEFT JOIN C007 ON C007_Id = D024_C007_Vendedor_Interno WHERE D024_Id = ' . $id
        );
        $extra = is_array($extra) && isset($extra[0]) ? $extra[0] : array();
        $cidade = trim((string) ($extra['cidade'] ?? '')) . (trim((string) ($extra['uf'] ?? '')) !== '' ? '/' . trim((string) $extra['uf']) : '');
        $cadastro = array_values(array_filter(array(
            self::linha('Fantasia', $texto('D024_Nome_Fantasia')),
            self::linha($texto('D024_Cnpj') !== '' ? 'CNPJ' : 'CPF', $texto('D024_Cnpj') !== '' ? $texto('D024_Cnpj') : $texto('D024_Cpf')),
            self::linha('Cidade', $cidade),
            self::linha('Telefone', $texto('D024_Telefone_1')),
            self::linha('E-mail', $texto('D024_E_Mail')),
            $papel->comercial ? self::linha('Vendedor', trim((string) ($extra['vendedor'] ?? ''))) : null,
        )));
        $resumo = Painel::resumo($contexto, $papel->comercial ? 'receber' : 'pagar', $id);
        $financeiro = array();
        if ($resumo !== null) {
            $financeiro[] = array('rotulo' => 'Em aberto', 'valor' => $resumo['aberto'] . ' · ' . $resumo['abertos']);
            $financeiro[] = array('rotulo' => 'Vencido', 'valor' => $resumo['vencido'] . ' · ' . $resumo['vencidos']) + ($resumo['vencido'] !== '0,00' ? array('tom' => 'perigo') : array());
            if ($resumo['limite'] !== '') {
                $financeiro[] = array('rotulo' => 'Limite', 'valor' => $resumo['limite']);
                $financeiro[] = array('rotulo' => 'Limite livre', 'valor' => $resumo['livre'], 'destaque' => true, 'tom' => $resumo['livreNegativo'] ? 'perigo' : 'sucesso');
            }
        }
        $secoes = array(array('titulo' => 'Cadastro', 'linhas' => $cadastro));
        if ($financeiro !== array()) {
            $secoes[] = array('titulo' => 'Financeiro', 'linhas' => $financeiro);
        }
        $tabelas = array(self::titulos($contexto, $papel, $id));
        if ($papel->comercial) {
            $tabelas[] = self::pedidos($contexto, $id);
        }
        return array('secoes' => $secoes, 'tabelas' => $tabelas);
    }

    /** Os títulos em aberto da pessoa nesta empresa, o vencimento mais antigo primeiro. */
    private static function titulos(Contexto $contexto, Papel $papel, string $id): array
    {
        $receber = $papel->comercial;
        $t = $receber ? 'T002' : 'T015';
        $empresa = $receber ? 'T002_C004_Id = ' . $contexto->empresa : \Fx\Prog\Fin\Pagar\Titulos::daEmpresa($contexto);
        $aberto = $receber ? Titulos::ABERTO : \Fx\Prog\Fin\Pagar\Titulos::ABERTO;
        $linhas = $contexto->banco?->consultar(
            'SELECT ' . $t . '_Id AS Id, ' . $t . '_Numero_Duplicata AS Duplicata, ' . $t . '_Data_Vencimento AS Vencimento, ' . $t . '_Valor_Total AS Total, ' . $t . '_Valor_Saldo AS Saldo'
            . ' FROM ' . $t . ' WHERE ' . $t . '_D024_Id = ' . $id . ' AND ' . $empresa . ' AND ' . $aberto
            . ' AND IFNULL(' . $t . "_Flag_Cancelada, 'N') <> 'S' AND IFNULL(" . $t . '_' . $t . '_Id_Agrupado, 0) <= 0'
            . ' ORDER BY ' . $t . '_Data_Vencimento, ' . $t . '_Id LIMIT ' . self::LINHAS
        );
        $hoje = date('Y-m-d');
        return array(
            'id' => 'titulos',
            'titulo' => $receber ? 'A receber' : 'A pagar',
            'colunas' => array(
                array('rotulo' => 'Título', 'numero' => true),
                array('rotulo' => 'Duplicata'),
                array('rotulo' => 'Vencimento'),
                array('rotulo' => 'Situação'),
                array('rotulo' => 'Total', 'numero' => true),
                array('rotulo' => 'Saldo', 'numero' => true),
            ),
            'linhas' => array_map(static fn (array $l): array => array(
                (string) ($l['Id'] ?? ''),
                trim((string) ($l['Duplicata'] ?? '')),
                Titulos::data((string) ($l['Vencimento'] ?? '')),
                substr((string) ($l['Vencimento'] ?? ''), 0, 10) < $hoje ? 'Vencido' : 'A vencer',
                Titulos::valor($l['Total'] ?? 0),
                Titulos::valor($l['Saldo'] ?? 0),
            ), is_array($linhas) ? $linhas : array()),
        );
    }

    /** Os últimos pedidos do cliente nesta empresa. */
    private static function pedidos(Contexto $contexto, string $id): array
    {
        $linhas = $contexto->banco?->consultar(
            'SELECT T005_Id, T005_Data_Emissao, T005_Nome_Status, T005_Valor_Total FROM T005'
            . ' WHERE T005_D024_Id = ' . $id . ' AND T005_C004_Id = ' . $contexto->empresa
            . ' ORDER BY T005_Id DESC LIMIT ' . self::LINHAS
        );
        return array(
            'id' => 'pedidos',
            'titulo' => 'Pedidos',
            'colunas' => array(
                array('rotulo' => 'Pedido', 'numero' => true),
                array('rotulo' => 'Emissão'),
                array('rotulo' => 'Status'),
                array('rotulo' => 'Total', 'numero' => true),
            ),
            'linhas' => array_map(static fn (array $l): array => array(
                (string) ($l['T005_Id'] ?? ''),
                Titulos::data((string) ($l['T005_Data_Emissao'] ?? '')),
                trim((string) ($l['T005_Nome_Status'] ?? '')),
                Titulos::valor($l['T005_Valor_Total'] ?? 0),
            ), is_array($linhas) ? $linhas : array()),
        );
    }

    /** @return array{rotulo: string, valor: string}|null */
    private static function linha(string $rotulo, string $valor): ?array
    {
        return trim($valor) === '' ? null : array('rotulo' => $rotulo, 'valor' => trim($valor));
    }
}
