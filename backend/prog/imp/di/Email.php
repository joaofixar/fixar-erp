<?php

namespace Fx\Prog\Imp\Di;

use Fx\Dominio\Comex\EmailDaDi;
use Fx\Dominio\Email\Caixa;
use Fx\Dominio\Email\Envio;
use Fx\Framework\Contexto;

/** O e-mail do processo na ficha da D.I. O enviado fica na T139, que a aba E-mail lê (etc006/form.php:957). */
final class Email
{
    public const SEM_REGISTRO = 'O registro na aba E-mail da D.I. não foi gravado.';

    public static function comando(Contexto $contexto, string $di): array
    {
        $rascunho = (new EmailDaDi())->rascunho($contexto, (int) $di);
        $comando = array('nome' => 'email', 'rotulo' => 'Enviar por e-mail', 'descricao' => 'Vai com os dados do processo e a situação do checklist. Separe os endereços com ponto e vírgula.');
        return is_string($rascunho) ? $comando + array('motivo' => $rascunho) : $comando + array('campos' => array(
            array('id' => 'para', 'rotulo' => 'Para', 'tipo' => 'texto', 'valor' => implode('; ', $rascunho['para']), 'obrigatorio' => true),
            array('id' => 'assunto', 'rotulo' => 'Assunto', 'tipo' => 'texto', 'valor' => $rascunho['assunto'], 'obrigatorio' => true),
            array('id' => 'mensagem', 'rotulo' => 'Mensagem', 'tipo' => 'area', 'valor' => $rascunho['texto']),
        ));
    }

    /** @param \Closure(array, array): ?string|null $carteiro envia; devolve o erro ou null. Os testes trocam. */
    public static function enviar(Contexto $contexto, string $di, array $dados, ?\Closure $carteiro = null): array
    {
        $assunto = trim((string) ($dados['assunto'] ?? ''));
        $mensagem = trim((string) ($dados['mensagem'] ?? ''));
        $feito = Envio::enviar($contexto, new EmailDaDi(), (int) $di, array('para' => (string) ($dados['para'] ?? ''), 'assunto' => $assunto, 'texto' => $mensagem), $carteiro);
        if ($feito['ok'] !== true) {
            return $feito;
        }
        $caixa = Caixa::doUsuario($contexto->banco, $contexto->usuario);
        $corpo = nl2br(htmlspecialchars($mensagem), false);
        $gravou = $contexto->banco->executar(
            'INSERT INTO T139 (T139_Pasta, T139_Uid, T139_Titulo, T139_De, T139_Para, T139_Data_Hora, T139_Estrutura, T139_Mensagem_Corpo, T139_Flag_Lido, T139_D024_Id, T139_T075_Id, T139_C007_Id)'
            . " SELECT 'S', 0, ?, ?, ?, NOW(), ?, ?, '1', T075_D024_Id, T075_Id, ? FROM T075 WHERE T075_Id = ?",
            array(
                mb_substr($assunto, 0, 255), mb_substr($caixa === null ? '' : '"' . $caixa['nome'] . '" <' . $caixa['endereco'] . '>', 0, 255),
                mb_substr(implode(', ', $feito['para']), 0, 255), $corpo, $corpo, $contexto->usuario, $di,
            )
        ) !== false;
        return array('ok' => true, 'chave' => $di, 'mensagem' => $feito['mensagem'] . ($gravou ? '' : ' ' . self::SEM_REGISTRO));
    }
}
