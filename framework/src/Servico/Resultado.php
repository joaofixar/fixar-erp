<?php

namespace Fx\Framework\Servico;

use Fx\Framework\Definicao;
use Fx\Framework\Pedido;

/**
 * O que Gravacao::executar() apurou, antes de alguém desenhar: o formulário com as opções resolvidas,
 * o pedido com os valores (lidos da base ou enviados), os erros e, se gravou, o id e os comandos.
 */
final class Resultado
{
    public function __construct(
        public Definicao $definicao,
        public Pedido $pedido,
        /** @var array<string, string> campo => mensagem; chave com "_" na frente não é de um campo só */
        public array $erros = array(),
        public bool $gravou = false,
        public array $comandos = array(),
        public string $id = '',
    ) {
    }
}
