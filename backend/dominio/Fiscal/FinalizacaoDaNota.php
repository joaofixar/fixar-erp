<?php

namespace Fx\Dominio\Fiscal;

use Fx\Dominio\Estoque\Historico;
use Fx\Dominio\Financeiro\TitulosDaNota;
use Fx\Framework\Banco\Conexao;
use Fx\Framework\Contexto;
use Fx\Prog\Ven\Crm\Parcelas;

/**
 * Finaliza a nota aberta: finalizarNf (VEN003.php:6777), validarEstoqueNotaFiscal (7378) e continuarLiberacao
 * (8359) do Hardness. Roda na transação de quem chama, que desfaz tudo se gravar() devolver um motivo.
 *
 * Fica de fora, recusado com aviso: CFOP que gera contas a pagar, ST em contas a pagar e nota de importação.
 */
final class FinalizacaoDaNota
{
    public const FALHA = 'Não foi possível finalizar a nota.';
    private const ANTIGO = ' Finalize a nota pelo sistema antigo.';

    /** @return string|null null quando gravou */
    public static function gravar(Contexto $contexto, Conexao $banco, string $nota): ?string
    {
        $n = self::cabecalho($banco, $nota);
        $cfops = $banco->consultar(
            'SELECT D006_Id, D006_Codigo_CFOP, D006_Flag_Gera_Contas, D006_Flag_MMF, D006_Flag_Inativo, D006_Flag_Estado, D006_D059_Id, D006_D014_Id, D014_D032_Id, MIN(T008_Id) AS PrimeiroItem'
            . ' FROM T008 LEFT JOIN D006 ON D006_Id = T008_D006_Id LEFT JOIN D014 ON D014_Id = D006_D014_Id WHERE T008_T007_Id = ? GROUP BY T008_D006_Id ORDER BY PrimeiroItem',
            array($nota)
        );
        $itens = $banco->consultar(
            'SELECT T008_Id AS ItemDaNota, T008_D009_Id, T008_T006_Id, T008_T008_Id, T008_T066_Id, T008_Codigo_Produto, T008_Descricao_Produto, T008_Quantidade, T008_Valor_Preco_Unitario,'
            . ' D009_C004_Id, D006_Codigo_CFOP, D006_Flag_Estoque, D006_Flag_Venda_Compra_Outros, D006_Flag_Unidade_Tributavel, D005_D037_Id_Tributavel, D001_Quantidade_Tributavel,'
            . ' D024_Nome_Empresa AS Fornecedor, D024_Data_Irregular,'
            // O ST já lançado numa finalização anterior não se lança de novo.
            . ' EXISTS (SELECT 1 FROM T290 WHERE T290_T008_Id = T008_Id) OR (T008_T008_Id > 0 AND EXISTS (SELECT 1 FROM T001 WHERE T001_T008_Id = T008_Id)) AS StLancado'
            . ' FROM T008 LEFT JOIN D009 ON D009_Id = T008_D009_Id LEFT JOIN D049 ON D049_Id = D009_D049_Id LEFT JOIN D001 ON D001_Id = D049_D001_Id'
            . ' LEFT JOIN D024 ON D024_Id = D049_D024_Id LEFT JOIN D006 ON D006_Id = T008_D006_Id LEFT JOIN D005 ON D005_Id = T008_D005_Id WHERE T008_T007_Id = ? ORDER BY T008_Id',
            array($nota)
        );
        if ($n === null || $cfops === false || $itens === false) {
            return self::FALHA;
        }
        $recusa = self::daNota($n) ?? self::dosCfops($n, $cfops) ?? self::dosItens($n, $itens) ?? self::daDevolucao($banco, $nota);
        if ($recusa !== null) {
            return $recusa;
        }
        $cfop = $cfops[0];

        $erro = self::desfazerAnterior($contexto, $banco, $nota)
            ?? self::rodar($banco, array(array('UPDATE T007 SET T007_D006_Id = ?, T007_Codigo_CFOP = ? WHERE T007_Id = ?', array((string) $cfop['D006_Id'], (string) $cfop['D006_Codigo_CFOP'], $nota))));
        $totais = $erro ?? ItensDaNota::totalizar($banco, $nota);
        if (is_string($totais)) {
            return $erro ?? self::FALHA;
        }
        $erro = self::rodar($banco, array_map(static fn (string $sql): array => array($sql, array()), $totais));
        $t = $erro === null ? self::totais($banco, $nota) : null;
        if ($t === null) {
            return self::FALHA;
        }
        $recusa = self::recusaDoTotal($contexto, $t, (string) $n['T007_Flag_Finalidade_NFe'] === '1')
            ?? self::dasParcelas($banco, $nota, (string) $cfop['D006_Flag_Gera_Contas'] === 'R', (string) $n['T007_Flag_Finalidade_NFe'] === '1', (float) $t['TotalComercial'])
            ?? ((int) $n['T007_T005_Id'] > 0 || $contexto->configuracao('permitirFinalizarNotaSemEstoque') === 'S' ? null : self::semEstoque($banco, $nota));
        if ($recusa !== null) {
            return $recusa;
        }

        $numero = trim((string) $n['NumeroGravado']);
        if ($numero === '') {
            $numeracao = self::numerar($contexto, $banco, $nota, $n);
            if (is_string($numeracao)) {
                return $numeracao;
            }
            $numero = $numeracao['numero'];
        }
        if ((int) $numero > (int) $n['C004_Ultimo_Numero_Nota_Fiscal_Eletronica']) {
            $erro = self::rodar($banco, array(array('UPDATE C004 SET ' . NumeracaoDaNota::COLUNAS[6] . ' = ? WHERE C004_Id = ?', array($numero, $contexto->empresa))));
        }
        $erro ??= self::estoque($contexto, $banco, $nota, $numero, $n, $itens);
        if ($erro === null && (string) $cfop['D006_Flag_Gera_Contas'] === 'R') {
            $erro = TitulosDaNota::gerar($banco, $nota, array(
                'T007_Id' => $nota, 'Numero' => $numero, 'C004_Id' => (string) $contexto->empresa, 'D024_Id' => (string) $n['T007_D024_Id'], 'D021_Id' => $n['T007_D021_Id'],
                'D014_Id' => $cfop['D006_D014_Id'], 'D032_Id' => $cfop['D014_D032_Id'], 'D062_Id' => $n['D024_D062_Id'], 'Nome_Cliente' => (string) $n['D024_Nome_Empresa'],
                'Protestar' => (string) $n['D024_Flag_Enviar_Banco_Protestar'], 'Desconto_Tabela' => (float) $n['D024_Percentual_Desconto_Tabela'], 'Pgto_Data' => 'N',
                'Base_Comissao' => (float) $t['Base'], 'Valor_Total' => (float) $t['T007_Valor_Total'], 'Comissao' => (float) $t['T007_Percentual_Comissao'],
                'Comissao_Representante' => (float) $t['T007_Percentual_Comissao_Representante'], 'Comissao_Externo' => (float) $t['T007_Percentual_Comissao_Externo'],
                'Comissao_Usuario' => (float) $t['T007_Percentual_Comissao_Usuario'],
            ), $contexto->configuracao('gerarVencTituloReceberFinalSemana') === 'N', 'T118');
        }
        return $erro ?? self::fechar($contexto, $banco, $nota, $n);
    }

