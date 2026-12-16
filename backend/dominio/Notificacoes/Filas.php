<?php

namespace Fx\Dominio\Notificacoes;

use Fx\Framework\Banco\Conexao;
use Fx\Framework\Contexto;
use Fx\Prog\Fin\Analisecredito\Credito;
use Fx\Prog\Est\Expedicao\Transmissao;
use Fx\Prog\Ven\Crm\Analise;

/**
 * As filas do fluxo de vendas no sino (docs/adr/0060): cada documento que está numa fila vira uma
 * notificação para quem tem a permissão dela. Quando alguém trata o documento (ele sai da fila),
 * a notificação some da caixa de todos, para duas pessoas não trabalharem no mesmo pedido.
 *
 * Não há marca no documento: a fila é a própria consulta da tela (Credito::naFila,
 * Analise::naFila, os status da Expedição). Por isso cada pessoa sincroniza a própria caixa na
 * sonda do sino, no máximo a cada INTERVALO segundos.
 */
final class Filas
{
    public const INTERVALO = 20;
    /** O teto de documentos por fila: uma fila maior que isso já não é aviso, é a tela. */
    public const LIMITE = 300;

    /** Sincroniza as filas da sessão. Devolve quantas notificações entraram. */
    public static function sincronizar(Contexto $contexto): int
    {
        $banco = $contexto->banco;
        if ($banco === null || $contexto->usuario <= 0 || $contexto->empresa <= 0) {
            return 0;
        }
        $relogio = 'fila:' . $contexto->usuario . ':' . $contexto->empresa;
        $recente = Estrutura::consultar(
            $banco,
            'SELECT rodou_em > NOW() - INTERVAL ? SECOND AS recente FROM fx_notificacao_vigia WHERE nome = ?',
            array((string) self::INTERVALO, $relogio),
        );
        if ($recente === false || (string) ($recente[0]['recente'] ?? '0') === '1') {
            return 0;
        }
        // Na primeira vez da pessoa, o que já estava na fila entra como lido (como a Vigia): o sino
        // não amanhece com 300 avisos, e a fila inteira segue no painel, em Todas.
        $primeira = !isset($recente[0]);
        $banco->executar(
            'INSERT INTO fx_notificacao_vigia (nome, rodou_em) VALUES (?, NOW()) ON DUPLICATE KEY UPDATE rodou_em = NOW()',
            array($relogio),
        );
        $consultas = self::consultas($contexto);
        // Uma leitura só da caixa para as cinco filas: quem não tem fila nenhuma paga uma consulta.
        $tipos = implode(', ', array_map(static fn (string $tipo): string => "'" . $tipo . "'", array_keys($consultas)));
        $naCaixa = $banco->consultar(
            'SELECT id, tipo, numero FROM fx_notificacao WHERE usuario = ? AND empresa = ? AND tipo IN (' . $tipos . ')',
            array((string) $contexto->usuario, (string) $contexto->empresa),
        );
        if (!is_array($naCaixa)) {
            return 0;
        }
        $porTipo = array();
        foreach ($naCaixa as $linha) {
            $porTipo[(string) $linha['tipo']][] = $linha;
        }
        $entraram = 0;
        foreach ($consultas as $tipo => $sql) {
            if ($sql === null && !isset($porTipo[$tipo])) {
                continue;
            }
            $entraram += self::umaFila($contexto, $banco, $tipo, $sql, $porTipo[$tipo] ?? array(), $primeira);
        }
        return $entraram;
    }

