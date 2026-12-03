<?php

namespace Fx\Framework\Rota;

use Fx\Framework\Banco\Conexao;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Formulario\Arquivo;
use Fx\Framework\Formulario\Auditoria;
use Fx\Framework\Formulario\Opcoes;
use Fx\Framework\Html\Fragmento;
use Fx\Framework\Leitor\Certificado as LeitorCertificado;
use Fx\Framework\Leitor\Programa;
use Fx\Framework\Literal;
use Fx\Framework\Pedido;
use Fx\Framework\Pilha;
use Fx\Framework\Regra\Certificado as RegraCertificado;
use Fx\Framework\Resposta;
use Fx\Framework\Tela as Motor;

final class Tela
{
    public const SEM_PERMISSAO = 'Você não possui permissão para gravar neste cadastro.';

    public static function atender(
        bool $temEmpresa,
        ?string $raiz = null,
        ?Conexao $banco = null,
        string $caminho = '',
        string $query = '',
        array $post = array(),
        bool $gravar = false,
        ?array $arquivo = null,
        string $diretorioArquivo = '',
        array $permissoes = array(),
        ?string $preCadastro = null,
        string $divId = '',
        string $divPai = '',
        string $modulo = 'cad',
        string $tela = 'cad007',
        string $arquivoFiltro = '',
        string $diretorioPilha = '',
        int $perfil = 0,
        int $usuario = 0,
        // O $g do Hardness para o Leitor: C031, empresaAtual, usuarioAtual, c029Ids; e o ip da auditoria.
        array $hardness = array(),
    ): array {
        if (!$temEmpresa) {
            return self::pagina(302, '', '/login');
        }
        $registro = self::registro($modulo, $tela);
        if ($registro === null) {
            return self::pagina(404, '');
        }
        $camadas = self::camadas($diretorioPilha, $perfil, $usuario);
        $caminhoLimpo = trim($caminho, '/');
        if ($caminhoLimpo === 'form' || str_starts_with($caminhoLimpo, 'form/')) {
            return self::formulario(
                $raiz,
                $banco,
                $query,
                $post,
                $gravar,
                $arquivo,
                $diretorioArquivo,
                $permissoes,
                $preCadastro,
                $divId,
                $divPai,
                $modulo,
                $tela,
                $registro,
                $camadas,
                $hardness,
            );
        }
        return self::grade($raiz, $banco, $query, $divId, $modulo, $tela, $registro, $arquivoFiltro, $camadas, $hardness);
    }

