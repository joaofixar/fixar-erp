<?php

namespace Fx\Framework\Servico;

use Fx\Framework\Banco\Conexao;
use Fx\Framework\Consulta;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Formulario\Arquivo;
use Fx\Framework\Formulario\Auditoria;
use Fx\Framework\Formulario\Busca;
use Fx\Framework\Formulario\Gravacao as FormularioGravacao;
use Fx\Framework\Formulario\Opcoes;
use Fx\Framework\Formulario\Tabelas;
use Fx\Framework\Formulario\Validacao;
use Fx\Framework\Literal;
use Fx\Framework\Pedido;
use Fx\Framework\Pilha;
use Fx\Framework\Seguranca\Senha;
use Fx\Framework\Tela as Motor;
use Fx\Framework\Tela\Base;
use Fx\Framework\Tela\Regras;
use Fx\Framework\Seguranca\Acesso;

/**
 * Abre o formulário de uma tela e grava: permissão, validação, transação com os ganchos das Regras,
 * arquivo enviado e a auditoria T162 depois do commit.
 *
 * executar() faz o trabalho e devolve o Resultado; Servico\Json o desenha.
 */
final class Gravacao
{
    private const FALHA_BANCO = 'Não foi possível gravar na base local.';
    public const FORA_DA_TELA = 'Este registro não é desta tela.';

