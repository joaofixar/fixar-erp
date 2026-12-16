<?php

namespace Fx\Dominio\Financeiro\Cobranca;

use Closure;
use Fx\Dominio\Email\Caixa;
use Fx\Dominio\Email\Carteiro;
use Fx\Dominio\Email\Enderecos;
use Fx\Framework\Banco\Conexao;

/**
 * O boleto por e-mail ao cliente, com o PDF em anexo (FIN005::montarEmail, FIN005.php:374): para o
 * e-mail de boleto do cliente (D024_E_Mail_Boleto), senão o geral. Sai pela mesma caixa do e-mail
 * da NF-e (a da configuração NFe_Email*, senão a de quem envia) e marca T117_Data_Envio_Email.
 */
final class EmailDoBoleto
{
    public const SEM_DESTINATARIO = 'O cliente não tem e-mail de boleto nem e-mail geral cadastrado.';

    /**
     * @param array<string, string> $c031
     * @param Closure(array, array): ?string|null $carteiro envia; devolve o erro ou null. Os testes trocam.
     * @return array{ok: true, mensagem: string}|string
     */
    public static function enviar(Conexao $db, int $empresa, string $boleto, array $c031, int $usuario, ?Closure $carteiro = null): array|string
    {
        $dados = PdfDoBoleto::dados($db, $empresa, $boleto);
        if ($dados === null) {
            return PdfDoBoleto::NAO_ACHADO;
        }
        if ($dados['cancelado']) {
            return 'O boleto está cancelado.';
        }
        $linha = $db->consultar('SELECT D024_E_Mail_Boleto, D024_E_Mail FROM T117 JOIN D024 ON D024_Id = T117_D024_Id WHERE T117_Id = ?', array($boleto));
        $cliente = is_array($linha) && isset($linha[0]) ? $linha[0] : array();
        $para = Enderecos::ler(trim((string) ($cliente['D024_E_Mail_Boleto'] ?? '')) !== '' ? (string) $cliente['D024_E_Mail_Boleto'] : (string) ($cliente['D024_E_Mail'] ?? ''));
        if ($para === array()) {
            return self::SEM_DESTINATARIO;
        }
        $caixa = Caixa::daNfe($db, $c031, $usuario);
        if ($caixa === null) {
            return Caixa::SEM_CAIXA;
        }
        $pdf = PdfDoBoleto::gerar($db, $empresa, array($boleto));
        if (is_string($pdf)) {
            return $pdf;
        }
        $h = static fn (string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
        $corpo = $h($dados['pagador']) . ',<br /><br />Segue em anexo o boleto para pagamento'
            . ($dados['documento'] !== '' ? ' do título ' . $h($dados['documento']) : '') . ', com vencimento em <b>' . $h($dados['vencimento'])
            . '</b> e valor de R$ ' . $h($dados['valor']) . '.<br /><br />Linha digitável: ' . $h($dados['linha'])
            . '<br /><br />' . $h($dados['beneficiario']) . ($dados['cnpjBeneficiario'] !== '' ? '<br />CNPJ: ' . $h($dados['cnpjBeneficiario']) : '');
        if ($caixa['assinatura'] !== '' && trim($caixa['assinatura']) !== '<br>') {
            $corpo .= '<br /><br />' . $caixa['assinatura'];
        }
        $erro = ($carteiro ?? Carteiro::smtp(...))($caixa, array(
            'para' => $para,
            'cc' => array(),
            'cco' => array(),
            'assunto' => 'Boleto de cobrança' . ($dados['documento'] !== '' ? ' - ' . $dados['documento'] : ''),
            'html' => $corpo,
            'texto' => trim(html_entity_decode(strip_tags(str_replace('<br />', "\n", $corpo)), ENT_QUOTES, 'UTF-8')),
            'anexos' => array(array('nome' => $pdf['nome'], 'conteudo' => $pdf['pdf'], 'tipo' => 'application/pdf')),
        ));
        if ($erro !== null) {
            return 'O e-mail não foi enviado: ' . $erro;
        }
        $db->executar('UPDATE T117 SET T117_Data_Envio_Email = NOW() WHERE T117_Id = ?', array($boleto));
        return array('ok' => true, 'mensagem' => 'Boleto ' . ($dados['documento'] !== '' ? $dados['documento'] . ' ' : '') . 'enviado para ' . implode(', ', $para) . '.');
    }
}