    private static function registro(string $modulo, string $tela): ?array
    {
        $telas = array(
            'cad/cad007' => array(
                'arquivo' => true,
                'arquivoGrade' => 'prog/cad/cad007/grid.php',
                'caseGrade' => 'cad007grid01',
                'arquivoFormulario' => 'prog/cad/cad007/form.php',
                'caseFormulario' => 'cad007form01',
                'tituloIncluir' => 'Certificados',
                'tamanhoIncluir' => array(520, 280),
                'tituloEditar' => 'Editar Certificado',
                'tamanhoEditar' => array(1200, 700),
            ),
            'cad/cad015' => array(
                'arquivo' => false,
                // C029 da entrada do menu (menu.php: Centro de Custos [9]).
                'permissao' => 9,
                'arquivoGrade' => 'prog/cad/cad015/grid.php',
                'caseGrade' => 'cad015GridCentroDeCustos',
                'arquivoFormulario' => 'prog/cad/cad015/form.php',
                'caseFormulario' => 'cad015FormCentroDeCustos',
                'tituloIncluir' => 'Cadastro de Centro de Custo',
                'tamanhoIncluir' => array(500, 320),
                'tituloEditar' => 'Incluir Cadastro de Custos',
                'tamanhoEditar' => array(400, 200),
            ),
            'cad/cad001' => array(
                'arquivo' => false,
                // C029 da entrada do menu (menu.php: Cliente/Fornecedor [1]).
                'permissao' => 1,
                'arquivoGrade' => 'prog/cad/cad001/grid.php',
                'caseGrade' => 'cad001gridPrincipal',
                'arquivoFormulario' => 'prog/cad/cad001/form.php',
                'caseFormulario' => 'cad001FormCadastro',
                // Protótipo: só a primeira aba do cadastro.
                'aba' => 'cadastro',
                'tituloIncluir' => 'Clientes e Fornecedores',
                'tamanhoIncluir' => array(930, 583),
                'tituloEditar' => 'Editar Cliente/Fornecedor',
                'tamanhoEditar' => array(930, 583),
                // Protótipo: só as colunas sem callback; as demais seguem no SELECT, ocultas.
                'colunas' => array(
                    'D024_Id',
                    'D024_Flag_Ativo',
                    'D024_Nome_Empresa',
                    'D024_Nome_Fantasia',
                    'D024_CNPJ',
                    'D024_CPF',
                    'D020_Nome_Cidade',
                    'D018_UF',
                ),
                // gridLinha do cad001: os inativos já ficam fora da grade.
                'classeLinha' => array('D024_Flag_Pre_Cadastro' => array('S' => 'linhaVermelho')),
                // O legado filtra a cidade pela UF gravada ($WHERE_D020).
                'dependencias' => array('D024_D020_Id' => array('coluna' => 'D020_D018_Id', 'campo' => 'D024_D018_Id')),
                // Gatilho updateAfter da D024 (configuracoes/D024.php). O vendedor e o WMS ficam fora:
                // o vendedor está na aba comercial e a Base local não fala com o mundo.
                'aoAlterar' => array('UPDATE D024 SET D024_Data_Atualizacao = NOW() WHERE D024_Id = {id}'),
                // cad001FormCadastro: com separarClientePorEmpresa, o cliente nasce na empresa atual.
                'aoIncluir' => array(
                    array(
                        'C031' => 'separarClientePorEmpresa',
                        'sql' => 'UPDATE D024 SET D024_C004_Id = {empresa} WHERE D024_Id = {id}',
                    ),
                ),
            ),
        );
        return $telas[$modulo . '/' . $tela] ?? null;
    }

    private static function definicaoGrade(
        ?string $raiz,
        string $modulo,
        string $tela,
        array $registro,
        array $hardness,
    ): Definicao {
        if ($modulo === 'cad' && $tela === 'cad007') {
            return LeitorCertificado::grade($raiz);
        }
        return self::definicaoDeRegistro($raiz, $registro, $modulo, $tela, true, $hardness);
    }

    private static function definicaoFormulario(
        ?string $raiz,
        string $modulo,
        string $tela,
        array $registro,
        array $hardness,
    ): Definicao {
        if ($modulo === 'cad' && $tela === 'cad007') {
            return LeitorCertificado::formulario($raiz);
        }
        return self::definicaoDeRegistro($raiz, $registro, $modulo, $tela, false, $hardness);
    }