    /** @return array<string, mixed>|null */
    private static function cabecalho(Conexao $banco, string $nota): ?array
    {
        $linhas = $banco->consultar(
            'SELECT T007_Numero_Nota_Fiscal AS NumeroGravado, T007_C004_Id, T007_D024_Id, T007_T005_Id, T007_T075_Id, T007_Flag_Finalidade_NFe, T007_Flag_Entrada_Saida, T007_Flag_Expedicao,'
            . ' T007_Origem_Chave_Acesso, T007_Observacao_Nota_Fiscal_1, T007_Valor_Mao_Obra, T007_D148_Id_Entrega, T007_D021_Id,'
            . ' (SELECT COUNT(*) FROM T132 WHERE T132_T007_Id = T007_Id) AS Referencias,'
            . " (SELECT COUNT(*) FROM T008 JOIN T008A ON T008A_T008_Id = T008_Id WHERE T008_T007_Id = T007_Id AND T008A_Chave_Acesso_DFe_Referenciado <> '') AS ReferenciasDosItens,"
            . ' D024_Nome_Empresa, D024_D062_Id, D024_Flag_Enviar_Banco_Protestar, D024_Percentual_Desconto_Tabela,'
            . ' D030_Nome_Pais, ufCliente.D018_UF AS ufCliente, ufEmpresa.D018_UF AS ufEmpresa, C004_Cnpj, C004_Banco_Dados, C004_Observacao_Fiscal, C004_Ultimo_Numero_Nota_Fiscal_Eletronica,'
            . ' C007_Primeiro_Nome, D148_Nome, D148_Cnpj, D148_Cpf, D148_Rua, D148_Numero, D148_Complemento, D148_Bairro, D148_Cep, D148_D030_Id, cidadeEntrega.D020_Nome_Cidade AS entregaCidade,'
            . ' ufEntrega.D018_UF AS entregaUf'
            . ' FROM T007 LEFT JOIN C004 ON C004_Id = T007_C004_Id LEFT JOIN D024 ON D024_Id = T007_D024_Id LEFT JOIN D030 ON D030_Id = D024_D030_Id'
            . ' LEFT JOIN D020 AS cidadeCliente ON cidadeCliente.D020_Id = D024_D020_Id LEFT JOIN D018 AS ufCliente ON ufCliente.D018_Id = cidadeCliente.D020_D018_Id LEFT JOIN D018 AS ufEmpresa ON ufEmpresa.D018_Id = C004_D018_Id'
            . ' LEFT JOIN C007 ON C007_Id = T007_C007_Id_Vendedor_Interno LEFT JOIN D148 ON D148_Id = T007_D148_Id_Entrega'
            . ' LEFT JOIN D020 AS cidadeEntrega ON cidadeEntrega.D020_Id = D148_D020_Id LEFT JOIN D018 AS ufEntrega ON ufEntrega.D018_Id = D148_D018_Id WHERE T007_Id = ?',
            array($nota)
        );
        return is_array($linhas) ? ($linhas[0] ?? null) : null;
    }

