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
use Fx\Framework\Formulario\Validacao;
use Fx\Framework\Html\Fragmento;
use Fx\Framework\Literal;
use Fx\Framework\Pedido;
use Fx\Framework\Pilha;
use Fx\Framework\Resposta;
use Fx\Framework\Tela as Motor;
use Fx\Framework\Tela\Base;
use Fx\Framework\Tela\Regras;

/**
 * Abre o formulário de uma tela e grava: permissão, validação, transação com os ganchos das Regras,
 * arquivo enviado e a auditoria T162 depois do commit.
 *
 * executar() faz o trabalho e devolve o Resultado; atender() desenha esse resultado em HTML.
 * O desenho em JSON (Servico\Json) parte do mesmo executar().
 */
final class Gravacao
{
    private const FALHA_BANCO = 'Não foi possível gravar na base local.';
    public const FORA_DA_TELA = 'Este registro não é desta tela.';

    /**
     * @param array{nome?: string, origem?: string}|null $arquivo o arquivo enviado, já conferido pelo PHP
     */
    public static function atender(
        Base $tela,
        Definicao $definicao,
        Contexto $contexto,
        string $query,
        array $post,
        bool $gravar,
        ?array $arquivo,
        string $diretorioArquivo,
        string $divId,
    ): string {
        $resultado = self::executar($tela, $definicao, $contexto, $query, $post, $gravar, $arquivo, $diretorioArquivo, $divId);
        if ($resultado->gravou) {
            return Fragmento::comandos($resultado->comandos, $resultado->pedido);
        }
        return self::mostrar($resultado->definicao, $resultado->pedido, $resultado->erros);
    }

    /**
     * @param array{nome?: string, origem?: string}|null $arquivo o arquivo enviado, já conferido pelo PHP
     */
    public static function executar(
        Base $tela,
        Definicao $definicao,
        Contexto $contexto,
        string $query,
        array $post,
        bool $gravar,
        ?array $arquivo,
        string $diretorioArquivo,
        string $divId,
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
        $valores = $gravar ? self::enviados($definicao, $post) : self::carregar($banco, $definicao, $acaoId);
        if ($gravar) {
            $valores = self::calculo($regras, $contexto, $definicao, $valores, '')['valores'] + $valores;
        }
        $definicao->campos = Opcoes::resolver($banco, $definicao->campos, $valores, $definicao->dependencias);
        $pedido = new Pedido(
            $tela->rota() . 'form/',
            array(),
            $valores,
            $acaoId !== '' ? $acaoId : null,
            divId: $divId,
        );
        if ($acaoId !== '' && !$regras->pertence($contexto, $acaoId)) {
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
        $resposta = Motor::abrir($semCamadas, $definicao, $pedido);
        if ($resposta->erros !== array() || $resposta->sql === '') {
            return new Resultado($definicao, $pedido, $resposta->erros);
        }
        $errosDaTela = self::naoAchados($contexto, $definicao, $pedido->campos) + $regras->erros($contexto, $pedido);
        if ($errosDaTela !== array()) {
            return new Resultado($definicao, $pedido, $errosDaTela);
        }
        if ($banco === null || !$banco->iniciar()) {
            return new Resultado($definicao, $pedido, array('_banco' => self::FALHA_BANCO));
        }
        $inserindo = $pedido->acaoId === null || $pedido->acaoId === '';
        $antes = $inserindo ? array() : self::registroAtual($banco, $definicao, (string) $pedido->acaoId);
        $idExecutado = $banco->executar($resposta->sql);
        if ($idExecutado === false || ($inserindo && ($idExecutado === '' || $idExecutado === '0'))) {
            return self::desfazer($banco, $definicao, $pedido);
        }
        $id = $inserindo ? (string) $idExecutado : (string) $pedido->acaoId;
        $gatilhos = $inserindo ? $regras->depoisDeIncluir($contexto, $id) : $regras->depoisDeAlterar($contexto, $id);
        foreach ($gatilhos as $gatilho) {
            if ($banco->executar($gatilho) === false) {
                return self::desfazer($banco, $definicao, $pedido);
            }
        }
        $depois = self::registroAtual($banco, $definicao, $id);
        if ($nomeArquivo !== '') {
            $falha = self::guardarArquivo($regras, $diretorioArquivo, $id, $nomeArquivo, $origemArquivo);
            if ($falha !== null) {
                $banco->desfazer();
                return new Resultado($definicao, $pedido, array('_arquivo' => $falha));
            }
        }
        if (!$banco->confirmar()) {
            $banco->desfazer();
            return new Resultado($definicao, $pedido, array('_banco' => self::FALHA_BANCO));
        }
        // A T162 é MyISAM e não entra na transação: só audita o que foi confirmado.
        // shortcut: falha na auditoria não desfaz a gravação nem avisa; quando houver log do fx, registrar ali.
        $auditoria = Auditoria::sql(
            $inserindo ? 'I' : 'U',
            $definicao->tabela,
            $id,
            Auditoria::alterados($antes, $depois),
            $resposta->sql,
            $contexto->usuario,
            $contexto->ip,
        );
        if ($auditoria !== '') {
            $banco->executar($auditoria);
        }
        return new Resultado($definicao, $pedido, gravou: true, comandos: $resposta->comandos, id: $id);
    }

    private static function guardarArquivo(Regras $regras, string $diretorio, string $id, string $nome, string $origem): ?string
    {
        if (preg_match('/^[A-Za-z0-9_-]+$/', $id) !== 1 || $diretorio === '') {
            return Regras::FALHA_ARQUIVO;
        }
        return Arquivo::guardar($origem, $regras->destinoArquivo($diretorio, $id, $nome)) ? null : Regras::FALHA_ARQUIVO;
    }

    private static function desfazer(Conexao $banco, Definicao $definicao, Pedido $pedido): Resultado
    {
        $banco->desfazer();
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

    private static function carregar(?Conexao $banco, Definicao $definicao, string $acaoId): array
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
            ) {
                $colunas[] = (string) $id;
            }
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
            if (is_array($definido) && !FormularioGravacao::bloqueado($definido)) {
                $saida['valores'][(string) $id] = (string) $valor;
            }
        }
        if (($resposta['aviso'] ?? '') !== '') {
            $saida['aviso'] = (string) $resposta['aviso'];
        }
        return $saida;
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

    private static function mostrar(Definicao $definicao, Pedido $pedido, array $erros): string
    {
        $colunas = array();
        foreach ($definicao->campos as $id => $campo) {
            if (is_array($campo)) {
                $campo['id'] = (string) $id;
                $colunas[] = $campo;
            }
        }
        return Fragmento::formulario(new Resposta('', $colunas, $erros), $pedido, true);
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
}
