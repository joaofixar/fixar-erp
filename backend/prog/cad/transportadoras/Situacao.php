<?php

namespace Fx\Prog\Cad\Transportadoras;

use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Auditoria;

/**
 * Inativa ou reativa transportadoras marcadas na lista: o D022A_Flag_Ativo, que o legado muda pela
 * ficha (prog/cad/cad004/form.php:97). Quem não tem linha na D022A é ativa (grid.php:86) e ganha a
 * linha ao ser inativada. Tudo numa transação; a T162 recebe uma linha por registro mudado.
 */
final class Situacao
{
    public const NAO_ACHADA = 'Transportadora não encontrada.';
    public const FALHA = 'Não foi possível gravar na base local.';

    /**
     * @param mixed $chaves as D022_Id marcadas, já conferidas pelo framework (Servico\Json)
     * @param string $ativo 'S' reativa, 'N' inativa
     */
    public static function mudar(Contexto $contexto, mixed $chaves, string $ativo, bool $confirmado): array
    {
        $ids = is_array($chaves) ? array_values(array_filter($chaves, static fn ($id): bool => is_string($id) && ctype_digit($id))) : array();
        $banco = $contexto->banco;
        if ($ids === array() || count($ids) !== count($chaves) || $banco === null) {
            return array('ok' => false, 'geral' => self::NAO_ACHADA);
        }
        $lista = implode(', ', $ids);
        $achadas = $banco->consultar('SELECT D022_Id FROM D022 WHERE D022_Id IN (' . $lista . ')');
        if (!is_array($achadas) || count($achadas) !== count($ids)) {
            return array('ok' => false, 'geral' => self::NAO_ACHADA);
        }
        $quantas = count($ids);
        if ($ativo === 'N' && !$confirmado) {
            return array('ok' => false, 'confirmar' => $quantas === 1
                ? 'Inativar 1 transportadora? Ela sai da lista e volta pela aba Inativas.'
                : 'Inativar ' . $quantas . ' transportadoras? Elas saem da lista e voltam pela aba Inativas.');
        }

        $antes = array();
        foreach ($banco->consultar('SELECT * FROM D022A WHERE D022A_D022_Id IN (' . $lista . ')') ?: array() as $linha) {
            $antes[(string) $linha['D022A_D022_Id']] = $linha;
        }
        $passos = array();
        $comLinha = array_values(array_filter($ids, static fn (string $id): bool => isset($antes[$id])));
        if ($comLinha !== array()) {
            $passos[] = "UPDATE D022A SET D022A_Flag_Ativo = '" . $ativo . "' WHERE D022A_D022_Id IN (" . implode(', ', $comLinha) . ')';
        }
        if ($ativo === 'N') {
            foreach (array_diff($ids, $comLinha) as $id) {
                $passos[] = "INSERT INTO D022A (D022A_D022_Id, D022A_Flag_Ativo) VALUES (" . $id . ", 'N')";
            }
        }
        if ($passos === array()) {
            return array('ok' => true, 'chave' => '');
        }

        $banco->iniciar();
        $novos = array();
        foreach ($passos as $sql) {
            $resultado = $banco->executar($sql);
            if ($resultado === false) {
                $banco->desfazer();
                return array('ok' => false, 'geral' => self::FALHA);
            }
            if (str_starts_with($sql, 'INSERT')) {
                $novos[] = array($resultado, $sql);
            }
        }
        $banco->confirmar();

        // Como a gravação do formulário: a T162 é MyISAM, e só o que foi gravado é auditado.
        foreach ($comLinha as $id) {
            $alterados = Auditoria::alterados($antes[$id], array('D022A_Flag_Ativo' => $ativo) + $antes[$id]);
            if ($alterados !== array()) {
                self::auditar($contexto, 'U', (string) $antes[$id]['D022A_Id'], $alterados, $passos[0]);
            }
        }
        foreach ($novos as [$novoId, $sql]) {
            self::auditar($contexto, 'I', (string) $novoId, array('D022A_Flag_Ativo' => array(null, 'N')), $sql);
        }
        return array('ok' => true, 'chave' => '');
    }

    private static function auditar(Contexto $contexto, string $acao, string $id, array $alterados, string $sql): void
    {
        $auditoria = Auditoria::sql($acao, 'D022A', $id, $alterados, $sql, $contexto->usuario, $contexto->ip);
        if ($auditoria !== '') {
            $contexto->banco?->executar($auditoria);
        }
    }
}
