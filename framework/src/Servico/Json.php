<?php

namespace Fx\Framework\Servico;

use Fx\Framework\Banco\TempoEsgotado;
use Fx\Framework\Consulta;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Formulario\Busca;
use Fx\Framework\Formulario\Opcoes;
use Fx\Framework\Grade\Arranjo;
use Fx\Framework\Grade\Pdf;
use Fx\Framework\Grade\Sql;
use Fx\Framework\Json\Desenho;
use Fx\Framework\Literal;
use Fx\Framework\Pedido;
use Fx\Framework\Pilha;
use Fx\Framework\Resposta;
use Fx\Framework\Tela as Motor;
use Fx\Framework\Tela\Base;
use Fx\Framework\Tela\Filha;

/**
 * A mesma tela, respondida em JSON para o desktop novo (docs/adr/0020). O caminho depois de
 * /fx/{modulo}/{tela}/ diz o que se pede:
 *
 *   GET   (vazio)               a lista: colunas, filtros, linhas da página, o total e o arranjo
 *         Na tela do registro da sessão (Tela\Base::registro), só o título e o registro, para a ficha
 *   POST  (vazio)               grava o arranjo desta lista (ou apaga, com restaurar=1)
 *   GET   lista/{nome}/         a lista de uma aba ao lado da principal (Tela\Base::abasDaLista)
 *   POST  lista/{nome}/         grava o arranjo dessa aba
 *         A lista aceita ordem={id da coluna} ou ordem=-{id} (decrescente), nas colunas ordenaveis.
 *         ordem= vazio pede a ordem da tela nesta resposta. Sem o parâmetro, vale a do arranjo.
 *   GET   csv/, lista/{nome}/csv/, filha/{nome}/{chave}/csv/
 *         a lista inteira em CSV, sem paginar (Json::csv; responde text/csv),
 *         com as colunas visíveis do arranjo de quem está na sessão; a da filha é a tela filha
 *   GET   pdf/, lista/{nome}/pdf/, filha/{nome}/{chave}/pdf/
 *         a mesma lista em PDF (Json::pdf; responde application/pdf)
 *   GET   form/?acaoId=         o formulário, com o registro ou os valores iniciais
 *   POST  form/                 grava; devolve a chave, ou os erros por campo
 *   GET   form/opcoes/?campo=&valor=   as opções de um campo que depende de outro (cidade pela UF)
 *   POST  form/calcular/        o que o servidor calcula ao sair de um campo (Regras::calcular); não grava
 *   GET   consulta/{nome}/      pergunta da tela, sem gravar (Tela\Base::consulta)
 *   POST  comando/{nome}/       ação da tela fora do formulário (Tela\Base::comando); o da lista
 *                               leva a 'aba' e, na seleção, as 'chaves' marcadas; o campo
 *                               'arquivo' vem em multipart/form-data, com o id do campo
 *   POST  comando/excluir/      exclui o registro, se a tela exclui() (Servico\Exclusao)
 *   POST  marcar/               a caixa da coluna de marcação, na lista servida como filha (Servico\Marcacao)
 *   POST  celula/, lista/{nome}/celula/   grava a célula editável: chave, campo, valor (Servico\Edicao)
 *   POST  coluna/, lista/{nome}/coluna/   o editar todos, com os filtros da lista na query: campo,
 *                               modo (valor, desconto, acrescimo), valor (Servico\Edicao)
 *   *     filha/{nome}/{chave}/...   a lista filha do registro {chave} (Tela\Base::filhas): os
 *                               mesmos caminhos acima, na tela filha, recortada por este registro
 *
 * Quem não tem a C029 da tela não lê nada dela: aqui a permissão vale também para abrir.
 */
final class Json
{
    private const TAMANHO = 20;
    private const TAMANHO_MINIMO = 5;
    private const TAMANHO_MAXIMO = 100;
    public const SEM_ACESSO = 'Você não possui permissão para abrir esta tela.';
    public const FALHA_LEITURA = 'Não foi possível ler os dados na base.';
    public const TEMPO_ESGOTADO = 'A consulta passou do tempo limite. Escolha um período menor ou filtre mais.';
    private const NAO_ACHADO = 'Não encontrado.';
    public const SEM_SELECAO = 'Marque ao menos uma linha.';
    public const SEM_ARQUIVO = 'Escolha o arquivo.';
    public const SEM_ENTREGA = 'Não foi possível preparar o arquivo.';

