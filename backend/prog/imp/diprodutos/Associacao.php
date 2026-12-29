<?php

namespace Fx\Prog\Imp\Diprodutos;

use Fx\Dominio\Comex\ProdutoDaImportacao;
use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Auditoria;
use Fx\Prog\Imp\Di\Regras as DaDi;

/**
 * O item importado e o cadastro: associar e desassociar o produto (associarProduto, IMP003.php:3189-3259, e
 * grid_func-ajax.php:236-259), e vincular o item digitado ao do XML (associarItemXML, IMP003.php:3471-3518, e
 * grid_func-ajax.php:213-235).
 *
 * Diferenças: a D.I. com nota ou no estoque recusa; trocar ou tirar o produto tira também a locação, que é dele. O botão Pré-Cadastrar
 * produto (form.php:3011) não veio: o pré-cadastro se faz em Cadastros > Produtos, e a lupa o traz.
 */
final class Associacao
{
    public const FALHA = 'Não foi possível gravar. Nada mudou.';
    public const SEM_ITEM = 'O item não é desta D.I.';

    private const DO_XML = array('Valor_Adicao', 'Adicao_Item', 'Aliquota_Imposto_Importacao', 'Aliquota_IPI', 'Aliquota_PIS', 'Aliquota_COFINS');
    private const FEITO = array('associar' => 'Produto associado. Falta calcular.', 'desassociar' => 'O item ficou sem produto.', 'vincularXml' => 'Item vinculado ao do XML. Falta calcular.', 'desvincularXml' => 'Item desvinculado do XML.');

    /** @return list<array<string, mixed>> */
    public static function comandos(Contexto $contexto, string $id): array
    {
        $item = self::item($contexto, $id);
        if ($item === null) {
            return array();
        }
        $livres = array('' => '');
        foreach (self::livres($contexto, (string) $item['T055_T075_Id'], $item) as $x) {
            $livres[(string) $x['T310_Id']] = 'Adição ' . $x['T310_Valor_Adicao'] . ', item ' . $x['T310_Adicao_Item'] . ': ' . mb_substr((string) $x['T310_Descricao_Produto'], 0, 80) . ' (NCM ' . $x['T310_Classificacao_Fiscal'] . ', ' . rtrim(rtrim(number_format((float) $x['T310_Quantidade'], 5, ',', '.'), '0'), ',') . ')';
        }
        $comandos = array(
            array('nome' => 'associar', 'rotulo' => 'Associar produto', 'descricao' => 'A NCM e as alíquotas do item ficam. O produto que ainda não existe se pré-cadastra em Cadastros > Produtos.',
                'campos' => array(array('id' => 'produto', 'rotulo' => 'Produto', 'tipo' => 'busca', 'busca' => 'imp/produtosdoxml', 'obrigatorio' => true))),
            array('nome' => 'desassociar', 'rotulo' => 'Desassociar produto'),
            array('nome' => 'vincularXml', 'rotulo' => 'Vincular ao XML', 'descricao' => 'A adição e as alíquotas do item passam a ser as do XML.',
                'campos' => array(array('id' => 'itemXml', 'rotulo' => 'Item do XML', 'tipo' => 'escolha', 'opcoes' => $livres, 'obrigatorio' => true))),
            array('nome' => 'desvincularXml', 'rotulo' => 'Desvincular do XML'),
        );
        $fechada = DaDi::fechada($contexto, (string) $item['T055_T075_Id'], 'O item não pode mudar');
        return array_map(static function (array $comando) use ($item, $fechada): array {
            $motivo = $fechada ?? self::recusa($comando['nome'], $item);
            return $comando + ($motivo === null ? array() : array('motivo' => $motivo));
        }, $comandos);
    }