    /**
     * @param array{nome?: string, origem?: string}|null $arquivo o arquivo enviado, já conferido pelo PHP
     * @param bool $emLote quem chama abriu a transação e a fecha (o editar todos da grade): aqui não se
     *                     inicia, confirma nem desfaz, e a auditoria volta em Resultado::$auditoria para depois do commit
     */
    public static function executar(
        Base $tela,
        Definicao $definicao,
        Contexto $contexto,
        string $query,
        array $post,
        bool $gravar,
        ?array $arquivo,
        bool $emLote = false,
    ): Resultado {
        $definicao = Pilha::aplicar($definicao, $contexto->camadas);
        $regras = $tela->regras();
        $banco = $contexto->banco;
        $acaoId = Consulta::valor($query, 'acaoId');
        if ($acaoId === '' && isset($post['acaoId'])) {
            $acaoId = trim((string) $post['acaoId']);
        }
        $campoArquivo = $regras->campoArquivo();
        $nomeArquivo = '';
        $origemArquivo = '';
        if ($campoArquivo !== '' && is_array($arquivo)) {
            $nomeArquivo = trim((string) ($arquivo['nome'] ?? ''));
            $origemArquivo = (string) ($arquivo['origem'] ?? '');
        }
        $recusaArquivo = $gravar && $nomeArquivo !== '' ? $regras->recusaArquivo($nomeArquivo, $post) : null;
        if ($gravar && $campoArquivo !== '') {
            // Só o nome do arquivo enviado vai para a coluna; nunca o que veio digitado no POST.
            unset($post[$campoArquivo]);
            if ($nomeArquivo !== '') {
                $post[$campoArquivo] = $nomeArquivo;
            }
        }
        unset($post['uploadArquivo']);
        $valores = $gravar ? self::enviados($definicao, $post) : self::carregar($banco, $definicao, $acaoId, $contexto->empresa);
        if ($gravar) {
            $valores = self::calculo($regras, $contexto, $definicao, $valores, '')['valores'] + $valores;
        } elseif (self::temConferencia($definicao)) {
            // A ficha aberta já mostra o que só se confere (as alíquotas da classificação gravada).
            $valores = array_intersect_key(
                self::calculo($regras, $contexto, $definicao, $valores, '')['valores'],
                array_filter($definicao->campos, static fn (mixed $campo, int|string $id): bool => self::conferencia($definicao, (string) $id), ARRAY_FILTER_USE_BOTH),
            ) + $valores;
        }
        $definicao->campos = Opcoes::resolver($banco, $definicao->campos, $valores, $definicao->dependencias);
        $pedido = new Pedido(
            $tela->rota() . 'form/',
            array(),
            $valores,
            $acaoId !== '' ? $acaoId : null,
        );
        // A tela do registro da sessão só abre e grava esse registro: nem inclui, nem abre outro.
        $registro = $tela->registro($contexto);
        if (($registro !== null && $acaoId !== $registro) || ($acaoId !== '' && !$regras->pertence($contexto, $acaoId))) {
            return new Resultado($definicao, $pedido, array('_permissao' => self::FORA_DA_TELA));
        }
        if ($recusaArquivo !== null) {
            return new Resultado($definicao, $pedido, array('_arquivo' => $recusaArquivo));
        }
        if (!$gravar) {
            return new Resultado($definicao, $pedido);
        }
        // A pilha já foi aplicada acima: o motor não aplica de novo.
        $semCamadas = clone $contexto;
        $semCamadas->camadas = array();
        // O modo estrito da base: vazio em data ou número vira NULL (Formulario\Colunas).
        \Fx\Framework\Formulario\Colunas::carregar($banco, $definicao->tabela);
        Tabelas::carregar($banco, $definicao);
        $resposta = Motor::abrir($semCamadas, $definicao, $pedido);
        if ($resposta->erros !== array() || $resposta->sql === '') {
            return new Resultado($definicao, $pedido, $resposta->erros);
        }
        $errosDaTela = self::naoAchados($contexto, $definicao, $pedido->campos) + $regras->erros($contexto, $pedido);
        if ($errosDaTela !== array()) {
            return new Resultado($definicao, $pedido, $errosDaTela);
        }
        if ($banco === null || (!$emLote && !$banco->iniciar())) {
            return new Resultado($definicao, $pedido, array('_banco' => self::FALHA_BANCO));
        }
        $inserindo = $pedido->acaoId === null || $pedido->acaoId === '';
        $antes = $inserindo ? array() : self::registroAtual($banco, $definicao, (string) $pedido->acaoId);
        $idExecutado = $banco->executar($resposta->sql);
        if ($idExecutado === false || ($inserindo && ($idExecutado === '' || $idExecutado === '0'))) {
            return self::desfazer($banco, $definicao, $pedido, $emLote);
        }
        $id = $inserindo ? (string) $idExecutado : (string) $pedido->acaoId;
        // A auxiliar vem logo depois da principal. Na inclusão, os gatilhos criam as linhas ligadas e
        // as ligadas recebem o enviado depois; na alteração, os gatilhos já leem as ligadas gravadas
        // (ADR 0026).
        $outras = Tabelas::gravacoes($definicao, $pedido->campos, $id, $inserindo, $contexto->empresa);
        $gatilhos = $inserindo ? $regras->depoisDeIncluir($contexto, $id) : $regras->depoisDeAlterar($contexto, $id);
        if ($gatilhos === false) {
            return self::desfazer($banco, $definicao, $pedido, $emLote);
        }
        $passos = array_merge(
            $outras['auxiliar'],
            $inserindo ? $gatilhos : $outras['ligadas'],
            $inserindo ? $outras['ligadas'] : $gatilhos,
        );
        $auditorias = array();
        $segredos = self::segredos($definicao, $pedido->campos);
        foreach ($passos as $passo) {
            $sql = is_array($passo) ? $passo['sql'] : $passo;
            $antesDoPasso = is_array($passo) ? self::linhas($banco, $passo) : array();
            if ($banco->executar($sql) === false) {
                return self::desfazer($banco, $definicao, $pedido, $emLote);
            }
            if (is_array($passo)) {
                $acao = $inserindo && $passo['tabela'] === $definicao->tabela . 'A' ? 'I' : 'U';
                foreach (self::linhas($banco, $passo) as $linha => $depois) {
                    $auditorias[] = Auditoria::sql($acao, $passo['tabela'], (string) $linha, Auditoria::alterados($antesDoPasso[$linha] ?? array(), $depois), $sql, $contexto->usuario, $contexto->ip, $segredos);
                }
            }
        }
        $depois = self::registroAtual($banco, $definicao, $id);
        if ($nomeArquivo !== '') {
            $falha = self::guardarArquivo($regras, $contexto->dados, $id, $nomeArquivo, $origemArquivo, $depois);
            if ($falha !== null) {
                $banco->desfazer();
                return new Resultado($definicao, $pedido, array('_arquivo' => $falha));
            }
        }
        if (!$emLote && !$banco->confirmar()) {
            $banco->desfazer();
            return new Resultado($definicao, $pedido, array('_banco' => self::FALHA_BANCO));
        }
        if (!$emLote) {
            Acesso::refletir($banco, $definicao->tabela, $depois);
        }
        // A T162 é MyISAM e não entra na transação: só audita o que foi confirmado.
        // shortcut: falha na auditoria não desfaz a gravação nem avisa; quando houver log do fx, registrar ali.
        array_unshift($auditorias, Auditoria::sql(
            $inserindo ? 'I' : 'U',
            $definicao->tabela,
            $id,
            Auditoria::alterados($antes, $depois),
            $resposta->sql,
            $contexto->usuario,
            $contexto->ip,
            $segredos,
        ));
        $auditorias = array_values(array_filter($auditorias));
        if ($emLote) {
            return new Resultado($definicao, $pedido, gravou: true, id: $id, auditorias: $auditorias);
        }
        foreach ($auditorias as $auditoria) {
            $banco->executar($auditoria);
        }
        return new Resultado($definicao, $pedido, gravou: true, id: $id);
    }

