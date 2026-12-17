<?php

declare(strict_types=1);

namespace Fx\Dominio\Compras;

use Fx\Dominio\Email\Caixa;
use Fx\Dominio\Email\Enderecos;
use Fx\Dominio\Email\Formato;
use Fx\Dominio\Email\Modelo;
use Fx\Framework\Contexto;
use Fx\Prog\Est\Cotacoes\Impressao;

/**
 * O e-mail da cotação de compra ao fornecedor (docs/adr/0062), com o PDF da cotação em anexo.
 * Porta o EST015::montarEmail (EST015.php:276-324): o destinatário padrão é o contato da cotação
 * (D013) e, sem ele, o e-mail do fornecedor. Sai da caixa de quem envia (ADR 0031).
 *
 * O campo `cliente` do rascunho fica vazio: o D024 aqui é fornecedor, e a carteira do vendedor
 * (Carteira::cliente) não se aplica a compras.
 */
final class EmailDaCotacao implements Modelo
{
    public const NAO_ACHADO = 'Cotação não encontrada.';
    public const FALHA = 'Não foi possível ler a cotação.';

    public function chave(): string
    {
        return 'cotacao';
    }

    public function permissoes(): array
    {
        // Cotação Compra na faixa do S.R.M. [170], a mesma C029 de est/cotacoes.
        return array(170);
    }

    public function rascunho(Contexto $contexto, int $id): array|string
    {
        $banco = $contexto->banco;
        if ($banco === null) {
            return self::FALHA;
        }
        $linhas = $banco->consultar(
            'SELECT T218_Id, T218_C004_Id, T218_Data_Emissao, T218_Valor_Total_Produtos, T218_Valor_Total, T218_Forma_Pagamento,'
            . ' D024_Nome_Empresa, D024_Nome_Fantasia, D024_E_Mail, D013_Nome_Contato, D013_E_Mail, C004_Nome_Empresa, C004_Nome_Abreviado'
            . ' FROM T218 LEFT JOIN D024 ON D024_Id = T218_D024_Id LEFT JOIN D013 ON D013_Id = T218_D013_Id'
            . ' LEFT JOIN C004 ON C004_Id = T218_C004_Id WHERE T218_Id = ?',
            array($id)
        );
        if ($linhas === false) {
            return self::FALHA;
        }
        $d = $linhas[0] ?? null;
        if ($d === null || ($contexto->empresa > 0 && (int) $d['T218_C004_Id'] !== $contexto->empresa)) {
            return self::NAO_ACHADO;
        }
        $itens = $banco->consultar(
            'SELECT T219_Codigo_Produto, T219_Descricao_Produto, T219_Quantidade FROM T219 WHERE T219_T218_Id = ? ORDER BY T219_Item, T219_Id',
            array($id)
        );
        if (!is_array($itens)) {
            return self::FALHA;
        }
        $contato = trim((string) $d['D013_E_Mail']);
        $fornecedor = trim((string) $d['D024_Nome_Empresa']) ?: trim((string) $d['D024_Nome_Fantasia']);
        $empresa = trim((string) $d['C004_Nome_Abreviado']) ?: trim((string) $d['C004_Nome_Empresa']);
        $saudacao = trim((string) $d['D013_Nome_Contato']) ?: $fornecedor;
        $titulo = 'Cotação de compra ' . $id;
        $resumo = array(array('rotulo' => 'Fornecedor', 'valor' => $fornecedor));
        foreach (array(
            'Emissão' => Formato::dia((string) $d['T218_Data_Emissao']),
            'Forma de pagamento' => trim((string) $d['T218_Forma_Pagamento']),
        ) as $rotulo => $valor) {
            if ($valor !== '') {
                $resumo[] = array('rotulo' => $rotulo, 'valor' => $valor);
            }
        }
        return array(
            'documento' => 'COT ' . $id,
            'titulo' => $titulo,
            'cliente' => '',
            'empresa' => $empresa,
            'para' => Enderecos::ler($contato !== '' ? $contato : (string) $d['D024_E_Mail']),
            'cc' => array(),
            // O assunto e a frase do legado (Tela::comandos de est/cotacoes, EST015.php:290).
            'assunto' => 'Cotação de Compra Nº ' . $id,
            'texto' => $saudacao . ",\n\nSegue nossa cotação de compra " . $id . ' em anexo.' . "\n\nQualquer dúvida, estou à disposição.",
            'resumo' => $resumo,
            'itens' => array(
                'colunas' => array('Código', 'Descrição', 'Qtd.'),
                'numericas' => array(2),
                'linhas' => array_map(static fn (array $l): array => array(
                    trim((string) $l['T219_Codigo_Produto']),
                    trim((string) $l['T219_Descricao_Produto']),
                    Formato::quantidade($l['T219_Quantidade']),
                ), array_values($itens)),
            ),
            'anexos' => array('cotacao-compra-' . $id . '.pdf'),
            'avisos' => array(),
        );
    }

    public function remetente(Contexto $contexto): ?array
    {
        return $contexto->banco === null ? null : Caixa::doUsuario($contexto->banco, $contexto->usuario);
    }

    public function anexos(Contexto $contexto, int $id): array|string
    {
        $pdf = Impressao::cotacao($contexto, (string) $id);
        if (($pdf['ok'] ?? false) !== true) {
            return (string) ($pdf['geral'] ?? 'O PDF da cotação não saiu.');
        }
        return array(array('nome' => 'cotacao-compra-' . $id . '.pdf', 'conteudo' => (string) $pdf['arquivo']['conteudo'], 'tipo' => 'application/pdf'));
    }

    public function enviado(Contexto $contexto, int $id): void
    {
        // A cotação não guarda a data do envio: o histórico (fx_email_envio) e a T139 (Envio::email) são a marca.
    }
}
