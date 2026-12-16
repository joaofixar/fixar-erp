<?php

namespace Fx\Prog\Etc\Email;

use Fx\Dominio\Email\Envio;
use Fx\Dominio\Email\Historico;
use Fx\Dominio\Email\Modelo;
use Fx\Dominio\Email\Modelos;
use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;
use Fx\Prog\Ven\Crm\Carteira;

/**
 * A janela "Enviar por e-mail" (docs/adr/0062), sem tela no menu: qualquer documento a abre com
 * o modelo e o id (frontend/src/desktop/livres/etc/email.tsx). Quem pode enviar é quem pode abrir o
 * documento: a C029 do modelo e, para o vendedor de fato, a carteira.
 *
 *  GET  consulta/rascunho/?modelo=&id=        o e-mail padrão, a caixa que envia e o histórico;
 *  GET  consulta/previa/?modelo=&id=&texto=   o corpo como vai sair, com o texto da janela;
 *  POST comando/enviar/                       modelo, id, para, cc, cco, assunto, texto.
 */
final class Tela extends Base
{
    public const FALHA = 'Não foi possível montar o e-mail.';
    public const SEM_MODELO = 'Este documento não tem e-mail.';
    public const SEM_PERMISSAO = 'Você não tem permissão para enviar este documento.';
    public const SEM_CAIXA = 'Sua caixa de e-mail não está configurada. Configure em Meu usuário para enviar.';

    public function permissao(): ?int
    {
        // Cada modelo diz a sua C029 (Modelo::permissoes); a tela em si não tem.
        return null;
    }

    public function titulo(): string
    {
        return 'Enviar por e-mail';
    }

    public function desenho(): string
    {
        return 'livre';
    }

    public function consulta(string $nome, Contexto $contexto, array $dados): ?array
    {
        if (!in_array($nome, array('rascunho', 'previa'), true)) {
            return null;
        }
        $aberto = self::abrir($contexto, $dados);
        if (is_string($aberto)) {
            return array('erro' => $aberto);
        }
        [$modelo, $id, $rascunho] = $aberto;
        if ($nome === 'previa') {
            $texto = isset($dados['texto']) ? (string) $dados['texto'] : null;
            return array('html' => Envio::previa($contexto, $modelo, $id, $texto));
        }
        $caixa = $modelo->remetente($contexto);
        $historico = $contexto->banco === null ? false : Historico::doDocumento($contexto->banco, $contexto->empresa, $modelo->chave(), $id);
        return array(
            'modelo' => $modelo->chave(),
            'id' => (string) $id,
            'documento' => $rascunho['documento'],
            'titulo' => $rascunho['titulo'],
            'para' => implode('; ', $rascunho['para']),
            'cc' => implode('; ', $rascunho['cc']),
            'assunto' => $rascunho['assunto'],
            'texto' => $rascunho['texto'],
            'anexos' => $rascunho['anexos'],
            'avisos' => $rascunho['avisos'],
            'remetente' => $caixa === null ? null : array('endereco' => $caixa['endereco'], 'nome' => $caixa['nome']),
            'semCaixa' => $caixa === null ? self::SEM_CAIXA : '',
            'historico' => array_map(static fn (array $envio): array => array(
                'quando' => $envio['quando'],
                'quem' => $envio['quem'],
                'para' => $envio['para'],
                'assunto' => $envio['assunto'],
                'enviado' => $envio['enviado'],
                'erro' => $envio['erro'],
            ), $historico === false ? array() : $historico),
        );
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        if ($nome !== 'enviar') {
            return null;
        }
        $aberto = self::abrir($contexto, $dados);
        if (is_string($aberto)) {
            return array('ok' => false, 'geral' => $aberto);
        }
        [$modelo, $id] = $aberto;
        $ajustes = array();
        foreach (array('para', 'cc', 'cco', 'assunto', 'texto') as $campo) {
            $ajustes[$campo] = (string) ($dados[$campo] ?? '');
        }
        $feito = Envio::enviar($contexto, $modelo, $id, $ajustes);
        if ($feito['ok'] !== true) {
            return $feito;
        }
        return array('ok' => true, 'chave' => (string) $id, 'mensagem' => $feito['mensagem']);
    }

    /**
     * O modelo, o id e o rascunho do documento pedido, conferidos: o modelo existe, a pessoa tem a
     * C029 dele e, se é vendedor de fato, o cliente é da carteira. Senão, o motivo.
     *
     * @return array{0: Modelo, 1: int, 2: array<string, mixed>}|string
     */
    private static function abrir(Contexto $contexto, array $dados): array|string
    {
        if ($contexto->banco === null || $contexto->usuario <= 0 || $contexto->empresa <= 0) {
            return self::FALHA;
        }
        $modelo = Modelos::de((string) ($dados['modelo'] ?? ''));
        $id = (string) ($dados['id'] ?? '');
        if ($modelo === null || !ctype_digit($id) || (int) $id <= 0) {
            return self::SEM_MODELO;
        }
        $pode = false;
        foreach ($modelo->permissoes() as $permissao) {
            $pode = $pode || $contexto->pode((int) $permissao);
        }
        if (!$pode) {
            return self::SEM_PERMISSAO;
        }
        $rascunho = $modelo->rascunho($contexto, (int) $id);
        if (is_string($rascunho)) {
            return $rascunho;
        }
        if ($rascunho['cliente'] !== '' && !Carteira::cliente($contexto, $rascunho['cliente'])) {
            return Carteira::FORA;
        }
        return array($modelo, (int) $id, $rascunho);
    }
}