    private static function definicaoDeRegistro(
        ?string $raiz,
        array $registro,
        string $modulo,
        string $tela,
        bool $grade,
        array $hardness,
    ): Definicao {
        $base = '/fx/' . $modulo . '/' . $tela . '/';
        if ($grade) {
            $capturado = Programa::capturar($raiz, $registro['arquivoGrade'], $registro['caseGrade'], null, $hardness);
            $definicao = Definicao::grade(
                is_array($capturado['grid'] ?? null) ? $capturado['grid'] : array(),
                (string) ($capturado['from'] ?? ''),
                Programa::texto((string) ($capturado['extra'] ?? '')),
                is_array($capturado['gridFiltro'] ?? null) ? $capturado['gridFiltro'] : array(),
            );
            $definicao->classeLinha = $registro['classeLinha'] ?? array();
            if (isset($registro['colunas'])) {
                foreach ($definicao->colunas as $indice => $coluna) {
                    if (is_array($coluna) && !in_array($coluna['colunaValor'] ?? '', $registro['colunas'], true)) {
                        $definicao->colunas[$indice]['colunaExibir'] = false;
                    }
                }
            }
            $definicao->comandos = array(
                array(
                    'acao' => 'abrir',
                    'quando' => 'incluir',
                    'titulo' => $registro['tituloIncluir'],
                    'rota' => $base . 'form/',
                    'tamanho' => $registro['tamanhoIncluir'],
                ),
                array(
                    'acao' => 'abrir',
                    'quando' => 'clique',
                    'titulo' => $registro['tituloEditar'],
                    'rota' => $base . 'form/',
                    'tamanho' => $registro['tamanhoEditar'],
                ),
            );
            return $definicao;
        }
        $capturado = Programa::capturar($raiz, $registro['arquivoFormulario'], $registro['caseFormulario'], null, $hardness);
        $form = $capturado['form'] ?? null;
        $abas = (is_object($form) && isset($form->formArray['campos']) && is_array($form->formArray['campos']))
            ? $form->formArray['campos']
            : array();
        if (isset($registro['aba'])) {
            $abas = array($registro['aba'] => $abas[$registro['aba']] ?? array());
        }
        $editor = is_array($capturado['form_editor'] ?? null) ? $capturado['form_editor'] : array();
        $campos = array();
        foreach ($abas as $nomeAba => $lista) {
            if (!is_array($lista)) {
                continue;
            }
            // Campo oculto no editor do layout não aparece nem grava (gerarSQLInsert do legado).
            // shortcut: só o $form_editor do programa; o arquivo de editor por base ainda não é lido.
            $layout = json_decode((string) ($editor[$nomeAba] ?? ''), true);
            foreach ($lista as $id => $campo) {
                if (is_array($campo) && empty($layout[$id]['hidden'])) {
                    $campos[$id] = $campo;
                }
            }
        }
        $definicao = Definicao::formulario(
            (string) ($capturado['form_tabela'] ?? ''),
            (string) ($capturado['form_campo_pk'] ?? ''),
            $campos,
        );
        // Sem permissão no registro, ninguém grava.
        $permissao = (int) ($registro['permissao'] ?? 0);
        $definicao->travar = static function (Contexto $contexto) use ($permissao): ?string {
            return $permissao > 0 && in_array($permissao, $contexto->permissoes, true) ? null : self::SEM_PERMISSAO;
        };
        $definicao->comandos = array(
            array('acao' => 'fechar'),
            array('acao' => 'atualizar', 'alvo' => 'pai'),
        );
        return $definicao;
    }

    private static function filtroDaTela(string $query, Definicao $definicao, string $arquivo): array
    {
        if (self::consulta($query, 'limpar') === '1') {
            self::apagarFiltro($arquivo);
            return array();
        }
        $filtro = self::filtro($query, $definicao->filtros);
        if (self::veioFiltro($query, $definicao->filtros)) {
            self::gravarFiltro($arquivo, $filtro);
            return $filtro;
        }
        return self::lerFiltro($arquivo, $definicao->filtros);
    }

    private static function veioFiltro(string $query, array $definidos): bool
    {
        foreach (explode('&', $query) as $par) {
            if ($par === '') {
                continue;
            }
            $nome = rawurldecode(explode('=', $par, 2)[0]);
            $nome = preg_replace('/\[[^\]]*\]$/', '', $nome) ?? $nome;
            if (isset($definidos[$nome])) {
                return true;
            }
        }
        return false;
    }

    private static function lerFiltro(string $arquivo, array $definidos): array
    {
        if ($arquivo === '' || !is_file($arquivo)) {
            return array();
        }
        $texto = file_get_contents($arquivo);
        if (!is_string($texto) || !str_starts_with(ltrim($texto), '{')) {
            return array();
        }
        $dados = json_decode($texto, true);
        if (!is_array($dados)) {
            return array();
        }
        $filtro = array();
        foreach ($dados as $nome => $valor) {
            if (!isset($definidos[(string) $nome])) {
                continue;
            }
            $filtro[(string) $nome] = $valor;
        }
        return $filtro;
    }

    private static function gravarFiltro(string $arquivo, array $filtro): void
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

    private static function apagarFiltro(string $arquivo): void
    {
        if ($arquivo !== '' && is_file($arquivo)) {
            unlink($arquivo);
        }
    }

    private static function camadas(string $diretorio, int $perfil, int $usuario): array
    {
        if ($diretorio === '' || !is_dir($diretorio)) {
            return array();
        }
        return Pilha::doDiretorio($diretorio, $perfil, $usuario);
    }

