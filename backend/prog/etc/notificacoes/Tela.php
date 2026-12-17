<?php

namespace Fx\Prog\Etc\Notificacoes;

use Fx\Dominio\Notificacoes\Caixa;
use Fx\Dominio\Notificacoes\Filas;
use Fx\Dominio\Notificacoes\Preferencias;
use Fx\Dominio\Notificacoes\Tipos;
use Fx\Dominio\Notificacoes\Vigia;
use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;

/**
 * As notificações de quem está na sessão (docs/adr/0060), sem tela no menu: o sino do shell
 * (frontend/src/shell/notificacoes.ts) lê e marca por aqui.
 *
 *  GET  consulta/resumo/?desde=   a sonda do sino (uma a cada 30 s, da aba à frente): roda a vigia,
 *                                 e devolve o número de não lidas, o maior id e as novas depois de desde;
 *  GET  consulta/lista/?aba=naoLidas|todas&assunto=&antes=   uma página do painel;
 *  GET  consulta/preferencias/    os tipos, com o que a pessoa escolheu;
 *  POST comando/lidas/            marca as chaves[] como lidas;
 *  POST comando/todasLidas/       marca todas;
 *  POST comando/preferencias/     grava preferencias[tipo][tela|windows] = 1|0.
 */
final class Tela extends Base
{
    public const FALHA = 'Não foi possível ler as notificações.';
    public const FALHA_GRAVAR = 'Não foi possível gravar.';

    public function permissao(): ?int
    {
        // Cada pessoa lê só a própria caixa: não há C029.
        return null;
    }

    public function titulo(): string
    {
        return 'Notificações';
    }

    public function desenho(): string
    {
        return 'livre';
    }

    public function consulta(string $nome, Contexto $contexto, array $dados): ?array
    {
        $banco = $contexto->banco;
        if ($banco === null || $contexto->usuario <= 0 || $contexto->empresa <= 0) {
            return in_array($nome, array('resumo', 'lista', 'preferencias'), true) ? array('erro' => self::FALHA) : null;
        }
        if ($nome === 'resumo') {
            Vigia::rodar($banco);
            // As filas são por pessoa (a permissão e a alçada de cada um): cada sessão cuida da sua.
            Filas::sincronizar($contexto);
            $resumo = Caixa::resumo($banco, $contexto->empresa, $contexto->usuario);
            $desde = (int) ($dados['desde'] ?? 0);
            // A primeira sonda da página (desde=0) só conhece o ponto de partida: o que já estava
            // lá aparece no sino, não como aviso novo.
            $novas = $desde > 0 ? Caixa::novas($banco, $contexto->empresa, $contexto->usuario, $desde) : array();
            if ($resumo === false || $novas === false) {
                return array('erro' => self::FALHA);
            }
            return $resumo + array('novas' => $novas, 'empresa' => $contexto->empresa);
        }
        if ($nome === 'lista') {
            $aba = ($dados['aba'] ?? '') === 'todas' ? 'todas' : 'naoLidas';
            $assunto = (string) ($dados['assunto'] ?? '');
            $itens = Caixa::listar($banco, $contexto->empresa, $contexto->usuario, $aba, isset(Tipos::ASSUNTOS[$assunto]) ? $assunto : '', (int) ($dados['antes'] ?? 0));
            $resumo = Caixa::resumo($banco, $contexto->empresa, $contexto->usuario);
            if ($itens === false || $resumo === false) {
                return array('erro' => self::FALHA);
            }
            return array('itens' => $itens, 'mais' => count($itens) >= Caixa::POR_PAGINA, 'assuntos' => Tipos::ASSUNTOS) + $resumo;
        }
        if ($nome === 'preferencias') {
            $lidas = Preferencias::ler($banco, $contexto->usuario);
            if ($lidas === false) {
                return array('erro' => self::FALHA);
            }
            $tipos = array();
            foreach (Tipos::LISTA as $tipo => $dadosDoTipo) {
                if (!Tipos::paraQuemPode($tipo, $contexto->pode(...))) {
                    continue;
                }
                $tipos[] = array(
                    'tipo' => $tipo,
                    'assunto' => Tipos::ASSUNTOS[$dadosDoTipo['assunto']] ?? '',
                    'rotulo' => $dadosDoTipo['rotulo'],
                    'quem' => $dadosDoTipo['quem'],
                ) + $lidas[$tipo];
            }
            return array('tipos' => $tipos);
        }
        return null;
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        $banco = $contexto->banco;
        if (!in_array($nome, array('lidas', 'todasLidas', 'preferencias'), true)) {
            return null;
        }
        if ($banco === null || $contexto->usuario <= 0 || $contexto->empresa <= 0) {
            return array('ok' => false, 'geral' => self::FALHA_GRAVAR);
        }
        $gravou = match ($nome) {
            'lidas' => Caixa::marcarLidas($banco, $contexto->empresa, $contexto->usuario, array_map('intval', is_array($dados['chaves'] ?? null) ? $dados['chaves'] : array())),
            'todasLidas' => Caixa::marcarTodas($banco, $contexto->empresa, $contexto->usuario),
            default => Preferencias::gravar($banco, $contexto->usuario, is_array($dados['preferencias'] ?? null) ? $dados['preferencias'] : array()),
        };
        if (!$gravou) {
            return array('ok' => false, 'geral' => self::FALHA_GRAVAR);
        }
        $resumo = Caixa::resumo($banco, $contexto->empresa, $contexto->usuario);
        return array('ok' => true) + ($resumo === false ? array() : $resumo);
    }
}