    private static function daNota(array $n): ?string
    {
        if ((int) $n['T007_D024_Id'] <= 0 || (string) $n['D024_Nome_Empresa'] === '') {
            return 'O cliente da nota não está cadastrado.';
        }
        if ((int) $n['T007_T075_Id'] > 0) {
            return 'A nota é de importação, o que o sistema novo ainda não faz.' . self::ANTIGO;
        }
        if ((float) $n['T007_Valor_Mao_Obra'] > 0) {
            return 'A nota tem valor de mão de obra, que não sai na NF-e de produto.';
        }
        $chave = trim((string) $n['T007_Origem_Chave_Acesso']);
        // O portal recusa as duas sem ela; o Hardness deixou a conferência comentada (VEN003.php:7670). O XML da complementar só leva a da aba.
        $finalidade = (string) $n['T007_Flag_Finalidade_NFe'];
        if ((int) $n['Referencias'] === 0 && ($finalidade === '2' || ($finalidade === '4' && $chave === '' && (int) $n['ReferenciasDosItens'] === 0))) {
            return 'Para uma nota ' . ($finalidade === '2' ? 'complementar' : 'de devolução') . ', informe a chave de acesso da NF-e referenciada na aba Notas referenciadas.';
        }
        if ((string) $n['T007_Flag_Finalidade_NFe'] !== '1' && $chave !== '' && substr($chave, 6, 14) !== preg_replace('/\D/', '', (string) $n['C004_Cnpj'])) {
            return 'O CNPJ da chave de acesso referenciada (' . substr($chave, 6, 14) . ') não é o da empresa.';
        }
        if ((int) $n['T007_D148_Id_Entrega'] > 0) {
            $falta = array_keys(array_filter(array(
                'nome' => $n['D148_Nome'], 'CPF/CNPJ' => $n['D148_Cnpj'] . $n['D148_Cpf'], 'logradouro' => $n['D148_Rua'], 'número' => $n['D148_Numero'], 'bairro' => $n['D148_Bairro'],
                'cidade' => $n['entregaCidade'], 'UF' => $n['entregaUf'], 'país' => $n['D148_D030_Id'],
            ), static fn (mixed $valor): bool => empty($valor)));
            if ($falta !== array()) {
                return 'O endereço de entrega está sem: ' . implode(', ', $falta) . '.';
            }
        }
        return null;
    }

    /** @param list<array<string, mixed>> $cfops o primeiro é o do primeiro item, que fica no cabeçalho */
    private static function dosCfops(array $n, array $cfops): ?string
    {
        if ($cfops === array()) {
            return 'A nota não possui itens.';
        }
        $codigos = implode(', ', array_column($cfops, 'D006_Codigo_CFOP'));
        $distintos = static fn (string $coluna): int => count(array_unique(array_map('strval', array_column($cfops, $coluna))));
        foreach ($cfops as $c) {
            $codigo = (string) $c['D006_Codigo_CFOP'];
            $recusa = match (true) {
                $codigo === '' => 'Há item sem CFOP.',
                (string) $c['D006_Flag_Inativo'] === 'S' => 'O CFOP ' . $codigo . ' está desativado.',
                (int) $c['D006_D059_Id'] <= 0 => 'O CFOP ' . $codigo . ' está sem a situação tributária. Complete o cadastro do CFOP.',
                !in_array((string) $c['D006_Flag_Gera_Contas'], array('N', 'P', 'R'), true) => 'O CFOP ' . $codigo . ' não diz se gera contas. Complete o cadastro do CFOP.',
                !in_array((string) $c['D006_Flag_MMF'], array('N', 'S'), true) => 'O CFOP ' . $codigo . ' não diz se entra na média de vendas (MMF). Complete o cadastro do CFOP.',
                default => null,
            };
            if ($recusa !== null) {
                return $recusa;
            }
        }
        $estado = (string) $cfops[0]['D006_Flag_Estado'];
        $contas = (string) $cfops[0]['D006_Flag_Gera_Contas'];
        return match (true) {
            $distintos('D006_Flag_Gera_Contas') > 1 => 'Os CFOPs da nota têm o parâmetro gerar contas diferente: ' . $codigos . '.',
            $distintos('D006_Flag_MMF') > 1 => 'Os CFOPs da nota têm o parâmetro média de vendas (MMF) diferente: ' . $codigos . '.',
            $distintos('D006_Flag_Estado') > 1 => 'A nota mistura CFOPs de dentro e fora do estado: ' . $codigos . '.',
            !in_array(mb_strtoupper(trim((string) $n['D030_Nome_Pais'])), array('', 'BRASIL'), true) && $estado !== 'I' => 'O cliente é internacional e o CFOP ' . $codigos . ' não é.',
            $estado === 'F' && (string) $n['ufCliente'] === (string) $n['ufEmpresa'] => 'O CFOP ' . $codigos . ' é de fora do estado, e o cliente não é fora do Estado.',
            $contas === 'P' => 'O CFOP ' . $codigos . ' gera contas a pagar, o que o sistema novo ainda não faz.' . self::ANTIGO,
            $contas === 'R' && (int) $cfops[0]['D006_D014_Id'] <= 0 => 'O CFOP gera contas a receber e está sem uma conta definida. Verifique o cadastro do CFOP.',
            default => null,
        };
    }

