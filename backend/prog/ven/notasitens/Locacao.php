<?php

namespace Fx\Prog\Ven\Notasitens;

use Fx\Dominio\Fiscal\ItensDaNota;
use Fx\Framework\Contexto;
use Fx\Framework\Literal;
use Fx\Prog\Ven\Crm\Apoio;
use Fx\Prog\Ven\Notas\Regras as DaNota;
use Fx\Prog\Ven\Notas\Tela as Notas;

/**
 * A locação de onde o item sai ou para onde volta (T008_T066_Id, VEN003 grid.php:1048). O produto de uma
 * locação só já vem com ela; os outros precisam desta escolha para a nota finalizar.
 */
final class Locacao
{
    public const NOME = 'locacao';

    public static function declaracao(): array
    {
        return array('nome' => self::NOME, 'rotulo' => 'Escolher locação', 'onde' => 'selecao', 'permissao' => Notas::PERMISSAO,
            'campos' => array(array('id' => 'locacao', 'rotulo' => 'Locação', 'tipo' => 'texto', 'obrigatorio' => true)));
    }

    /** @param list<string> $itens já conferidos como da empresa (Servico\Json) */
    public static function executar(Contexto $contexto, array $itens, string $local): array
    {
        $banco = $contexto->banco;
        $ids = implode(', ', array_filter($itens, 'ctype_digit'));
        if ($banco === null || $ids === '' || $local === '') {
            return array('ok' => false, 'geral' => $local === '' ? 'Informe a locação.' : ItensDaNota::FALHA);
        }
        $linhas = $banco->consultar(
            'SELECT T008_Id, T008_T007_Id, T008_T006_Id, T008_Codigo_Produto, SUM(D004_Local = ?) AS Locacoes, MAX(IF(D004_Local = ?, T066_Id, NULL)) AS Escolhida,'
            . ' MAX(IF(D004_Local = ?, T066_D004_Id, NULL)) AS Local, GROUP_CONCAT(D004_Local ORDER BY D004_Local SEPARATOR \', \') AS Todas'
            . ' FROM T008 LEFT JOIN T066 ON T066_D009_Id = T008_D009_Id LEFT JOIN D004 ON D004_Id = T066_D004_Id WHERE T008_Id IN (' . $ids . ') GROUP BY T008_Id',
            array($local, $local, $local)
        );
        if (!is_array($linhas) || $linhas === array()) {
            return array('ok' => false, 'geral' => ItensDaNota::FALHA);
        }
        $passos = array();
        foreach (array_unique(array_column($linhas, 'T008_T007_Id')) as $nota) {
            $passos[] = DaNota::aindaAberta((string) $nota);
            $trava = DaNota::trava($contexto, (string) $nota, true);
            if ($trava !== null) {
                return array('ok' => false, 'geral' => $trava);
            }
        }
        foreach ($linhas as $l) {
            if ((int) $l['T008_T006_Id'] > 0) {
                return array('ok' => false, 'geral' => 'O item ' . $l['T008_Codigo_Produto'] . ' veio do pedido: a locação é a da separação.');
            }
            if ((int) $l['Locacoes'] !== 1) {
                return array('ok' => false, 'geral' => 'O produto ' . $l['T008_Codigo_Produto'] . ((int) $l['Locacoes'] > 1 ? ' tem mais de uma locação ' : ' não tem a locação ') . $local . '.'
                    . (trim((string) ($l['Todas'] ?? '')) === '' ? '' : ' Ele tem: ' . $l['Todas'] . '.'));
            }
            $passos[] = 'UPDATE T008 SET T008_T066_Id = ' . Literal::texto((string) $l['Escolhida']) . ', T008_D004_Id = ' . (int) ($l['Local'] ?? 0)
                . ' WHERE T008_Id = ' . Literal::texto((string) $l['T008_Id']);
        }
        return Apoio::gravar($banco, $passos)[1] === null
            ? array('ok' => false, 'geral' => ItensDaNota::FALHA)
            : array('ok' => true, 'mensagem' => 'Locação gravada.');
    }
}