    /**
     * @return array{status: int, dados: array}
     */
    /** @param array<string, array{nome: string, origem: string}> $arquivos os enviados ao comando, pelo id do campo */
    public static function atender(Base $tela, Contexto $contexto, string $caminho, string $query, array $post, bool $envio, array $arquivos = array()): array
    {
        if (self::semAcesso($tela, $contexto)) {
            return self::erro(403, self::SEM_ACESSO);
        }
        if (!$tela->ligada($contexto)) {
            return self::erro(404, self::NAO_ACHADO);
        }
        $partes = $caminho === '' ? array() : explode('/', $caminho);
        $primeira = $partes[0] ?? '';
        $segunda = $partes[1] ?? '';
        if ($primeira === 'filha') {
            return self::filha($tela, $contexto, $partes, $query, $post, $envio, $arquivos);
        }
        $registro = $tela->registro($contexto);
        if ($primeira === '' && $registro !== null) {
            // Sem lista: o desktop abre a ficha deste registro direto (form/?acaoId=).
            return $envio ? self::erro(404, self::NAO_ACHADO) : array('status' => 200, 'dados' => array(
                'titulo' => $tela->titulo(),
                'edicao' => 'ficha',
                'registro' => $registro,
            ));
        }
        if ($primeira === '') {
            return $envio ? self::gravarArranjo($tela, $contexto, $post, '') : self::lista($tela, $contexto, $query, '');
        }
        // A célula editável e o editar todos (Servico\Edicao), na lista principal ou numa aba.
        // Vêm antes do POST da lista: lista/{aba}/celula não é gravação de arranjo.
        $terceira = $partes[2] ?? '';
        if ($envio && ($primeira === 'celula' || ($primeira === 'lista' && $segunda !== '' && $terceira === 'celula'))) {
            return Edicao::celula($tela, $contexto, self::gradeDe($tela, $contexto, $primeira === 'lista' ? $segunda : ''), $post);
        }
        // A caixa da coluna de marcação (Servico\Marcacao): só na lista principal, servida como filha.
        if ($envio && $primeira === 'marcar' && $segunda === '') {
            return Marcacao::gravar($tela, $contexto, $tela->grade($contexto), $post);
        }
        if ($envio && ($primeira === 'coluna' || ($primeira === 'lista' && $segunda !== '' && $terceira === 'coluna'))) {
            return Edicao::coluna($tela, $contexto, self::gradeDe($tela, $contexto, $primeira === 'lista' ? $segunda : ''), $query, $post);
        }
        if ($primeira === 'lista' && $segunda !== '') {
            return $envio ? self::gravarArranjo($tela, $contexto, $post, $segunda) : self::lista($tela, $contexto, $query, $segunda);
        }
        if ($primeira === 'form' && $segunda === 'opcoes' && !$envio) {
            return self::opcoes($tela, $contexto, $query);
        }
        if ($primeira === 'form' && $segunda === 'calcular' && $envio) {
            return self::calcular($tela, $contexto, $post);
        }
        if ($primeira === 'form' && $segunda === '') {
            return $envio ? self::gravar($tela, $contexto, $query, $post, $arquivos) : self::formulario($tela, $contexto, $query);
        }
        if ($primeira === 'inspetor' && $segunda !== '' && !$envio) {
            return self::inspetor($tela, $contexto, rawurldecode($segunda), Consulta::valor($query, 'aba'));
        }
        if ($primeira === 'consulta' && $segunda !== '' && !$envio) {
            $resposta = $tela->consulta($segunda, $contexto, Consulta::valores($query));
            if ($resposta === null) {
                return self::erro(404, self::NAO_ACHADO);
            }
            // Só o 'erro': a tela não conseguiu responder (a base falhou).
            return array_keys($resposta) === array('erro') ? self::erro(500, (string) $resposta['erro']) : array('status' => 200, 'dados' => $resposta);
        }
        if ($primeira === 'comando' && $segunda === Exclusao::NOME && $envio && $tela->exclui()) {
            return array('status' => 200, 'dados' => Exclusao::executar($tela, $contexto, $post));
        }
        if ($primeira === 'comando' && $segunda !== '' && $envio) {
            $recusa = self::conferirComandoDaLista($tela, $contexto, $segunda, $post);
            if ($recusa !== null) {
                return array('status' => 200, 'dados' => array('ok' => false, 'geral' => $recusa));
            }
            $erros = self::conferirArquivos($tela, $contexto, $segunda, $post, $arquivos);
            if ($erros !== array()) {
                return array('status' => 200, 'dados' => array('ok' => false, 'erros' => $erros));
            }
            $resposta = $tela->comando($segunda, $contexto, $post);
            if ($resposta === null) {
                return self::erro(404, self::NAO_ACHADO);
            }
            // O arquivo que já tem rota (o DANFE do Hardness) vai como está; o com conteúdo é guardado.
            $guardar = is_array($resposta['arquivo'] ?? null) && !isset($resposta['arquivo']['rota']);
            return array('status' => 200, 'dados' => $guardar ? self::entregar($tela, $contexto, $resposta) : $resposta);
        }
        return self::erro(404, self::NAO_ACHADO);
    }

