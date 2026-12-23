<?php

declare(strict_types=1);

namespace Fx\Dominio\Compras;

use Fx\Dominio\Email\Caixa;
use Fx\Dominio\Email\Enderecos;
use Fx\Dominio\Email\Formato;
use Fx\Dominio\Email\Modelo;
use Fx\Framework\Contexto;
use Fx\Prog\Est\Ordens\Impressao;

/**
 * O e-mail da ordem de compra ao fornecedor (docs/adr/0062), com o PDF da ordem em anexo.
 * Porta o EST016::montarEmail (EST016.php:115-170): o destinatário padrão é o contato da ordem
 * (D013) e, sem ele, o e-mail do fornecedor. Sai da caixa de quem envia (ADR 0070).
 *
 * O campo `cliente` do rascunho fica vazio, como na cotação: o D024 aqui é fornecedor.
 */
final class EmailDaOrdem implements Modelo
{
    public const NAO_ACHADO = 'Ordem de compra não encontrada.';
    public const FALHA = 'Não foi possível ler a ordem de compra.';

    public function chave(): string
    {
        return 'ordem';
    }

    public function permissoes(): array
    {
        // Ordem Compra na faixa do S.R.M. [171], a mesma C029 de est/ordens.
        return array(171);
    }

    public function rascunho(Contexto $contexto, int $id): array|string
    {
        $banco = $contexto->banco;
        if ($banco === null) {
            return self::FALHA;
        }
        $linhas = $banco->consultar(
            'SELECT T224_Id, T224_C004_Id, T224_Data_Emissao, T224_Prazos(T224_Id) AS T224_Prazo,'
            . ' D024_Nome_Empresa, D024_Nome_Fantasia, D024_E_Mail, D013_Nome_Contato, D013_E_Mail, C004_Nome_Empresa, C004_Nome_Abreviado'
            . ' FROM T224 LEFT JOIN D024 ON D024_Id = T224_D024_Id LEFT JOIN D013 ON D013_Id = T224_D013_Id'
            . ' LEFT JOIN C004 ON C004_Id = T224_C004_Id WHERE T224_Id = ?',
            array($id)
        );
        if ($linhas === false) {
            return self::FALHA;
        }
        $d = $linhas[0] ?? null;
        if ($d === null || ($contexto->empresa > 0 && (int) $d['T224_C004_Id'] !== $contexto->empresa)) {
            return self::NAO_ACHADO;
        }
        $itens = $banco->consultar(
            'SELECT T225_Codigo_Produto, T225_Descricao_Produto, T225_Quantidade FROM T225 WHERE T225_T224_Id = ? AND T225_Flag_Cancelada != \'S\' ORDER BY T225_Item, T225_Id',
            array($id)
        );
        if (!is_array($itens)) {
            return self::FALHA;
        }
        $contato = trim((string) $d['D013_E_Mail']);
        $fornecedor = trim((string) $d['D024_Nome_Empresa']) ?: trim((string) $d['D024_Nome_Fantasia']);
        $empresa = trim((string) $d['C004_Nome_Abreviado']) ?: trim((string) $d['C004_Nome_Empresa']);
        $saudacao = trim((string) $d['D013_Nome_Contato']) ?: $fornecedor;
        $titulo = 'Ordem de compra ' . $id;
        $resumo = array(array('rotulo' => 'Fornecedor', 'valor' => $fornecedor));
        foreach (array(
            'Emissão' => Formato::dia((string) $d['T224_Data_Emissao']),
            'Forma de pagamento' => trim((string) $d['T224_Prazo']),
        ) as $rotulo => $valor) {
            if ($valor !== '') {
                $resumo[] = array('rotulo' => $rotulo, 'valor' => $valor);
            }
        }
        return array(
            'documento' => 'OC ' . $id,
            'titulo' => $titulo,
            'cliente' => '',
            'empresa' => $empresa,
            'para' => Enderecos::ler($contato !== '' ? $contato : (string) $d['D024_E_Mail']),
            'cc' => array(),
            // O assunto e a frase do legado (EST016.php:115-170).
            'assunto' => 'Ordem de Compra Nº ' . $id,
            'texto' => $saudacao . ",\n\nSegue nossa ordem de Compra " . $id . ' em anexo.' . "\n\nQualquer dúvida, estou à disposição.",
            'resumo' => $resumo,
            'itens' => array(
                'colunas' => array('Código', 'Descrição', 'Qtd.'),
                'numericas' => array(2),
                'linhas' => array_map(static fn (array $l): array => array(
                    trim((string) $l['T225_Codigo_Produto']),
                    trim((string) $l['T225_Descricao_Produto']),
                    Formato::quantidade($l['T225_Quantidade']),
                ), array_values($itens)),
            ),
            'anexos' => array('ordem-compra-' . $id . '.pdf'),
            'avisos' => array(),
        );
    }

    public function remetente(Contexto $contexto): ?array
    {
        return $contexto->banco === null ? null : Caixa::doUsuario($contexto->banco, $contexto->usuario);
    }

    public function anexos(Contexto $contexto, int $id): array|string
    {
        $pdf = Impressao::ordem($contexto, (string) $id);
        if (($pdf['ok'] ?? false) !== true) {
            return (string) ($pdf['geral'] ?? 'O PDF da ordem de compra não saiu.');
        }
        return array(array('nome' => 'ordem-compra-' . $id . '.pdf', 'conteudo' => (string) $pdf['arquivo']['conteudo'], 'tipo' => 'application/pdf'));
    }

    public function enviado(Contexto $contexto, int $id): void
    {
        // A ordem não guarda a data do envio: o histórico (fx_email_envio) e a T139 (Envio::email) são a marca.
    }
}
