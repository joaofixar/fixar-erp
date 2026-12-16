<?php

declare(strict_types=1);

namespace Fx\Dominio\Vendas;

use Fx\Dominio\Email\Caixa;
use Fx\Dominio\Email\Enderecos;
use Fx\Dominio\Email\Formato;
use Fx\Dominio\Email\Modelo;
use Fx\Framework\Contexto;

/**
 * O e-mail do orçamento e do pedido (docs/adr/0062): os dois têm o mesmo desenho, mudam a tabela
 * (T003/T004 e T005/T006), o código de transação e o PDF. Sai da caixa de quem envia (ADR 0031).
 *
 * O destinatário padrão é o do legado (VEN001::montarEmail, VEN001.php:443): o contato do
 * documento (D013) e, sem ele, o e-mail do cliente. O corpo leva o resumo e os itens; o PDF no tema
 * do FX vai em anexo quando Fx\Dominio\Vendas\Pdf existir (o PDF do orçamento e do pedido); antes
 * disso o e-mail sai só com o corpo, e a janela avisa.
 */
abstract class EmailDeVenda implements Modelo
{
    public const NAO_ACHADO = 'Documento não encontrado.';
    public const FALHA = 'Não foi possível ler o documento.';
    public const SEM_PDF = 'O PDF do documento ainda não está disponível: o e-mail sai com o resumo e os itens no corpo.';

    /** A classe que gera o PDF no tema do FX: orcamento()/pedido() devolvem {nome, conteudo} ou o motivo. */
    public const PDF = 'Fx\\Dominio\\Vendas\\Pdf';

    abstract protected function tabela(): string;

    abstract protected function tabelaDosItens(): string;

    /** O código de transação que o documento mostra ("VEN", "PED"). */
    abstract protected function codigo(): string;

    /** Como o documento se chama no título e no assunto ("Orçamento"). */
    abstract protected function nome(): string;

    public function permissoes(): array
    {
        // Vendas > Orçamentos e pedidos [14], a mesma C029 da janela do C.R.M.
        return array(14);
    }

    public function rascunho(Contexto $contexto, int $id): array|string
    {
        $banco = $contexto->banco;
        if ($banco === null) {
            return self::FALHA;
        }
        $t = $this->tabela();
        $linhas = $banco->consultar(
            'SELECT ' . $t . '_Id AS id, ' . $t . '_C004_Id AS empresa, ' . $t . '_D024_Id AS cliente, ' . $t . '_Data_Emissao AS emissao,'
            . ' ' . $t . '_Validade_Proposta AS validade, ' . $t . '_Prazo_Entrega AS prazo, ' . $t . '_Ordem_Compra AS oc,'
            . ' ' . $t . '_Valor_Total_Produtos AS produtos, ' . $t . '_Valor_Desconto AS desconto, ' . $t . '_Valor_Frete AS frete,'
            . ' ' . $t . '_Valor_Total AS total, ' . $t . '_Prazos(' . $t . '_Id) AS condicao,'
            . ' D024_Nome_Empresa, D024_Nome_Fantasia, D024_E_Mail, D013_Nome_Contato, D013_E_Mail,'
            . ' C004_Nome_Empresa, C004_Nome_Abreviado, Vendedor.C007_Primeiro_Nome AS Vendedor'
            . ' FROM ' . $t
            . ' LEFT JOIN D024 ON D024_Id = ' . $t . '_D024_Id'
            . ' LEFT JOIN D013 ON D013_Id = ' . $t . '_D013_Id'
            . ' LEFT JOIN C004 ON C004_Id = ' . $t . '_C004_Id'
            . ' LEFT JOIN C007 AS Vendedor ON Vendedor.C007_Id = ' . $t . '_C007_Id_Vendedor_Interno'
            . ' WHERE ' . $t . '_Id = ?',
            array($id)
        );
        if ($linhas === false) {
            return self::FALHA;
        }
        $d = $linhas[0] ?? null;
        if ($d === null || ($contexto->empresa > 0 && (int) $d['empresa'] !== $contexto->empresa)) {
            return self::NAO_ACHADO;
        }
        $itens = $this->itens($contexto, $id);
        if ($itens === false) {
            return self::FALHA;
        }
        $contato = trim((string) $d['D013_E_Mail']);
        $para = Enderecos::ler($contato !== '' ? $contato : (string) $d['D024_E_Mail']);
        $cliente = trim((string) $d['D024_Nome_Empresa']) ?: trim((string) $d['D024_Nome_Fantasia']);
        $empresa = trim((string) $d['C004_Nome_Abreviado']) ?: trim((string) $d['C004_Nome_Empresa']);
        $saudacao = trim((string) $d['D013_Nome_Contato']) ?: $cliente;
        $titulo = $this->nome() . ' ' . $id;
        $resumo = array(array('rotulo' => 'Cliente', 'valor' => $cliente));
        foreach (array(
            'Emissão' => Formato::dia((string) $d['emissao']),
            'Validade da proposta' => trim((string) $d['validade']),
            'Prazo de entrega' => trim((string) $d['prazo']),
            'Sua ordem de compra' => trim((string) $d['oc']),
            'Condição de pagamento' => trim((string) $d['condicao']),
            'Vendedor' => trim((string) $d['Vendedor']),
            'Produtos' => Formato::moeda($d['produtos']),
            'Desconto' => (float) $d['desconto'] > 0 ? Formato::moeda($d['desconto']) : '',
            'Frete' => (float) $d['frete'] > 0 ? Formato::moeda($d['frete']) : '',
            'Total' => Formato::moeda($d['total']),
        ) as $rotulo => $valor) {
            if ($valor !== '') {
                $resumo[] = array('rotulo' => $rotulo, 'valor' => $valor);
            }
        }
        $temPdf = class_exists(self::PDF);
        return array(
            'documento' => $this->codigo() . ' ' . $id,
            'titulo' => $titulo,
            'cliente' => (string) $d['cliente'],
            'empresa' => $empresa,
            'para' => $para,
            'cc' => array(),
            'assunto' => $titulo . ($empresa !== '' ? ' - ' . $empresa : ''),
            'texto' => $saudacao . ",\n\nSegue o " . mb_strtolower($this->nome(), 'UTF-8') . ' ' . $id
                . ($temPdf ? ', com o PDF em anexo.' : '.') . "\n\nQualquer dúvida, estou à disposição.",
            'resumo' => $resumo,
            'itens' => array(
                'colunas' => array('Código', 'Descrição', 'Un.', 'Qtd.', 'Unitário', 'Total'),
                'numericas' => array(3, 4, 5),
                'linhas' => $itens,
            ),
            'anexos' => $temPdf ? array($this->nome() . ' ' . $id . '.pdf') : array(),
            'avisos' => $temPdf ? array() : array(self::SEM_PDF),
        );
    }