    private static function dosItens(array $n, array $itens): ?string
    {
        $normal = (string) $n['T007_Flag_Finalidade_NFe'] === '1';
        foreach ($itens as $i) {
            $qual = $i['T008_Codigo_Produto'] . ' - ' . $i['T008_Descricao_Produto'];
            $movimenta = in_array((string) $i['D006_Flag_Estoque'], array('C', 'D'), true);
            $recusa = ItensDaNota::sentidoErrado((string) $n['T007_Flag_Entrada_Saida'], (string) $i['D006_Codigo_CFOP']) ?? match (true) {
                (int) $i['T008_D009_Id'] > 0 && (string) $i['D009_C004_Id'] !== (string) $n['T007_C004_Id'] => 'O item ' . $qual . ' é de outra empresa.',
                $normal && (float) $i['T008_Quantidade'] <= 0 => 'O item ' . $qual . ' está sem quantidade.',
                $normal && (float) $i['T008_Valor_Preco_Unitario'] <= 0 => 'O item ' . $qual . ' está sem preço.',
                (float) $i['T008_Quantidade'] > 0 && !in_array(substr((string) $i['D024_Data_Irregular'], 0, 10), array('', '0000-00-00'), true) => 'O fornecedor do item ' . $qual . ' está inativo: ' . $i['Fornecedor'] . '.',
                (string) $i['D006_Flag_Unidade_Tributavel'] === 'S' && (int) $i['D005_D037_Id_Tributavel'] <= 0 => 'O NCM do item ' . $qual . ' está sem a unidade tributável.',
                (string) $i['D006_Flag_Unidade_Tributavel'] === 'S' && (float) $i['D001_Quantidade_Tributavel'] <= 0 => 'O cadastro do item ' . $qual . ' está sem a quantidade tributável.',
                $movimenta && (string) $n['T007_Flag_Expedicao'] !== '2' && (int) $i['T008_T006_Id'] <= 0 && (int) $i['T008_T066_Id'] <= 0
                    => 'O item ' . $qual . ' está sem locação. Marque o item e use Escolher locação.',
                default => null,
            };
            if ($recusa !== null) {
                return $recusa;
            }
        }
        return null;
    }

    /** O item devolvido em notas não canceladas não passa do que a nota de origem vendeu (VEN003.php:7225). */
    private static function daDevolucao(Conexao $banco, string $nota): ?string
    {
        $linhas = $banco->consultar(
            'SELECT atual.T008_Codigo_Produto, SUM(outro.T008_Quantidade) - origem.T008_Quantidade AS Excedido FROM T008 AS atual JOIN T008 AS origem ON origem.T008_Id = atual.T008_T008_Id'
            . " JOIN T008 AS outro ON outro.T008_T008_Id = origem.T008_Id JOIN T007 ON T007_Id = outro.T008_T007_Id AND IFNULL(T007_Flag_Cancelada, 'N') <> 'S' AND IFNULL(T007_Flag_Inutilizado, 'N') <> 'S'"
            . ' WHERE atual.T008_T007_Id = ? AND atual.T008_T008_Id > 0 GROUP BY atual.T008_Id HAVING Excedido > 0.0001',
            array($nota)
        );
        return $linhas === false ? self::FALHA : ($linhas === array() ? null
            : 'A devolução passa da quantidade da nota de origem no item ' . $linhas[0]['T008_Codigo_Produto'] . ' em ' . self::numero((float) $linhas[0]['Excedido']) . '.');
    }

    /** A nota destravada no sistema antigo se finaliza de novo, do zero (VEN003.php:8460-8560). */
    private static function desfazerAnterior(Contexto $contexto, Conexao $banco, string $nota): ?string
    {
        foreach (array(
            'A nota tem título em remessa bancária.' => "SELECT T002_Id FROM T002 WHERE T002_T007_Id = ? AND T002_T035_Id > 0 AND T002_Flag_Cancelada != 'S' LIMIT 1",
            'A nota tem boleto que também cobra outra nota.' => 'SELECT outra.T002_Id FROM T002 AS atual JOIN T002 AS outra ON outra.T002_T117_Id = atual.T002_T117_Id AND outra.T002_T007_Id <> atual.T002_T007_Id'
                . ' WHERE atual.T002_T007_Id = ? AND atual.T002_T117_Id > 0 LIMIT 1',
            // O Hardness apagaria o recebimento junto; o cancelamento da nota já o recusa.
            'A nota tem título já recebido.' => "SELECT T002_Id AS Recebido FROM T002 LEFT JOIN D027 ON D027_Id = T002_D027_Id WHERE T002_T007_Id = ? AND T002_Data_Recebimento != '0000-00-00'"
                . " AND IFNULL(D027_Flag_Baixa_Automatica, 'N') <> 'S' LIMIT 1",
        ) as $motivo => $sql) {
            $achou = $banco->consultar($sql, array($nota));
            if ($achou !== array()) {
                return $achou === false ? self::FALHA : $motivo;
            }
        }
        $movidos = self::movidos($banco, $nota);
        if ($movidos === false) {
            return self::FALHA;
        }
        return self::rodar($banco, array(
            array('DELETE T117 FROM T117 JOIN T002 ON T002_T117_Id = T117_Id WHERE T002_T007_Id = ?', array($nota)),
            array('DELETE T019 FROM T019 JOIN T002 ON T002_Id = T019_T002_Id WHERE T002_T007_Id = ?', array($nota)),
            array('DELETE FROM T019 WHERE T019_T007_Id = ?', array($nota)),
            array('DELETE FROM T001 WHERE T001_T007_Id = ?', array($nota)),
            array('DELETE FROM T002 WHERE T002_T007_Id = ?', array($nota)),
            array('DELETE FROM T015 WHERE T015_T007_Id = ?', array($nota)),
        )) ?? self::refazerSaldos($contexto, $banco, $movidos);
    }

