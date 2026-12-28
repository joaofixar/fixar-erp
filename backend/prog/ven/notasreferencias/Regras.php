<?php

namespace Fx\Prog\Ven\Notasreferencias;

use Fx\Dominio\Financeiro\Cobranca\Digitos;
use Fx\Framework\Contexto;
use Fx\Framework\Literal;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;
use Fx\Prog\Ven\Notas\Acoes;
use Fx\Prog\Ven\Notas\Regras as DaNota;

/** Referenciar outra nota no cabeçalho da nota aberta (incluirNotaReferenciada, VEN003.php:13169). */
final class Regras extends Base
{
    private const CHAVE = 'T132_Chave_Acesso';

    public function pertence(Contexto $contexto, string $id): bool
    {
        return self::nota($contexto, $id) !== '';
    }

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        $id = (string) $pedido->acaoId;
        return DaNota::travaDaAba($contexto, $pedido, 'T132_T007_Id', $id === '' ? '' : self::nota($contexto, $id));
    }

    public function recusaExcluir(Contexto $contexto, string $id): ?string
    {
        return DaNota::trava($contexto, self::nota($contexto, $id));
    }

    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        $id = (string) $pedido->acaoId;
        $chave = is_scalar($pedido->campos[self::CHAVE] ?? null) ? trim((string) $pedido->campos[self::CHAVE]) : '';
        if (!self::chaveValida($chave)) {
            return array(self::CHAVE => 'A chave de acesso não confere. São 44 dígitos de uma NF-e.');
        }
        $nota = $id === '' ? (string) ($pedido->campos['T132_T007_Id'] ?? '') : self::nota($contexto, $id);
        $linhas = $contexto->banco?->consultar(
            'SELECT (SELECT COUNT(*) FROM T132 WHERE T132_T007_Id = ? AND T132_Chave_Acesso = ? AND T132_Id <> ?) AS Repetida,'
            . " (SELECT COUNT(*) FROM T008 JOIN T008A ON T008A_T008_Id = T008_Id WHERE T008_T007_Id = ? AND IFNULL(T008A_Chave_Acesso_DFe_Referenciado, '') <> '') AS NosItens",
            array($nota, $chave, $id === '' ? '0' : $id, $nota)
        );
        if (!is_array($linhas) || !isset($linhas[0])) {
            return array('_nota' => Acoes::FALHA);
        }
        return match (true) {
            (int) $linhas[0]['NosItens'] > 0 => array(self::CHAVE => 'Os itens desta nota já têm documento referenciado. Use um ou outro.'),
            (int) $linhas[0]['Repetida'] > 0 => array(self::CHAVE => 'Esta nota já está referenciada.'),
            default => array(),
        };
    }

    public function depoisDeIncluir(Contexto $contexto, string $id): array|false
    {
        return array(DaNota::aindaAberta(self::nota($contexto, $id)), ...self::partes($id));
    }

    public function depoisDeAlterar(Contexto $contexto, string $id): array|false
    {
        return array(DaNota::aindaAberta(self::nota($contexto, $id)), ...self::partes($id));
    }

    public function depoisDeExcluir(Contexto $contexto, string $id, array $registro): array|false
    {
        return array(DaNota::aindaAberta((string) ($registro['T132_T007_Id'] ?? '')));
    }

    /**
     * UF, mês, emitente, modelo, série e número saem da própria chave.
     *
     * @return list<string>
     */
    private static function partes(string $id): array
    {
        $parte = static fn (int $inicio, int $tamanho): string => 'SUBSTRING(T132_Chave_Acesso, ' . $inicio . ', ' . $tamanho . ')';
        return array("UPDATE T132 SET T132_Tipo = 'NFe', T132_Pessoa_Fisica_Juridica = 'J', T132_UF_IBGE = " . $parte(1, 2) . ', T132_Ano_Mes = ' . $parte(3, 4)
            . ', T132_Cnpj = ' . $parte(7, 14) . ', T132_Modelo = ' . $parte(21, 2) . ', T132_Serie = ' . $parte(23, 3) . ', T132_Numero_Nota_Fiscal = ' . $parte(26, 9)
            . ' WHERE T132_Id = ' . Literal::texto($id));
    }

    /** 44 dígitos, modelo 55 e o dígito verificador do módulo 11. */
    private static function chaveValida(string $chave): bool
    {
        if (preg_match('/^\d{20}55\d{22}$/', $chave) !== 1) {
            return false;
        }
        $resto = Digitos::resto11(substr($chave, 0, 43));
        return (int) $chave[43] === ($resto < 2 ? 0 : 11 - $resto);
    }

    /** A nota desta referência, se é da empresa; senão, vazio. */
    private static function nota(Contexto $contexto, string $id): string
    {
        $linhas = ctype_digit($id)
            ? $contexto->banco?->consultar('SELECT T132_T007_Id FROM T132 JOIN T007 ON T007_Id = T132_T007_Id WHERE T132_Id = ? AND T007_C004_Id = ?', array($id, $contexto->empresa))
            : null;
        return is_array($linhas) ? (string) ($linhas[0]['T132_T007_Id'] ?? '') : '';
    }
}
