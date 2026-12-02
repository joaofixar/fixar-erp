<?php

namespace Fx\Framework\Rota;

use Fx\Framework\Contexto;
use Fx\Framework\Html\Fragmento;
use Fx\Framework\Leitor\Certificado as LeitorCertificado;
use Fx\Framework\Pedido;
use Fx\Framework\Tela;

final class Certificado
{
    public static function atender(bool $temEmpresa, ?string $raiz = null): array
    {
        if (!$temEmpresa) {
            return array('status' => 302, 'destino' => '/login', 'corpo' => '');
        }
        $definicao = LeitorCertificado::grade($raiz);
        $pedido = new Pedido('cad/cad007/grid/cad007grid01', tamanho: 20, divId: 'fx-cad007');
        $resposta = Tela::abrir(new Contexto(), $definicao, $pedido);
        return array(
            'status' => 200,
            'destino' => '',
            'corpo' => Fragmento::grade($definicao, $resposta, $pedido),
        );
    }
}
