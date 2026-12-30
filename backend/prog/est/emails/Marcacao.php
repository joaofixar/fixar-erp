<?php

namespace Fx\Prog\Est\Emails;

use Fx\Dominio\Email\Estrutura;
use Fx\Framework\Contexto;
use Fx\Framework\Servico\Gravacao;
use Fx\Framework\Servico\Json;

/**
 * Marcar como lida ou não lida e mandar para a lixeira, nas mensagens selecionadas dos dois históricos
 * (marcaSelecionadosComoLidos e marcaSelecionadosComoNaoLidos, src/hardness3/prog/etc/etc006/grid_func-ajax.php:212-222;
 * excluirMarcados, sistema/comunicacaoEmail.php:665-671).
 */
final class Marcacao
{
    /** Comando => o que grava na T139 e na fx_email_envio. */
    private const GRAVA = array(
        'lidas' => array('T139_Flag_Lido = 1', 'lido = 1'),
        'naolidas' => array('T139_Flag_Lido = 0', 'lido = 0'),
        'lixeira' => array('T139_Flag_Excluir = 1', 'lixeira = 1'),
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
        if ($antigas !== array()) {
            $passos[] = array("UPDATE T139 SET {$gravaT139} WHERE T139_C007_Id = ? AND T139_Id IN (" . $marcas($antigas) . ')', $daT139);
            if ($nome === 'lixeira') {
                // O Hardness apaga a T139 da lixeira depois de 2 dias (scripts/crontab/scripts-emails.php:9-26): sem isto o par voltaria aos enviados.
                $passos[] = array('UPDATE fx_email_envio e JOIN T139 g ON ' . Grade::PAR_NA_T139 . ' SET e.lixeira = 1 WHERE g.T139_C007_Id = ? AND g.T139_Id IN (' . $marcas($antigas) . ')', $daT139);
            }
        }
        if ($envios !== array()) {
            $passos[] = array("UPDATE fx_email_envio SET {$gravaFramework} WHERE usuario = ? AND id IN (" . $marcas($envios) . ')', $doFramework);
        }
        if (!$banco->iniciar()) {
            return self::recusa(self::FALHA);
        }
        foreach ($passos as [$sql, $valores]) {
            if ($banco->executar($sql, $valores) === false) {
                $banco->desfazer();
                return self::recusa(self::FALHA);
            }
        }
        return $banco->confirmar() ? array('ok' => true) : self::recusa(self::FALHA);
    }

    private static function recusa(string $frase): array
    {
        return array('ok' => false, 'geral' => $frase);
    }
}
