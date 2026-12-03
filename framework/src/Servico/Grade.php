<?php

namespace Fx\Framework\Servico;

use Fx\Framework\Consulta;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Html\Fragmento;
use Fx\Framework\Pedido;
use Fx\Framework\Tela as Motor;
use Fx\Framework\Tela\Base;

/**
 * Abre a grade de uma tela: filtro (lembrado por usuário em json), página de 20 e o HTML.
 */
final class Grade
{
    private const TAMANHO = 20;

    public static function abrir(Base $tela, Definicao $definicao, Contexto $contexto, string $query, string $divId, string $arquivoFiltro): string
    {
        $pagina = (int) Consulta::valor($query, 'pagina');
        $pedido = new Pedido(
            $tela->rota(),
            self::filtro($query, $definicao, $arquivoFiltro),
            pagina: $pagina > 0 ? $pagina : 1,
            tamanho: self::TAMANHO,
            divId: $divId !== '' ? $divId : 'fx-' . basename($tela->rota()),
        );
        $resposta = Motor::abrir($contexto, $definicao, $pedido);
        return Fragmento::grade($definicao, $resposta, $pedido);
    }

    private static function filtro(string $query, Definicao $definicao, string $arquivo): array
    {
        if (Consulta::valor($query, 'limpar') === '1') {
            if ($arquivo !== '' && is_file($arquivo)) {
                unlink($arquivo);
            }
            return array();
        }
        if (Consulta::veioFiltro($query, $definicao->filtros)) {
            $filtro = Consulta::filtro($query, $definicao->filtros);
            self::gravar($arquivo, $filtro);
            return $filtro;
        }
        return self::lembrado($arquivo, $definicao->filtros);
    }

    private static function lembrado(string $arquivo, array $definidos): array
    {
        if ($arquivo === '' || !is_file($arquivo)) {
            return array();
        }
        $texto = file_get_contents($arquivo);
        // O gridFiltro do Hardness é serializado: só o json do fx é lido.
        if (!is_string($texto) || !str_starts_with(ltrim($texto), '{')) {
            return array();
        }
        $dados = json_decode($texto, true);
        $filtro = array();
        foreach (is_array($dados) ? $dados : array() as $nome => $valor) {
            if (isset($definidos[(string) $nome])) {
                $filtro[(string) $nome] = $valor;
            }
        }
        return $filtro;
    }

    private static function gravar(string $arquivo, array $filtro): void
    {
        if ($arquivo === '') {
            return;
        }
        $diretorio = dirname($arquivo);
        if (!is_dir($diretorio) && !mkdir($diretorio, 0777, true) && !is_dir($diretorio)) {
            return;
        }
        file_put_contents($arquivo, json_encode($filtro, JSON_UNESCAPED_UNICODE));
    }
}