    /** @return array<string, mixed>|null o que a totalização acabou de gravar */
    private static function totais(Conexao $banco, string $nota): ?array
    {
        $linhas = $banco->consultar(
            'SELECT ' . Parcelas::totalComercialSql('T007') . ' AS TotalComercial, T007_Valor_Total, T007_Valor_Desconto, T007_Valor_ICMS_Substituicao_Retencao,'
            . ' IFNULL(T007_Valor_Total_Produtos, 0) + IFNULL(T007_Valor_Mao_Obra, 0) AS Base,'
            . ' T007_Percentual_Comissao, T007_Percentual_Comissao_Representante, T007_Percentual_Comissao_Externo, T007_Percentual_Comissao_Usuario'
            . ' FROM T007 LEFT JOIN T007A ON T007A_T007_Id = T007_Id WHERE T007_Id = ?',
            array($nota)
        );
        return is_array($linhas) ? ($linhas[0] ?? null) : null;
    }

    private static function recusaDoTotal(Contexto $contexto, array $t, bool $normal): ?string
    {
        return match (true) {
            (float) $t['T007_Valor_Total'] < 0 => 'O desconto é maior que o valor total da nota.',
            $normal && (float) $t['T007_Valor_Total'] <= 0 => 'O valor total da nota deve ser maior que zero.',
            $contexto->configuracao('gerarStContasPagar') === 'S' && (float) $t['T007_Valor_ICMS_Substituicao_Retencao'] > 0
                => 'A configuração gera o ST em contas a pagar, o que o sistema novo ainda não faz.' . self::ANTIGO,
            default => null,
        };
    }

    /**
     * As parcelas (VEN003.php:9330-9500). O Hardness pede uma parcela "sem pagamento" até na nota que não gera
     * contas; aqui não, porque o XML já sai com "sem pagamento" quando não há parcela (Nfe\XmlDaNota).
     */
    private static function dasParcelas(Conexao $banco, string $nota, bool $receber, bool $normal, float $total): ?string
    {
        $parcelas = $banco->consultar(
            'SELECT T118_Id AS ParcelaDaNota, T118_Valor_Parcela, D027_Portador, D027_Tipo_Forma_Pagamento_NFCE, D027_D007_Id, D007_Flag_Ativo'
            . ' FROM T118 LEFT JOIN D027 ON D027_Id = T118_D027_Id LEFT JOIN D007 ON D007_Id = D027_D007_Id WHERE T118_T007_Id = ? ORDER BY T118_Numero_Parcela',
            array($nota)
        );
        if ($parcelas === false) {
            return self::FALHA;
        }
        if ($parcelas === array()) {
            return $receber && $total > 0 ? 'A nota gera contas a receber e está sem parcela. Use Gerar parcelas.' : null;
        }
        foreach ($parcelas as $p) {
            $portador = trim((string) $p['D027_Portador']);
            if ($portador === '') {
                return 'Há parcela sem portador.';
            }
            if (trim((string) $p['D027_Tipo_Forma_Pagamento_NFCE']) === '') {
                return 'O portador ' . $portador . ' está com o campo "Forma de pagamento" em branco no cadastro.';
            }
            if ((int) $p['D027_D007_Id'] > 0 && (string) $p['D007_Flag_Ativo'] !== 'S') {
                return 'O portador ' . $portador . ' está com a conta bancária inativa. Verifique com o setor financeiro.';
            }
        }
        $soma = array_sum(array_map('floatval', array_column($parcelas, 'T118_Valor_Parcela')));
        return ($receber || $normal) && round($soma, 2) !== round($total, 2)
            ? 'O valor total das parcelas, ' . self::numero($soma) . ', difere do total da nota, ' . self::numero($total) . '. Gere novamente as parcelas.'
            : null;
    }