    /**
     * filha/{nome}/{chave}/{resto}: a tela filha atende o resto, recortada pelo registro {chave}
     * desta tela. O registro tem de ser desta tela (Regras::pertence) e existir; senão, 404.
     * A coluna do vínculo grava sempre a chave da rota, o que vier no envio não vale.
     */
    private static function filha(Base $tela, Contexto $contexto, array $partes, string $query, array $post, bool $envio, array $arquivos): array
    {
        $nome = $partes[1] ?? '';
        $pai = rawurldecode($partes[2] ?? '');
        $montada = self::resolverFilha($tela, $contexto, $nome, $pai);
        if (is_array($montada)) {
            return $montada;
        }
        $coluna = (string) ($tela->filhas()[$nome]['coluna'] ?? '');
        if ($envio && $coluna !== '') {
            $post[$coluna] = $pai;
        }
        $resto = array_slice($partes, 3);
        $resposta = self::atender($montada, $contexto, implode('/', $resto), $query, $post, $envio, $arquivos);
        // O item gravado ou excluído muda o pai (os totais do pedido): a ficha o recarrega.
        // O arranjo da lista filha não: é a grade da pessoa, não o registro.
        $gravaRegistro = ($resto[0] ?? '') === 'form' || ($resto[0] ?? '') === 'comando';
        if ($envio && $gravaRegistro && ($resposta['dados']['ok'] ?? false) === true) {
            $resposta['dados']['atualizarPai'] = true;
        }
        return $resposta;
    }

    /**
     * A tela filha desta rota, ou o 404. A mesma montagem do JSON e do csv/pdf.
     *
     * @return Filha|array{status: int, dados: array}
     */
    private static function resolverFilha(Base $tela, Contexto $contexto, string $nome, string $pai): Filha|array
    {
        $declarada = $tela->filhas()[$nome] ?? null;
        $formulario = $tela->formulario($contexto);
        $alvo = is_array($declarada) ? Busca::tela((string) $declarada['tela']) : null;
        $coluna = (string) ($declarada['coluna'] ?? '');
        // Sem coluna, o 'vinculo' é o SQL que recorta a lista pelo pai ({pai}): a filha não inclui.
        $vinculo = $coluna === '' ? (string) ($declarada['vinculo'] ?? '') : '';
        if ($alvo === null || $pai === '' || $formulario === null
            || ($vinculo === '' ? preg_match('/^[A-Za-z]\w*$/', $coluna) !== 1 : !str_contains($vinculo, '{pai}'))
            || !$tela->regras()->pertence($contexto, $pai) || !self::existe($contexto, $formulario, $pai)
            || (($registro = $tela->registro($contexto)) !== null && $pai !== $registro)) {
            return self::erro(404, self::NAO_ACHADO);
        }
        return new Filha($alvo, $tela, $nome, $coluna, $pai, $vinculo);
    }

    /**
     * A Filha de filha/{nome}/{chave}/csv|pdf. O csv não passa por atender(), então a permissão
     * do pai se confere aqui. O erro já vem no corpo do arquivo.
     *
     * @return Filha|array{status: int, corpo: string}
     */
    public static function filhaDoArquivo(Base $tela, Contexto $contexto, string $nome, string $pai): Filha|array
    {
        if (self::semAcesso($tela, $contexto)) {
            return array('status' => 403, 'corpo' => self::SEM_ACESSO);
        }
        $montada = self::resolverFilha($tela, $contexto, $nome, $pai);
        if ($montada instanceof Filha) {
            return $montada;
        }
        return array('status' => $montada['status'], 'corpo' => (string) ($montada['dados']['erro'] ?? self::NAO_ACHADO));
    }

    /**
     * As listas filhas que a pessoa pode abrir. Na inclusão o registro ainda não tem chave: a
     * lista vem sem rota e desabilitada, para a ficha mostrar que ela existe.
     *
     * @return list<array{id: string, rotulo: string, rota: string, habilitada: bool, edicao: string}>
     */
    private static function filhasDoRegistro(Base $tela, Contexto $contexto, ?string $acaoId): array
    {
        $filhas = array();
        foreach ($tela->filhas() as $nome => $filha) {
            $alvo = Busca::tela((string) $filha['tela']);
            $permissao = $alvo?->permissao();
            if ($alvo === null || ($permissao !== null && !$contexto->pode($permissao))) {
                continue;
            }
            $filhas[] = array(
                'id' => (string) $nome,
                'rotulo' => (string) $filha['rotulo'],
                'rota' => $acaoId === null ? '' : $tela->rota() . 'filha/' . $nome . '/' . rawurlencode($acaoId) . '/',
                'habilitada' => $acaoId !== null,
                'edicao' => ($filha['edicao'] ?? '') === 'aoLado' ? 'aoLado' : 'janela',
            );
        }
        return $filhas;
    }

