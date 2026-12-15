<?php

namespace Fx\Prog\Est\Cotacoes;

use Fx\Dominio\Fiscal\Nfe\EmailDaNota;
use Fx\Framework\Contexto;
use Fx\Framework\Literal;
use Fx\Prog\Est\Cotacaoprodutos\Itens;

/**
 * Mandar a cotação ao fornecedor: WhatsApp (est015/content.php:229-268; est015PhoneWhats e orcamentoWhats,
 * form_func-ajax.php:2066-2153) e e-mail com o PDF (janela etc006, etc006/form.php; EST015::montarEmail,
 * EST015.php:276-324). Os dois ficam gravados na T139, que a lista de e-mails do S.R.M. lê.
 * Diferenças: sem a variante "link" (WhatsApp com o PDF num endereço público, orcamentoWhatsPDF, e o e-mail
 * com o link da cotação online, montarEmailLink): o framework entrega o arquivo só a quem pediu e não tem a
 * cotação online; sem os ganchos de personalização (verificaEmailGenerico, ADR 0002). O "De" do WhatsApp é
 * quem envia: o legado lê C007 por T218_C007_Id, coluna que não existe.
 */
final class Envio
{
    public const SEM_CELULAR = 'Informe o celular.';
    public const SEM_DESTINATARIO = 'Informe um e-mail válido.';
    public const SEM_ASSUNTO = 'Informe o assunto.';
    private const TRACO = '---------------------------------';

    /** est015PhoneWhats (2131-2153): o celular do contato, senão o do fornecedor, com +55. */
    public static function celular(Contexto $contexto, string $cotacao): string
    {
        $linhas = $contexto->banco?->consultar('SELECT D024_DDD_Celular, D024_Celular, D013_DDD_Celular, D013_Celular FROM T218'
            . ' LEFT JOIN D024 ON D024_Id = T218_D024_Id LEFT JOIN D013 ON D013_Id = T218_D013_Id WHERE T218_Id = ' . $cotacao);
        $l = is_array($linhas) ? ($linhas[0] ?? array()) : array();
        foreach (array('D013', 'D024') as $tabela) {
            if (trim((string) ($l[$tabela . '_Celular'] ?? '')) !== '') {
                return str_replace('-', '', '+55' . trim((string) ($l[$tabela . '_DDD_Celular'] ?? '')) . trim((string) $l[$tabela . '_Celular']));
            }
        }
        return '';
    }

    /** montarEmail (EST015.php:290): o e-mail do contato, senão o do fornecedor. */
    public static function destinatario(Contexto $contexto, string $cotacao): string
    {
        $linhas = $contexto->banco?->consultar('SELECT D013_E_Mail, D024_E_Mail FROM T218 LEFT JOIN D024 ON D024_Id = T218_D024_Id'
            . ' LEFT JOIN D013 ON D013_Id = T218_D013_Id WHERE T218_Id = ' . $cotacao);
        $l = is_array($linhas) ? ($linhas[0] ?? array()) : array();
        return trim((string) ($l['D013_E_Mail'] ?? '')) !== '' ? trim((string) $l['D013_E_Mail']) : trim((string) ($l['D024_E_Mail'] ?? ''));
    }

    /** orcamentoWhats (2066-2129): o texto da cotação, gravado na T139, e o endereço do WhatsApp para abrir. */
    public static function whatsapp(Contexto $contexto, string $cotacao, string $celular): array
    {
        $celular = trim($celular);
        if ($celular === '') {
            return array('ok' => false, 'erros' => array('celular' => self::SEM_CELULAR));
        }
        $itens = $contexto->banco->consultar('SELECT T219_Codigo_Produto, T219_Descricao_Produto, T219_Quantidade FROM T219 WHERE T219_T218_Id = ' . $cotacao
            . ' ORDER BY T219_Item, T219_Id');
        $texto = 'Cotação N. ' . $cotacao . "\n\r" . self::TRACO . "\n";
        foreach (is_array($itens) ? $itens : array() as $item) {
            $texto .= 'Código: ' . $item['T219_Codigo_Produto'] . "\n" . 'Descrição: ' . $item['T219_Descricao_Produto'] . "\n"
                . 'Quantidade: ' . number_format((float) $item['T219_Quantidade'], 2, ',', '.') . "\n" . self::TRACO . "\n";
        }
        if (!self::gravar($contexto, $cotacao, 'Cotação N. ' . $cotacao, self::nome($contexto), 'Whatsapp: ' . $celular, $texto)) {
            return array('ok' => false, 'geral' => Itens::FALHA);
        }
        // content.php:236: o legado abre o api.whatsapp.com/send numa janela; aqui, o arquivo com rota abre na aba.
        return array('ok' => true, 'chave' => $cotacao, 'arquivo' => array('nome' => 'WhatsApp',
            'rota' => 'https://api.whatsapp.com/send?phone=' . rawurlencode($celular) . '&text=' . rawurlencode($texto)));
    }

