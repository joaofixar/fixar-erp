<?php

namespace Fx\Framework\Servico;

use Fx\Framework\Consulta;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Formulario\Busca;
use Fx\Framework\Formulario\Opcoes;
use Fx\Framework\Json\Desenho;
use Fx\Framework\Pedido;
use Fx\Framework\Pilha;
use Fx\Framework\Tela as Motor;
use Fx\Framework\Tela\Base;

/**
 * A mesma tela, respondida em JSON para o desktop novo (docs/adr/0020). O caminho depois de
 * /fx/{modulo}/{tela}/ diz o que se pede:
 *
 *   GET   (vazio)               a lista: colunas, filtros, linhas da página e o total
 *   GET   lista/{nome}/         a lista de uma aba ao lado da principal (Tela\Base::abasDaLista)
 *         A lista aceita ordem={id da coluna} ou ordem=-{id} (decrescente), nas colunas ordenaveis.
 *   GET   csv/, lista/{nome}/csv/   a lista inteira em CSV, sem paginar (Json::csv; responde text/csv)
 *   GET   form/?acaoId=         o formulário, com o registro ou os valores iniciais
 *   POST  form/                 grava; devolve a chave, ou os erros por campo
 *   GET   form/opcoes/?campo=&valor=   as opções de um campo que depende de outro (cidade pela UF)
 *   POST  form/calcular/        o que o servidor calcula ao sair de um campo (Regras::calcular); não grava
 *   GET   consulta/{nome}/      pergunta da tela, sem gravar (Tela\Base::consulta)
 *   POST  comando/{nome}/       ação da tela fora do formulário (Tela\Base::comando); o da lista
 *                               leva a 'aba' e, na seleção, as 'chaves' marcadas
 *   POST  comando/excluir/      exclui o registro, se a tela exclui() (Servico\Exclusao)
 *
 * Quem não tem a C029 da tela não lê nada dela: aqui a permissão vale também para abrir.
 */
final class Json
{
    private const TAMANHO = 20;
    public const SEM_ACESSO = 'Você não possui permissão para abrir esta tela.';
    public const FALHA_LEITURA = 'Não foi possível ler os dados na base.';
    private const NAO_ACHADO = 'Não encontrado.';
    public const SEM_SELECAO = 'Marque ao menos uma linha.';

    /**
     * @return array{status: int, dados: array}
     */
    public static function atender(Base $tela, Contexto $contexto, string $caminho, string $query, array $post, bool $envio): array
    {
        $permissao = $tela->permissao();
        if ($permissao !== null && !$contexto->pode($permissao)) {
            return self::erro(403, self::SEM_ACESSO);
        }
        $partes = $caminho === '' ? array() : explode('/', $caminho);
        $primeira = $partes[0] ?? '';
        $segunda = $partes[1] ?? '';
        if ($primeira === '') {
            return $envio ? self::erro(405, 'A lista só se lê.') : self::lista($tela, $contexto, $query, '');
        }
        if ($primeira === 'lista' && $segunda !== '' && !$envio) {
            return self::lista($tela, $contexto, $query, $segunda);
        }
        if ($primeira === 'form' && $segunda === 'opcoes' && !$envio) {
            return self::opcoes($tela, $contexto, $query);
        }
        if ($primeira === 'form' && $segunda === 'calcular' && $envio) {
            return self::calcular($tela, $contexto, $post);
        }
        if ($primeira === 'form' && $segunda === '') {
            return $envio ? self::gravar($tela, $contexto, $query, $post) : self::formulario($tela, $contexto, $query);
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
            $resposta = $tela->comando($segunda, $contexto, $post);
            return $resposta === null ? self::erro(404, self::NAO_ACHADO) : array('status' => 200, 'dados' => $resposta);
        }
        return self::erro(404, self::NAO_ACHADO);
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
        $permissao = $tela->permissao();
        if ($permissao !== null && !$contexto->pode($permissao)) {
            return array('status' => 403, 'corpo' => self::SEM_ACESSO);
        }
        $definicao = self::gradeDe($tela, $contexto, $aba);
        if ($definicao === null) {
            return array('status' => 404, 'corpo' => self::NAO_ACHADO);
        }
        $pedido = new Pedido(
            $tela->rota(),
            Consulta::filtro($query, $definicao->filtros),
            exportar: true,
            ordem: Consulta::valor($query, 'ordem'),
        );
        $resposta = Motor::abrir($contexto, $definicao, $pedido);
        if ($resposta->erros !== array()) {
            return array('status' => 500, 'corpo' => self::FALHA_LEITURA);
        }
        return array('status' => 200, 'corpo' => $resposta->csv);
    }