    /**
     * A consulta de cada fila: o SQL que lista os documentos, com id, cliente, total e vendedor.
     * Fila sem a permissão fica com null: a caixa perde o que tinha dela.
     *
     * @return array<string, string|null>
     */
    public static function consultas(Contexto $contexto): array
    {
        $pode = static fn (string $tipo): bool => Tipos::paraQuemPode($tipo, $contexto->pode(...));
        $empresa = (int) $contexto->empresa;
        $pedido = static fn (string $onde, string $juntar = ''): string => 'SELECT T005_Id AS id, T005_Valor_Total AS total,'
            . " COALESCE(NULLIF(D024_Nome_Fantasia, ''), D024_Nome_Empresa, '') AS cliente,"
            . " IFNULL(Vendedor.C007_Primeiro_Nome, '') AS vendedor"
            . ' FROM T005 LEFT JOIN D024 ON D024_Id = T005_D024_Id'
            . ' LEFT JOIN C007 AS Vendedor ON Vendedor.C007_Id = T005_C007_Id_Vendedor_Interno'
            . ($juntar === '' ? '' : ' ' . $juntar)
            . ' WHERE ' . $onde
            . ' AND (T005_T005_Id_Agrupado <= 0 OR T005_T005_Id_Agrupado IS NULL)'
            . ' ORDER BY T005_Id DESC LIMIT ' . self::LIMITE;
        return array(
            // FIN007/liberarCredito (NOTIFICACOES.php:644): o pedido em Aguardar não avisa de novo.
            Tipos::FILA_CREDITO => $pode(Tipos::FILA_CREDITO)
                ? $pedido(Credito::naFila($contexto) . ' AND IFNULL(T005_Flag_Aguardar_Liberacao, 0) != 1') : null,
            Tipos::FILA_ORCAMENTO => $pode(Tipos::FILA_ORCAMENTO)
                ? 'SELECT T003_Id AS id, T003_Valor_Total AS total,'
                    . " COALESCE(NULLIF(D024_Nome_Fantasia, ''), D024_Nome_Empresa, '') AS cliente,"
                    . " IFNULL(Vendedor.C007_Primeiro_Nome, '') AS vendedor"
                    . ' FROM T003 LEFT JOIN D024 ON D024_Id = T003_D024_Id'
                    . ' LEFT JOIN C007 AS Vendedor ON Vendedor.C007_Id = T003_C007_Id_Vendedor_Interno'
                    // NOTIFICACOES.php:694 olha só os últimos 6 meses.
                    . ' WHERE ' . Analise::naFila($contexto, Analise::ORCAMENTO)
                    . ' AND T003_Data_Emissao >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)'
                    . ' ORDER BY T003_Id DESC LIMIT ' . self::LIMITE
                : null,
            Tipos::FILA_PEDIDO => $pode(Tipos::FILA_PEDIDO) ? $pedido(Analise::naFila($contexto, Analise::PEDIDO)) : null,
            Tipos::FILA_EMITIR => $pode(Tipos::FILA_EMITIR)
                ? $pedido('T005_C004_Id = ' . $empresa . " AND T005_Flag_Status = '3'") : null,
            // A aba Aguardando coleta da Expedição (Grade::daEtapa): sem nota, ou com a nota autorizada.
            Tipos::FILA_COLETA => $pode(Tipos::FILA_COLETA)
                ? $pedido('T005_C004_Id = ' . $empresa . " AND T005_Flag_Status = '4'"
                    . ' AND (T007_Id IS NULL OR ' . Transmissao::autorizada() . ')', Transmissao::juntarNota())
                : null,
        );
    }

    /**
     * Uma fila: entra o que chegou, sai o que alguém tratou.
     *
     * @param list<array<string, mixed>> $naCaixa as notificações desta fila que a pessoa já tem
     */
    private static function umaFila(Contexto $contexto, Conexao $banco, string $tipo, ?string $sql, array $naCaixa, bool $primeira): int
    {
        $naFila = array();
        if ($sql !== null) {
            $linhas = $banco->consultar($sql);
            if (!is_array($linhas)) {
                // A fila não respondeu: não apaga nada da caixa por engano.
                return 0;
            }
            foreach ($linhas as $linha) {
                $naFila[(string) $linha['id']] = $linha;
            }
        }
        $jaTem = array();
        $sair = array();
        foreach ($naCaixa as $linha) {
            $numero = (string) $linha['numero'];
            if (isset($naFila[$numero]) && !isset($jaTem[$numero])) {
                $jaTem[$numero] = true;
            } else {
                $sair[] = (int) $linha['id'];
            }
        }
        if ($sair !== array()) {
            $banco->executar(
                'DELETE FROM fx_notificacao WHERE usuario = ' . (int) $contexto->usuario
                    . ' AND id IN (' . implode(', ', $sair) . ')',
            );
        }
        $entraram = 0;
        foreach (array_reverse($naFila, true) as $numero => $linha) {
            if (isset($jaTem[$numero])) {
                continue;
            }
            if (Caixa::enviar($banco, self::aviso($tipo, (string) $numero, $linha) + array(
                'empresa' => (int) $contexto->empresa,
                'usuario' => (int) $contexto->usuario,
                'lida' => $primeira,
            ))) {
                $entraram++;
            }
        }
        return $entraram;
    }

    /**
     * @param array<string, mixed> $linha
     * @return array{tipo: string, titulo: string, detalhe: string, documento: string, numero: string, acoes: list<array<string, mixed>>}
     */
    private static function aviso(string $tipo, string $numero, array $linha): array
    {
        $detalhe = Vigia::juntar(array(
            (string) ($linha['cliente'] ?? ''),
            Vigia::reais($linha['total'] ?? 0),
            trim((string) ($linha['vendedor'] ?? '')) === '' ? '' : 'vendedor ' . trim((string) $linha['vendedor']),
        ));
        [$titulo, $ir, $documento] = match ($tipo) {
            Tipos::FILA_CREDITO => array('Pedido ' . $numero . ' entrou na análise de crédito', 'ACR ' . $numero, 'pedido'),
            Tipos::FILA_ORCAMENTO => array('Orçamento ' . $numero . ' aguardando aprovação', 'AOR ' . $numero, 'orcamento'),
            Tipos::FILA_PEDIDO => array('Pedido ' . $numero . ' aguardando aprovação', 'APE ' . $numero, 'pedido'),
            Tipos::FILA_EMITIR => array('Pedido ' . $numero . ' pronto para emitir NF-e', 'EMI ' . $numero, 'pedido'),
            default => array('Pedido ' . $numero . ' aguardando coleta', 'COL ' . $numero, 'pedido'),
        };
        return array(
            'tipo' => $tipo,
            'titulo' => $titulo,
            'detalhe' => $detalhe,
            'documento' => $documento,
            'numero' => $numero,
            'acoes' => array(Vigia::abrir('Abrir na fila', $ir)),
        );
    }
}
