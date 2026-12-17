<?php

// Tabelas oficiais do modelo fiscal novo (fase 1 do motor, docs/adr/0068). Enche as tabelas
// fx_fis_* com vigência e confere o cadastro de hoje (D005/D053/D149) contra elas. Nunca escreve
// nas tabelas do Hardness. Sem --aplicar, só mostra o impacto. Roda no contêiner web (FX_DB_*):
//
//   php backend/ferramentas/tabelas-fiscais.php ncm [--arquivo=ncm.json] [--aplicar]
//       sem --arquivo, baixa o JSON do Portal Único Siscomex
//   php backend/ferramentas/tabelas-fiscais.php tipi --arquivo=tipi.csv [--vigencia=AAAA-MM-DD] [--aplicar]
//       planilha da TIPI salva em CSV com as colunas ncm, ex, aliquota (NT para não tributado)
//   php backend/ferramentas/tabelas-fiscais.php cest --arquivo=cest.csv [--vigencia=AAAA-MM-DD] [--aplicar]
//       anexos do Convênio ICMS 142/18 em CSV com as colunas cest, ncm, segmento, descricao
//   php backend/ferramentas/tabelas-fiscais.php interestaduais [--aplicar]
//       7%, 12% e 4% (importado) das Resoluções do Senado 22/1989 e 13/2012
//   php backend/ferramentas/tabelas-fiscais.php internas --empresa=1 [--aplicar]
//       alíquota interna e FCP de cada UF como a D053 da empresa guarda hoje (ponto de partida)
//   php backend/ferramentas/tabelas-fiscais.php conferir --empresa=1
//       o que no cadastro de hoje diverge das tabelas oficiais
//   php backend/ferramentas/tabelas-fiscais.php situacao
//       a última importação de cada fonte

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';

use Fx\Dominio\Fiscal\Oficial\Conferencia;
use Fx\Dominio\Fiscal\Oficial\Fontes;
use Fx\Dominio\Fiscal\Oficial\Importador;
use Fx\Framework\Banco\Configuracao;

$opcoes = array();
$comando = '';
foreach (array_slice($argv, 1) as $argumento) {
    if (preg_match('/^--([a-z]+)(?:=(.*))?$/', $argumento, $m) === 1) {
        $opcoes[$m[1]] = $m[2] ?? '1';
    } elseif ($comando === '') {
        $comando = $argumento;
    }
}
$aplicar = isset($opcoes['aplicar']);
$empresa = (int) ($opcoes['empresa'] ?? 1);
$vigencia = (string) ($opcoes['vigencia'] ?? date('Y-m-d'));
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $vigencia) !== 1) {
    fwrite(STDERR, "--vigencia é AAAA-MM-DD\n");
    exit(1);
}
$comandos = array('ncm', 'tipi', 'cest', 'interestaduais', 'internas', 'conferir', 'situacao');
if (!in_array($comando, $comandos, true)) {
    fwrite(STDERR, 'Uso: php backend/ferramentas/tabelas-fiscais.php ' . implode('|', $comandos) . " [--arquivo=...] [--empresa=1] [--vigencia=AAAA-MM-DD] [--aplicar]\n");
    exit(1);
}

$banco = Configuracao::doAmbiente(getenv())?->conectar();
if ($banco === null) {
    fwrite(STDERR, "Sem conexão: confira as variáveis FX_DB_*.\n");
    exit(1);
}

if ($comando === 'conferir') {
    $total = 0;
    foreach (Conferencia::tudo($banco, $empresa) as $secao) {
        echo "\n== {$secao['titulo']}: {$secao['total']}\n";
        foreach ($secao['linhas'] as $linha) {
            echo "  {$linha}\n";
        }
        if ($secao['total'] > count($secao['linhas'])) {
            echo '  ... e mais ' . ($secao['total'] - count($secao['linhas'])) . "\n";
        }
        $total += $secao['total'];
    }
    echo "\n{$total} divergência(s) no cadastro da empresa {$empresa}.\n";
    exit($total > 0 ? 1 : 0);
}

if ($comando === 'situacao') {
    $linhas = $banco->consultar('SELECT fonte, versao, vigencia, linhas, novas, mudadas, encerradas, aplicada_em FROM fx_fis_importacao'
        . ' WHERE id IN (SELECT MAX(id) FROM fx_fis_importacao GROUP BY fonte) ORDER BY fonte');
    if ($linhas === false || $linhas === array()) {
        echo "Nenhuma importação ainda.\n";
        exit(0);
    }
    foreach ($linhas as $l) {
        echo "{$l['fonte']}: vigência {$l['vigencia']}, {$l['linhas']} linha(s), aplicada em {$l['aplicada_em']}" . ($l['versao'] !== '' ? " ({$l['versao']})" : '') . "\n";
    }
    exit(0);
}

$versao = '';
$sha = '';
$conteudo = null;
if (in_array($comando, array('ncm', 'tipi', 'cest'), true)) {
    $arquivo = (string) ($opcoes['arquivo'] ?? '');
    if ($arquivo === '' && $comando === 'ncm') {
        echo 'Baixando ' . Fontes::URL_NCM . "\n";
        $conteudo = @file_get_contents(Fontes::URL_NCM, false, stream_context_create(array('http' => array('timeout' => 120))));
        if ($conteudo === false) {
            fwrite(STDERR, "Não baixou a NCM. Baixe o JSON no Portal Único e passe --arquivo=.\n");
            exit(1);
        }
    } elseif ($arquivo === '' || !is_file($arquivo)) {
        fwrite(STDERR, "Passe --arquivo= com o arquivo da fonte.\n");
        exit(1);
    } else {
        $conteudo = (string) file_get_contents($arquivo);
        $versao = basename($arquivo);
    }
    $sha = hash('sha256', $conteudo);
}

$linhas = match ($comando) {
    'ncm' => Fontes::ncm((string) $conteudo),
    'tipi' => Fontes::tipi((string) $conteudo),
    'cest' => Fontes::cest((string) $conteudo),
    'interestaduais' => Fontes::interestaduais(),
    'internas' => Fontes::internasDaBase($banco, $empresa),
};
if (is_string($linhas)) {
    fwrite(STDERR, $linhas . "\n");
    exit(1);
}
if ($comando === 'ncm') {
    $vigencia = isset($opcoes['vigencia']) ? $vigencia : $linhas['vigencia'];
    $versao = $linhas['versao'];
    $linhas = $linhas['linhas'];
} elseif ($comando === 'interestaduais') {
    $versao = 'Res. Senado 22/1989 e 13/2012';
    $vigencia = isset($opcoes['vigencia']) ? $vigencia : '2013-01-01';
} elseif ($comando === 'internas') {
    $versao = 'D053 da empresa ' . $empresa;
}

$r = Importador::importar($banco, $comando, $linhas, $vigencia, $versao, $sha, $empresa, $aplicar);
if (is_string($r)) {
    fwrite(STDERR, $r . "\n");
    exit(1);
}
echo count($linhas) . " linha(s) lidas; vigência {$vigencia}" . ($versao !== '' ? " ({$versao})" : '') . "\n";
echo "novas {$r['novas']}, mudadas {$r['mudadas']}, encerradas {$r['encerradas']}, iguais {$r['iguais']}\n";
foreach ($r['exemplos'] as $exemplo) {
    echo "  {$exemplo}\n";
}
echo $aplicar ? (isset($r['importacao']) ? "Aplicado (importação {$r['importacao']}).\n" : "Nada mudou; nada gravado.\n")
    : "Só o impacto. Rode de novo com --aplicar para gravar.\n";
