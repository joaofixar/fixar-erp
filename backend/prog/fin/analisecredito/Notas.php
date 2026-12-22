<?php

namespace Fx\Prog\Fin\Analisecredito;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Prog\Ven\Crm\Apoio;

/**
 * A aba Notas da Análise de Crédito: a Análise de Crédito (Nota) do Hardness (fin007content02,
 * grid fin007grid03 em src/hardness3/prog/fin/fin007/grid.php). As notas da empresa retidas para
 * análise (T007_Flag_Analise_Credito 1); Liberar grava 2 e Não liberar grava 3, como
 * grid_func-ajax.php:88-104, depois da mesma pergunta do dialogConfirm. O clique abre o cliente
 * na janela do limite (fin/limites), no lugar do extrato e da edição da nota do legado.
 *
 * Diferença: o legado juntava a T002 por T007_D024_Id = T007_D024_Id (sempre verdadeiro) e somava
 * vencido e a vencer de todos os clientes; aqui a soma é do cliente da nota, com o aberto do
 * fin/limites (sem cancelado, data de recebimento vazia ou nula). O Liberar só marca a nota que
 * ainda está em análise. A janela do cliente mostra os títulos abertos, não os já recebidos.
 */
final class Notas
{
    public const ABA = 'notas';
    public const LIBERAR = 'liberarNotas';
    public const NAO_LIBERAR = 'naoLiberarNotas';

    /** O título a receber do cliente da nota ainda em aberto. */
    private const ABERTO = "FROM T002 WHERE T002_D024_Id = T007_D024_Id AND (T002_Data_Recebimento IS NULL OR T002_Data_Recebimento = '0000-00-00')"
        . " AND IFNULL(T002_Flag_Cancelada, 'N') <> 'S' AND IFNULL(T002_T002_Id_Agrupado, 0) <= 0";

    /** A marca que cada comando grava (grid_func-ajax.php) e o que a pergunta e o aviso dizem. */
    private const MARCA = array(
        self::LIBERAR => array('2', 'Liberar', 'liberada(s)'),
        self::NAO_LIBERAR => array('3', 'Não liberar', 'não liberada(s)'),
    );

    public static function naAnalise(Contexto $contexto): string
    {
        return 'T007_C004_Id = ' . (int) $contexto->empresa . " AND T007_Flag_Analise_Credito = '1'";
    }

    public static function pertence(Contexto $contexto, string $id): bool
    {
        if (!ctype_digit($id) || $contexto->banco === null || $contexto->empresa <= 0) {
            return false;
        }
        $linhas = $contexto->banco->consultar('SELECT T007_Id FROM T007 WHERE T007_Id = ' . $id . ' AND ' . self::naAnalise($contexto));
        return is_array($linhas) && isset($linhas[0]);
    }