    /** Só a saída sem pedido: a do pedido já baixou o disponível na separação (VEN003.php:7378). */
    private static function semEstoque(Conexao $banco, string $nota): ?string
    {
        $linhas = $banco->consultar(
            'SELECT T008_Codigo_Produto, T008_Descricao_Produto, D004_Local, IFNULL(T066_Quantidade_Estoque_Liquido, D009_Quantidade_Estoque_Liquido) AS Disponivel, SUM(T008_Quantidade) AS Solicitado'
            . ' FROM T008 JOIN D006 ON D006_Id = T008_D006_Id LEFT JOIN D009 ON D009_Id = T008_D009_Id LEFT JOIN T066 ON T066_Id = T008_T066_Id LEFT JOIN D004 ON D004_Id = T066_D004_Id'
            . " WHERE T008_T007_Id = ? AND D006_Flag_Estoque = 'D' AND T008_Quantidade > 0 AND IFNULL(T008_T006_Id, 0) = 0"
            . ' GROUP BY T008_D009_Id, T008_T066_Id HAVING Solicitado > IFNULL(Disponivel, 0)',
            array($nota)
        );
        if ($linhas === false || $linhas === array()) {
            return $linhas === false ? self::FALHA : null;
        }
        return 'Não há estoque para finalizar a nota: ' . implode('; ', array_map(static fn (array $l): string => $l['T008_Codigo_Produto'] . ' - ' . $l['T008_Descricao_Produto']
            . (trim((string) $l['D004_Local']) === '' ? '' : ', locação ' . $l['D004_Local'])
            . ', disponível ' . self::numero((float) $l['Disponivel']) . ', solicitado ' . self::numero((float) $l['Solicitado']), $linhas)) . '.';
    }

    /** @return array{numero: string, serie: string}|string */
    private static function numerar(Contexto $contexto, Conexao $banco, string $nota, array $n): array|string
    {
        $numeracao = CabecalhoDaNota::numeracao($banco, $contexto->empresa);
        if (is_string($numeracao)) {
            return $numeracao;
        }
        return NumeracaoDaNota::conferirEmpresa($banco, $contexto->empresa, $numeracao['serie'], (string) $n['C004_Cnpj'], (string) $n['C004_Banco_Dados'])
            ?? self::rodar($banco, array(array('UPDATE T007 SET T007_Numero_Nota_Fiscal = ?, T007_Serie = ? WHERE T007_Id = ?', array($numeracao['numero'], $numeracao['serie'], $nota))))
            ?? $numeracao;
    }