    /**
     * O e-mail ao fornecedor com o PDF da cotação em anexo (montarEmail, EST015.php:276-324), pela caixa de
     * e-mail de quem envia (EmailDaNota::caixa, ADR 0031), gravado na T139 como enviado (etc006/form.php:955-958).
     *
     * @param \Closure(array, array): ?string|null $carteiro envia; devolve o erro ou null. Os testes trocam.
     */
    public static function email(Contexto $contexto, string $cotacao, array $dados, ?\Closure $carteiro = null): array
    {
        $para = EmailDaNota::enderecos((string) ($dados['para'] ?? ''));
        $assunto = trim((string) ($dados['assunto'] ?? ''));
        $erros = array();
        if ($para === array()) {
            $erros['para'] = self::SEM_DESTINATARIO;
        }
        if ($assunto === '') {
            $erros['assunto'] = self::SEM_ASSUNTO;
        }
        if ($erros !== array()) {
            return array('ok' => false, 'erros' => $erros);
        }
        $pdf = Impressao::cotacao($contexto, $cotacao);
        if (($pdf['ok'] ?? false) !== true) {
            return $pdf;
        }
        $caixa = EmailDaNota::caixa($contexto->banco, array(), $contexto->usuario);
        if ($caixa === null) {
            return array('ok' => false, 'geral' => EmailDaNota::SEM_CAIXA);
        }
        $corpo = nl2br(htmlspecialchars(trim((string) ($dados['mensagem'] ?? ''))), false);
        if ($caixa['assinatura'] !== '' && trim($caixa['assinatura']) !== '<br>') {
            $corpo .= '<br /><br />' . $caixa['assinatura'];
        }
        $erro = ($carteiro ?? EmailDaNota::smtp(...))($caixa, array('para' => $para, 'cc' => array(), 'assunto' => $assunto, 'corpo' => $corpo,
            'anexos' => array(array('nome' => 'cotacao-compra-' . $cotacao . '.pdf', 'conteudo' => $pdf['arquivo']['conteudo'], 'tipo' => 'application/pdf'))));
        if ($erro !== null) {
            return array('ok' => false, 'geral' => 'O e-mail não foi enviado: ' . $erro);
        }
        self::gravar($contexto, $cotacao, $assunto, '"' . $caixa['nome'] . '" <' . $caixa['endereco'] . '>', implode(', ', $para), $corpo);
        return array('ok' => true, 'chave' => $cotacao);
    }

    /** O registro na T139, pasta S (enviados), já lido, com o fornecedor, o contato e a cotação (2096-2124). */
    private static function gravar(Contexto $contexto, string $cotacao, string $titulo, string $de, string $para, string $corpo): bool
    {
        return $contexto->banco->executar('INSERT INTO T139 (T139_Pasta, T139_Uid, T139_Titulo, T139_De, T139_Para, T139_Data_Hora, T139_Estrutura,'
            . " T139_Mensagem_Corpo, T139_Flag_Lido, T139_D024_Id, T139_D013_Id, T139_T218_Id, T139_C007_Id) SELECT 'S', 0, " . Literal::texto($titulo) . ', '
            . Literal::texto($de) . ', ' . Literal::texto($para) . ', NOW(), ' . Literal::texto($corpo) . ', ' . Literal::texto($corpo) . ", '1', T218_D024_Id,"
            . ' T218_D013_Id, T218_Id, ' . $contexto->usuario . ' FROM T218 WHERE T218_Id = ' . $cotacao) !== false;
    }

    private static function nome(Contexto $contexto): string
    {
        $linhas = $contexto->banco?->consultar('SELECT C007_Nome FROM C007 WHERE C007_Id = ' . $contexto->usuario);
        return trim((string) (is_array($linhas) ? ($linhas[0]['C007_Nome'] ?? '') : ''));
    }
}
