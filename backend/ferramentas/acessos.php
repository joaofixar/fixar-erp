<?php

// O acesso próprio (docs/adr/0061) antes da virada. Roda no contêiner web, que tem as FX_DB_*:
//
//   php /backend/ferramentas/acessos.php            importa do legado e confere
//   php /backend/ferramentas/acessos.php importar   só importa (C007/C019/C021/C030 → fx_*)
//   php /backend/ferramentas/acessos.php conferir   só confere, sem gravar nada
//   php /backend/ferramentas/acessos.php virar      importa, confere e, sem diferença, passa o acesso ao sistema novo
//   php /backend/ferramentas/acessos.php voltar     devolve o acesso ao legado
//   php /backend/ferramentas/acessos.php administrador LOGIN [sim|nao]   liga ou desliga o administrador (depois da virada)
//
// Importar grava só nas tabelas fx_ de acesso; não muda nada do legado. Conferir compara, usuário
// por usuário e empresa por empresa, as permissões do legado com as das tabelas novas e lista as
// diferenças. A virada só acontece com "nenhuma diferença". Sai com 1 se houver diferença ou erro.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';

use Fx\Dominio\Acesso\Conferencia;
use Fx\Dominio\Acesso\Importacao;
use Fx\Dominio\Acesso\Virada;
use Fx\Framework\Banco\Configuracao;

$modo = $argv[1] ?? 'tudo';
if (!in_array($modo, array('tudo', 'importar', 'conferir', 'virar', 'voltar', 'administrador'), true)) {
    fwrite(STDERR, "Uso: php acessos.php [importar|conferir|virar|voltar|administrador LOGIN sim|nao]\n");
    exit(1);
}
$banco = Configuracao::doAmbiente(getenv())?->conectar();
if ($banco === null) {
    fwrite(STDERR, "Sem conexão: confira as variáveis FX_DB_*.\n");
    exit(1);
}

if ($modo === 'virar') {
    $virada = Virada::virar($banco);
    if ($virada === true) {
        echo "Virado: login, menu e permissões passam a ler as tabelas novas. Para desfazer: acessos.php voltar\n";
        exit(0);
    }
    if (is_array($virada)) {
        foreach ($virada as $linha) {
            echo $linha . "\n";
        }
        echo count($virada) . " diferença(s): não virou.\n";
    } else {
        fwrite(STDERR, $virada . "\n");
    }
    exit(1);
}
if ($modo === 'voltar') {
    $ok = Virada::voltar($banco);
    echo $ok ? "O acesso voltou ao legado.\n" : "Não foi possível voltar: " . $banco->erro() . "\n";
    exit($ok ? 0 : 1);
}
if ($modo === 'administrador') {
    $login = (string) ($argv[2] ?? '');
    $ligado = ($argv[3] ?? 'sim') !== 'nao';
    $ok = $login === '' ? 'Informe o login.' : Virada::administrador($banco, $login, $ligado);
    if ($ok !== true) {
        fwrite(STDERR, $ok . "\n");
        exit(1);
    }
    echo $login . ($ligado ? ' agora é administrador.' : ' deixou de ser administrador.') . "\n";
    exit(0);
}

if ($modo !== 'conferir') {
    $resultado = Importacao::rodar($banco);
    if (is_string($resultado)) {
        fwrite(STDERR, $resultado . "\n");
        exit(1);
    }
    printf(
        "Importado: %d usuários, %d perfis, %d permissões liberadas, %d ligações com empresa.\n",
        $resultado['usuarios'],
        $resultado['perfis'],
        $resultado['permissoes'],
        $resultado['empresas']
    );
}
if ($modo === 'importar') {
    exit(0);
}

// O legado pega a primeira C019 que casa, sem ordem: com duas ligações na mesma empresa e perfis
// diferentes, o perfil do legado é incerto. A importação fica com a de menor id.
$duplicadas = $banco->consultar(
    'SELECT C019_C007_Id, C019_C004_Id, GROUP_CONCAT(DISTINCT C019_C021_Id) AS perfis FROM C019'
    . ' GROUP BY C019_C007_Id, C019_C004_Id HAVING COUNT(DISTINCT C019_C021_Id) > 1'
) ?: array();
foreach ($duplicadas as $linha) {
    printf("Aviso: usuário %d tem mais de um perfil na empresa %d (%s); vale o da ligação mais antiga.\n", $linha['C019_C007_Id'], $linha['C019_C004_Id'], $linha['perfis']);
}

$banco->executar('SET SESSION TRANSACTION READ ONLY');
$banco->iniciar();
$diferencas = Conferencia::rodar($banco);
$banco->desfazer();
if (is_string($diferencas)) {
    fwrite(STDERR, $diferencas . "\n");
    exit(1);
}
foreach ($diferencas as $linha) {
    echo $linha . "\n";
}
echo $diferencas === array() ? "Conferido: nenhuma diferença entre o legado e as tabelas novas.\n" : count($diferencas) . " diferença(s).\n";
exit($diferencas === array() ? 0 : 1);