    /** O histórico (T001), o ST da compra (T289/T290) e o saldo de cada produto. */
    private static function estoque(Contexto $contexto, Conexao $banco, string $nota, string $numero, array $n, array $itens): ?string
    {
        // Na complementar nada se move: a linha fica só como registro (VEN003.php:8800).
        $complementar = (string) $n['T007_Flag_Finalidade_NFe'] === '2';
        $unitario = static fn (string $coluna): string => 'IFNULL(' . $coluna . ' / NULLIF(T008_Quantidade, 0), 0)';
        $st = $unitario('T008_Valor_ICMS_Substituicao_Retencao');
        $erro = self::rodar($banco, array(array(
            'INSERT INTO T001 (T001_D024_Id_Cliente, T001_D024_Id, T001_T008_Id, T001_T007_Id, T001_D009_Id, T001_C004_Id, T001_D006_Id, T001_T066_Id, T001_T055_Id, T001_D004_Id,'
            . ' T001_Codigo_Produto, T001_Data_Lancamento, T001_Descricao_Operacao, T001_Quantidade, T001_Flag_Operacao, T001_Valor_Preco_Unitario, T001_Observacao, T001_Valor_Custo_Unitario,'
            . ' T001_Quantidade_Saldo, T001_Flag_MMF, T001_Flag_Atualiza_Custo, T001_Valor_ST_Unitario, T001_Valor_ICMS, T001_Aliquota_ICMS, T001_Valor_IPI, T001_Aliquota_IPI, T001_Valor_ST,'
            . ' T001_Percentual_ST, T001_Aliquota_PIS, T001_Valor_PIS, T001_Aliquota_COFINS, T001_Valor_COFINS, T001_Valor_Frete, T001_Valor_Seguro, T001_Valor_Despesas_Acessorias,'
            . ' T001_Valor_Desconto_Unitario, T001_Valor_ICMS_Diferenca_Aliquotas, T001_Numero_Controle)'
            . ' SELECT T007_D024_Id, IFNULL(D049_D024_Id, 0), T008_Id, T007_Id, T008_D009_Id, T008_C004_Id, T008_D006_Id, IFNULL(T066_Id, 0), IFNULL(T008_T055_Id, 0), IFNULL(T066_D004_Id, 0),'
            . " T008_Codigo_Produto, CURDATE(), ?, IF(T008_T006_Id > 0, IFNULL(Separado, 0), T008_Quantidade), CASE WHEN ? = 'S' THEN 'N' WHEN D006_Flag_Estoque = 'D' THEN 'S'"
            . " WHEN D006_Flag_Estoque = 'C' THEN 'E' ELSE 'N' END, T008_Valor_Preco_Sem_Desconto_Unitario, '',"
            . " IFNULL(IF(D006_Flag_Entrada_Saida = 'E', T008_Valor_Custo_Unitario, D009_Custo_Unitario(D009_Id)), 0), 0, D006_Flag_MMF, D006_Flag_Atualiza_Custo, " . $st . ', '
            . $unitario('T008_Valor_ICMS') . ', T008_Aliquota_ICMS, ' . $unitario('T008_Valor_IPI') . ', T008_Aliquota_IPI, ' . $st . ', IFNULL(' . $st . ' / NULLIF(T008_Valor_Preco_Unitario, 0) * 100, 0),'
            . ' T008_Aliquota_PIS, ' . $unitario('T008_Valor_PIS') . ', T008_Aliquota_COFINS, ' . $unitario('T008_Valor_COFINS') . ', T008_Valor_Frete_Unitario, 0,'
            . " T008_Valor_Despesas_Acessorias_Unitario, T008_Valor_Desconto_Unitario, 0, ''"
            . ' FROM T008 JOIN T007 ON T007_Id = T008_T007_Id LEFT JOIN D006 ON D006_Id = T008_D006_Id LEFT JOIN D009 ON D009_Id = T008_D009_Id LEFT JOIN D049 ON D049_Id = D009_D049_Id'
            // O item do pedido sai das locações da separação; o avulso, da sua.
            . ' LEFT JOIN (SELECT T238_T006_Id, T238_T066_Id, SUM(T238_Quantidade_Separacao) AS Separado FROM T238 WHERE T238_T006_Id IN (SELECT T008_T006_Id FROM T008 WHERE T008_T007_Id = ? AND T008_T006_Id > 0)'
            . ' GROUP BY T238_T006_Id, T238_T066_Id) AS separacao ON T238_T006_Id = T008_T006_Id'
            . ' LEFT JOIN T066 ON T066_Id = IF(T008_T006_Id > 0, T238_T066_Id, T008_T066_Id)'
            . " WHERE T008_T007_Id = ? AND T008_Quantidade > 0 AND NOT (IFNULL(T007_Flag_Expedicao, '') = '2' AND IFNULL(T008_T006_Id, 0) > 0) ORDER BY T008_Id",
            array('NF-' . $numero, $complementar ? 'S' : 'N', $nota, $nota)
        )));
        if ($erro !== null) {
            return $erro;
        }
        $divergente = (string) $n['T007_Flag_Expedicao'] === '2' ? array() : $banco->consultar(
            'SELECT T008_Codigo_Produto, T008_Quantidade, IFNULL(SUM(T001_Quantidade), 0) AS Baixado FROM T008 JOIN D006 ON D006_Id = T008_D006_Id LEFT JOIN T001 ON T001_T008_Id = T008_Id'
            . " WHERE T008_T007_Id = ? AND T008_T006_Id > 0 AND D006_Flag_Estoque = 'D' GROUP BY T008_Id HAVING ABS(T008_Quantidade - Baixado) > 0.0005",
            array($nota)
        );
        if ($divergente !== array()) {
            return $divergente === false ? self::FALHA : 'O item ' . $divergente[0]['T008_Codigo_Produto'] . ' tem ' . self::numero((float) $divergente[0]['T008_Quantidade'])
                . ' na nota e ' . self::numero((float) $divergente[0]['Baixado']) . ' na separação do pedido.';
        }
        foreach ($itens as $i) {
            $quantidade = (float) $i['T008_Quantidade'];
            if ((int) $i['StLancado'] !== 0 || $quantidade <= 0) {
                continue;
            }
            if ((int) $i['T008_T008_Id'] > 0 && (string) $n['T007_Flag_Finalidade_NFe'] === '4') {
                $erro ??= self::devolverSt($banco, (string) $i['T008_T008_Id'], $quantidade, $numero);
            } elseif ((string) $i['D006_Flag_Estoque'] === 'D' && (string) $i['D006_Flag_Venda_Compra_Outros'] === 'V' && !$complementar) {
                $erro ??= GeracaoDaNota::stDeCompra($banco, (string) $i['T008_D009_Id'], $quantidade, (string) $i['ItemDaNota']);
            }
        }
        $movidos = self::movidos($banco, $nota);
        return $erro ?? ($movidos === false ? self::FALHA : self::refazerSaldos($contexto, $banco, $movidos));
    }

    /** @return list<array<string, mixed>>|false os produtos que o histórico da nota move, e desde quando */
    private static function movidos(Conexao $banco, string $nota): array|false
    {
        return $banco->consultar("SELECT T001_D009_Id, MIN(T001_Data_Lancamento) AS Desde, MAX(T001_Flag_Operacao = 'E') AS Entrada FROM T001"
            . " WHERE T001_T007_Id = ? AND T001_D009_Id > 0 AND T001_Flag_Operacao <> 'N' GROUP BY T001_D009_Id", array($nota));
    }

