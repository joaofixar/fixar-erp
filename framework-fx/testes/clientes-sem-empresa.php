<?php

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';

use Fx\Framework\Banco\Conexao;
use Fx\Framework\Rota\Tela as Rota;

final class BancoSemEmpresa implements Conexao
{
    public array $consultas = array();

    public function consultar(string $sql): array|false
    {
        $this->consultas[] = $sql;
        return array();
    }

    public function executar(string $sql): string|false
    {
        return false;
    }

    public function erro(): string
    {
        return '';
    }

    public function iniciar(): bool
    {
        return true;
    }

    public function confirmar(): bool
    {
        return true;
    }

    public function desfazer(): bool
    {
        return true;
    }
}

$banco = new BancoSemEmpresa();
Rota::atender(true, null, $banco, '', '', modulo: 'cad', tela: 'cad001', hardness: array('empresaAtual' => 3));
$sql = implode("\n", $banco->consultas);
if ($sql === '' || str_contains($sql, 'D024_C004_Id,0')) {
    fwrite(STDERR, "FALHOU: sem separarClientePorEmpresa a grade nao filtra a empresa\n");
    exit(1);
}
echo "ok\n";