    private static function gradeDe(Base $tela, Contexto $contexto, string $aba): ?Definicao
    {
        if ($aba !== '' && !isset($tela->abasDaLista()[$aba])) {
            return null;
        }
        return $aba === '' ? $tela->grade($contexto) : $tela->gradeDaAba($aba, $contexto);
    }

    private static function lista(Base $tela, Contexto $contexto, string $query, string $aba): array
    {
        $abas = $tela->abasDaLista();
        $definicao = self::gradeDe($tela, $contexto, $aba);
        if ($definicao === null) {
            return self::erro(404, self::NAO_ACHADO);
        }
        $pagina = (int) Consulta::valor($query, 'pagina');
        // O filtro vem inteiro no pedido: quem lembra o filtro da pessoa é a tela do desktop.
        $pedido = new Pedido(
            $tela->rota(),
            Consulta::filtro($query, $definicao->filtros),
            pagina: $pagina > 0 ? $pagina : 1,
            tamanho: self::TAMANHO,
            ordem: Consulta::valor($query, 'ordem'),
        );
        $resposta = Motor::abrir($contexto, $definicao, $pedido);
        if ($resposta->erros !== array()) {
            return self::erro(500, self::FALHA_LEITURA);
        }
        $recusa = self::recusaDeGravar($tela, $contexto, new Pedido($tela->rota() . 'form/'));
        $dados = Desenho::lista($tela, $definicao, $resposta, $pedido, $recusa);
        $comandos = $tela->comandosDaLista($contexto, $aba);
        if ($comandos !== array()) {
            $dados['comandos'] = Desenho::comandos($comandos, $contexto);
        }
        // A principal diz quais abas a tela tem; a primeira é ela mesma, sem nome.
        if ($aba === '' && $abas !== array()) {
            $dados['abas'][] = array('id' => '', 'rotulo' => $tela->nome());
            foreach ($abas as $nome => $titulo) {
                $dados['abas'][] = array('id' => (string) $nome, 'rotulo' => (string) $titulo);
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
        $resultado = Gravacao::executar($tela, $definicao, $contexto, $query, array(), false, null, '', '');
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
        );
        foreach ($dados['campos'] as $indice => $campo) {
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
        return array('status' => 200, 'dados' => $dados);
    }

    private static function gravar(Base $tela, Contexto $contexto, string $query, array $post): array
    {
        $definicao = $tela->formulario($contexto);
        if ($definicao === null) {
            return self::erro(404, self::NAO_ACHADO);
        }
        $resultado = Gravacao::executar($tela, $definicao, $contexto, $query, $post, true, null, '', '');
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
     * chave marcada tem de ser desta tela (Regras::pertence). Texto = recusa. O comando que não é da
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
            if (!is_string($chave) || $chave === '' || !$regras->pertence($contexto, $chave)) {
                return Gravacao::FORA_DA_TELA;
            }
        }
        $post['chaves'] = array_values(array_unique($chaves));
        return null;
    }

    /** A mesma trava que a gravação aplica (C029 da tela e Regras::recusa), dita antes de a pessoa tentar. */
    private static function recusaDeGravar(Base $tela, Contexto $contexto, Pedido $pedido): ?string
    {
        $permissao = $tela->permissao();
        if ($permissao !== null && !$contexto->pode($permissao)) {
            return Base::SEM_PERMISSAO;
        }
        return $tela->regras()->recusa($contexto, $pedido);
    }
}