    /**
     * GET inspetor/{chave}/?aba=: o que o inspetor da bancada mostra da linha focada (ADR 0049).
     * Só responde o registro que a lista da aba mostraria (Base::registroDoNumero). Leve: o
     * cabeçalho da tela (Base::cabecalho, com os valores do registro, se ela tem formulário e
     * cabeçalho) e as listas filhas com a quantidade de linhas, sem as linhas. A tela que tem mais
     * a dizer sobrescreve Base::inspetor.
     */
    private static function inspetor(Base $tela, Contexto $contexto, string $chave, string $aba): array
    {
        $grade = $aba === '' ? $tela->grade($contexto) : $tela->gradeDaAba($aba, $contexto);
        if ($grade !== null && \Fx\Framework\Grade\Procura::chaveCalculada($grade)) {
            // Reler a soma sem o filtro da lista daria outro valor: o inspetor fica com o da linha.
            return array('status' => 200, 'dados' => array('chave' => $chave));
        }
        if ($tela->registroDoNumero($contexto, $chave, $aba) !== $chave) {
            return self::erro(404, self::NAO_ACHADO);
        }
        $dados = array('chave' => $chave);
        $proprio = $tela->inspetor($contexto, $chave, $aba);
        if ($proprio === null) {
            $proprio = array();
            $formulario = $aba === '' ? $tela->formulario($contexto) : null;
            if ($formulario !== null) {
                $resultado = Gravacao::executar($tela, $formulario, $contexto, 'acaoId=' . rawurlencode($chave), array(), false, null);
                if ($resultado->erros === array() && $resultado->pedido->campos !== array()) {
                    $cabecalho = $tela->cabecalho($contexto, $resultado->pedido->campos, $chave);
                    if ($cabecalho !== array()) {
                        $proprio['cabecalho'] = $cabecalho;
                    }
                }
            }
        }
        if (!isset($proprio['cabecalho']) && ($aba !== '' || $tela->formulario($contexto) === null)) {
            $daLinha = self::cabecalhoDaLinha($tela, $contexto, $chave, $aba);
            if ($daLinha !== array()) {
                $proprio['cabecalho'] = $daLinha;
            }
        }
        $dados += $proprio;
        if ($aba === '') {
            $filhas = array();
            foreach (self::filhasDoRegistro($tela, $contexto, $chave) as $filha) {
                $montada = self::resolverFilha($tela, $contexto, $filha['id'], $chave);
                $grade = $montada instanceof Filha ? $montada->grade($contexto) : null;
                if ($grade === null || $contexto->banco === null) {
                    continue;
                }
                $contadas = $contexto->banco->consultar(Sql::contagem($grade, $grade->vinculo));
                $filha['total'] = is_array($contadas) && isset($contadas[0]) && is_array($contadas[0]) ? (int) reset($contadas[0]) : 0;
                $filhas[] = $filha;
            }
            if ($filhas !== array()) {
                $dados['filhas'] = $filhas;
            }
        }
        return array('status' => 200, 'dados' => $dados);
    }

    /** As colunas que o inspetor da tela só de lista mostra, além do título. */
    private const RESUMO_DA_LINHA = 14;

    /**
     * O cabeçalho do inspetor da lista que não tem formulário (as listas do S.R.M., as abas de
     * outra lista): o título e as colunas visíveis da própria linha, com o valor como a grade mostra.
     *
     * @return array{titulo?: string, resumo?: list<array{rotulo: string, valor: string}>, selos?: list<string>}
     */
    private static function cabecalhoDaLinha(Base $tela, Contexto $contexto, string $chave, string $aba): array
    {
        $grade = $aba === '' ? $tela->grade($contexto) : $tela->gradeDaAba($aba, $contexto);
        $linha = $grade === null ? null : \Fx\Framework\Grade\Procura::linha($contexto, $grade, $chave);
        if ($grade === null || $linha === null) {
            return array();
        }
        $colunaDoTitulo = Busca::colunaDoTexto($grade);
        $titulo = $colunaDoTitulo === null ? '' : \Fx\Framework\Grade\Celula::texto($colunaDoTitulo, $linha);
        $resumo = array();
        foreach (Sql::visiveis($grade->colunas) as $coluna) {
            if (count($resumo) >= self::RESUMO_DA_LINHA) {
                break;
            }
            if (!Sql::doSelect($coluna) || $coluna === $colunaDoTitulo) {
                continue;
            }
            $valor = trim(strip_tags(\Fx\Framework\Grade\Celula::texto($coluna, $linha)));
            $rotulo = trim((string) ($coluna['colunaTitulo'] ?? ''));
            if ($valor === '' || $rotulo === '') {
                continue;
            }
            $resumo[] = array('rotulo' => $rotulo, 'valor' => $valor);
        }
        return array('titulo' => $titulo !== '' ? $titulo : $tela->tituloEditar() . ' ' . $chave, 'resumo' => $resumo, 'selos' => array());
    }

    private static function existe(Contexto $contexto, Definicao $formulario, string $chave): bool
    {
        if ($contexto->banco === null || preg_match('/^[A-Za-z]\w*$/', $formulario->tabela) !== 1 || preg_match('/^[A-Za-z]\w*$/', $formulario->chave) !== 1) {
            return false;
        }
        $linhas = $contexto->banco->consultar(
            'SELECT 1 FROM ' . $formulario->tabela . ' WHERE ' . $formulario->chave . ' = ' . Literal::texto($chave) . ' LIMIT 1'
        );
        return is_array($linhas) && $linhas !== array();
    }

    public static function erro(int $status, string $mensagem): array
    {
        return array('status' => $status, 'dados' => array('erro' => $mensagem));
    }

    /**
     * A lista inteira em CSV, com o filtro e a ordem da tela, sem paginar (GET csv/ ou lista/{nome}/csv/).
     *
     * @return array{status: int, corpo: string}
     */
    public static function csv(Base $tela, Contexto $contexto, string $query, string $aba): array
    {
        $lida = self::exportada($tela, $contexto, $query, $aba);
        return $lida instanceof Resposta ? array('status' => 200, 'corpo' => $lida->csv) : $lida;
    }