    /**
     * O saldo de cada produto. O Historico parte de uma linha já calculada: a janela passa de todas as que a nota
     * pôs ou tirou, senão ele partiria de uma linha nova, de saldo zero. As 20 a mais são as do cancelamento.
     */
    private static function refazerSaldos(Contexto $contexto, Conexao $banco, array $movidos): ?string
    {
        foreach ($movidos as $m) {
            $produto = (string) $m['T001_D009_Id'];
            $linhas = $banco->consultar('SELECT COUNT(*) AS Linhas FROM T001 WHERE T001_D009_Id = ? AND T001_Data_Lancamento >= ?', array($produto, (string) $m['Desde']));
            if ($linhas === false) {
                return self::FALHA;
            }
            $janela = 20 + (int) ($linhas[0]['Linhas'] ?? 0);
            $erro = (int) $m['Entrada'] > 0 ? Historico::reprocessarEntrada($banco, $contexto, $produto, $janela) : Historico::reprocessarVenda($banco, $produto, $janela);
            if ($erro !== null) {
                return $erro;
            }
        }
        return null;
    }

    /**
     * A devolução devolve o ST ao lote da compra (CAD002::populaT290 com 'C', CAD002.php:11629). O Hardness soma a
     * quantidade inteira em cada lote do item; aqui ela se reparte, senão o saldo passaria do que foi vendido.
     */
    private static function devolverSt(Conexao $banco, string $origem, float $quantidade, string $numero): ?string
    {
        $lotes = $banco->consultar('SELECT T290_Id, T290_T289_Id, T290_Quantidade FROM T290 WHERE T290_T008_Id = ? AND T290_Quantidade > 0 ORDER BY T290_Id', array($origem));
        if ($lotes === false) {
            return self::FALHA;
        }
        $passos = array();
        foreach ($lotes as $l) {
            $volta = min($quantidade, (float) $l['T290_Quantidade']);
            if ($volta <= 0) {
                break;
            }
            $quantidade -= $volta;
            $valor = number_format($volta, 6, '.', '');
            $texto = 'Gerado nota devolução número ' . $numero . ' - Qtd dev: ' . self::numero($volta);
            $passos[] = array('UPDATE T289 SET T289_Quantidade_Saldo = T289_Quantidade_Saldo + ? WHERE T289_Id = ?', array($valor, (string) $l['T290_T289_Id']));
            $passos[] = array("UPDATE T290 SET T290_Quantidade = T290_Quantidade - ?, T290_Flag_Operacao = 'C' WHERE T290_Id = ?", array($valor, (string) $l['T290_Id']));
            $passos[] = array('INSERT INTO T290A (T290A_T290_Id, T290A_Observacao) VALUES (?, ?) ON DUPLICATE KEY UPDATE T290A_Observacao = VALUES(T290A_Observacao)', array((string) $l['T290_Id'], $texto));
        }
        return self::rodar($banco, $passos);
    }

    /** SPED, observações, frete calculado, hora de saída e a trava da nota (VEN003.php:10110-10229). */
    private static function fechar(Contexto $contexto, Conexao $banco, string $nota, array $n): ?string
    {
        $passos = array(array("UPDATE T007A SET T007A_Flag_Escritura_Sped_Contribuicoes = IF(EXISTS(SELECT 1 FROM T008 LEFT JOIN D006 ON D006_Id = T008_D006_Id"
            . " WHERE T008_T007_Id = ? AND D006_Flag_Escritura_Sped_Contribuicoes = 'S'), 'S', 'N') WHERE T007A_T007_Id = ?", array($nota, $nota)));
        // O texto que a pessoa escreveu fica como está; só a observação vazia é montada.
        $vazia = trim((string) $n['T007_Observacao_Nota_Fiscal_1']) === '';
        if ($vazia) {
            $daNota = array('T005_Id' => $n['T007_T005_Id'], 'T005_D148_Id_Entrega' => $n['T007_D148_Id_Entrega']) + $n;
            $observacao = ObservacaoDaNota::montar($daNota, array(
                'exibirObservacaoVendedornaNF' => $contexto->configuracao('exibirObservacaoVendedornaNF'),
                'exibirObservacaoPedidonaNF' => (int) $n['T007_T005_Id'] > 0 ? $contexto->configuracao('exibirObservacaoPedidonaNF') : 'N',
            ));
            $passos[] = array('UPDATE T007 SET T007_Observacao_Nota_Fiscal_1 = ? WHERE T007_Id = ?', array(ltrim($observacao, ' ;'), $nota));
        }
        return self::rodar($banco, $passos)
            ?? GeracaoDaNota::depoisDeTotalizar($banco, $nota, $vazia)
            ?? self::rodar($banco, array(array("UPDATE T007 SET T007_Flag_Almoxarifado = 'S', T007_Hora_Saida = IF(IFNULL(T007_Hora_Saida, '') IN ('', '00:00:00'), CURTIME(), T007_Hora_Saida),"
                . " T007_Flag_Analise_Credito = 0, T007_Flag_Travar_Nota = 'S' WHERE T007_Id = ?", array($nota))));
    }

    /** @param list<array{0: string, 1: list<string|int>}> $passos */
    private static function rodar(Conexao $banco, array $passos): ?string
    {
        foreach ($passos as [$sql, $valores]) {
            if ($banco->executar($sql, $valores) === false) {
                return self::FALHA;
            }
        }
        return null;
    }

    private static function numero(float $valor): string
    {
        return number_format($valor, 2, ',', '.');
    }
}
