<?php

namespace Fx\Prog\Est\Ordemanalise;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;

/**
 * Análise da ordem de compra (est016ContentPrincipalAnalise e est016AnaliseOC, outro.php:517). A fila
 * (Grade.php) traz as OCs em análise que a pessoa aprova; Aprovar e Não liberar valem para as
 * marcadas. Quem entra é o analista, C029 173 (bibliotecas/menu.php:39); os limites dele (Alcada.php)
 * decidem se aprova cada OC. O comprador continua na C029 171 de est/ordens. O menu abre esta tela
 * (Estoque > Análise de Ordem de compra).
 */
final class Tela extends Base
{
    public const APROVAR = 'aprovar';
    public const NAO_LIBERAR = 'naoLiberar';

    public function permissao(): ?int
    {
        return 173;
    }

    public function nome(): string
    {
        return 'Análise de OC';
    }

    public function titulo(): string
    {
        return 'Análise de ordem de compra';
    }

    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        if ($aba !== '') {
            return array();
        }
        return array(
            array('nome' => self::APROVAR, 'rotulo' => 'Aprovar', 'onde' => 'selecao'),
            array('nome' => self::NAO_LIBERAR, 'rotulo' => 'Não liberar', 'onde' => 'selecao', 'perigo' => true, 'campos' => array(
                array('id' => 'motivo', 'rotulo' => 'Motivo', 'tipo' => 'texto', 'obrigatorio' => true),
            )),
        );
    }

    /** Uma OC (chave) ou as marcadas (chaves). Para na primeira recusa e diz qual. */
    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        if (!in_array($nome, array(self::APROVAR, self::NAO_LIBERAR), true)) {
            return null;
        }
        $ids = isset($dados['chaves']) && is_array($dados['chaves']) ? array_map('strval', $dados['chaves']) : array((string) ($dados['chave'] ?? ''));
        $ids = array_values(array_filter($ids, static fn (string $id): bool => $id !== ''));
        if ($ids === array()) {
            return array('ok' => false, 'geral' => 'Marque ao menos uma ordem de compra.');
        }
        $feitas = array();
        foreach ($ids as $id) {
            if (!$this->regras()->pertence($contexto, $id)) {
                return array('ok' => false, 'geral' => 'Ordem de compra ' . $id . ' não encontrada.');
            }
            if ($nome === self::APROVAR) {
                $recusa = Alcada::recusa($contexto, $id);
                if ($recusa !== null) {
                    return array('ok' => false, 'geral' => ($feitas === array() ? '' : 'Aprovadas: ' . implode(', ', $feitas) . '. ') . 'OC ' . $id . ': ' . $recusa);
                }
            }
            $resposta = $nome === self::APROVAR
                ? Analise::aprovar($contexto, $id)
                : Analise::naoLiberar($contexto, $id, (string) ($dados['motivo'] ?? ''));
            if (($resposta['ok'] ?? false) !== true) {
                return $resposta;
            }
            $feitas[] = $id;
        }
        return array('ok' => true, 'chave' => $feitas[0]);
    }

    /** O quadro da alçada (o de outro.php:6040-6300): limite e aprovado de quem pode liberar a OC. */
    public function inspetor(Contexto $contexto, string $chave, string $aba): ?array
    {
        if ($aba !== '' || !$this->regras()->pertence($contexto, $chave)) {
            return null;
        }
        $secoes = array();
        if (Alcada::controla($contexto)) {
            $calculo = Alcada::calcular($contexto, $chave);
            $semLimite = Alcada::semLimite($contexto);
            $minha = Alcada::minha($contexto, $chave);
            $secoes[] = array('titulo' => 'Alçada', 'linhas' => array(
                array('rotulo' => 'Cabe em', 'valor' => Alcada::NOMES[$calculo['alcada']] ?? $calculo['alcada']),
                array('rotulo' => 'Você aprova', 'valor' => $semLimite ? 'Sim (sem limite)' : (Alcada::dentro($minha) ? 'Sim' : 'Não')),
            ));
            if (!$semLimite) {
                $calculo['quadro'][] = $minha;
            }
            foreach ($calculo['quadro'] as $linha) {
                $linhas = array();
                foreach ($linha['limites'] as $item => $limite) {
                    $linhas[] = array('rotulo' => $item, 'valor' => self::reais($linha['comprado'][$item]) . ' de ' . self::reais($limite)
                        . ($linha['comprado'][$item] > $limite ? ' (passa)' : ''));
                }
                $secoes[] = array('titulo' => $linha['papel'] . ($linha['nome'] !== '' ? ' ' . $linha['nome'] : ''), 'linhas' => $linhas);
            }
        } else {
            $secoes[] = array('titulo' => 'Alçada', 'linhas' => array(array('rotulo' => 'Controle', 'valor' => 'Desligado: qualquer analista aprova')));
        }
        return array('secoes' => $secoes);
    }

    private static function reais(float $valor): string
    {
        return 'R$ ' . number_format($valor, 2, ',', '.');
    }
}
