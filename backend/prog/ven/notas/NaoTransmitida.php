<?php

namespace Fx\Prog\Ven\Notas;

use Fx\Dominio\Fiscal\EstornoDaFinalizacao;
use Fx\Dominio\Fiscal\FinalizacaoDaNota;
use Fx\Dominio\Fiscal\Nfe\Autorizacao;
use Fx\Dominio\Fiscal\Nfe\Danfe;
use Fx\Dominio\Fiscal\NumeracaoDaNota;
use Fx\Framework\Contexto;
use Fx\Framework\Json\Desenho;
use Fx\Prog\Est\Expedicao\Transmissao;

/**
 * Os comandos da nota que a Sefaz ainda não autorizou (ven003/content.php:206-250): transmitir, pré-visualizar,
 * habilitar a edição da finalizada (form_func-ajax.php:1263) e excluir (ven003excluirNota, VEN003.php:17477).
 */
final class NaoTransmitida
{
    public const TRANSMITIR = 'transmitir';
    public const PREVISUALIZAR = 'previsualizar';
    public const HABILITAR = 'habilitar';
    public const EXCLUIR = 'excluir';
    public const COMANDOS = array(self::TRANSMITIR, self::PREVISUALIZAR, self::HABILITAR, self::EXCLUIR);
    /** C029 "Alterar nota fiscal finalizada". */
    public const PERMISSAO_HABILITAR = 214;

    public static function comandos(Contexto $contexto, string $nota): array
    {
        $n = Regras::nota($contexto, $nota);
        $motivo = static fn (string $nome): ?string => is_string($n) ? $n : self::recusa($nome, $n);
        return array(
            array('nome' => self::TRANSMITIR, 'rotulo' => 'Transmitir', 'permissao' => Tela::PERMISSAO, 'motivo' => $motivo(self::TRANSMITIR),
                'descricao' => 'Manda a NF-e finalizada para a Sefaz. O retorno aparece no alto da ficha.'),
            array('nome' => self::PREVISUALIZAR, 'rotulo' => 'Pré-visualizar', 'permissao' => Tela::PERMISSAO, 'arquivo' => true, 'leitura' => true, 'motivo' => $motivo(self::PREVISUALIZAR),
                'descricao' => 'O DANFE como vai sair, sem valor fiscal.'),
            array('nome' => self::HABILITAR, 'rotulo' => 'Habilitar edição', 'permissao' => self::PERMISSAO_HABILITAR, 'motivo' => $motivo(self::HABILITAR),
                'descricao' => 'Abre a nota finalizada para corrigir: desfaz o estoque e os títulos, e a nota se finaliza de novo.'),
            array('nome' => self::EXCLUIR, 'rotulo' => 'Excluir', 'permissao' => Tela::PERMISSAO, 'perigo' => true, 'motivo' => $motivo(self::EXCLUIR),
                'descricao' => 'Apaga a nota ainda não transmitida, com os itens e as parcelas.'),
        );
    }

