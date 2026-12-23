<?php

namespace Fx\Prog\Ven\Pdv;

use Fx\Dominio\Fiscal\ImpostosDosItens;
use Fx\Framework\Contexto;
use Fx\Framework\Literal;
use Fx\Prog\Ven\Crm\Cfop;

/**
 * O item da NFC-e do PDV: incluir, alterar e excluir, com o mesmo cálculo de
 * imposto da nota (ImpostosDosItens::simular, ACP 8) e a totalização do
 * ven015/outro.php:9-23. Quantidade e preço maiores que zero
 * (VEN003.php:11002-11008).
 */
final class Itens
{
    public const SEM_QUANTIDADE = 'Informe a quantidade';
    public const SEM_PRECO = 'Item sem preço';
    public const SEM_PRODUTO = 'Produto não encontrado.';
    public const SEM_ITEM = 'Item não encontrado.';
    public const TRAVADA = 'Nota já transmitida. Não é possível alterar.';
    public const FINALIZADA = 'Nota já finalizada, para altera-lá utilize o botão "Habilitar edição"';
    public const FALHA = 'Não foi possível gravar o item.';

    /** @return array{opcoes: list<array<string, string>>}|array{erro: string} */
    public static function procurar(Contexto $contexto, array $dados): array
    {
        $banco = $contexto->banco;
        if ($banco === null) {
            return array('erro' => self::FALHA);
        }
        $texto = trim((string) ($dados['q'] ?? ''));
        if ($texto === '') {
            return array('opcoes' => array());
        }
        $como = Literal::contem($texto);
        $linhas = $banco->consultar(
            'SELECT D009_Id, D009_C004_Id, D001_Codigo_Produto, D001_Descricao_Produto, D037_Unidade,'
            . ' D009_Preco_Loja, D009_Preco_1, D009_Quantidade_Estoque_Liquido'
            . ' FROM D009'
            . ' INNER JOIN D049 ON D049_Id = D009_D049_Id'
            . ' INNER JOIN D001 ON D001_Id = D049_D001_Id'
            . ' LEFT JOIN D037 ON D037_Id = D001_D037_Id'
            . ' WHERE D009_C004_Id = ?'
            . ' AND (D001_Codigo_Produto LIKE ' . $como . ' OR D001_Descricao_Produto LIKE ' . $como
            . ' OR D001_Codigo_Barras LIKE ' . $como . ')'
            . ' ORDER BY D001_Codigo_Produto LIMIT 20',
            array((string) $contexto->empresa)
        );
        if ($linhas === false) {
            return array('erro' => self::FALHA);
        }
        $opcoes = array();
        foreach ($linhas as $linha) {
            if ((string) ($linha['D009_C004_Id'] ?? '') !== (string) $contexto->empresa) {
                continue;
            }
            $loja = (float) ($linha['D009_Preco_Loja'] ?? 0);
            $estoque = (float) ($linha['D009_Quantidade_Estoque_Liquido'] ?? 0);
            $opcoes[] = array(
                'valor' => (string) ($linha['D009_Id'] ?? ''),
                'rotulo' => trim((string) ($linha['D001_Codigo_Produto'] ?? '') . ' ' . (string) ($linha['D001_Descricao_Produto'] ?? '')),
                'unidade' => (string) ($linha['D037_Unidade'] ?? ''),
                'preco' => number_format($loja > 0 ? $loja : (float) ($linha['D009_Preco_1'] ?? 0), 2, '.', ''),
                'estoque' => number_format($estoque, 2, '.', ''),
                'semEstoque' => $estoque <= 0 ? 'S' : 'N',
            );
        }
        return array('opcoes' => $opcoes);
    }

