<?php

declare(strict_types=1);

namespace Fx\Dominio\Email;

use Closure;
use Fx\Framework\Contexto;

/**
 * O envio de qualquer documento (docs/adr/0062): pede o rascunho ao modelo, aplica o que a pessoa
 * mudou na janela, confere os endereços, acha a caixa, gera os anexos, monta o corpo no layout do
 * FX, manda e registra no histórico, aceito ou recusado.
 *
 * A resposta segue a da gravação das telas: ok com a mensagem, ou erros por campo (para, cc, cco,
 * assunto) e geral para o resto.
 */
final class Envio
{
    public const SEM_PARA = 'Informe ao menos um destinatário.';
    public const SEM_ASSUNTO = 'Informe o assunto.';
    public const INVALIDO = 'Endereço inválido: ';
    public const MUITOS = 'No máximo 30 endereços por envio.';
    public const NAO_SAIU = 'O e-mail não foi enviado: ';
    public const TETO = 30;

    /**
     * @param array{para?: string, cc?: string, cco?: string, assunto?: string, texto?: string}|null $ajustes o que veio
     *     da janela; null envia o padrão do modelo (a NF-e autorizada, em lote)
     * @param Closure(array, array): ?string|null $carteiro manda; devolve o erro ou null. Os testes trocam.
     * @return array{ok: true, mensagem: string, para: list<string>}|array{ok: false, erros?: array<string, string>, geral?: string}
     */
    public static function enviar(Contexto $contexto, Modelo $modelo, int $id, ?array $ajustes = null, ?Closure $carteiro = null): array
    {
        $banco = $contexto->banco;
        if ($banco === null) {
            return array('ok' => false, 'geral' => 'Sem conexão com o banco.');
        }
        $rascunho = $modelo->rascunho($contexto, $id);
        if (is_string($rascunho)) {
            return array('ok' => false, 'geral' => $rascunho);
        }
        $para = $rascunho['para'];
        $cc = $rascunho['cc'];
        $cco = array();
        $assunto = $rascunho['assunto'];
        $texto = $rascunho['texto'];
        $erros = array();
        if ($ajustes !== null) {
            $lidos = array();
            foreach (array('para', 'cc', 'cco') as $campo) {
                $digitado = (string) ($ajustes[$campo] ?? '');
                $ruins = Enderecos::invalidos($digitado);
                if ($ruins !== array()) {
                    $erros[$campo] = self::INVALIDO . implode(', ', $ruins);
                }
                $lidos[$campo] = Enderecos::ler($digitado);
            }
            $para = $lidos['para'];
            $cc = $lidos['cc'];
            $cco = $lidos['cco'];
            $assunto = trim((string) ($ajustes['assunto'] ?? ''));
            $texto = (string) ($ajustes['texto'] ?? '');
            if ($assunto === '') {
                $erros['assunto'] = self::SEM_ASSUNTO;
            }
        }
        $cc = array_values(array_diff($cc, $para));
        $cco = array_values(array_diff($cco, $para, $cc));
        if ($para === array() && !isset($erros['para'])) {
            if ($ajustes === null) {
                return array('ok' => false, 'geral' => self::SEM_PARA);
            }
            $erros['para'] = self::SEM_PARA;
        }
        if (count($para) + count($cc) + count($cco) > self::TETO) {
            $erros['para'] = self::MUITOS;
        }
        if ($erros !== array()) {
            return array('ok' => false, 'erros' => $erros);
        }
        $caixa = $modelo->remetente($contexto);
        if ($caixa === null) {
            return array('ok' => false, 'geral' => Caixa::SEM_CAIXA);
        }
        $anexos = $modelo->anexos($contexto, $id);
        if (is_string($anexos)) {
            return array('ok' => false, 'geral' => $anexos);
        }
        $rascunho['anexos'] = array_map(static fn (array $anexo): string => $anexo['nome'], $anexos);
        $mensagem = array(
            'para' => $para,
            'cc' => $cc,
            'cco' => $cco,
            'assunto' => $assunto,
            'html' => Layout::html($rascunho, $texto, $caixa['assinatura']),
            'texto' => Layout::texto($rascunho, $texto, $caixa['assinatura']),
            'anexos' => $anexos,
            'cabecalhos' => $rascunho['cabecalhos'] ?? array(),
        );
        $erro = ($carteiro ?? Carteiro::smtp(...))($caixa, $mensagem);
        Historico::registrar($banco, array(
            'empresa' => $contexto->empresa,
            'usuario' => $contexto->usuario,
            'modelo' => $modelo->chave(),
            'documentoId' => $id,
            'documento' => $rascunho['documento'],
            'remetente' => $caixa['endereco'],
            'para' => $para,
            'cc' => $cc,
            'cco' => $cco,
            'assunto' => $assunto,
            'texto' => $texto,
            'anexos' => $rascunho['anexos'],
            'erro' => $erro,
        ));
        if ($erro !== null) {
            return array('ok' => false, 'geral' => self::NAO_SAIU . $erro);
        }
        $modelo->enviado($contexto, $id);
        return array('ok' => true, 'mensagem' => $rascunho['titulo'] . ': e-mail enviado para ' . implode(', ', $para) . '.', 'para' => $para);
    }

    /**
     * O corpo como vai sair, com o texto que a pessoa está escrevendo (a prévia da janela). Os
     * anexos aparecem pelos nomes previstos, sem gerar nada.
     */
    public static function previa(Contexto $contexto, Modelo $modelo, int $id, ?string $texto = null): string
    {
        $rascunho = $modelo->rascunho($contexto, $id);
        if (is_string($rascunho)) {
            return $rascunho;
        }
        $caixa = $modelo->remetente($contexto);
        return Layout::html($rascunho, $texto ?? $rascunho['texto'], $caixa['assinatura'] ?? '');
    }
}