    public static function executar(string $nome, Contexto $contexto, string $nota, bool $confirmado): array
    {
        // A rota confere a permissão dos comandos da lista; a dos comandos da ficha é de quem executa.
        if ($nome === self::HABILITAR && !$contexto->pode(self::PERMISSAO_HABILITAR)) {
            return self::fim(Desenho::SEM_PERMISSAO_DO_COMANDO, array());
        }
        $n = Regras::nota($contexto, $nota);
        $motivo = is_string($n) ? $n : self::recusa($nome, $n);
        if ($motivo !== null || is_string($n) || $contexto->banco === null) {
            return self::fim($motivo ?? Acoes::FALHA, array());
        }
        if ($nome === self::TRANSMITIR) {
            return self::fim(Transmissao::enfileirar($contexto, $nota), array('chave' => $nota, 'mensagem' => 'NF-e ' . $n['T007_Numero_Nota_Fiscal'] . ' enviada para a Sefaz. Clique em Atualizar para ver o retorno.'));
        }
        if ($nome === self::PREVISUALIZAR) {
            $previa = Danfe::previa($contexto->banco, $nota, $contexto->dados);
            return is_string($previa) ? self::fim($previa, array())
                : self::fim(null, array('chave' => $nota, 'arquivo' => array('nome' => $previa['nome'], 'tipo' => 'application/pdf', 'conteudo' => $previa['pdf'])));
        }
        if (!$confirmado) {
            return array('ok' => false, 'confirmar' => $nome === self::HABILITAR
                ? 'Habilitar a edição desta nota? O estoque e os títulos dela são desfeitos até finalizar de novo.'
                : 'Excluir esta nota? Os itens e as parcelas dela saem junto. Não dá para desfazer.');
        }
        $aviso = '';
        // De novo, já com a nota travada: ela pode ter ido à Sefaz depois da primeira leitura.
        $motivo = Finalizacao::comNotaTravada($contexto, $nota, $nome, static function () use ($nome, $contexto, $nota, &$aviso): ?string {
            $n = Regras::nota($contexto, $nota);
            return is_string($n) ? $n : self::recusa($nome, $n) ?? Transmissao::tirarDaFila($contexto, $nota, $n) ?? EstornoDaFinalizacao::desfazer($contexto, $contexto->banco, $nota)
                ?? ($nome === self::HABILITAR ? self::abrir($contexto, $nota) : self::apagar($contexto, $nota, $n, $aviso));
        });
        return self::fim($motivo, $nome === self::HABILITAR ? array('chave' => $nota, 'mensagem' => 'Nota aberta para edição. Finalize de novo antes de transmitir.')
            : array('chave' => '', 'mensagem' => 'Nota excluída.' . $aviso));
    }

    /** @param array<string, mixed> $n a nota de Regras::nota */
    private static function recusa(string $nome, array $n): ?string
    {
        $v = static fn (string $coluna): string => trim((string) ($n[$coluna] ?? ''));
        if ($nome === self::TRANSMITIR) {
            // A chave e o recibo de um envio sem resposta não impedem: transmitir de novo busca o retorno.
            $motivo = Regras::transmitida(array('T007_Chave_Acesso_Nfe' => '', 'T007_Numero_Recibo_Nfe' => '', 'NoPortal' => '0') + $n)
                ?? ($v('T007_Flag_Travar_Nota') !== 'S' || $v('T007_Numero_Nota_Fiscal') === '' ? 'Finalize a nota antes de transmitir.' : Transmissao::recusa($n));
            return $motivo === null ? null : mb_strtoupper(mb_substr($motivo, 0, 1)) . mb_substr($motivo, 1);
        }
        if ($nome === self::PREVISUALIZAR) {
            return $v('T007_Numero_Protocolo_Nfe') === '' ? null : 'Esta NF-e já está autorizada. Use o DANFE da lista.';
        }
        // O Hardness pede para apagar a chave na aba Técnico antes de habilitar; a da nota rejeitada sai aqui.
        $rejeitada = $nome === self::HABILITAR && Autorizacao::rejeitada($n);
        return match (true) {
            $v('T007_Numero_Protocolo_Cancelamento_Nfe') !== '' => 'Esta nota tem protocolo de cancelamento.',
            $v('T007_Protocolo_Inutilizacao') !== '' => 'Esta nota tem protocolo de inutilização.',
            default => Regras::transmitida(($rejeitada ? array('T007_Chave_Acesso_Nfe' => '', 'T007_Numero_Recibo_Nfe' => '') : array()) + $n),
        } ?? match (true) {
            Transmissao::andando($n, 60 * Transmissao::MINUTOS_PARADA) => 'Esta NF-e está na fila da Sefaz. Aguarde o retorno.',
            $nome === self::HABILITAR && !$rejeitada && $v('T007_Flag_Travar_Nota') !== 'S' => 'Esta nota já está aberta para edição.',
            // Aberta, ela não se editaria nem se finalizaria de novo (Regras::trava).
            $nome === self::HABILITAR && in_array($v('T007_Flag_Analise_Credito'), array('1', '2'), true) => 'Esta nota passou pela análise de crédito e não se reabre aqui.',
            // Como no Hardness (content.php:216-223): direto na finalizada, o Excluir passaria por cima da C029 214.
            $nome === self::EXCLUIR && $v('T007_Flag_Travar_Nota') === 'S' => 'Esta nota está finalizada. Habilite a edição antes de excluir.',
            default => null,
        };
    }