    public static function grade(Contexto $contexto): Definicao
    {
        $valor = array('tipo' => 'numero', 'colunaCasasDecimais' => 2, 'colunaTotal' => false, 'estreita' => true);
        return Construtor::de('T007')
            ->juntar('left join D024 on D024_Id=T007_D024_Id')
            ->juntar('left join C007 on C007_Id=T007_C007_Id_Vendedor_Interno')
            ->onde(self::naAnalise($contexto))
            ->ordenar('T007_Id ASC')
            ->coluna('T007_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            // O clique abre o cliente, não a nota.
            ->coluna('D024_Id', 'Cliente', array('abrir' => true, 'colunaExibir' => false))
            ->coluna('T007_Numero_Nota_Fiscal', 'NF', array('estreita' => true))
            ->coluna('T007_Data_Emissao', 'Emissão', array('estreita' => true))
            ->coluna('D024_Nome_Empresa', 'Razão social', array('titulo' => true))
            ->coluna('D024_Flag_Curva_Abc', 'ABC', array('estreita' => true))
            ->coluna('D024_Flag_Classe', 'Classe', array('estreita' => true))
            ->coluna('T007_Valor_Total', 'Valor da nota', array('tipo' => 'numero', 'colunaCasasDecimais' => 2, 'estreita' => true))
            ->coluna('(SELECT IFNULL(SUM(T002_Valor_Saldo), 0) ' . self::ABERTO . ' AND T002_Data_Vencimento < CURDATE()) as Vencido', 'Vencido', $valor)
            ->coluna('(SELECT IFNULL(SUM(T002_Valor_Saldo), 0) ' . self::ABERTO . ' AND T002_Data_Vencimento >= CURDATE()) as Vencer', 'A vencer', $valor)
            ->coluna('IFNULL(D024_Valor_Limite, 0) as Limite', 'Limite', $valor)
            // FIN007::formaPagamentoNota: vencimento, valor e portador de cada parcela da T118,
            // cada pedaço convertido como na fila de pedidos (a D027 é latin1).
            ->coluna("(SELECT GROUP_CONCAT(CONCAT(CONVERT(IFNULL(DATE_FORMAT(T118_Data_Vencimento, '%d/%m/%Y'), CONCAT(T118_Prazos_Dias, ' dias')) USING utf8mb4), ' - ',"
                . " CONVERT(FORMAT(T118_Valor_Parcela, 2, 'de_DE') USING utf8mb4), ' - ', CONVERT(IFNULL(D027_Portador, '') USING utf8mb4)) ORDER BY T118_Prazos_Dias SEPARATOR ' | ')"
                . ' FROM T118 LEFT JOIN D027 ON D027_Id = T118_D027_Id WHERE T118_T007_Id = T007_Id) as Pagamento', 'Forma de pagamento')
            ->coluna('D024_Observacao_Financeiro', 'Observação financeira')
            ->coluna('C007_Primeiro_Nome', 'Vendedor', array('estreita' => true))
            ->filtro('T007_Numero_Nota_Fiscal', 'NF', 'numero')
            ->filtro('T007_Data_Emissao', 'Emissão', 'data')
            ->filtro('D024_Nome_Empresa', 'Razão social')
            ->filtro('D024_Nome_Fantasia', 'Nome fantasia')
            ->filtro('D024_Flag_Curva_Abc', 'Curva ABC')
            ->filtro('T007_Valor_Total', 'Valor da nota', 'numero')
            ->filtro('D024_Valor_Limite', 'Limite', 'numero')
            ->filtro('C007_Primeiro_Nome', 'Vendedor')
            ->definicao();
    }

    public static function comandos(): array
    {
        return array(
            array('nome' => self::LIBERAR, 'rotulo' => 'Liberar', 'onde' => 'selecao', 'permissao' => Credito::PERMISSAO),
            array('nome' => self::NAO_LIBERAR, 'rotulo' => 'Não liberar', 'onde' => 'selecao', 'perigo' => true, 'permissao' => Credito::PERMISSAO),
        );
    }

    public static function executar(string $nome, Contexto $contexto, array $dados): ?array
    {
        if (!isset(self::MARCA[$nome])) {
            return null;
        }
        [$marca, $rotulo, $feito] = self::MARCA[$nome];
        if ($contexto->banco === null || $contexto->empresa <= 0) {
            return Apoio::geral(Apoio::FALHA);
        }
        $chaves = array();
        foreach (is_array($dados['chaves'] ?? null) ? $dados['chaves'] : array() as $chave) {
            // O Servico\Json já conferiu; aqui de novo, porque outro analista pode ter decidido antes.
            if (!is_string($chave) || !self::pertence($contexto, $chave)) {
                return Apoio::geral('A nota já foi analisada por outro usuário. Atualize a tela.');
            }
            $chaves[] = $chave;
        }
        if ($chaves === array()) {
            return Apoio::geral(Apoio::NAO_ACHADO);
        }
        $quantas = count($chaves);
        if (($dados['confirmado'] ?? '') !== 'S') {
            return array('ok' => false, 'confirmar' => $rotulo . ($quantas === 1 ? ' a nota marcada?' : ' as ' . $quantas . ' notas marcadas?'));
        }
        $passos = array_map(static fn (string $chave): string => 'UPDATE T007 SET T007_Flag_Analise_Credito = ' . $marca
            . ' WHERE T007_Id = ' . $chave . " AND T007_Flag_Analise_Credito = '1'", $chaves);
        if (Apoio::gravar($contexto->banco, $passos)[1] === null) {
            return Apoio::geral(Apoio::FALHA);
        }
        return array('ok' => true, 'chave' => $chaves[0], 'mensagem' => $quantas . ' nota(s) ' . $feito . '.');
    }
}
