<?php

namespace Fx\Prog\Est\Ordens;

use Fx\Framework\Contexto;
use Fx\Prog\Est\Ordemanalise\Alcada;
use Fx\Prog\Est\Ordemanalise\Analise;

/**
 * O que o Hardness confere antes do PDF e do e-mail da OC: a rota verificaAlcada (est016/form_func-ajax.php:1215-1286),
 * chamada pelos botões Imprime e E-mail (est016/content.php:408 e 560). Só sai a OC aprovada e igual à que se aprovou
 * (EST016::verificaAlcada, EST016.php:3658-3717). Quem tem alçada também aprova antes: o legado abre a análise (1273-1275).
 * Diferença: não grava a liberação 4 (EST016.php:3715); pedir o PDF não muda a OC.
 */
final class Conferencia
{
    public const FALHA = 'Não foi possível conferir a ordem de compra.';
    public const LIBERE = 'A OC ainda não está aprovada: use Liberar antes de imprimir ou enviar.';
    public const EXIGE_MAIOR = 'A OC ainda não está aprovada e passa da sua alçada: use Liberar para mandar para a análise.';
    public const MUDOU = 'A OC mudou depois de aprovada (total, desconto ou prazo): volte para pendente e libere de novo.';
    /** verificaDadosOrdemCompra (EST016.php:6391). */
    private const ORIGENS = array('0', '1', '2', '3', '4', '5', '6', '7', '8');

    /** null quando a OC pode sair; senão, o motivo. */
    public static function recusa(Contexto $contexto, string $ordem): ?string
    {
        $dados = self::itens($contexto, $ordem);
        if ($dados !== null) {
            return $dados;
        }
        $linhas = $contexto->banco?->consultar("SELECT 'fx_saida_oc' AS fx_origem, T224_Flag_Status, T224_Prazos_Pagamentos, T224_Prazos(T224_Id) AS T224_Prazo, T224_Flag_Frete, T224_D022_Id,"
            . ' T224_Valor_Frete, (SELECT SUM(T225_Valor_Frete) FROM T225 WHERE T225_T224_Id = T224_Id) AS ValorFrete, T224_Flag_Status_Liberacao, T224_Valor_Total,'
            . ' T224_Liberou_Alcada_Valor_Total, T224_Liberou_Alcada_Desconto, T224_Liberou_Alcada_Prazo_Medio,'
            . ' (SELECT AVG(T226_Prazos_Dias) FROM T226 WHERE T226_T224_Id = T224_Id) AS PrazoMedio FROM T224 WHERE T224_Id = ?', array($ordem));
        if (!is_array($linhas) || !isset($linhas[0])) {
            return self::FALHA;
        }
        return self::pagamentoEFrete($contexto, $linhas[0]) ?? self::alcada($contexto, $ordem, $linhas[0]);
    }

    /** A forma de pagamento e o frete (form_func-ajax.php:1239-1270), também antes da coleta. */
    public static function pagamentoEFrete(Contexto $contexto, array $linha): ?string
    {
        $frete = (string) ($linha['T224_Flag_Frete'] ?? '');
        $cabeca = (float) ($linha['T224_Valor_Frete'] ?? 0);
        $itens = (float) ($linha['ValorFrete'] ?? 0);
        if ((string) ($linha['T224_Flag_Status'] ?? '') === '3') {
            return null;
        }
        if (empty($linha['T224_Prazos_Pagamentos']) && empty($linha['T224_Prazo'])) {
            return 'Informe a forma de pagamento';
        }
        if ($frete === '') {
            return 'Informe o tipo do frete';
        }
        if (empty($linha['T224_D022_Id']) && $frete !== '9' && $contexto->configuracao('obrigatorioOCTransportadoraPreenchido') === 'S') {
            return 'Informe a transportadora';
        }
        if ($frete !== '9' && $cabeca <= 0 && $itens <= 0 && $contexto->configuracao('obrigatorioOCValorFretePreenchido') === 'S') {
            return 'De acordo com o tipo do frete escolhido, você deve informar o valor do frete';
        }
        // `and` prende menos que `||`: o frete 9 com valor no cabeçalho ou no item (form_func-ajax.php:1260).
        if ($frete === '9' && ($cabeca > 0 || $itens > 0)) {
            return 'De acordo com o tipo do frete escolhido, você NÃO DEVE informar o valor do frete';
        }
        if (empty($linha['T224_D022_Id']) && ($cabeca > 0 || $itens > 0)) {
            return 'O valor do frete está preenchido, informe a transportadora';
        }
        return null;
    }

    /** verificaDadosOrdemCompra (EST016.php:6387-6417): CFOP, NCM e origem de cada item. */
    private static function itens(Contexto $contexto, string $ordem): ?string
    {
        $itens = $contexto->banco?->consultar("SELECT 'fx_saida_itens_oc' AS fx_origem, T225_Codigo_Produto, T225_D006_Id, T225_D005_Id, T225_Flag_Origem_Produto FROM T225"
            . " WHERE T225_T224_Id = ? AND IFNULL(T225_Flag_Cancelada, '') != 'S' ORDER BY T225_Item, T225_Id", array($ordem));
        if (!is_array($itens)) {
            return self::FALHA;
        }
        $erros = array();
        foreach ($itens as $item) {
            $faltas = array_keys(array_filter(array(
                'CFOP em branco' => (int) ($item['T225_D006_Id'] ?? 0) <= 0,
                'NCM em branco' => (int) ($item['T225_D005_Id'] ?? 0) <= 0,
                'origem da mercadoria inválida' => !in_array((string) ($item['T225_Flag_Origem_Produto'] ?? ''), self::ORIGENS, true),
            )));
            if ($faltas !== array()) {
                $erros[] = $item['T225_Codigo_Produto'] . ' (' . implode(', ', $faltas) . ')';
            }
        }
        return $erros === array() ? null : 'Verifique os itens: ' . implode('; ', $erros) . '.';
    }

    private static function alcada(Contexto $contexto, string $ordem, array $linha): ?string
    {
        if (!Alcada::controla($contexto)) {
            return null;
        }
        if ((string) ($linha['T224_Flag_Status_Liberacao'] ?? '') !== '2') {
            return Alcada::semLimite($contexto) || Alcada::dentro(Alcada::minha($contexto, $ordem)) ? self::LIBERE : self::EXIGE_MAIOR;
        }
        $desconto = Analise::desconto($contexto, $ordem);
        if ($desconto === null) {
            return self::FALHA;
        }
        // As folgas são o arredondamento das colunas: total e desconto com 2 casas, prazo com 4.
        $mudou = static fn (string $coluna, mixed $atual, float $folga): bool => abs((float) ($linha[$coluna] ?? 0) - (float) $atual) > $folga;
        return $mudou('T224_Liberou_Alcada_Valor_Total', $linha['T224_Valor_Total'] ?? 0, 0.004)
            || $mudou('T224_Liberou_Alcada_Desconto', $desconto, 0.0051)
            || $mudou('T224_Liberou_Alcada_Prazo_Medio', $linha['PrazoMedio'] ?? 0, 0.00011) ? self::MUDOU : null;
    }
}