    /** A mesma lista do CSV em PDF (Grade\Pdf), com o título da tela e o da aba. */
    public static function pdf(Base $tela, Contexto $contexto, string $query, string $aba): array
    {
        $lida = self::exportada($tela, $contexto, $query, $aba);
        if (!$lida instanceof Resposta) {
            return $lida;
        }
        $titulo = $tela->titulo() . ($aba !== '' ? ' - ' . $tela->abasDaLista()[$aba] : '');
        return array('status' => 200, 'corpo' => Pdf::montar($titulo, $lida->colunas, $lida->linhas), 'titulo' => $titulo);
    }

    /** A lista inteira com o filtro e a ordem do pedido, sem paginar; ou o erro a responder. */
    private static function exportada(Base $tela, Contexto $contexto, string $query, string $aba): Resposta|array
    {
        if (self::semAcesso($tela, $contexto)) {
            return array('status' => 403, 'corpo' => self::SEM_ACESSO);
        }
        $preparado = self::prepararLista($tela, $contexto, $query, $aba);
        if ($preparado === null) {
            return array('status' => 404, 'corpo' => self::NAO_ACHADO);
        }
        [$definicao, $gravada, $ordem, $esgotado] = $preparado;
        $pedido = new Pedido(
            $tela->rota(),
            Consulta::filtro($query, $definicao->filtros),
            exportar: true,
            ordem: $ordem,
            colunasExportar: Arranjo::colunasDoCsv($definicao, $gravada),
        );
        $resposta = self::ler($contexto, $definicao, $pedido, $esgotado);
        if ($resposta->tempoEsgotado) {
            return array('status' => 500, 'corpo' => self::TEMPO_ESGOTADO);
        }
        if ($resposta->erros !== array()) {
            return array('status' => 500, 'corpo' => self::FALHA_LEITURA);
        }
        return $resposta;
    }

    /** A lista que passou do tempo limite volta vazia, mas com as colunas e os filtros: a pessoa muda o período ali mesmo. */
    private static function ler(Contexto $contexto, Definicao $definicao, Pedido $pedido, bool $esgotado): Resposta
    {
        if (!$esgotado) {
            try {
                return Motor::abrir($contexto, $definicao, $pedido);
            } catch (TempoEsgotado) {
                // Responde como a que já esgotou ao preparar.
            }
        }
        return new Resposta('', Sql::visiveis($definicao->colunas), array(), total: 0, tempoEsgotado: true);
    }

    private static function gradeDe(Base $tela, Contexto $contexto, string $aba): ?Definicao
    {
        // A aba que aponta para outra tela não tem lista aqui: quem a responde é a tela de destino.
        if ($aba !== '' && !is_string($tela->abasDaLista()[$aba] ?? null)) {
            return null;
        }
        return $aba === '' ? $tela->grade($contexto) : $tela->gradeDaAba($aba, $contexto);
    }

    /**
     * A grade já com a pilha, o arranjo gravado e a ordem das linhas que esta resposta usa; e se o tempo limite acabou já aqui.
     *
     * @return array{0: Definicao, 1: array{ordem: string, colunas: list<string>, escondidas: list<string>, larguras?: array<string, int>, congelada?: string}|null, 2: string, 3: bool}|null
     */
    private static function prepararLista(Base $tela, Contexto $contexto, string $query, string $aba): ?array
    {
        $definicao = self::gradeDe($tela, $contexto, $aba);
        if ($definicao === null) {
            return null;
        }
        $esgotado = false;
        if ($definicao->conforme !== null) {
            try {
                $definicao = ($definicao->conforme)(Consulta::filtro($query, $definicao->filtros));
            } catch (TempoEsgotado) {
                $esgotado = true;
            }
        }
        $definicao = Pilha::aplicar($definicao, $contexto->camadas);
        $gravada = Arranjo::ler($contexto, $tela->chaveDaLista($aba));
        $valores = Consulta::valores($query);
        $bruta = $valores['ordem'] ?? null;
        $pedida = is_string($bruta) ? $bruta : '';
        // ordem= (string vazia) é a terceira ativação: esta resposta volta à ordem da tela.
        $pedeOrdemDaTela = is_string($bruta) && trim($bruta) === '';
        return array($definicao, $gravada, Arranjo::ordemEmUso($definicao, $pedida, $gravada, $pedeOrdemDaTela), $esgotado);
    }

    /** POST na rota da lista: grava o arranjo inteiro, ou apaga quando o corpo pede restaurar. */
    private static function gravarArranjo(Base $tela, Contexto $contexto, array $post, string $aba): array
    {
        $definicao = self::gradeDe($tela, $contexto, $aba);
        if ($definicao === null) {
            return self::erro(404, self::NAO_ACHADO);
        }
        $definicao = Pilha::aplicar($definicao, $contexto->camadas);
        $erro = Arranjo::gravar($contexto, $definicao, $tela->chaveDaLista($aba), $post);
        if ($erro === null) {
            return array('status' => 200, 'dados' => array('ok' => true));
        }
        if ($erro === Arranjo::SEM_COLUNA) {
            return array('status' => 200, 'dados' => array('ok' => false, 'geral' => $erro));
        }
        return self::erro(500, $erro);
    }

