<?php

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';

use Fx\Framework\Banco\Conexao;
use Fx\Framework\Rota\Tela as Rota;

function falhar($mensagem)
{
    fwrite(STDERR, "FALHOU: {$mensagem}\n");
    exit(1);
}

function exigir($ok, $mensagem)
{
    if (!$ok) {
        falhar($mensagem);
    }
}

final class BancoClientes implements Conexao
{
    public array $consultas = array();
    /** @var list<string> executar e confirmar, na ordem */
    public array $passos = array();

    public function consultar(string $sql): array|false
    {
        $this->consultas[] = $sql;
        if (str_contains($sql, 'COUNT(*)')) {
            return array(array('n' => 2));
        }
        if (str_contains($sql, 'fx_valor') && str_contains($sql, 'FROM D018')) {
            return array(array('fx_valor' => '25', 'fx_texto' => 'SP'), array('fx_valor' => '19', 'fx_texto' => 'RJ'));
        }
        if (str_contains($sql, 'fx_valor') && str_contains($sql, 'FROM D020')) {
            return array(array('fx_valor' => '900', 'fx_texto' => 'SAO PAULO'));
        }
        if (str_contains($sql, 'fx_valor')) {
            return array();
        }
        if (str_starts_with($sql, 'SELECT * FROM D024')) {
            $gravado = $this->passos !== array();
            return array(array('D024_Id' => '15', 'D024_Nome_Empresa' => $gravado ? 'ACME LTDA' : 'ACME', 'D024_Cep' => '01310100'));
        }
        if (str_contains($sql, 'FROM D024 WHERE D024_Id')) {
            return array(array('D024_Nome_Empresa' => 'ACME', 'D024_D018_Id' => '25', 'D024_Observacoes' => 'obs'));
        }
        return array(
            array('D024_Id' => '15', 'D024_Nome_Empresa' => 'ACME', 'D024_Flag_Pre_Cadastro' => 'S'),
            array('D024_Id' => '16', 'D024_Nome_Empresa' => 'BETA', 'D024_Flag_Pre_Cadastro' => 'N'),
        );
    }

    public function executar(string $sql): string|false
    {
        $this->passos[] = $sql;
        return '15';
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
        $this->passos[] = 'COMMIT';
        return true;
    }

    public function desfazer(): bool
    {
        $this->passos[] = 'ROLLBACK';
        return true;
    }
}

$porEmpresa = array(
    'C031' => array('separarClientePorEmpresa' => 'S'),
    'empresaAtual' => 3,
    'usuarioAtual' => 7,
    'c029Ids' => array(1 => true),
    'ip' => '10.0.0.1',
);

exigir(Rota::classe('cad', 'cad001') === 'Fx\Prog\Cad\Cad001\Tela', 'a rota acha prog/cad/cad001');

// Grade.
$banco = new BancoClientes();
$query = 'D024_Nome_Empresa%2C+D024_Nome_Fantasia=acme&D024_Flag_Cliente=S';
$grade = Rota::atender(true, null, $banco, '', $query, modulo: 'cad', tela: 'cad001', hardness: $porEmpresa);
exigir($grade['status'] === 200, 'clientes responde 200');
exigir(str_contains($grade['corpo'], 'Razão Social'), 'a grade usa as colunas do cad001');
exigir(substr_count($grade['corpo'], '<th ') === 8, 'a grade mostra so as oito colunas simples');
exigir(!str_contains($grade['corpo'], 'ABC(V)'), 'a curva abc fica fora');
exigir(str_contains($grade['corpo'], '<select name="D024_Flag_Cliente" class='), 'o filtro cliente vira select');
exigir(str_contains($grade['corpo'], 'id="D024_Id-15" class="linhaVermelho"'), 'pre-cadastro fica vermelho');
exigir(!str_contains($grade['corpo'], 'id="D024_Id-16" class'), 'cadastro normal fica sem cor');
$select = '';
foreach ($banco->consultas as $sql) {
    if (str_contains($sql, 'LIMIT 0, 20')) {
        $select = $sql;
    }
}
exigir($select !== '', 'a grade pagina de 20 em 20');
exigir(!str_contains($select, '--'), 'os comentarios do extra saem: ' . $select);
exigir(
    str_contains($select, "(D024_Nome_Empresa LIKE '%acme%' OR D024_Nome_Fantasia LIKE '%acme%')"),
    'o filtro cliente cobre razao e fantasia: ' . $select
);
exigir(str_contains($select, "D024_Flag_Cliente = 'S'"), 'cliente? filtra por igualdade');
exigir(str_contains($select, "IFNULL(D024_C004_Id,0) = '3'"), 'o legado separa o cliente pela empresa do $g: ' . $select);
exigir(preg_match('/D024_Flag_Cliente = \'S\'\s+GROUP BY D024_Id/', $select) === 1, 'o filtro entra antes do group by');

// O grid.php do cad001 declara gridLinha(): a mesma grade só é capturada uma vez por processo.
exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/clientes-sem-empresa.php'), $saida, $codigo);
exigir($codigo === 0, 'sem a configuracao nao separa por empresa');