    /** $di vem da rota da ficha; null quando o comando não é daqui. */
    public static function executar(string $nome, Contexto $contexto, string $di, array $dados): ?array
    {
        if (!isset(self::FEITO[$nome])) {
            return null;
        }
        $banco = $contexto->banco;
        $id = (string) ($dados['chave'] ?? '');
        if ($banco === null || !(new DaDi())->pertence($contexto, $di)) {
            return array('ok' => false, 'geral' => DaDi::SEM_DI);
        }
        if (!$banco->iniciar()) {
            return array('ok' => false, 'geral' => self::FALHA);
        }
        $trava = $banco->consultar('SELECT T075_Id FROM T075 WHERE T075_Id = ? FOR UPDATE', array($di));
        $item = self::item($contexto, $id);
        $motivo = match (true) {
            $trava === false => self::FALHA,
            $item === null, (string) $item['T055_T075_Id'] !== $di => self::SEM_ITEM,
            default => DaDi::fechada($contexto, $di, 'O item não pode mudar') ?? self::recusa($nome, $item),
        };
        $passos = $motivo !== null ? array('geral' => $motivo) : match ($nome) {
            'associar' => self::associar($contexto, $item, (string) ($dados['produto'] ?? '')),
            'desassociar' => self::desassociar($item),
            'vincularXml' => self::vincular($contexto, $item, (string) ($dados['itemXml'] ?? '')),
            default => array(array('UPDATE T310 SET T310_T055_Id = NULL WHERE T310_T055_Id = ?', array($id))),
        };
        if (!array_is_list($passos)) {
            $banco->desfazer();
            return array('ok' => false) + $passos;
        }
        foreach ($passos as [$sql, $valores]) {
            if ($banco->executar($sql, $valores) === false) {
                $banco->desfazer();
                return array('ok' => false, 'geral' => self::FALHA);
            }
        }
        if (!$banco->confirmar()) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => self::FALHA);
        }
        $auditoria = Auditoria::sql('U', 'T055', $id, array(), $nome . ' no item da D.I. ' . $di, $contexto->usuario, $contexto->ip);
        if ($auditoria !== '') {
            $banco->executar($auditoria);
        }
        return array('ok' => true, 'chave' => $id, 'mensagem' => self::FEITO[$nome]);
    }

    /** Por que o comando não cabe neste item, ou null. */
    private static function recusa(string $nome, array $item): ?string
    {
        $temProduto = (int) $item['T055_D009_Id'] > 0;
        $doXml = (string) $item['DoXml'] === 'S';
        $vinculado = (int) $item['ItemXml'] > 0;
        return match (true) {
            $nome === 'associar' && $temProduto && !$doXml => 'O item já tem produto. Troque-o nos campos da ficha.',
            $nome === 'desassociar' && !$temProduto => 'O item não tem produto.',
            $nome === 'desassociar' && !$doXml => 'Só o item que veio do XML pode ficar sem produto.',
            $nome === 'vincularXml' && $vinculado => 'O item já está vinculado a um item do XML.',
            $nome === 'vincularXml' && (int) $item['Livres'] === 0 => 'A D.I. não tem item do XML para vincular.',
            $nome === 'desvincularXml' && !$vinculado => 'O item não está vinculado a um item do XML.',
            default => null,
        };
    }

    private static function item(Contexto $contexto, string $id): ?array
    {
        $linhas = ctype_digit($id) ? $contexto->banco?->consultar(
            "SELECT 'fx_di_item' AS fx_origem, T055_Id, T055_T075_Id, IFNULL(T055_D009_Id, 0) AS T055_D009_Id, IFNULL(T055A_Flag_Item_Importado_XML, 'N') AS DoXml,"
            . ' (SELECT MAX(T310_Id) FROM T310 WHERE T310_T055_Id = T055_Id) AS ItemXml, (SELECT COUNT(*) FROM T310 WHERE T310_T075_Id = T055_T075_Id AND IFNULL(T310_T055_Id, 0) = 0) AS Livres'
            . ' FROM T055 JOIN T075 ON T075_Id = T055_T075_Id LEFT JOIN T055A ON T055A_T055_Id = T055_Id WHERE T055_Id = ? AND T075_C004_Id = ?',
            array($id, $contexto->empresa)
        ) : null;
        return is_array($linhas) ? ($linhas[0] ?? null) : null;
    }

    /** Os itens do XML sem par na D.I. (grid.php:2000-2050). @return list<array<string, mixed>> */
    private static function livres(Contexto $contexto, string $di, array $item): array
    {
        $linhas = self::recusa('vincularXml', $item) !== null ? array() : $contexto->banco?->consultar(
            "SELECT 'fx_di_itens_do_xml' AS fx_origem, T310_Id, T310_Valor_Adicao, T310_Adicao_Item, T310_Descricao_Produto, T310_Classificacao_Fiscal, T310_Quantidade FROM T310"
            . ' WHERE T310_T075_Id = ? AND IFNULL(T310_T055_Id, 0) = 0 ORDER BY T310_Valor_Adicao, T310_Adicao_Item, T310_Id',
            array($di)
        );
        return is_array($linhas) ? $linhas : array();
    }

    /** @return list<array{0: string, 1: list<mixed>}>|array<string, mixed> os passos, ou a recusa */
    private static function associar(Contexto $contexto, array $item, string $produto): array
    {
        $p = ProdutoDaImportacao::cadastro($contexto, $produto);
        if ($p === null) {
            return array('erros' => array('produto' => 'Escolha um produto do cadastro.'));
        }
        $id = (string) $item['T055_Id'];
        $medidas = array_map(static fn (string $m): string => (string) (float) $p['D001A_' . $m], array('Largura', 'Altura', 'Comprimento'));
        return array(
            array('UPDATE T055 SET T055_T066_Id = IF(T055_D009_Id = ?, T055_T066_Id, NULL), T055_D009_Id = ?, T055_D037_Id = ?, T055_Codigo_Produto = ?, T055_Descricao_Produto = ?, T055_Descricao_Produto_Ingles = ?, T055_Peso_Kg_Liquido_Unitario = ? WHERE T055_Id = ?',
                array($produto, $produto, $p['D001_D037_Id'], $p['D001_Codigo_Produto'], mb_substr((string) $p['D001_Descricao_Produto'], 0, 200), mb_substr((string) $p['D001_Descricao_Ingles'], 0, 120), (string) (float) $p['D001_Peso_Unitario_Kg'], $id)),
            array('INSERT INTO T055A (T055A_T055_Id, T055A_Largura, T055A_Altura, T055A_Comprimento) VALUES (?, ?, ?, ?)'
                . ' ON DUPLICATE KEY UPDATE T055A_Largura = VALUES(T055A_Largura), T055A_Altura = VALUES(T055A_Altura), T055A_Comprimento = VALUES(T055A_Comprimento)', array($id, ...$medidas)),
            array(Regras::totais($id), array()),
            ...self::ocDoAntigo($item),
        );
    }

    /** @return list<array{0: string, 1: list<mixed>}> */
    private static function desassociar(array $item): array
    {
        return array(
            array("UPDATE T055 LEFT JOIN T055A ON T055A_T055_Id = T055_Id SET T055_D009_Id = 0, T055_T066_Id = NULL, T055_Codigo_Produto = '', T055_Descricao_Produto = IFNULL(T055A_Descricao_Produto_Fornecedor, T055_Descricao_Produto) WHERE T055_Id = ?", array((string) $item['T055_Id'])),
            ...self::ocDoAntigo($item),
        );
    }

    /** O gatilho da T055 refaz a OC só do produto novo. @return list<array{0: string, 1: list<mixed>}> */
    private static function ocDoAntigo(array $item): array
    {
        return (int) $item['T055_D009_Id'] > 0 ? array(array(DaDi::refazerOc('?'), array((string) $item['T055_D009_Id']))) : array();
    }

    /** @return list<array{0: string, 1: list<mixed>}>|array<string, mixed> os passos, ou a recusa */
    private static function vincular(Contexto $contexto, array $item, string $itemXml): array
    {
        if (!in_array($itemXml, array_map('strval', array_column(self::livres($contexto, (string) $item['T055_T075_Id'], $item), 'T310_Id')), true)) {
            return array('erros' => array('itemXml' => 'Escolha um item do XML que ainda não esteja vinculado.'));
        }
        $id = (string) $item['T055_Id'];
        return array(
            array('UPDATE T055 JOIN T310 ON T310_Id = ? SET ' . implode(', ', array_map(static fn (string $c): string => 'T055_' . $c . ' = T310_' . $c, self::DO_XML)) . ' WHERE T055_Id = ?', array($itemXml, $id)),
            array('UPDATE T310 SET T310_T055_Id = ? WHERE T310_Id = ?', array($id, $itemXml)),
        );
    }
}
