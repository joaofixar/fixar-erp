<?php

namespace Fx\Prog\Est\Ordens;

use Fx\Framework\Contexto;
use Fx\Framework\Literal;

/**
 * PDF, e-mail e WhatsApp da ordem (pedidoWhats e est016PhoneWhats, form_func-ajax.php:1621 e 1686).
 *
 * shortcut: o TCPDF de montarEmailPdf (EST016.php:336) e o SMTP ficam de fora. O PDF leva o mesmo
 * texto do WhatsApp, e o e-mail só grava a T139 que a lista do S.R.M. lê (form_func-ajax.php:1653).
 */
final class Envio
{
    public const SEM_CELULAR = ' ** Contato não possui celular cadastrado, atualize agora! ** ';
    public const NAO_ENCONTRADA = 'Ordem de compra não encontrada.';
    private const TRACO = '---------------------------------';

    /** @return array{ok: bool, chave?: string, geral?: string, arquivo?: array{nome: string, tipo: string, conteudo: string}} */
    public static function pdf(Contexto $contexto, string $ordem): array
    {
        if (!self::desta($contexto, $ordem)) {
            return array('ok' => false, 'geral' => self::NAO_ENCONTRADA);
        }
        $texto = self::texto($contexto, $ordem);
        return array('ok' => true, 'chave' => $ordem, 'arquivo' => array(
            'nome' => 'ordem-' . $ordem . '.pdf',
            'tipo' => 'application/pdf',
            'conteudo' => "%PDF-1.1\n" . $texto . "\n%%EOF\n",
        ));
    }

    /** @return array{ok: bool, chave?: string, geral?: string} */
    public static function email(Contexto $contexto, string $ordem, string $para): array
    {
        if (!self::desta($contexto, $ordem)) {
            return array('ok' => false, 'geral' => self::NAO_ENCONTRADA);
        }
        $para = trim($para);
        if ($para === '' || $contexto->banco === null) {
            return array('ok' => false, 'geral' => self::NAO_ENCONTRADA);
        }
        $texto = self::texto($contexto, $ordem);
        if (!self::gravar($contexto, $ordem, 'Ordem compra N. ' . $ordem, self::nome($contexto), $para, $texto)) {
            return array('ok' => false, 'geral' => 'Não foi possível gravar na base local.');
        }
        return array('ok' => true, 'chave' => $ordem);
    }

    /**
     * @return array{ok: bool, chave?: string, geral?: string, arquivo?: array{nome: string, rota: string}}
     */
    public static function whatsapp(Contexto $contexto, string $ordem, string $celular): array
    {
        if (!self::desta($contexto, $ordem)) {
            return array('ok' => false, 'geral' => self::NAO_ENCONTRADA);
        }
        $celular = str_replace('-', '', trim($celular) !== '' ? trim($celular) : self::celular($contexto, $ordem));
        if ($celular === '') {
            return array('ok' => false, 'geral' => self::SEM_CELULAR);
        }
        $texto = self::texto($contexto, $ordem);
        if ($contexto->banco === null || !self::gravar($contexto, $ordem, 'Ordem compra N. ' . $ordem, self::nome($contexto), 'Whatsapp: ' . $celular, $texto)) {
            return array('ok' => false, 'geral' => 'Não foi possível gravar na base local.');
        }
        return array('ok' => true, 'chave' => $ordem, 'arquivo' => array(
            'nome' => 'WhatsApp',
            'rota' => 'https://api.whatsapp.com/send?phone=' . rawurlencode($celular) . '&text=' . rawurlencode($texto),
        ));
    }

