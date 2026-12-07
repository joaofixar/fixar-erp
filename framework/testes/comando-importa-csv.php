<?php

// Ticket 33: o comando da lista recebe um arquivo. A rota confere o campo (enviado, extensão),
// a tela lê o CSV com Servico\Importacao, recusa com um erro por linha ou grava tudo numa
// transação só. O modelo é a importação de departamentos da cad023
// (bibliotecas/classes/CAD023.php:13).

namespace {
    if (PHP_SAPI !== 'cli') {
        exit(1);
    }

    require_once dirname(__DIR__) . '/autoload.php';
    require_once __DIR__ . '/apoio/teste-de-tela.php';
}

namespace Fx\Prog\Tst\Tst015 {

    use Fx\Framework\Construtor\Grade as ConstrutorGrade;
    use Fx\Framework\Contexto;
    use Fx\Framework\Definicao;
    use Fx\Framework\Literal;
    use Fx\Framework\Servico\Importacao;
    use Fx\Framework\Tela\Base;
    use Fx\Framework\Tela\Parte;

    final class Tela extends Base
    {
        public function permissao(): ?int
        {
            return 15;
        }

        public function titulo(): string
        {
            return 'Departamentos';
        }

        public function comandosDaLista(Contexto $contexto, string $aba): array
        {
            return array(array(
                'nome' => 'importar',
                'rotulo' => 'Importar CSV',
                'onde' => 'lista',
                'descricao' => 'Uma coluna, com o título Departamento; separe por ponto e vírgula.',
                'campos' => array(array('id' => 'csv', 'rotulo' => 'Arquivo', 'tipo' => 'arquivo', 'extensoes' => array('csv'))),
            ));
        }

        public function comando(string $nome, Contexto $contexto, array $dados): ?array
        {
            if ($nome !== 'importar') {
                return null;
            }
            $lido = Importacao::ler($dados['csv']['origem'], array('Departamento'));
            $erros = $lido['erros'];
            $comandos = array();
            foreach ($lido['linhas'] as $linha) {
                $nomeDoDepartamento = $linha['valores']['Departamento'];
                $existe = $contexto->banco->consultar('SELECT C008_Id FROM C008 WHERE C008_Tipo = ' . Literal::texto($nomeDoDepartamento));
                if ($existe !== array()) {
                    $erros[] = array('linha' => $linha['linha'], 'mensagem' => 'Departamento ' . $nomeDoDepartamento . ' já está cadastrado.');
                }
                $comandos[] = 'INSERT INTO C008 (C008_Tipo) VALUES (' . Literal::texto($nomeDoDepartamento) . ')';
            }
            if ($erros !== array()) {
                return Importacao::recusa($erros);
            }
            $falha = Importacao::gravar($contexto->banco, $comandos);
            return $falha === null ? array('ok' => true, 'chave' => '') : array('ok' => false, 'geral' => $falha);
        }
    }

    final class Grade implements Parte
    {
        public function definicao(Contexto $contexto): Definicao
        {
            return ConstrutorGrade::de('C008')->coluna('C008_Id', 'Código', array('chavePrimaria' => true))->coluna('C008_Tipo', 'Departamento')->definicao();
        }
    }
}

namespace {

    use Fx\Framework\Servico\Importacao;
    use Fx\Framework\Servico\Json;

    $pasta = sys_get_temp_dir() . '/fx-importa-' . getmypid();
    @mkdir($pasta);
    $arquivo = static function (string $nome, string $conteudo) use ($pasta): array {
        file_put_contents($pasta . '/' . $nome, $conteudo);
        return array('csv' => array('nome' => $nome, 'origem' => $pasta . '/' . $nome));
    };
    $banco = static fn (): BancoFalso => (new BancoFalso())->quando("C008_Tipo = 'VENDAS'", array(array('C008_Id' => '1')));
    $importar = static fn (array $arquivos, ?BancoFalso $usado = null, array $post = array()): array
        => pedirJson('tst', 'tst015', 'comando/importar', post: $post + array('aba' => ''), envio: true, permissoes: array(15), banco: $usado ?? $banco(), arquivos: $arquivos);

