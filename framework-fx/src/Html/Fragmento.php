<?php

namespace Fx\Framework\Html;

use Fx\Framework\Definicao;
use Fx\Framework\Pedido;
use Fx\Framework\Resposta;

/**
 * Porta de entrada do HTML do fx: a grade, o formulário e os comandos moram em Grade, Formulario e Comandos;
 * o JavaScript, em Script.
 */
final class Fragmento
{
    public static function grade(Definicao $definicao, Resposta $resposta, Pedido $pedido): string
    {
        return Grade::html($definicao, $resposta, $pedido);
    }

    /** Com $edicao, o formulário; sem, o resultado da gravação (os comandos). */
    public static function formulario(Resposta $resposta, Pedido $pedido, bool $edicao = false): string
    {
        return $edicao ? Formulario::html($resposta, $pedido) : Comandos::html($resposta->comandos, $pedido);
    }

    public static function comandos(array $comandos, Pedido $pedido): string
    {
        return Comandos::html($comandos, $pedido);
    }
}
