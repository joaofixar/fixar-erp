<?php

namespace Fx\Prog\Ven\Crm;

use Fx\Dominio\Vendas\LinkDoPdf;
use Fx\Dominio\Vendas\Pdf;
use Fx\Framework\Contexto;

/**
 * Imprimir do documento (ADR 0063): o link assinado do PDF (Baixar abre esse link) e o que o
 * WhatsApp precisa (o celular do contato, ou do cliente, e o texto com o link). O PDF sai de
 * Fx\Dominio\Vendas\Pdf e o link de LinkDoPdf; aqui só a carteira, a empresa e o telefone.
 */
final class Impressao
{
    public const SEM_SEGREDO = 'O servidor não tem como assinar o link do PDF (falta FX_LINK_SEGREDO ou FX_DB_SENHA).';

    /** @return array<string, mixed>|null */
    public static function link(Contexto $contexto, array $dados): ?array
    {
        $banco = $contexto->banco;
        $tipo = ($dados['tipo'] ?? '') === 'pedido' ? 'pedido' : 'orcamento';
        $id = (int) Apoio::id((string) ($dados['id'] ?? ''));
        if ($banco === null || $id <= 0) {
            return null;
        }
        $conferido = Pdf::dados($banco, $tipo, $id);
        if (is_string($conferido)) {
            return $conferido === Pdf::NAO_ACHADO ? null : array('erro' => $conferido);
        }
        if ((int) ($conferido['empresa']['Empresa'] ?? 0) !== $contexto->empresa) {
            return null;
        }
        $segredo = LinkDoPdf::segredo(getenv());
        if ($segredo === '') {
            return array('erro' => self::SEM_SEGREDO);
        }
        $c = $conferido['empresa'];
        $celular = self::digitos($c['D013_DDD_Celular'] . $c['D013_Celular'])
            ?: self::digitos($c['D024_DDD_Celular'] . $c['D024_Celular'])
            ?: self::digitos($c['D013_DDD_Telefone_1'] . $c['D013_Telefone_1'])
            ?: self::digitos($c['D024_DDD_Telefone_1'] . $c['D024_Telefone_1']);
        $caminho = LinkDoPdf::caminho($segredo, $tipo, $id, time());
        $nome = trim((string) ($c['D013_Nome_Contato'] ?? ''));
        $primeiro = $nome !== '' ? ucfirst(mb_strtolower(explode(' ', $nome)[0])) : '';
        return array(
            'caminho' => $caminho,
            'nome' => ($tipo === 'pedido' ? 'Pedido ' : 'Orçamento ') . $id . '.pdf',
            'telefone' => $celular === '' ? '' : (strlen($celular) <= 11 ? '55' . $celular : $celular),
            'texto' => 'Olá' . ($primeiro !== '' ? ' ' . $primeiro : '') . '! Segue o ' . ($tipo === 'pedido' ? 'pedido' : 'orçamento')
                . ' Nº ' . $id . ' da ' . trim((string) ($c['C004_Nome_Empresa'] ?? '')) . '. O link vale ' . LinkDoPdf::DIAS . ' dias:',
        );
    }

    private static function digitos(string $valor): string
    {
        $d = preg_replace('/\D/', '', $valor) ?? '';
        return strlen($d) >= 10 ? ltrim($d, '0') : '';
    }
}