    /** @return array{ok: true, chave: string}|array{ok: false, geral: string} */
    public static function comando(Contexto $contexto, array $dados): array
    {
        $acao = (string) ($dados['acao'] ?? '');
        if ($acao === 'incluir') {
            return self::incluir($contexto, $dados);
        }
        if ($acao === 'alterar') {
            return self::alterar($contexto, $dados);
        }
        if ($acao === 'excluir') {
            return self::excluir($contexto, $dados);
        }
        return array('ok' => false, 'geral' => self::SEM_ITEM);
    }

    /** @return array{ok: true, chave: string}|array{ok: false, geral: string} */
    private static function incluir(Contexto $contexto, array $dados): array
    {
        $nota = self::notaEditavel($contexto);
        if (isset($nota['ok'])) {
            return $nota;
        }
        $quantidade = self::numero((string) ($dados['quantidade'] ?? ''));
        $preco = self::numero((string) ($dados['preco'] ?? ''));
        if ($quantidade <= 0) {
            return array('ok' => false, 'geral' => self::SEM_QUANTIDADE);
        }
        if ($preco <= 0) {
            return array('ok' => false, 'geral' => self::SEM_PRECO);
        }
        $produtoId = (string) ($dados['produto'] ?? '');
        $produto = self::produto($contexto, $produtoId);
        if ($produto === null) {
            return array('ok' => false, 'geral' => self::SEM_PRODUTO);
        }
        $cfop = Cfop::doItem($contexto, (string) $nota['T007_D024_Id'], $produtoId, (string) ($nota['T007_Flag_Destino_Produto'] ?? ''));
        if ($cfop === false || (string) $cfop === '0') {
            return array('ok' => false, 'geral' => Cfop::semRegra((string) ($produto['D001_Codigo_Produto'] ?? $produtoId)));
        }
        $imp = ImpostosDosItens::simular($contexto->banco, array(
            'empresa' => $contexto->empresa,
            'cliente' => (string) $nota['T007_D024_Id'],
            'produto' => $produtoId,
            'cfop' => (string) $cfop,
            'acp' => '8',
            'data' => date('Y-m-d'),
        ));
        if (is_string($imp)) {
            return array('ok' => false, 'geral' => $imp);
        }
        $banco = $contexto->banco;
        $cfopLinha = $banco->consultar('SELECT D006_Codigo_CFOP FROM D006 WHERE D006_Id = ?', array((string) $cfop));
        $codigoCfop = (string) ($cfopLinha[0]['D006_Codigo_CFOP'] ?? ($imp['cfop']['D006_Codigo_CFOP'] ?? ''));
        $r = $imp['impostos'];
        $locacao = self::locacaoLoja($contexto, $produtoId);
        $banco->iniciar();
        $linha = $banco->executar(
            'INSERT INTO T008 (T008_C004_Id, T008_T007_Id, T008_D006_Id, T008_D037_Id, T008_D059_Id, T008_T066_Id, T008_Unidade, T008_Codigo_CFOP,'
            . ' T008_Aliquota_IPI, T008_Percentual_Reducao_IPI, T008_Aliquota_ICMS, T008_Percentual_Reducao_ICMS,'
            . ' T008_D005_Id, T008_Flag_Situacao_Tributaria, T008_Classificacao_Fiscal, T008_Situacao_Tributaria_IPI,'
            . ' T008_Quantidade, T008_Codigo_Produto, T008_Codigo_Barras, T008_D009_Id, T008_Descricao_Produto,'
            . ' T008_Valor_Custo_Unitario, T008_Valor_Preco_Sem_Desconto_Unitario, T008_Valor_Preco_Original,'
            . ' T008_Flag_ST, T008_ST_VA, T008_ICMS_Inter_Estadual, T008_ST_ICMS_Interno, T008_Aliquota_PIS, T008_Aliquota_COFINS,'
            . ' T008_Flag_Entrada_Saida, T008_Data_Emissao, T008_Percentual_Reducao_ICMS_ST, T008_Flag_Calculo_Manual)'
            . ' VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, \'S\', CURDATE(), ?, \'N\')',
            array(
                (string) $contexto->empresa, (string) $nota['T007_Id'], (string) $cfop,
                (string) ($produto['D037_Id'] ?? $produto['D001_D037_Id'] ?? '0'),
                (string) ($r['D059_Id'] ?? '0'), $locacao, (string) ($produto['D037_Unidade'] ?? ''), $codigoCfop,
                self::n($r['Aliquota_IPI'] ?? 0), self::n($r['Percentual_Reducao_IPI'] ?? 0),
                self::n($r['Aliquota_ICMS'] ?? 0), self::n($r['Percentual_Reducao_ICMS'] ?? 0),
                (string) ($r['D005_Id'] ?? ($produto['D005_Id'] ?? '0')),
                (string) ($r['Flag_Situacao_Tributaria'] ?? ''), (string) ($r['Classificacao_Fiscal'] ?? ''),
                (string) ($r['Situacao_Tributaria_IPI'] ?? ''),
                self::n($quantidade, 3), (string) ($produto['D001_Codigo_Produto'] ?? ''),
                (string) ($produto['D001_Codigo_Barras'] ?? ''), $produtoId,
                (string) ($produto['D001_Descricao_Produto'] ?? ''),
                self::n($produto['D009_Valor_Custo_Unitario'] ?? 0, 5), self::n($preco), self::n($preco),
                (($r['Flag_ST'] ?? '') === 'S' ? 'S' : 'N'), self::n($r['ST_VA'] ?? 0),
                self::n($r['ICMS_Inter_Estadual'] ?? 0), self::n($r['ST_ICMS_Interno'] ?? 0),
                self::n($r['Aliquota_PIS'] ?? 0), self::n($r['Aliquota_COFINS'] ?? 0),
                self::n($r['Percentual_Reducao_ICMS_ST'] ?? 0),
            )
        );
        if ($linha === false || $linha === '0'
            || $banco->executar('INSERT INTO T008A (T008A_T008_Id) VALUES (?)', array($linha)) === false
            || self::totalizar($contexto, (string) $nota['T007_Id'], $linha) !== null
        ) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => self::FALHA);
        }
        $banco->confirmar();
        return array('ok' => true, 'chave' => $linha);
    }

    /** @return array{ok: true, chave: string}|array{ok: false, geral: string} */
    private static function alterar(Contexto $contexto, array $dados): array
    {
        $nota = self::notaEditavel($contexto);
        if (isset($nota['ok'])) {
            return $nota;
        }
        $quantidade = self::numero((string) ($dados['quantidade'] ?? ''));
        $preco = self::numero((string) ($dados['preco'] ?? ''));
        if ($quantidade <= 0) {
            return array('ok' => false, 'geral' => self::SEM_QUANTIDADE);
        }
        if ($preco <= 0) {
            return array('ok' => false, 'geral' => self::SEM_PRECO);
        }
        $item = self::item($contexto, (string) $nota['T007_Id'], (string) ($dados['item'] ?? ''));
        if ($item === null) {
            return array('ok' => false, 'geral' => self::SEM_ITEM);
        }
        $imp = ImpostosDosItens::simular($contexto->banco, array(
            'empresa' => $contexto->empresa,
            'cliente' => (string) $nota['T007_D024_Id'],
            'produto' => (string) $item['T008_D009_Id'],
            'cfop' => (string) ($item['T008_D006_Id'] ?? ''),
            'acp' => '8',
            'data' => date('Y-m-d'),
        ));
        if (is_string($imp)) {
            return array('ok' => false, 'geral' => $imp);
        }
        $r = $imp['impostos'];
        $banco = $contexto->banco;
        $banco->iniciar();
        if ($banco->executar(
            'UPDATE T008 SET T008_Quantidade = ?, T008_Valor_Preco_Sem_Desconto_Unitario = ?, T008_Valor_Preco_Original = ?,'
            . ' T008_Aliquota_IPI = ?, T008_Aliquota_ICMS = ?, T008_Percentual_Reducao_ICMS = ?, T008_Flag_ST = ?,'
            . ' T008_ST_VA = ?, T008_Aliquota_PIS = ?, T008_Aliquota_COFINS = ? WHERE T008_Id = ? AND T008_T007_Id = ?',
            array(
                self::n($quantidade, 3), self::n($preco), self::n($preco),
                self::n($r['Aliquota_IPI'] ?? 0), self::n($r['Aliquota_ICMS'] ?? 0), self::n($r['Percentual_Reducao_ICMS'] ?? 0),
                (($r['Flag_ST'] ?? '') === 'S' ? 'S' : 'N'), self::n($r['ST_VA'] ?? 0),
                self::n($r['Aliquota_PIS'] ?? 0), self::n($r['Aliquota_COFINS'] ?? 0),
                (string) $item['T008_Id'], (string) $nota['T007_Id'],
            )
        ) === false || self::totalizar($contexto, (string) $nota['T007_Id'], (string) $item['T008_Id']) !== null) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => self::FALHA);
        }
        $banco->confirmar();
        return array('ok' => true, 'chave' => (string) $item['T008_Id']);
    }

    /** @return array{ok: true, chave: string}|array{ok: false, geral: string} */
    private static function excluir(Contexto $contexto, array $dados): array
    {
        $nota = self::notaEditavel($contexto);
        if (isset($nota['ok'])) {
            return $nota;
        }
        $item = self::item($contexto, (string) $nota['T007_Id'], (string) ($dados['item'] ?? ''));
        if ($item === null) {
            return array('ok' => false, 'geral' => self::SEM_ITEM);
        }
        $banco = $contexto->banco;
        $banco->iniciar();
        if ($banco->executar('DELETE FROM T008A WHERE T008A_T008_Id = ?', array((string) $item['T008_Id'])) === false
            || $banco->executar('DELETE FROM T008 WHERE T008_Id = ? AND T008_T007_Id = ?', array((string) $item['T008_Id'], (string) $nota['T007_Id'])) === false
            || self::totalizar($contexto, (string) $nota['T007_Id'], null) !== null
        ) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => self::FALHA);
        }
        $banco->confirmar();
        return array('ok' => true, 'chave' => (string) $item['T008_Id']);
    }

    /** @return array<string, mixed>|array{ok: false, geral: string} */
    private static function notaEditavel(Contexto $contexto): array
    {
        [$id, $erro] = Venda::aberta($contexto);
        if ($erro !== null) {
            return array('ok' => false, 'geral' => $erro);
        }
        if ($id === null) {
            return array('ok' => false, 'geral' => Venda::SEM_VENDA);
        }
        $linhas = $contexto->banco?->consultar(
            'SELECT T007_Id, T007_C004_Id, T007_D024_Id, T007_Flag_Destino_Produto, T007_Numero_Protocolo_Nfe, T007_Flag_Travar_Nota'
            . ' FROM T007 WHERE T007_Id = ?',
            array($id)
        );
        if ($linhas === false || !isset($linhas[0])) {
            return array('ok' => false, 'geral' => self::FALHA);
        }
        if ((string) ($linhas[0]['T007_C004_Id'] ?? '') !== (string) $contexto->empresa) {
            return array('ok' => false, 'geral' => Venda::OUTRA_EMPRESA);
        }
        if (trim((string) ($linhas[0]['T007_Numero_Protocolo_Nfe'] ?? '')) !== '') {
            return array('ok' => false, 'geral' => self::TRAVADA);
        }
        if ((string) ($linhas[0]['T007_Flag_Travar_Nota'] ?? '') === 'S') {
            return array('ok' => false, 'geral' => self::FINALIZADA);
        }
        return $linhas[0];
    }

    /** @return array<string, mixed>|null */
    private static function produto(Contexto $contexto, string $id): ?array
    {
        if (!ctype_digit($id) || $contexto->banco === null) {
            return null;
        }
        $linhas = $contexto->banco->consultar(
            'SELECT D009_Id, D009_C004_Id, D009_Valor_Custo_Unitario, D009_Preco_Loja, D009_Preco_1,'
            . ' D001_Codigo_Produto, D001_Descricao_Produto, D001_Codigo_Barras, D001_D005_Id, D001_D037_Id, D037_Id, D037_Unidade, D005_Id'
            . ' FROM D009 INNER JOIN D049 ON D049_Id = D009_D049_Id INNER JOIN D001 ON D001_Id = D049_D001_Id'
            . ' LEFT JOIN D037 ON D037_Id = D001_D037_Id LEFT JOIN D005 ON D005_Id = D001_D005_Id'
            . ' WHERE D009_Id = ? AND D009_C004_Id = ? LIMIT 1',
            array($id, (string) $contexto->empresa)
        );
        if ($linhas === false || !isset($linhas[0])) {
            return null;
        }
        return $linhas[0];
    }

    /** @return array<string, mixed>|null */
    private static function item(Contexto $contexto, string $nota, string $id): ?array
    {
        if (!ctype_digit($id) || $contexto->banco === null) {
            return null;
        }
        $linhas = $contexto->banco->consultar(
            'SELECT T008_Id, T008_T007_Id, T008_D009_Id, T008_D006_Id FROM T008 WHERE T008_Id = ? AND T008_T007_Id = ?',
            array($id, $nota)
        );
        return is_array($linhas) && isset($linhas[0]) ? $linhas[0] : null;
    }

    private static function totalizar(Contexto $contexto, string $nota, ?string $item): ?string
    {
        $banco = $contexto->banco;
        if ($banco === null) {
            return self::FALHA;
        }
        if ($item !== null && $banco->executar('CALL T008_Gravar_Totalizacao_4(?)', array($item)) === false) {
            return self::FALHA;
        }
        $itens = $banco->consultar('SELECT T008_Id FROM T008 WHERE T008_T007_Id = ?', array($nota));
        if ($itens === false) {
            return self::FALHA;
        }
        foreach ($itens as $linha) {
            $id = (string) ($linha['T008_Id'] ?? '');
            if ($id !== '' && $id !== $item && $banco->executar('CALL T008_Gravar_Totalizacao_4(?)', array($id)) === false) {
                return self::FALHA;
            }
        }
        return $banco->executar('CALL T007_Gravar_Totalizacao_4(?)', array($nota)) === false ? self::FALHA : null;
    }

    /** A locação LOJA do PDV; se o produto tem uma só, essa (VEN003.php:11407-11424). Sem ela, 0. */
    private static function locacaoLoja(Contexto $contexto, string $produto): string
    {
        $banco = $contexto->banco;
        if ($banco === null) {
            return '0';
        }
        $linhas = $banco->consultar(
            'SELECT T066_Id FROM T066 LEFT JOIN D009 ON D009_Id = T066_D009_Id LEFT JOIN D004 ON D004_Id = T066_D004_Id'
            . ' WHERE T066_D009_Id = ? AND D004_Local = ? LIMIT 1',
            array($produto, 'LOJA')
        );
        if (is_array($linhas) && isset($linhas[0]['T066_Id'])) {
            return (string) $linhas[0]['T066_Id'];
        }
        $unicas = $banco->consultar('SELECT T066_Id FROM T066 WHERE T066_D009_Id = ?', array($produto));
        return is_array($unicas) && count($unicas) === 1 ? (string) ($unicas[0]['T066_Id'] ?? '0') : '0';
    }

    private static function numero(string $valor): float
    {
        $valor = str_replace(' ', '', $valor);
        if (str_contains($valor, ',')) {
            $valor = str_replace('.', '', $valor);
            $valor = str_replace(',', '.', $valor);
        }
        return is_numeric($valor) ? (float) $valor : 0.0;
    }

    private static function n(mixed $valor, int $casas = 2): string
    {
        return number_format((float) $valor, $casas, '.', '');
    }
}
