<?php

declare(strict_types=1);

namespace Fx\Dominio\Fiscal\Nfe;

use Closure;
use Fx\Framework\Banco\Conexao;
use PHPMailer\PHPMailer\PHPMailer;

/**
 * O e-mail da NF-e autorizada ao cliente: XML (nfeProc) e DANFE em anexo. Porta o VEN003::montarEmail
 * (VEN003.php:12164) e o etapa4-enviarEmail do queueNF, sem certificado de qualidade, carta de
 * correção nem boletos (o boleto segue no FIN005).
 *
 * Destinatários: o e-mail de nota do cliente (ou o geral), mais o vendedor interno com
 * NFeEnviarEmailVendedorInterno = S; os contatos do cliente (D013) vão em cópia, salvo
 * NFeEnviarEmailIncluirContatosCC = N. Remetente: a caixa da NF-e na configuração (NFe_Email e
 * NFe_Email_SMTP_*), senão a caixa de e-mail de quem envia (C007, ADR 0031).
 */
final class EmailDaNota
{
    public const SEM_DESTINATARIO = 'O cliente não tem e-mail cadastrado (nota ou geral).';
    public const SEM_CAIXA = 'Sem caixa de e-mail para enviar: configure a sua em Meu usuário.';

    /**
     * @param array<string, string> $c031 as chaves NFe* da configuração
     * @param Closure(array, array): ?string|null $carteiro envia; devolve o erro ou null. Os testes trocam.
     * @return array{ok: true, mensagem: string}|string a confirmação, ou o motivo
     */
    public static function enviar(Conexao $banco, int $nota, string $dados, array $c031, int $usuario, ?Closure $carteiro = null): array|string
    {
        $mensagem = self::montar($banco, $nota, $dados, $c031);
        if (is_string($mensagem)) {
            return $mensagem;
        }
        $caixa = self::caixa($banco, $c031, $usuario);
        if ($caixa === null) {
            return self::SEM_CAIXA;
        }
        if ($caixa['assinatura'] !== '' && trim($caixa['assinatura']) !== '<br>') {
            $mensagem['corpo'] .= '<br /><br />' . $caixa['assinatura'];
        }
        $erro = ($carteiro ?? self::smtp(...))($caixa, $mensagem);
        if ($erro !== null) {
            return 'O e-mail não foi enviado: ' . $erro;
        }
        $banco->executar('UPDATE T007 SET T007_Data_Envio_Email = NOW() WHERE T007_Id = ?', array($nota));
        return array('ok' => true, 'mensagem' => 'NF-e ' . $mensagem['numero'] . ' enviada para ' . implode(', ', $mensagem['para']) . '.');
    }

