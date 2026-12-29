<?php

namespace Fx\Prog\Imp\Poanalise;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;
use Fx\Prog\Est\Ordemanalise\Alcada as DaOc;
use Fx\Prog\Imp\Po\Regras as DaPo;

/**
 * Análise PO (imp005ContentPrincipalAnalise, imp005/content.php:625, e imp005AnalisePO, outro.php:433): a fila, com
 * Aprovar e Negar para as marcadas, e o quadro dos limites no painel. O menu abre esta tela (Comex > Análise PO).
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 255;
    }

    public function nome(): string
    {
        return 'Análise PO';
    }

    public function titulo(): string
    {
        return 'Análise PO';
    }

    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        return $aba !== '' ? array() : array(
            array('nome' => 'aprovar', 'rotulo' => 'Aprovar', 'onde' => 'selecao'),
            array('nome' => 'negar', 'rotulo' => 'Negar', 'onde' => 'selecao', 'perigo' => true, 'campos' => array(
                array('id' => 'motivo', 'rotulo' => 'Motivo', 'tipo' => 'texto', 'obrigatorio' => true),
            )),
        );
    }

    /** Uma PO (chave) ou as marcadas (chaves). Para na primeira recusa e diz quais já foram. */
    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        if (!in_array($nome, array('aprovar', 'negar'), true)) {
            return null;
        }
        $ids = is_array($dados['chaves'] ?? null) ? $dados['chaves'] : array($dados['chave'] ?? '');
        $ids = array_values(array_unique(array_filter(array_map('strval', $ids), static fn (string $id): bool => $id !== '')));
        if ($ids === array()) {
            return array('ok' => false, 'geral' => 'Marque ao menos uma Purchase Order.');
        }
        $motivo = trim((string) ($dados['motivo'] ?? ''));
        if ($nome === 'negar' && $motivo === '') {
            return array('ok' => false, 'erros' => array('motivo' => Analise::SEM_MOTIVO));
        }
        $feitas = array();
        foreach ($ids as $id) {
            $resposta = !$this->regras()->pertence($contexto, $id)
                ? array('ok' => false, 'geral' => 'PO ' . $id . ': ' . DaPo::SEM_PO)
                : ($nome === 'aprovar' ? Analise::aprovar($contexto, $id) : Analise::negar($contexto, $id, $motivo));
            if (($resposta['ok'] ?? false) !== true) {
                return $feitas === array() ? $resposta
                    : array('geral' => ($nome === 'aprovar' ? 'Aprovadas: ' : 'Negadas: ') . implode(', ', $feitas) . '. ' . ($resposta['geral'] ?? '')) + $resposta;
            }
            $feitas[] = $id;
        }
        return array('ok' => true, 'chave' => $feitas[0]);
    }

    /** O valor da PO ao lado dos limites do comprador, do supervisor e de quem está na sessão. */
    public function inspetor(Contexto $contexto, string $chave, string $aba): ?array
    {
        $calculo = $aba === '' && $this->regras()->pertence($contexto, $chave) ? Alcada::calcular($contexto, $chave) : null;
        if ($calculo === null) {
            return null;
        }
        $numero = static fn (float $valor): string => number_format($valor, 2, ',', '.');
        $semLimite = Alcada::semLimite($contexto);
        $linhas = array(
            array('rotulo' => 'Cabe em', 'valor' => DaOc::NOMES[$calculo['alcada']]),
            array('rotulo' => 'Você aprova', 'valor' => $semLimite ? 'Sim (sem limite)' : (DaOc::dentro($calculo['minha']) ? 'Sim' : 'Não')),
        );
        if ($calculo['aprovado'] > 0 && $calculo['aprovado'] !== $calculo['valor']) {
            $linhas[] = array('rotulo' => 'Já aprovada por', 'valor' => $numero($calculo['aprovado']) . ' ME');
        }
        $secoes = array(array('titulo' => 'Alçada', 'linhas' => $linhas));
        foreach ($semLimite ? $calculo['quadro'] : array(...$calculo['quadro'], $calculo['minha']) as $quem) {
            $linhas = array();
            foreach ($quem['limites'] as $item => $limite) {
                $linhas[] = array('rotulo' => $item, 'valor' => $numero($quem['comprado'][$item]) . ' de ' . $numero($limite) . ($quem['comprado'][$item] > $limite ? ' (passa)' : ''));
            }
            $secoes[] = array('titulo' => trim($quem['papel'] . ' ' . $quem['nome']), 'linhas' => $linhas);
        }
        return array('secoes' => $secoes);
    }
}