    private static function lista(Base $tela, Contexto $contexto, string $query, string $aba): array
    {
        $abas = $tela->abasDaLista();
        $preparado = self::prepararLista($tela, $contexto, $query, $aba);
        if ($preparado === null) {
            return self::erro(404, self::NAO_ACHADO);
        }
        [$definicao, $gravada, $ordem, $esgotado] = $preparado;
        if (Marcacao::semPai($definicao)) {
            return self::erro(404, self::NAO_ACHADO);
        }
        $pagina = (int) Consulta::valor($query, 'pagina');
        // A tela pede as linhas que cabem na altura dela; fora da faixa, vale o padrão.
        $tamanho = (int) Consulta::valor($query, 'tamanho');
        $tamanho = $tamanho >= self::TAMANHO_MINIMO && $tamanho <= self::TAMANHO_MAXIMO ? $tamanho : self::TAMANHO;
        // O filtro vem inteiro no pedido: quem lembra o filtro da pessoa é a tela do desktop.
        $pedido = new Pedido(
            $tela->rota(),
            Consulta::filtro($query, $definicao->filtros),
            pagina: $pagina > 0 ? $pagina : 1,
            tamanho: $tamanho,
            ordem: $ordem,
        );
        $resposta = self::ler($contexto, $definicao, $pedido, $esgotado);
        if ($resposta->erros !== array()) {
            // O HTML da grade já mostra o texto do banco (Html\Grade). A lista em JSON leva o mesmo motivo.
            $motivo = trim((string) ($resposta->erros['sql'] ?? ''));
            return self::erro(500, $motivo === '' ? self::FALHA_LEITURA : self::FALHA_LEITURA . ' ' . $motivo);
        }
        $recusa = self::recusaDeGravar($tela, $contexto, new Pedido($tela->rota() . 'form/'));
        $dados = Desenho::lista($tela, $definicao, $resposta, $pedido, $recusa, $contexto);
        $indicadores = $tela->indicadores($contexto, $aba);
        if ($indicadores !== array()) {
            $dados['indicadores'] = array_values($indicadores);
        }
        // A célula é alteração: vale a C029 da tela, não a recusa de incluir (a D053 não inclui e edita).
        $editaveis = Edicao::editaveis($tela, $contexto, $definicao);
        foreach ($dados['colunas'] as $indice => $coluna) {
            if (isset($editaveis[$coluna['id']])) {
                $dados['colunas'][$indice]['editavel'] = $editaveis[$coluna['id']];
                // A escolha mostra o rótulo da opção, e a célula do desktop volta dele para o valor.
                foreach ($dados['linhas'] as $linha => $item) {
                    $dados['linhas'][$linha]['celulas'][$indice] = Edicao::rotulo($editaveis[$coluna['id']], (string) ($item['celulas'][$indice] ?? ''));
                }
            }
            // A caixa S/N que grava em marcar/ (Servico\Marcacao).
            if (($definicao->marcacao['coluna'] ?? null) === $coluna['id']) {
                $dados['colunas'][$indice]['marcacao'] = true;
            }
        }
        $arranjo = Arranjo::paraResposta($definicao, $gravada, $ordem);
        if ($arranjo !== null) {
            $dados['arranjo'] = $arranjo;
        }
        $comandos = $tela->comandosDaLista($contexto, $aba);
        if ($comandos !== array()) {
            $dados['comandos'] = Desenho::comandos($comandos, $contexto);
        }
        // A principal diz quais abas a tela tem; a primeira é ela mesma, sem nome.
        if ($aba === '' && $abas !== array()) {
            $dados['abas'][] = array('id' => '', 'rotulo' => $tela->nome());
            foreach ($abas as $nome => $titulo) {
                if (!$tela->abaLigada((string) $nome, $contexto)) {
                    continue;
                }
                if (is_string($titulo)) {
                    $dados['abas'][] = array('id' => (string) $nome, 'rotulo' => $titulo);
                    continue;
                }
                // A aba de outra tela leva a rota dela; sem a C029 de lá ou desligada pela C031, não aparece.
                // Com uma lista de telas, vale a primeira que a pessoa pode abrir.
                foreach ((array) ($titulo['tela'] ?? '') as $rota) {
                    $destino = Busca::tela((string) $rota);
                    $permissao = $destino?->permissao();
                    if ($destino !== null && ($permissao === null || $contexto->pode($permissao)) && $destino->ligada($contexto)) {
                        $dados['abas'][] = array('id' => (string) $nome, 'rotulo' => (string) ($titulo['rotulo'] ?? ''), 'rota' => $destino->rota());
                        break;
                    }
                }
            }
        }
        return array('status' => 200, 'dados' => $dados);
    }

