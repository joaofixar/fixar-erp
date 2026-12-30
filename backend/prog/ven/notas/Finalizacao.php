<?php

namespace Fx\Prog\Ven\Notas;

use Fx\Dominio\Fiscal\FinalizacaoDaNota;
use Fx\Framework\Contexto;
use Fx\Prog\Ven\Crm\Apoio;

/** O Finalizar da ficha da nota (ven003/content.php:366): numa transação só, ou sai inteiro ou nada muda. */
final class Finalizacao
{
    public const FINALIZAR = 'finalizar';

    /** @param string|null $motivo por que a nota não se altera; na devolução gerada, só este comando vale */
    public static function declaracao(Contexto $contexto, string $nota, ?string $motivo): array
    {
        return array('nome' => self::FINALIZAR, 'rotulo' => 'Finalizar', 'permissao' => Tela::PERMISSAO, 'motivo' => $motivo === null ? null : Regras::trava($contexto, $nota, true),
            'descricao' => 'Numera a nota, baixa o estoque e gera os títulos. Depois disso ela só se altera com Habilitar edição.');
    }

    public static function executar(Contexto $contexto, string $nota, bool $confirmado): array
    {
        $banco = $contexto->banco;
        if ($banco === null) {
            return array('ok' => false, 'geral' => Acoes::FALHA);
        }
        if (!$confirmado) {
            $trava = Regras::trava($contexto, $nota, true);
            return array('ok' => false) + ($trava === null
                ? array('confirmar' => 'Finalizar esta nota? Ela recebe o número, baixa o estoque, gera os títulos e só se altera com Habilitar edição.')
                : array('geral' => $trava));
        }
        $motivo = self::comNotaTravada($contexto, $nota, 'finalizar', static fn (): ?string => Regras::trava($contexto, $nota, true) ?? FinalizacaoDaNota::gravar($contexto, $banco, $nota));
        return $motivo === null ? array('ok' => true, 'chave' => $nota, 'mensagem' => 'Nota finalizada.') : array('ok' => false, 'geral' => $motivo);
    }

    /**
     * Roda $gravar com a nota e a empresa travadas, e desfaz tudo se ele devolver um motivo.
     *
     * @param \Closure(): ?string $gravar
     */
    public static function comNotaTravada(Contexto $contexto, string $nota, string $oque, \Closure $gravar): ?string
    {
        $banco = $contexto->banco;
        if ($banco === null || !$banco->iniciar()) {
            return FinalizacaoDaNota::FALHA;
        }
        // A empresa põe as finalizações em fila (número e saldo), e a nota não finaliza duas vezes. Antes de qualquer
        // leitura, que fixaria a fotografia da transação com os valores antigos. A D.I. da nota junto: o botão dela também dá entrada.
        $travou = $banco->consultar('SELECT C004_Id FROM C004 WHERE C004_Id = ? FOR UPDATE', array($contexto->empresa)) !== false
            && $banco->consultar('SELECT T007_Id FROM T007 LEFT JOIN T075 ON T075_Id = T007_T075_Id WHERE T007_Id = ? FOR UPDATE', array($nota)) !== false;
        $motivo = $travou ? $gravar() : FinalizacaoDaNota::FALHA;
        if ($motivo !== null) {
            if ($banco->erro() !== '') {
                Apoio::registrarFalha($banco, $oque . ' a nota ' . $nota);
            }
            $banco->desfazer();
            return $motivo;
        }
        return $banco->confirmar() ? null : FinalizacaoDaNota::FALHA;
    }
}