    private static function abrir(Contexto $contexto, string $nota): ?string
    {
        return $contexto->banco?->executar("UPDATE T007 SET T007_Flag_Travar_Nota = 'N', T007_Flag_Almoxarifado = 'N', T007_Chave_Acesso_Nfe = '', T007_Numero_Recibo_Nfe = '', T007_Arquivo_XML_Temp = '',"
            . " T007_TX_Resposta_Codigo = 0, T007_TX_Resposta_Extra = '', T007_TX_Flag_Erro = '0' WHERE T007_Id = ?", array($nota)) === false ? FinalizacaoDaNota::FALHA : null;
    }

    /**
     * Parcelas, referências e cartas saem com a nota, pela chave estrangeira. O pedido volta a coletado, como no
     * cancelamento (VEN003.php:17394); o Hardness o deixaria faturado e sem nota.
     */
    private static function apagar(Contexto $contexto, string $nota, array $n, string &$aviso): ?string
    {
        $banco = $contexto->banco;
        $empresa = $banco->consultar('SELECT ' . NumeracaoDaNota::COLUNAS[6] . ' AS UltimoNumero FROM C004 WHERE C004_Id = ?', array($contexto->empresa));
        if (!isset($empresa[0])) {
            return FinalizacaoDaNota::FALHA;
        }
        $numero = (int) $n['T007_Numero_Nota_Fiscal'];
        $pedido = (int) $n['T007_T005_Id'];
        $passos = array(
            array('DELETE T008A FROM T008A JOIN T008 ON T008_Id = T008A_T008_Id WHERE T008_T007_Id = ?', array($nota)),
            array('DELETE FROM T008 WHERE T008_T007_Id = ?', array($nota)),
            array('DELETE FROM T007A WHERE T007A_T007_Id = ?', array($nota)),
            array('DELETE FROM T007 WHERE T007_Id = ?', array($nota)),
        );
        if ($pedido > 0) {
            // O gatilho da T007 acabou de pôr a linha no histórico do pedido, sem a pessoa.
            $passos[] = array("UPDATE T178 SET T178_C007_Id = ? WHERE T178_T005_Id = ? AND T178_Descricao LIKE 'Nota fiscal exclu%' ORDER BY T178_Id DESC LIMIT 1", array($contexto->usuario, $pedido));
            $passos[] = array("UPDATE T005 SET T005_T007_Id = 0, T005_Flag_Status = '3', T005_Nome_Status = T005_Status_Pedido('3', 1), T005_Flag_Situacao = '1', T005_Flag_Almoxarifado = 'S'"
                . ' WHERE T005_Id = ? AND NOT EXISTS (SELECT 1 FROM T007 WHERE T007_T005_Id = ?'
                . " AND IFNULL(T007_Flag_Cancelada, '') <> 'S' AND IFNULL(T007_Flag_Inutilizado, '') <> 'S')", array($pedido, $pedido));
        }
        if ($numero > 0 && $numero === (int) $empresa[0]['UltimoNumero']) {
            $passos[] = array('UPDATE C004 SET ' . NumeracaoDaNota::COLUNAS[6] . ' = ? WHERE C004_Id = ?', array($numero - 1, $contexto->empresa));
        } elseif ($numero > 0) {
            $aviso = ' O número ' . $numero . ' ficou sem nota: inutilize-o na lista, em Inutilizar numeração.';
        }
        foreach ($passos as [$sql, $valores]) {
            if ($banco->executar($sql, $valores) === false) {
                return FinalizacaoDaNota::FALHA;
            }
        }
        return null;
    }

    private static function fim(?string $motivo, array $certo): array
    {
        return $motivo === null ? array('ok' => true) + $certo : array('ok' => false, 'geral' => $motivo);
    }
}