    public static function filtro(string $query, array $definidos): array
    {
        $bruto = self::query($query);
        $filtro = array();
        foreach ($definidos as $campo => $filtroDefinido) {
            if (!is_array($filtroDefinido)) {
                continue;
            }
            $chave = (string) $campo;
            if (!array_key_exists($chave, $bruto)) {
                continue;
            }
            $filtro[$chave] = $bruto[$chave];
        }
        return $filtro;
    }

    public static function consulta(string $query, string $chave): string
    {
        $bruto = self::query($query);
        $valor = $bruto[$chave] ?? '';
        return is_array($valor) ? '' : (string) $valor;
    }

    public static function identificador(string $valor): string
    {
        return preg_match('/^[A-Za-z0-9_-]{1,80}$/', $valor) === 1 ? $valor : '';
    }

    private static function grade(
        ?string $raiz,
        ?Conexao $banco,
        string $query,
        string $divId,
        string $modulo,
        string $tela,
        array $registro,
        string $arquivoFiltro,
        array $camadas,
        array $hardness,
    ): array {
        $definicao = self::definicaoGrade($raiz, $modulo, $tela, $registro, $hardness);
        $pagina = (int) self::consulta($query, 'pagina');
        $pedido = new Pedido(
            '/fx/' . $modulo . '/' . $tela . '/',
            self::filtroDaTela($query, $definicao, $arquivoFiltro),
            pagina: $pagina > 0 ? $pagina : 1,
            tamanho: 20,
            divId: $divId !== '' ? $divId : 'fx-' . $tela,
        );
        $resposta = Motor::abrir(
            new Contexto(camadas: $camadas, banco: $banco),
            $definicao,
            $pedido,
        );
        return self::pagina(200, Fragmento::grade($definicao, $resposta, $pedido));
    }

