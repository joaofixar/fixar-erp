<?php

namespace Fx\Framework\Banco;

/** O banco interrompeu a consulta que passou do tempo limite da tela (Tela\Base::tempoLimite). */
final class TempoEsgotado extends \RuntimeException
{
}