    private static function formulario(Base $tela, Contexto $contexto, string $query): array
    {
        $definicao = $tela->formulario($contexto);
        if ($definicao === null) {
            return self::erro(404, self::NAO_ACHADO);
        }
        $resultado = Gravacao::executar($tela, $definicao, $contexto, $query, array(), false, null);
        $acaoId = $resultado->pedido->acaoId;
        if ($resultado->erros !== array() || ($acaoId !== null && $resultado->pedido->campos === array())) {
            return self::erro(404, self::NAO_ACHADO);
        }
        $dados = Desenho::formulario(
            $resultado->definicao,
            $resultado->pedido->campos,
            $acaoId,
            self::recusaDeGravar($tela, $contexto, $resultado->pedido),
            $tela->cabecalho($contexto, $resultado->pedido->campos, $acaoId),
            $contexto,
        );
        $travar = $tela->travaCampos() && !$dados['gravar']['permitido'];
        foreach ($dados['campos'] as $indice => $campo) {
            if ($travar) {
                $dados['campos'][$indice]['somenteLeitura'] = true;
            }
            if ($campo['tipo'] === 'busca' && $campo['valor'] !== '') {
                $texto = Busca::texto($contexto, (string) ($resultado->definicao->campos[$campo['id']]['busca'] ?? ''), $campo['valor']);
                // O id que não está mais entre os da tela de destino, ou sem nome, aparece como está.
                $dados['campos'][$indice]['texto'] = $texto === null || $texto === '' ? $campo['valor'] : $texto;
            }
        }
        $comandos = $acaoId === null ? array() : $tela->comandos($contexto, $acaoId);
        if ($acaoId !== null && $tela->exclui()) {
            $comandos[] = Exclusao::comando($tela);
        }
        if ($comandos !== array()) {
            $dados['comandos'] = Desenho::comandos($comandos, $contexto);
        }
        $filhas = self::filhasDoRegistro($tela, $contexto, $acaoId);
        if ($filhas !== array()) {
            $dados['filhas'] = $filhas;
        }
        return array('status' => 200, 'dados' => $dados);
    }

    /** @param array<string, array{nome: string, origem: string}> $arquivos o do campo Regras::campoArquivo() é o que grava */
    private static function gravar(Base $tela, Contexto $contexto, string $query, array $post, array $arquivos): array
    {
        $definicao = $tela->formulario($contexto);
        if ($definicao === null) {
            return self::erro(404, self::NAO_ACHADO);
        }
        $campoArquivo = $tela->regras()->campoArquivo();
        $arquivo = $campoArquivo === '' ? null : ($arquivos[$campoArquivo] ?? null);
        $resultado = Gravacao::executar($tela, $definicao, $contexto, $query, $post, true, $arquivo);
        if (!$resultado->gravou) {
            return array('status' => 200, 'dados' => Desenho::recusa($resultado->erros));
        }
        return array('status' => 200, 'dados' => array('ok' => true, 'chave' => $resultado->id));
    }

    private static function calcular(Base $tela, Contexto $contexto, array $post): array
    {
        $definicao = $tela->formulario($contexto);
        $campo = (string) ($post['campo'] ?? '');
        if ($definicao === null) {
            return self::erro(404, self::NAO_ACHADO);
        }
        $definicao = Pilha::aplicar($definicao, $contexto->camadas);
        if (empty($definicao->campos[$campo]['calcula'])) {
            return self::erro(404, self::NAO_ACHADO);
        }
        $regras = $tela->regras();
        $acaoId = trim((string) ($post['acaoId'] ?? ''));
        if ($acaoId !== '' && !$regras->pertence($contexto, $acaoId)) {
            return array('status' => 200, 'dados' => array('valores' => new \stdClass(), 'aviso' => Gravacao::FORA_DA_TELA));
        }
        $dados = Gravacao::calculo($regras, $contexto, $definicao, array_intersect_key($post, $definicao->campos), $campo);
        // Sem valores, o JSON leva {} e não [].
        $dados['valores'] = (object) $dados['valores'];
        return array('status' => 200, 'dados' => $dados);
    }

    private static function opcoes(Base $tela, Contexto $contexto, string $query): array
    {
        $definicao = $tela->formulario($contexto);
        $campo = Consulta::valor($query, 'campo');
        if ($definicao === null) {
            return self::erro(404, self::NAO_ACHADO);
        }
        $definicao = Pilha::aplicar($definicao, $contexto->camadas);
        if (!isset($definicao->campos[$campo], $definicao->dependencias[$campo])) {
            return self::erro(404, self::NAO_ACHADO);
        }
        $dependencia = $definicao->dependencias[$campo];
        $resolvidos = Opcoes::resolver(
            $contexto->banco,
            array($campo => $definicao->campos[$campo]),
            array((string) $dependencia['campo'] => Consulta::valor($query, 'valor')),
            array($campo => $dependencia),
        );
        return array('status' => 200, 'dados' => array('opcoes' => Desenho::opcoes($resolvidos[$campo]['select'] ?? array())));
    }