    private static function guardarArquivo(Regras $regras, string $diretorio, string $id, string $nome, string $origem, array $registro): ?string
    {
        if (preg_match('/^[A-Za-z0-9_-]+$/', $id) !== 1 || $diretorio === '') {
            return Regras::FALHA_ARQUIVO;
        }
        return Arquivo::guardar($origem, $regras->destinoArquivo($diretorio, $id, $nome, $registro)) ? null : Regras::FALHA_ARQUIVO;
    }

    private static function desfazer(Conexao $banco, Definicao $definicao, Pedido $pedido, bool $emLote = false): Resultado
    {
        if (!$emLote) {
            $banco->desfazer();
        }
        $erro = $banco->erro();
        return new Resultado($definicao, $pedido, array('_banco' => $erro !== '' ? $erro : self::FALHA_BANCO));
    }

    private static function registroAtual(Conexao $banco, Definicao $definicao, string $id): array
    {
        if ($id === '' || !self::nome($definicao->tabela) || !self::nome($definicao->chave)) {
            return array();
        }
        $linhas = $banco->consultar(
            'SELECT * FROM ' . $definicao->tabela . ' WHERE ' . $definicao->chave . ' = ' . Literal::texto($id) . ' LIMIT 1'
        );
        return is_array($linhas) && isset($linhas[0]) && is_array($linhas[0]) ? $linhas[0] : array();
    }

    /**
     * As linhas que um passo de Tabelas::gravacoes muda, pela chave delas (<T>_Id), para a T162.
     *
     * @param array{tabela: string, linhas: string} $passo
     * @return array<string, array<string, mixed>>
     */
    private static function linhas(Conexao $banco, array $passo): array
    {
        $linhas = array();
        if ($passo['linhas'] === '') {
            return $linhas;
        }
        foreach ($banco->consultar($passo['linhas']) ?: array() as $linha) {
            if (is_array($linha) && isset($linha[$passo['tabela'] . '_Id'])) {
                $linhas[(string) $linha[$passo['tabela'] . '_Id']] = $linha;
            }
        }
        return $linhas;
    }

    private static function carregar(?Conexao $banco, Definicao $definicao, string $acaoId, int $empresa): array
    {
        if (
            $banco === null
            || $acaoId === ''
            || preg_match('/^[A-Za-z0-9_-]+$/', $acaoId) !== 1
            || !self::nome($definicao->tabela)
            || !self::nome($definicao->chave)
        ) {
            return array();
        }
        $colunas = array();
        foreach ($definicao->campos as $id => $campo) {
            // Campo 'reject' (botão, formId) não é coluna: no SELECT, derrubaria a leitura inteira.
            if (
                is_array($campo)
                && empty($campo['reject'])
                && (string) ($campo['type'] ?? '') !== 'file'
                && self::nome((string) $id)
                // Campo de nenhuma tabela (conta da tela, apoio) derrubaria a leitura inteira.
                && Tabelas::de($definicao, (string) $id) !== null
            ) {
                $colunas[] = (string) $id;
            }
        }
        if ($colunas === array()) {
            return array();
        }
        $linhas = $banco->consultar(Tabelas::leitura($definicao, $colunas, $acaoId, $empresa));
        if (!is_array($linhas) || !isset($linhas[0]) || !is_array($linhas[0])) {
            return array();
        }
        $valores = array();
        foreach ($linhas[0] as $coluna => $valor) {
            $texto = $valor === null ? '' : (string) $valor;
            $campo = $definicao->campos[$coluna] ?? array();
            $tipo = (string) ($campo['type'] ?? '');
            // Como o automacaoFormulario.php do legado mostra (1478-1503).
            if (($tipo === 'data' || $tipo === 'dataHora') && preg_match('/^(\d{4})-(\d{2})-(\d{2})(?: (\d{2}:\d{2}))?/', $texto, $data)) {
                $texto = $tipo === 'dataHora' && $data[1] === '0000' ? '' : $data[3] . '/' . $data[2] . '/' . $data[1] . ($tipo === 'dataHora' ? ' ' . ($data[4] ?? '00:00') : '');
            } elseif ($tipo === 'moeda' && is_numeric($texto)) {
                $texto = number_format((float) $texto, FormularioGravacao::casas($campo), ',', '.');
            } elseif ($tipo === 'tempo' && preg_match('/^(\d{2}:\d{2})/', $texto, $hora)) {
                $texto = $hora[1];
            }
            $valores[(string) $coluna] = $texto;
        }
        return $valores;
    }