    // A lista diz o comando, o layout e o campo de arquivo com as extensões.
    [, $lista] = pedirJson('tst', 'tst015', '', permissoes: array(15), banco: $banco());
    $comando = $lista['comandos'][0] ?? array();
    exigir(($comando['descricao'] ?? '') !== '' && ($comando['campos'][0]['tipo'] ?? '') === 'arquivo' && ($comando['campos'][0]['extensoes'] ?? null) === array('csv'), 'o comando leva o layout e o campo: ' . json_encode($comando));

    // A rota confere o campo antes da tela: sem arquivo, outra extensão, ou o texto no POST.
    [, $resposta] = $importar(array());
    exigir(($resposta['erros']['csv'] ?? '') === Json::SEM_ARQUIVO, 'sem arquivo: ' . json_encode($resposta));
    [, $resposta] = $importar(array(), null, array('csv' => '/etc/passwd'));
    exigir(($resposta['erros']['csv'] ?? '') === Json::SEM_ARQUIVO, 'o caminho no POST nao vale: ' . json_encode($resposta));
    [, $resposta] = $importar($arquivo('dep.xlsx', "Departamento\nX\n"));
    exigir(($resposta['erros']['csv'] ?? '') === 'O arquivo tem de ser .csv.', 'outra extensao: ' . json_encode($resposta));

    // Títulos errados: para na primeira linha.
    [, $resposta] = $importar($arquivo('dep.csv', "Setor;Extra\nX;Y\n"));
    exigir(($resposta['ok'] ?? true) === false && count($resposta['linhas'] ?? array()) === 3 && $resposta['linhas'][0]['linha'] === 1, 'titulos errados: ' . json_encode($resposta));

    // Um erro por linha; nada vai para a base.
    $recusou = $banco();
    [, $resposta] = $importar($arquivo('dep.CSV', "\xEF\xBB\xBFDepartamento\r\nCOMPRAS\r\n\r\nVENDAS\r\nA;B\r\n"), $recusou);
    exigir(($resposta['geral'] ?? '') === 'Nada foi importado: o arquivo tem 2 erros.', 'o resumo: ' . json_encode($resposta));
    exigir(($resposta['linhas'] ?? null) === array(
        array('linha' => 4, 'mensagem' => 'Departamento VENDAS já está cadastrado.'),
        array('linha' => 5, 'mensagem' => 'Tem 2 coluna(s); o esperado é 1.'),
    ), 'um erro por linha, com o numero da linha do arquivo: ' . json_encode($resposta['linhas'] ?? null));
    exigir($recusou->passos === array(), 'com erro, nada grava');

    // Tudo certo: grava numa transação só, e o texto fora de UTF-8 entra acentuado.
    $gravou = $banco();
    [, $resposta] = $importar($arquivo('dep.csv', "Departamento\nCOMPRAS\n" . mb_convert_encoding('MANUTENÇÃO', 'Windows-1252', 'UTF-8') . "\n"), $gravou);
    exigir(($resposta['ok'] ?? false) === true, 'importa: ' . json_encode($resposta));
    exigir($gravou->passos === array("INSERT INTO C008 (C008_Tipo) VALUES ('COMPRAS')", "INSERT INTO C008 (C008_Tipo) VALUES ('MANUTENÇÃO')", 'COMMIT'), 'tudo numa transacao: ' . json_encode($gravou->passos));

    // Uma linha que a base recusa desfaz as outras.
    $falhou = $banco();
    $falhou->recusar = array("'MANUTENÇÃO'");
    [, $resposta] = $importar($arquivo('dep.csv', "Departamento\nCOMPRAS\nMANUTENÇÃO\n"), $falhou);
    exigir(($resposta['geral'] ?? '') === Importacao::FALHA_BANCO && in_array('ROLLBACK', $falhou->passos, true) && !in_array('COMMIT', $falhou->passos, true), 'falhou, desfaz tudo: ' . json_encode($falhou->passos));

    // Sem linhas, não importa.
    exigir(Importacao::ler($arquivo('vazio.csv', "Departamento\n")['csv']['origem'], array('Departamento'))['erros'][0]['mensagem'] === 'O arquivo não tem linhas para importar.', 'arquivo so com titulos');

    array_map('unlink', glob($pasta . '/*') ?: array());
    rmdir($pasta);
    echo "ok\n";
}