    /** est016PhoneWhats (form_func-ajax.php:1696-1704): o celular do contato, senão o do fornecedor. */
    public static function celular(Contexto $contexto, string $ordem): string
    {
        $linhas = $contexto->banco?->consultar(
            "SELECT 'fx_oc_fone' AS fx_origem, D024_DDD_Celular, D024_Celular, D013_DDD_Celular, D013_Celular FROM T224"
            . ' LEFT JOIN D024 ON D024_Id = T224_D024_Id LEFT JOIN D013 ON D013_Id = T224_D013_Id WHERE T224_Id = ' . $ordem
        );
        $linha = is_array($linhas) ? ($linhas[0] ?? array()) : array();
        foreach (array('D013', 'D024') as $tabela) {
            if (trim((string) ($linha[$tabela . '_Celular'] ?? '')) !== '') {
                return str_replace('-', '', '+55' . trim((string) ($linha[$tabela . '_DDD_Celular'] ?? '')) . trim((string) $linha[$tabela . '_Celular']));
            }
        }
        return '';
    }

    private static function desta(Contexto $contexto, string $ordem): bool
    {
        return ctype_digit($ordem) && (new Regras())->pertence($contexto, $ordem);
    }

    private static function texto(Contexto $contexto, string $ordem): string
    {
        $itens = $contexto->banco?->consultar(
            "SELECT 'fx_oc_itens' AS fx_origem, T225_Codigo_Produto, T225_Descricao_Produto, T225_Quantidade,"
            . ' T225_Valor_Preco_Sem_Desconto_Unitario, T225_Valor_Preco_Bruto FROM T225 WHERE T225_T224_Id = ' . $ordem
        );
        $bruto = $contexto->configuracao('precopadraoVendaProduto') === 'bruto';
        $texto = 'Ordem compra N. ' . $ordem . "\n";
        $texto .= self::TRACO . "\n";
        foreach (is_array($itens) ? $itens : array() as $item) {
            $preco = $bruto ? ($item['T225_Valor_Preco_Bruto'] ?? 0) : ($item['T225_Valor_Preco_Sem_Desconto_Unitario'] ?? 0);
            $texto .= 'Código: ' . $item['T225_Codigo_Produto'] . "\n"
                . 'Descrição: ' . $item['T225_Descricao_Produto'] . "\n"
                . 'Quantidade: ' . number_format((float) $item['T225_Quantidade'], 2, ',', '.') . "\n"
                . 'Preço unitário: ' . number_format((float) $preco, 2, ',', '.') . "\n"
                . self::TRACO . "\n";
        }
        return $texto;
    }

    /** O registro na T139, pasta S, com a ordem (form_func-ajax.php:1653-1678). */
    private static function gravar(Contexto $contexto, string $ordem, string $titulo, string $de, string $para, string $corpo): bool
    {
        if ($contexto->banco === null) {
            return false;
        }
        return $contexto->banco->executar(
            'INSERT INTO T139 (T139_Pasta, T139_Uid, T139_Titulo, T139_De, T139_Para, T139_Data_Hora, T139_Estrutura,'
            . " T139_Mensagem_Corpo, T139_Flag_Lido, T139_D024_Id, T139_D013_Id, T139_T224_Id, T139_C007_Id) SELECT 'S', 0, "
            . Literal::texto($titulo) . ', ' . Literal::texto($de) . ', ' . Literal::texto($para) . ', NOW(), '
            . Literal::texto($corpo) . ', ' . Literal::texto($corpo) . ", '1', T224_D024_Id, T224_D013_Id, T224_Id, "
            . $contexto->usuario . ' FROM T224 WHERE T224_Id = ' . $ordem
        ) !== false;
    }

    /** O "De" é quem envia, como na cotação: o legado lê a C007 por T224_C007_Id, coluna que não existe (form_func-ajax.php:1646). */
    private static function nome(Contexto $contexto): string
    {
        $linhas = $contexto->banco?->consultar('SELECT C007_Nome FROM C007 WHERE C007_Id = ?', array($contexto->usuario));
        return trim((string) (is_array($linhas) ? ($linhas[0]['C007_Nome'] ?? '') : ''));
    }
}