    /**
     * @return array{numero: string, para: list<string>, cc: list<string>, assunto: string, corpo: string,
     *     anexos: list<array{nome: string, conteudo: string, tipo: string}>}|string
     */
    public static function montar(Conexao $banco, int $nota, string $dados, array $c031): array|string
    {
        $linhas = $banco->consultar(
            'SELECT T007_Id, T007_D024_Id, T007_Numero_Nota_Fiscal, T007_Chave_Acesso_Nfe, T007_Numero_Protocolo_Nfe,'
            . ' T007_Numero_Protocolo_Cancelamento_Nfe, T007_Empresa_Usuaria_Nome, T007_Empresa_Usuaria_Cnpj,'
            . ' D024_Nome_Empresa, D024_E_Mail, D024_E_Mail_Nota, Vendedor.C007_Email AS Vendedor_Email'
            . ' FROM T007 LEFT JOIN D024 ON D024_Id = T007_D024_Id'
            . ' LEFT JOIN C007 AS Vendedor ON Vendedor.C007_Id = T007_C007_Id_Vendedor_Interno WHERE T007_Id = ?',
            array($nota)
        );
        if ($linhas === false || !isset($linhas[0])) {
            return 'Nota ' . $nota . ' não encontrada.';
        }
        $t = $linhas[0];
        $para = self::enderecos((string) (trim((string) $t['D024_E_Mail_Nota']) !== '' ? $t['D024_E_Mail_Nota'] : $t['D024_E_Mail']));
        if ($para === array()) {
            return self::SEM_DESTINATARIO;
        }
        if (($c031['NFeEnviarEmailVendedorInterno'] ?? '') === 'S') {
            $para = self::juntar($para, self::enderecos((string) $t['Vendedor_Email']));
        }
        $cc = array();
        if (($c031['NFeEnviarEmailIncluirContatosCC'] ?? '') !== 'N') {
            $contatos = $banco->consultar('SELECT D013_E_Mail FROM D013 WHERE D013_D024_Id = ?', array((int) $t['T007_D024_Id']));
            foreach (is_array($contatos) ? $contatos : array() as $contato) {
                $cc = self::juntar($cc, self::enderecos((string) $contato['D013_E_Mail']));
            }
            $cc = array_values(array_diff($cc, $para));
        }
        $danfe = Danfe::gerar($banco, $nota, $dados, false);
        if (is_string($danfe)) {
            return $danfe;
        }
        $numero = (string) $t['T007_Numero_Nota_Fiscal'];
        $assunto = (($c031['NFeModificarTituloEmail'] ?? '') === 'S' ? 'Aviso de Faturamento - ' : '') . 'Nota Fiscal Nº[' . $numero . ']';
        $html = static fn (mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $cancelamento = trim((string) $t['T007_Numero_Protocolo_Cancelamento_Nfe']);
        $corpo = $html($t['D024_Nome_Empresa']) . ',<br /><br />Segue em anexo arquivo XML e o DANFE referente a NF-e: ' . $html($numero)
            . '<br /><br />Empresa: ' . $html($t['T007_Empresa_Usuaria_Nome']) . '<br />CNPJ: ' . $html($t['T007_Empresa_Usuaria_Cnpj'])
            . '<br /><br />Chave de Acesso: ' . $html($t['T007_Chave_Acesso_Nfe'])
            . '<br />Protocolo de Autorização: ' . $html($t['T007_Numero_Protocolo_Nfe'])
            . ($cancelamento !== '' ? '<br />Protocolo de Cancelamento: ' . $html($cancelamento) : '');
        return array(
            'numero' => $numero,
            'para' => $para,
            'cc' => $cc,
            'assunto' => $assunto,
            'corpo' => $corpo,
            'anexos' => array(
                array('nome' => 'NFe' . $danfe['chave'] . '-procNFe.xml', 'conteudo' => $danfe['xml'], 'tipo' => 'application/xml'),
                array('nome' => $danfe['nome'], 'conteudo' => $danfe['pdf'], 'tipo' => 'application/pdf'),
            ),
        );
    }

    /**
     * A caixa que envia: a da NF-e na configuração, completa, ou a do usuário.
     *
     * @return array{endereco: string, nome: string, usuario: string, senha: string, servidor: string, porta: int,
     *     seguranca: string, assinatura: string}|null
     */
    public static function caixa(Conexao $banco, array $c031, int $usuario): ?array
    {
        $linhas = $banco->consultar(
            'SELECT C007_Email, C007_Primeiro_Nome, C007_Email_SMTP_Usuario, C007_Email_SMTP_Senha, C007_Email_SMTP_Servidor,'
            . ' C007_Email_SMTP_Porta, C007_Email_SMTP_Seguranca, C007_Email_Assinatura FROM C007 WHERE C007_Id = ?',
            array($usuario)
        );
        $pessoa = is_array($linhas) && isset($linhas[0]) ? $linhas[0] : array();
        $daEmpresa = array(
            'C007_Email' => $c031['NFe_Email'] ?? '',
            'C007_Primeiro_Nome' => 'NFe',
            'C007_Email_SMTP_Usuario' => $c031['NFe_Email_SMTP_Usuario'] ?? '',
            'C007_Email_SMTP_Senha' => $c031['NFe_Email_SMTP_Senha'] ?? '',
            'C007_Email_SMTP_Servidor' => $c031['NFe_Email_SMTP_Servidor'] ?? '',
            'C007_Email_SMTP_Porta' => $c031['NFe_Email_SMTP_Porta'] ?? '',
            'C007_Email_SMTP_Seguranca' => $c031['NFe_Email_SMTP_Seguranca'] ?? '0',
        );
        foreach (array($daEmpresa, $pessoa) as $c) {
            $endereco = trim((string) ($c['C007_Email'] ?? ''));
            $servidor = strtolower(trim((string) ($c['C007_Email_SMTP_Servidor'] ?? '')));
            $senha = (string) ($c['C007_Email_SMTP_Senha'] ?? '');
            $porta = (int) ($c['C007_Email_SMTP_Porta'] ?? 0);
            if (!filter_var($endereco, FILTER_VALIDATE_EMAIL) || $servidor === '' || $senha === '' || $porta < 1 || $porta > 65535) {
                continue;
            }
            $seguranca = (string) ($c['C007_Email_SMTP_Seguranca'] ?? '0');
            return array(
                'endereco' => $endereco,
                'nome' => trim((string) ($c['C007_Primeiro_Nome'] ?? '')) ?: 'NFe',
                'usuario' => trim((string) ($c['C007_Email_SMTP_Usuario'] ?? '')) ?: $endereco,
                'senha' => $senha,
                'servidor' => $servidor,
                'porta' => $porta,
                // Como o legado: 1 SSL, 2 TLS; a porta 465 é sempre SSL (TransporteDeEmail).
                'seguranca' => $porta === 465 || $seguranca === '1' ? 'ssl' : ($seguranca === '2' || $porta === 587 ? 'tls' : ''),
                'assinatura' => (string) ($pessoa['C007_Email_Assinatura'] ?? ''),
            );
        }
        return null;
    }

    /** @return list<string> os endereços válidos de um campo com ; ou , e "Nome <e-mail>". */
    public static function enderecos(string $campo): array
    {
        $saida = array();
        foreach (preg_split('/[;,]+/', $campo) ?: array() as $parte) {
            if (preg_match('/<([^>]+)>/', $parte, $m) === 1) {
                $parte = $m[1];
            }
            $parte = strtolower(trim($parte));
            if (filter_var($parte, FILTER_VALIDATE_EMAIL)) {
                $saida[] = $parte;
            }
        }
        return array_values(array_unique($saida));
    }

    /** @return list<string> */
    private static function juntar(array $a, array $b): array
    {
        return array_values(array_unique(array_merge($a, $b)));
    }

    /**
     * Envia pela caixa (caixa()); devolve o erro ou null. A cotação de compra também usa.
     *
     * @param array{para: list<string>, cc: list<string>, assunto: string, corpo: string, anexos: list<array{nome: string, conteudo: string, tipo: string}>} $mensagem
     */
    public static function smtp(array $caixa, array $mensagem): ?string
    {
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = $caixa['servidor'];
            $mail->Port = $caixa['porta'];
            $mail->SMTPAuth = true;
            $mail->Username = $caixa['usuario'];
            $mail->Password = $caixa['senha'];
            $mail->SMTPSecure = $caixa['seguranca'];
            $mail->SMTPAutoTLS = $caixa['seguranca'] !== 'ssl';
            $mail->Timeout = 20;
            $mail->CharSet = PHPMailer::CHARSET_UTF8;
            $mail->setFrom($caixa['endereco'], $caixa['nome']);
            foreach ($mensagem['para'] as $endereco) {
                $mail->addAddress($endereco);
            }
            foreach ($mensagem['cc'] as $endereco) {
                $mail->addCC($endereco);
            }
            $mail->isHTML(true);
            $mail->Subject = $mensagem['assunto'];
            $mail->Body = $mensagem['corpo'];
            $mail->AltBody = strip_tags(str_replace('<br />', "\n", $mensagem['corpo']));
            foreach ($mensagem['anexos'] as $anexo) {
                $mail->addStringAttachment($anexo['conteudo'], $anexo['nome'], PHPMailer::ENCODING_BASE64, $anexo['tipo']);
            }
            $mail->send();
            return null;
        } catch (\Throwable $erro) {
            return $mail->ErrorInfo !== '' ? $mail->ErrorInfo : $erro->getMessage();
        }
    }
}