    /**
     * Regras::calcular, só com o que a tela pode receber: campo dela, que não é somente leitura.
     *
     * @return array{valores: array<string, string>, aviso?: string}
     */
    public static function calculo(Regras $regras, Contexto $contexto, Definicao $definicao, array $valores, string $campo): array
    {
        $resposta = $regras->calcular($contexto, $valores, $campo);
        $saida = array('valores' => array());
        foreach ((array) ($resposta['valores'] ?? array()) as $id => $valor) {
            $definido = $definicao->campos[$id] ?? null;
            if (is_array($definido) && (!FormularioGravacao::bloqueado($definido) || self::conferencia($definicao, (string) $id))) {
                $saida['valores'][(string) $id] = (string) $valor;
            }
        }
        if (($resposta['aviso'] ?? '') !== '') {
            $saida['aviso'] = (string) $resposta['aviso'];
        }
        return $saida;
    }

    /**
     * Campo só de conferência: somente leitura e de nenhuma tabela (fx_...). O cálculo o preenche e a
     * gravação nunca o lê, porque não é coluna.
     */
    private static function conferencia(Definicao $definicao, string $id): bool
    {
        $campo = $definicao->campos[$id] ?? null;
        return is_array($campo) && !empty($campo['readonly']) && empty($campo['reject'])
            && Tabelas::de($definicao, $id) === null;
    }

    private static function temConferencia(Definicao $definicao): bool
    {
        foreach (array_keys($definicao->campos) as $id) {
            if (self::conferencia($definicao, (string) $id)) {
                return true;
            }
        }
        return false;
    }

    private static function enviados(Definicao $definicao, array $post): array
    {
        $saida = array();
        foreach ($definicao->campos as $id => $campo) {
            if (is_array($campo) && array_key_exists($id, $post)) {
                $saida[(string) $id] = $post[$id];
            }
        }
        return $saida;
    }

    private static function nome(string $nome): bool
    {
        return preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $nome) === 1;
    }

    /**
     * O id que o campo grava tem de existir: o da busca entre os da tela de destino, o do
     * existe:<coluna> na tabela da coluna. O id vem do navegador.
     *
     * @return array<string, string> campo => mensagem
     */
    private static function naoAchados(Contexto $contexto, Definicao $definicao, array $valores): array
    {
        $erros = array();
        foreach ($definicao->campos as $id => $campo) {
            if (!is_array($campo) || FormularioGravacao::bloqueado($campo)) {
                continue;
            }
            $valor = $valores[$id] ?? '';
            if (is_array($valor) || trim((string) $valor) === '') {
                continue;
            }
            $valor = trim((string) $valor);
            if (($campo['type'] ?? '') === 'busca' && Busca::texto($contexto, (string) ($campo['busca'] ?? ''), $valor) === null) {
                $erros[(string) $id] = Busca::NAO_ACHADO;
                continue;
            }
            $coluna = Validacao::existe($campo);
            if ($coluna !== null && !self::existeNaBase($contexto, $coluna, $valor)) {
                // Como o rVerificaFK do legado (bibliotecas/restricoes.php:236), sem o SQL na mensagem.
                $erros[(string) $id] = 'A entrada (' . $valor . ') não existe na tabela (' . strstr($coluna, '_', true) . ').';
            }
        }
        return $erros;
    }

    /** "D009_Id" = '7' existe na D009? Sem base, não existe. */
    private static function existeNaBase(Contexto $contexto, string $coluna, string $valor): bool
    {
        if ($contexto->banco === null) {
            return false;
        }
        $tabela = strstr($coluna, '_', true);
        $linhas = $contexto->banco->consultar('SELECT ' . $coluna . ' FROM ' . $tabela . ' WHERE ' . $coluna . ' = ' . Literal::texto($valor) . ' LIMIT 1');
        return is_array($linhas) && $linhas !== array();
    }

    /** Coluna segredo => o literal SQL que se grava nela (vazio: não se grava), para a T162 mascarar. */
    private static function segredos(Definicao $definicao, array $campos): array
    {
        // A senha de login (o hash e o histórico) também vai mascarada: um gatilho pode gravá-la.
        $segredos = array_fill_keys(Senha::COLUNAS, '');
        foreach ($definicao->campos as $id => $campo) {
            // O segredo 'reject' não é coluna: não vai a SQL nenhum.
            if (is_array($campo) && !empty($campo['segredo']) && empty($campo['reject'])) {
                $pares = FormularioGravacao::pares($definicao, $campos, Tabelas::de($definicao, (string) $id));
                $segredos[(string) $id] = $pares[$id] ?? '';
            }
        }
        return $segredos;
    }
}