    /**
     * O comando da lista passa por aqui antes de chegar à tela: a C029 dele e, na seleção, cada
     * chave marcada tem de ser desta tela (Regras::pertenceNaAba). Texto = recusa. O comando que não é da
     * lista (aba no 'aba' do envio) segue direto para a tela, como antes.
     */
    private static function conferirComandoDaLista(Base $tela, Contexto $contexto, string $nome, array &$post): ?string
    {
        $aba = (string) ($post['aba'] ?? '');
        if ($aba !== '' && !isset($tela->abasDaLista()[$aba])) {
            return null;
        }
        $comando = null;
        foreach ($tela->comandosDaLista($contexto, $aba) as $declarado) {
            if (($declarado['nome'] ?? '') === $nome) {
                $comando = $declarado;
            }
        }
        if ($comando === null) {
            return null;
        }
        $permissao = $comando['permissao'] ?? null;
        if ($permissao !== null && !$contexto->pode((int) $permissao)) {
            return Desenho::SEM_PERMISSAO_DO_COMANDO;
        }
        if (($comando['onde'] ?? '') !== 'selecao') {
            return null;
        }
        $chaves = $post['chaves'] ?? null;
        if (!is_array($chaves) || $chaves === array()) {
            return self::SEM_SELECAO;
        }
        $regras = $tela->regras();
        foreach ($chaves as $chave) {
            if (!is_string($chave) || $chave === '' || !$regras->pertenceNaAba($contexto, $chave, $aba)) {
                return Gravacao::FORA_DA_TELA;
            }
        }
        $post['chaves'] = array_values(array_unique($chaves));
        return null;
    }

    /**
     * Os campos 'arquivo' do comando declarado (na lista ou na ficha): o arquivo enviado vai para
     * $post[id] como {nome, origem}; o texto que vier no POST com esse id não vale. Sem arquivo,
     * ou com extensão fora de 'extensoes', o campo é recusado: erros por id.
     *
     * @return array<string, string>
     */
    private static function conferirArquivos(Base $tela, Contexto $contexto, string $nome, array &$post, array $arquivos): array
    {
        $chave = (string) ($post['chave'] ?? '');
        $declarados = array_merge(
            $tela->comandosDaLista($contexto, (string) ($post['aba'] ?? '')),
            $tela->comandos($contexto, $chave === '' ? null : $chave),
        );
        $erros = array();
        foreach ($declarados as $comando) {
            if (($comando['nome'] ?? '') !== $nome) {
                continue;
            }
            foreach ($comando['campos'] ?? array() as $campo) {
                if (($campo['tipo'] ?? '') !== 'arquivo') {
                    continue;
                }
                $id = (string) $campo['id'];
                unset($post[$id]);
                $arquivo = $arquivos[$id] ?? null;
                $extensoes = array_map('strtolower', $campo['extensoes'] ?? array());
                if (!is_array($arquivo) || ($arquivo['nome'] ?? '') === '') {
                    $erros[$id] = self::SEM_ARQUIVO;
                } elseif ($extensoes !== array() && !in_array(strtolower(pathinfo((string) $arquivo['nome'], PATHINFO_EXTENSION)), $extensoes, true)) {
                    $erros[$id] = 'O arquivo tem de ser ' . implode(' ou ', array_map(static fn (string $e): string => '.' . $e, $extensoes)) . '.';
                } else {
                    $post[$id] = array('nome' => (string) $arquivo['nome'], 'origem' => (string) $arquivo['origem']);
                }
            }
            break;
        }
        return $erros;
    }

    /**
     * O comando devolveu arquivo {nome, tipo, conteudo}: ele fica guardado e a resposta leva só o
     * endereço de uso único, na rota da tela (GET arquivo/{chave}/).
     */
    private static function entregar(Base $tela, Contexto $contexto, array $resposta): array
    {
        $arquivo = $resposta['arquivo'];
        $nome = (string) ($arquivo['nome'] ?? '');
        $chave = Entrega::guardar($contexto->entregas, $nome, (string) ($arquivo['tipo'] ?? ''), (string) ($arquivo['conteudo'] ?? ''));
        if ($chave === null) {
            return array('ok' => false, 'geral' => self::SEM_ENTREGA);
        }
        $resposta['arquivo'] = array('nome' => $nome, 'rota' => $tela->rota() . 'arquivo/' . $chave . '/');
        return $resposta;
    }

    /** A mesma trava que a gravação aplica (C029 da tela e Regras::recusa), dita antes de a pessoa tentar. */
    private static function recusaDeGravar(Base $tela, Contexto $contexto, Pedido $pedido): ?string
    {
        if (self::semAcesso($tela, $contexto)) {
            return Base::SEM_PERMISSAO;
        }
        return $tela->regras()->recusa($contexto, $pedido);
    }

    private static function semAcesso(Base $tela, Contexto $contexto): bool
    {
        $permissao = $tela->permissao();
        if ($permissao !== null && !$contexto->pode($permissao)) {
            return true;
        }
        foreach ($tela->tambemExige() as $outra) {
            if (!$contexto->pode($outra)) {
                return true;
            }
        }
        $uma = $tela->ouExige();
        if ($uma !== array()) {
            foreach ($uma as $outra) {
                if ($contexto->pode($outra)) {
                    return false;
                }
            }
            return true;
        }
        return false;
    }
}