    private static function formulario(
        ?string $raiz,
        ?Conexao $banco,
        string $query,
        array $post,
        bool $gravar,
        ?array $arquivo,
        string $diretorioArquivo,
        array $permissoes,
        ?string $preCadastro,
        string $divId,
        string $divPai,
        string $modulo,
        string $tela,
        array $registro,
        array $camadas,
        array $hardness,
    ): array {
        $definicao = self::definicaoFormulario($raiz, $modulo, $tela, $registro, $hardness);
        $definicao = Pilha::aplicar($definicao, $camadas);
        $acaoId = self::consulta($query, 'acaoId');
        if ($acaoId === '' && isset($post['acaoId'])) {
            $acaoId = trim((string) $post['acaoId']);
        }
        $nomeArquivo = '';
        $origemArquivo = '';
        $comArquivo = !empty($registro['arquivo']);
        if ($comArquivo && is_array($arquivo)) {
            $nomeArquivo = trim((string) ($arquivo['nome'] ?? ''));
            $origemArquivo = (string) ($arquivo['origem'] ?? '');
        }
        $link = trim((string) ($post['T140_Link'] ?? ''));
        $conflito = $gravar && $comArquivo ? RegraCertificado::conflitoArquivo($nomeArquivo, $link) : null;
        if ($conflito === null && $gravar && $nomeArquivo !== '') {
            $conflito = RegraCertificado::extensaoRecusada($nomeArquivo);
        }
        if ($gravar && $comArquivo && $nomeArquivo !== '') {
            $post['T140_Nome_Arquivo'] = $nomeArquivo;
        } elseif ($gravar && $comArquivo) {
            unset($post['T140_Nome_Arquivo']);
        }
        unset($post['uploadArquivo']);
        $valores = $gravar ? self::enviados($definicao, $post) : self::carregar($banco, $definicao, $acaoId);
        $definicao->campos = Opcoes::resolver($banco, $definicao->campos, $valores, $registro['dependencias'] ?? array());
        $pedido = new Pedido(
            '/fx/' . $modulo . '/' . $tela . '/form/',
            array(),
            $valores,
            $acaoId !== '' ? $acaoId : null,
            divId: $divPai !== '' ? $divPai : $divId,
        );
        if ($conflito !== null) {
            return self::mostrar($definicao, $pedido, array('_arquivo' => $conflito));
        }
        if (!$gravar) {
            return self::mostrar($definicao, $pedido, array());
        }
        $resposta = Motor::abrir(
            new Contexto(permissoes: $permissoes, preCadastro: $preCadastro),
            $definicao,
            $pedido,
        );
        if ($resposta->erros !== array() || $resposta->sql === '') {
            return self::mostrar($definicao, $pedido, $resposta->erros);
        }
        if ($banco === null) {
            return self::mostrar($definicao, $pedido, array('_banco' => 'Não foi possível gravar na base local.'));
        }
        if (!$banco->iniciar()) {
            return self::mostrar($definicao, $pedido, array('_banco' => 'Não foi possível gravar na base local.'));
        }
        $inserindo = $pedido->acaoId === null || $pedido->acaoId === '';
        $antes = $inserindo ? array() : self::registroAtual($banco, $definicao, (string) $pedido->acaoId);
        $idExecutado = $banco->executar($resposta->sql);
        if ($idExecutado === false || ($inserindo && ($idExecutado === '' || $idExecutado === '0'))) {
            $banco->desfazer();
            $erro = $banco->erro();
            return self::mostrar($definicao, $pedido, array(
                '_banco' => $erro !== '' ? $erro : 'Não foi possível gravar na base local.',
            ));
        }
        $idRegistro = $inserindo ? (string) $idExecutado : (string) $pedido->acaoId;
        foreach (self::gatilhos($registro, $inserindo, $idRegistro, $hardness) as $gatilho) {
            if ($banco->executar($gatilho) === false) {
                $banco->desfazer();
                $erro = $banco->erro();
                return self::mostrar($definicao, $pedido, array(
                    '_banco' => $erro !== '' ? $erro : 'Não foi possível gravar na base local.',
                ));
            }
        }
        $depois = self::registroAtual($banco, $definicao, $idRegistro);
        if ($nomeArquivo !== '') {
            $idGravado = $inserindo ? $idExecutado : (string) $pedido->acaoId;
            if (preg_match('/^[A-Za-z0-9_-]+$/', $idGravado) !== 1 || $diretorioArquivo === '') {
                $banco->desfazer();
                return self::mostrar($definicao, $pedido, array('_arquivo' => RegraCertificado::FALHA_ARQUIVO));
            }
            $destino = RegraCertificado::destinoArquivo($diretorioArquivo, $idGravado, $nomeArquivo);
            if (!Arquivo::guardar($origemArquivo, $destino)) {
                $banco->desfazer();
                return self::mostrar($definicao, $pedido, array('_arquivo' => RegraCertificado::FALHA_ARQUIVO));
            }
        }
        if (!$banco->confirmar()) {
            $banco->desfazer();
            return self::mostrar($definicao, $pedido, array('_banco' => 'Não foi possível gravar na base local.'));
        }
        // A T162 é MyISAM e não entra na transação: só audita o que foi confirmado.
        // shortcut: falha na auditoria não desfaz a gravação nem avisa; quando houver log do fx, registrar ali.
        $auditoria = Auditoria::sql(
            $inserindo ? 'I' : 'U',
            $definicao->tabela,
            $idRegistro,
            Auditoria::alterados($antes, $depois),
            $resposta->sql,
            (int) ($hardness['usuarioAtual'] ?? 0),
            (string) ($hardness['ip'] ?? ''),
        );
        if ($auditoria !== '') {
            $banco->executar($auditoria);
        }
        return self::pagina(200, Fragmento::comandos($resposta->comandos, $pedido));
    }

    /**
     * @return list<string> SQL dos gatilhos do registro, com {id} e {empresa} trocados
     */
    private static function gatilhos(array $registro, bool $inserindo, string $id, array $hardness): array
    {
        if (preg_match('/^\d+$/', $id) !== 1) {
            return array();
        }
        $empresa = (int) ($hardness['empresaAtual'] ?? 0);
        $sqls = array();
        foreach ($registro[$inserindo ? 'aoIncluir' : 'aoAlterar'] ?? array() as $gatilho) {
            if (is_array($gatilho)) {
                $chave = (string) ($gatilho['C031'] ?? '');
                if ($chave !== '' && (string) ($hardness['C031'][$chave] ?? '') !== 'S') {
                    continue;
                }
                $gatilho = (string) ($gatilho['sql'] ?? '');
            }
            if ($gatilho !== '') {
                $sqls[] = str_replace(array('{id}', '{empresa}'), array($id, (string) $empresa), $gatilho);
            }
        }
        return $sqls;
    }