    public function remetente(Contexto $contexto): ?array
    {
        return $contexto->banco === null ? null : Caixa::doUsuario($contexto->banco, $contexto->usuario);
    }

    public function anexos(Contexto $contexto, int $id): array|string
    {
        if (!class_exists(self::PDF) || $contexto->banco === null) {
            return array();
        }
        $metodo = array(self::PDF, $this->chave());
        if (!is_callable($metodo)) {
            return array();
        }
        // Pdf::orcamento/pedido($banco, $id, $pastaDados, $quem): a pasta da base (a logo) e quem gerou (o rodapé).
        $quem = $contexto->banco->consultar('SELECT C007_Primeiro_Nome FROM C007 WHERE C007_Id = ?', array($contexto->usuario));
        $pdf = call_user_func($metodo, $contexto->banco, $id, $contexto->dados, is_array($quem) ? trim((string) ($quem[0]['C007_Primeiro_Nome'] ?? '')) : '');
        if (is_string($pdf)) {
            return $pdf;
        }
        if (!is_array($pdf) || !isset($pdf['nome'], $pdf['conteudo'])) {
            return array();
        }
        return array(array('nome' => (string) $pdf['nome'], 'conteudo' => (string) $pdf['conteudo'], 'tipo' => 'application/pdf'));
    }

    public function enviado(Contexto $contexto, int $id): void
    {
        // O orçamento e o pedido não guardam a data do envio: o histórico (fx_email_envio) é a marca.
    }

    /** @return list<list<string>>|false */
    private function itens(Contexto $contexto, int $id): array|false
    {
        $i = $this->tabelaDosItens();
        $linhas = $contexto->banco?->consultar(
            'SELECT ' . $i . '_Codigo_Produto AS codigo, ' . $i . '_Descricao_Produto AS descricao, D037_Unidade AS unidade,'
            . ' ' . $i . '_Quantidade AS quantidade, ' . $i . '_Valor_Preco_Unitario AS unitario, ' . $i . '_Valor_Total_Preco AS total'
            . ' FROM ' . $i . ' LEFT JOIN D037 ON D037_Id = ' . $i . '_D037_Id'
            . ' WHERE ' . $i . '_' . $this->tabela() . '_Id = ? ORDER BY ' . $i . '_Item, ' . $i . '_Id',
            array($id)
        );
        if (!is_array($linhas)) {
            return false;
        }
        return array_map(static fn (array $l): array => array(
            trim((string) $l['codigo']),
            trim((string) $l['descricao']),
            trim((string) $l['unidade']),
            Formato::quantidade($l['quantidade']),
            Formato::moeda($l['unitario']),
            Formato::moeda($l['total']),
        ), array_values($linhas));
    }
}
