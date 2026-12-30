<?php

namespace Fx\Prog\Est\Emails;

use Fx\Dominio\Email\Estrutura;
use Fx\Framework\Banco\Conexao;
use Fx\Framework\Contexto;
use Fx\Framework\Servico\Gravacao;
use Fx\Framework\Servico\Json;

/**
 * Marcar como lida ou não lida, mandar para a lixeira e restaurar, nas mensagens selecionadas dos dois históricos
 * (marcaSelecionadosComoLidos e marcaSelecionadosComoNaoLidos, src/hardness3/prog/etc/etc006/grid_func-ajax.php:212-222;
 * excluirMarcados, sistema/comunicacaoEmail.php:665-671), e apagar o spam.
 */
final class Marcacao
{
    /** Comando => o que grava na T139 e na fx_email_envio. */
    private const GRAVA = array(
        'lidas' => array('T139_Flag_Lido = 1', 'lido = 1'),
        'naolidas' => array('T139_Flag_Lido = 0', 'lido = 0'),
        'lixeira' => array('T139_Flag_Excluir = 1', 'lixeira = 1'),
        'restaurar' => array('T139_Flag_Excluir = 0', 'lixeira = 0'),
    );
    private const FALHA = 'Não foi possível gravar a marcação dos e-mails.';

    /** null se o comando não é daqui. */
    public static function aplicar(Contexto $contexto, string $nome, mixed $chaves): ?array
    {
        if (!isset(self::GRAVA[$nome])) {
            return null;
        }
        if (!is_array($chaves) || $chaves === array()) {
            return self::recusa(Json::SEM_SELECAO);
        }
        $antigas = array();
        $envios = array();
        foreach ($chaves as $chave) {
            if (!is_string($chave) || preg_match('/^-?[1-9]\d*$/D', $chave) !== 1) {
                return self::recusa(Gravacao::FORA_DA_TELA);
            }
            if ($chave[0] === '-') {
                $envios[substr($chave, 1)] = substr($chave, 1);
            } else {
                $antigas[$chave] = $chave;
            }
        }
        $banco = $contexto->banco;
        if ($banco === null) {
            return self::recusa(self::FALHA);
        }
        $marcas = static fn (array $ids): string => implode(', ', array_fill(0, count($ids), '?'));
        $daT139 = array($contexto->usuario, ...array_values($antigas));
        $doFramework = array($contexto->usuario, ...array_values($envios));
        // Conferido aqui, e não só pelo motor: ele não confere o comando que chega sem a aba da lista.
        $achadas = $antigas === array() ? array() : $banco->consultar('SELECT T139_Id FROM T139 WHERE T139_C007_Id = ? AND T139_Id IN (' . $marcas($antigas) . ')', $daT139);
        // Ler a lixeira completa a tabela antiga antes da transação: o ALTER a encerraria no meio.
        $achados = Estrutura::consultar(
            $banco,
            'SELECT id, lixeira FROM fx_email_envio WHERE usuario = ? AND enviado = 1 AND id IN (' . ($envios === array() ? '0' : $marcas($envios)) . ')',
            $doFramework
        );
        if ($achadas === false || $achados === false) {
            return self::recusa(self::FALHA);
        }
        if (count($achadas) !== count($antigas) || ($envios !== array() && count($achados) !== count($envios))) {
            return self::recusa(Gravacao::FORA_DA_TELA);
        }
        [$gravaT139, $gravaFramework] = self::GRAVA[$nome];
        $passos = array();
        if ($antigas !== array() && str_starts_with($gravaFramework, 'lixeira')) {
            // O Hardness apaga a T139 da lixeira depois de 2 dias (scripts/crontab/scripts-emails.php:9-26): sem isto o par apareceria do lado errado.
            $passos[] = array('UPDATE fx_email_envio e JOIN T139 g ON ' . Grade::PAR_NA_T139 . " SET e.{$gravaFramework} WHERE g.T139_C007_Id = ? AND g.T139_Id IN (" . $marcas($antigas) . ')', $daT139);
        }
        if ($envios !== array()) {
            $passos[] = array("UPDATE fx_email_envio SET {$gravaFramework} WHERE usuario = ? AND id IN (" . $marcas($envios) . ')', $doFramework);
        }
        if ($antigas !== array()) {
            // Por último: a T139 é MyISAM e não volta no ROLLBACK.
            $passos[] = array("UPDATE T139 SET {$gravaT139} WHERE T139_C007_Id = ? AND T139_Id IN (" . $marcas($antigas) . ')', $daT139);
        }
        return self::gravar($banco, $passos);
    }

    /**
     * Apaga de vez o spam marcado, com a agenda dele e a tarefa que fica sem agenda (excluirSpamsMarcados,
     * comunicacaoEmail.php:673-699). No servidor de e-mail a mensagem fica, como no Hardness.
     */
    public static function apagarSpam(Contexto $contexto, mixed $chaves): array
    {
        if (!is_array($chaves) || $chaves === array()) {
            return self::recusa(Json::SEM_SELECAO);
        }
        $ids = array_values(array_unique(array_filter($chaves, static fn (mixed $chave): bool => is_string($chave) && preg_match('/^[1-9]\d*$/D', $chave) === 1)));
        if (count($ids) !== count($chaves)) {
            return self::recusa(Gravacao::FORA_DA_TELA);
        }
        $banco = $contexto->banco;
        $marcas = implode(', ', array_fill(0, count($ids), '?'));
        $onde = "T139_C007_Id = ? AND T139_Pasta = 'E' AND T139_Flag_Spam = 'S' AND T139_Flag_Excluir = 0 AND T139_Id IN ({$marcas})";
        $achadas = $banco?->consultar('SELECT T139_Id FROM T139 WHERE ' . $onde, array($contexto->usuario, ...$ids));
        $tarefas = $banco?->consultar("SELECT DISTINCT D085_T259_Id FROM D085 WHERE D085_T139_Id IN ({$marcas}) AND D085_T259_Id > 0", $ids);
        if (!is_array($achadas) || !is_array($tarefas)) {
            return self::recusa(self::FALHA);
        }
        if (count($achadas) !== count($ids)) {
            return self::recusa(Gravacao::FORA_DA_TELA);
        }
        $passos = array(array("DELETE FROM D085 WHERE D085_T139_Id IN ({$marcas})", $ids));
        if ($tarefas !== array()) {
            $passos[] = array('DELETE FROM T259 WHERE T259_Id IN (' . implode(', ', array_fill(0, count($tarefas), '?'))
                . ') AND NOT EXISTS (SELECT 1 FROM D085 WHERE D085_T259_Id = T259_Id)', array_column($tarefas, 'D085_T259_Id'));
        }
        // Por último, como na marcação.
        $passos[] = array('DELETE FROM T139 WHERE ' . $onde, array($contexto->usuario, ...$ids));
        return self::gravar($banco, $passos);
    }

    /** @param list<array{0: string, 1: list<mixed>}> $passos */
    private static function gravar(Conexao $banco, array $passos): array
    {
        if (!$banco->iniciar()) {
            return self::recusa(self::FALHA);
        }
        foreach ($passos as [$sql, $valores]) {
            if ($banco->executar($sql, $valores) === false) {
                $banco->desfazer();
                return self::recusa(self::FALHA);
            }
        }
        return $banco->confirmar() ? array('ok' => true, 'chave' => '') : self::recusa(self::FALHA);
    }

    private static function recusa(string $frase): array
    {
        return array('ok' => false, 'geral' => $frase);
    }
}
