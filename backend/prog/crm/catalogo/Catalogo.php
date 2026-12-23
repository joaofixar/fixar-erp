<?php

namespace Fx\Prog\Crm\Catalogo;

use Fx\Framework\Contexto;
use Fx\Framework\Servico\Json;
use Fx\Prog\Ven\Crm\Apoio;
use Fx\Prog\Ven\Crm\Cabecalho;
use Fx\Prog\Ven\Crm\Itens;

/**
 * Gera o orçamento com os produtos marcados no catálogo. Sem marca, o Json já recusa
 * (SEM_SELECAO). O destino é o documento novo da bancada.
 */
final class Catalogo
{
    public const SEM_PRECO = 'O produto não tem preço de venda.';

    /** @param array<string, mixed> $dados */
    public static function gerar(Contexto $contexto, array $dados): array
    {
        if (!$contexto->pode(130)) {
            return Apoio::geral(Json::SEM_ACESSO);
        }
        $chaves = is_array($dados['chaves'] ?? null) ? $dados['chaves'] : array();
        if ($chaves === array()) {
            return Apoio::geral(Json::SEM_SELECAO);
        }
        $precos = array();
        foreach ($chaves as $produto) {
            $id = Apoio::id((string) $produto);
            $preco = self::preco($contexto, $id);
            if ($preco === null) {
                return Apoio::geral(self::SEM_PRECO);
            }
            $precos[$id] = $preco;
        }
        $gravou = Cabecalho::gravar($contexto, array('cliente' => (string) ($dados['cliente'] ?? '')));
        if (($gravou['ok'] ?? false) !== true) {
            return $gravou;
        }
        $chave = (string) ($gravou['chave'] ?? '');
        foreach ($precos as $id => $preco) {
            $item = Itens::comando($contexto, array(
                'acao' => 'incluir',
                'chave' => $chave,
                'produto' => (string) $id,
                'quantidade' => '1',
                'desconto' => '0',
                'preco' => $preco,
            ));
            if (($item['ok'] ?? false) !== true) {
                self::desfazer($contexto, $chave);
                return $item;
            }
        }
        $ok = Apoio::ok($chave);
        $ok['abrir'] = array('chave' => $chave, 'titulo' => 'Orçamento Nº ' . $chave, 'rota' => '/fx/crm/orcamentos/');
        return $ok;
    }

    private static function preco(Contexto $contexto, string $id): ?string
    {
        if ($id === '' || $contexto->banco === null) {
            return null;
        }
        $linhas = $contexto->banco->consultar(
            'SELECT D009_Preco_1 FROM D009 WHERE D009_Id = ? AND D009_C004_Id = ?',
            array($id, (string) $contexto->empresa)
        );
        if (!is_array($linhas) || !isset($linhas[0])) {
            return null;
        }
        $preco = (string) ($linhas[0]['D009_Preco_1'] ?? '');
        return $preco === '' || (float) $preco <= 0 ? null : $preco;
    }

    /** Tira o cabeçalho se algum item marcado não entrou: o documento não fica pela metade. */
    private static function desfazer(Contexto $contexto, string $chave): void
    {
        if ($chave === '' || $contexto->banco === null || ctype_digit($chave) !== true) {
            return;
        }
        $contexto->banco->executar('DELETE FROM T004 WHERE T004_T003_Id = ?', array($chave));
        $contexto->banco->executar('DELETE FROM T003A WHERE T003A_T003_Id = ?', array($chave));
        $contexto->banco->executar('DELETE FROM T003 WHERE T003_Id = ? AND T003_C004_Id = ?', array($chave, (string) $contexto->empresa));
    }
}