// Formulário: só a aba cadastro, com as opções da base.
$abrir = new BancoClientes();
$form = Rota::atender(true, null, $abrir, 'form', 'acaoId=15', modulo: 'cad', tela: 'cad001', hardness: $porEmpresa);
exigir(str_contains($form['corpo'], 'name="D024_Nome_Empresa" value="ACME"'), 'o formulario carrega o registro');
exigir(!str_contains($form['corpo'], 'D024_Cobranca_Rua'), 'a aba cobranca fica fora');
exigir(str_contains($form['corpo'], '<option value="25" selected>SP</option>'), 'a UF vem da base e fica escolhida');
exigir(str_contains($form['corpo'], '<option value="900">SAO PAULO</option>'), 'a cidade vem da base');
exigir(str_contains($form['corpo'], '<textarea name="D024_Observacoes" class="formInput ui-state-default ui-corner-all">obs</textarea>'), 'observacoes vira textarea');
exigir(!str_contains($form['corpo'], 'buttonSearchCep1'), 'botao do legado nao aparece');
$cidades = '';
foreach ($abrir->consultas as $sql) {
    if (str_contains($sql, 'FROM D020')) {
        $cidades = $sql;
    }
}
exigir(str_contains($cidades, "WHERE D020_D018_Id = '25'"), 'a cidade e filtrada pela UF gravada: ' . $cidades);
$leitura = '';
foreach ($abrir->consultas as $sql) {
    if (str_contains($sql, 'FROM D024 WHERE D024_Id')) {
        $leitura = $sql;
    }
}
exigir(
    str_contains($leitura, 'D024_Nome_Empresa') && !str_contains($leitura, 'buttonSearchCep1') && !str_contains($leitura, 'formId'),
    'a leitura do registro so pede colunas: ' . $leitura
);

$enviados = array(
    'acaoId' => '15',
    'D024_Nome_Empresa' => 'acme ltda',
    'D024_Cep' => '01310-100',
    'D024_Observacoes' => 'cliente bom',
    'buttonSearchCep1' => 'Buscar',
);

// Sem a permissão 1 não grava.
$negado = new BancoClientes();
$recusa = Rota::atender(true, null, $negado, 'form', '', $enviados, true, permissoes: array(9), modulo: 'cad', tela: 'cad001');
exigir($negado->passos === array(), 'sem a permissao 1 nao grava');
exigir(str_contains($recusa['corpo'], Rota::SEM_PERMISSAO), 'sem a permissao 1 avisa');

// Alteração.
$altera = new BancoClientes();
$alterado = Rota::atender(
    true,
    null,
    $altera,
    'form',
    '',
    $enviados,
    true,
    permissoes: array(1),
    modulo: 'cad',
    tela: 'cad001',
    hardness: $porEmpresa,
);
$passos = $altera->passos;
exigir(count($passos) === 4, 'update, gatilho, commit e auditoria: ' . implode(' || ', $passos));
exigir(str_starts_with($passos[0], 'UPDATE D024 SET '), 'grava com update');
exigir(str_contains($passos[0], "D024_Nome_Empresa = 'ACME LTDA'"), 'grava em maiusculas');
exigir(str_contains($passos[0], "D024_Cep = '01310100'"), 'o cep perde o hifen');
exigir(!str_contains($passos[0], 'buttonSearchCep1'), 'o botao do legado nao grava');
exigir($passos[1] === 'UPDATE D024 SET D024_Data_Atualizacao = NOW() WHERE D024_Id = 15', 'o gatilho atualiza a data');
exigir($passos[2] === 'COMMIT', 'o gatilho entra antes do commit');
exigir(str_starts_with($passos[3], 'INSERT INTO T162 '), 'a auditoria vem depois do commit');
exigir(str_contains($passos[3], "7, 'U', "), 'a auditoria leva o usuario e a acao');
exigir(str_contains($passos[3], "'D024', 0, 15, COMPRESS("), 'a auditoria leva a tabela e o registro');
exigir(str_contains($passos[3], 'ACME LTDA'), 'a auditoria leva o campo alterado');
exigir(str_contains($passos[3], "'10.0.0.1')"), 'a auditoria leva o ip');
exigir(str_contains($alterado['corpo'], "dialog('close')"), 'gravar fecha a janela');

// Perfil 231 desliga a aba cadastro: o servidor não grava o que a tela trava.
$travado = new BancoClientes();
Rota::atender(
    true,
    null,
    $travado,
    'form',
    '',
    $enviados + array('D024_Data_Ultima_Analise' => '02/03/2026'),
    true,
    permissoes: array(1, 231),
    modulo: 'cad',
    tela: 'cad001',
    hardness: array('c029Ids' => array(1 => true, 231 => true)),
);
exigir(
    ($travado->passos[0] ?? '') === "UPDATE D024 SET D024_Data_Ultima_Analise = '2026-03-02' WHERE D024_Id = '15'",
    'com a 231 so o campo livre grava: ' . ($travado->passos[0] ?? '')
);

// Inclusão separando o cliente pela empresa.
$inclui = new BancoClientes();
unset($enviados['acaoId']);
Rota::atender(
    true,
    null,
    $inclui,
    'form',
    '',
    $enviados,
    true,
    permissoes: array(1),
    modulo: 'cad',
    tela: 'cad001',
    hardness: $porEmpresa,
);
exigir(str_starts_with($inclui->passos[0] ?? '', 'INSERT INTO D024 '), 'inclui com insert');
exigir(($inclui->passos[1] ?? '') === 'UPDATE D024 SET D024_C004_Id = 3 WHERE D024_Id = 15', 'o cliente nasce na empresa atual');
exigir(str_contains($inclui->passos[3] ?? '', "7, 'I', "), 'a inclusao audita com I');