    private static function registroAtual(Conexao $banco, Definicao $definicao, string $id): array
    {
        if (
            $id === ''
            || preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $definicao->tabela) !== 1
            || preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $definicao->chave) !== 1
        ) {
            return array();
        }
        $linhas = $banco->consultar(
            'SELECT * FROM ' . $definicao->tabela . ' WHERE ' . $definicao->chave . ' = ' . Literal::texto($id) . ' LIMIT 1'
        );
        return is_array($linhas) && isset($linhas[0]) && is_array($linhas[0]) ? $linhas[0] : array();
    }

    private static function carregar(?Conexao $banco, Definicao $definicao, string $acaoId): array
    {
        if ($banco === null || $acaoId === '' || preg_match('/^[A-Za-z0-9_-]+$/', $acaoId) !== 1) {
            return array();
        }
        if (
            preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $definicao->tabela) !== 1
            || preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $definicao->chave) !== 1
        ) {
            return array();
        }
        $colunas = array();
        foreach ($definicao->campos as $id => $campo) {
            if (!is_array($campo) || (string) ($campo['type'] ?? '') === 'file') {
                continue;
            }
            if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', (string) $id) !== 1) {
                continue;
            }
            $colunas[] = (string) $id;
        }
        if ($colunas === array()) {
            return array();
        }
        $linhas = $banco->consultar(
            'SELECT ' . implode(', ', $colunas)
            . ' FROM ' . $definicao->tabela
            . ' WHERE ' . $definicao->chave . ' = ' . Literal::texto($acaoId)
            . ' LIMIT 1'
        );
        if (!is_array($linhas) || !isset($linhas[0]) || !is_array($linhas[0])) {
            return array();
        }
        $valores = array();
        foreach ($linhas[0] as $coluna => $valor) {
            $texto = $valor === null ? '' : (string) $valor;
            if (($definicao->campos[$coluna]['type'] ?? '') === 'data') {
                $texto = self::dataTela($texto);
            }
            $valores[(string) $coluna] = $texto;
        }
        return $valores;
    }

    private static function dataTela(string $valor): string
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $valor, $encaixe)) {
            return $encaixe[3] . '/' . $encaixe[2] . '/' . $encaixe[1];
        }
        return $valor;
    }

    private static function enviados(Definicao $definicao, array $post): array
    {
        $saida = array();
        foreach ($definicao->campos as $id => $campo) {
            if (!is_array($campo) || !array_key_exists($id, $post)) {
                continue;
            }
            $saida[(string) $id] = $post[$id];
        }
        return $saida;
    }

    private static function mostrar(Definicao $definicao, Pedido $pedido, array $erros): array
    {
        $colunas = array();
        foreach ($definicao->campos as $id => $campo) {
            if (!is_array($campo)) {
                continue;
            }
            $campo['id'] = (string) $id;
            $colunas[] = $campo;
        }
        return self::pagina(200, Fragmento::formulario(new Resposta('', $colunas, $erros), $pedido, true));
    }

    private static function pagina(int $status, string $corpo, string $destino = ''): array
    {
        return array('status' => $status, 'destino' => $destino, 'corpo' => $corpo);
    }

    private static function query(string $query): array
    {
        $saida = array();
        foreach (explode('&', $query) as $par) {
            if ($par === '') {
                continue;
            }
            $pedacos = explode('=', $par, 2);
            $chave = urldecode($pedacos[0]);
            $valor = urldecode(str_replace('+', ' ', $pedacos[1] ?? ''));
            if (preg_match('/^(.*)\[(\d+)\]$/', $chave, $encaixe)) {
                $base = $encaixe[1];
                if (!isset($saida[$base]) || !is_array($saida[$base])) {
                    $saida[$base] = array();
                }
                $saida[$base][(int) $encaixe[2]] = $valor;
                continue;
            }
            $saida[$chave] = $valor;
        }
        return $saida;
    }
}
