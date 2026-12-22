<?php

namespace Fx\Framework\Servico;

use Fx\Framework\Consulta;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Formulario\Gravacao as FormularioGravacao;
use Fx\Framework\Formulario\Tabelas;
use Fx\Framework\Formulario\Validacao;
use Fx\Framework\Grade\Celula;
use Fx\Framework\Json\Desenho;
use Fx\Framework\Pedido;
use Fx\Framework\Pilha;
use Fx\Framework\Tela as Motor;
use Fx\Framework\Tela\Base;

/**
 * A célula editável da grade (docs/adr/0025). A grade marca a coluna (colunaEditar, e
 * colunaEditarTodos para o editar todos), e a coluna tem de ser um campo do Formulario da tela: o
 * tipo, as opções, as casas e as regras vêm de lá. Cada célula grava pelo caminho da ficha
 * (Servico\Gravacao), restrito àquele campo; o editar todos refaz a consulta da lista no servidor e
 * passa cada linha pelo mesmo caminho, numa transação só.
 */
final class Edicao
{
    public const MODOS = array('valor', 'desconto', 'acrescimo');
    public const SEM_PERCENTUAL = 'Informe o percentual.';
    public const MODO_SO_EM_VALOR = 'Desconto e acréscimo só valem para valores.';
    private const FALHA_BANCO = 'Não foi possível gravar na base local.';

    /**
     * id da coluna => o que o desktop precisa para editar a célula: o tipo do campo na ficha, com as
     * opções e as casas quando tem, e 'todos' quando a coluna tem o editar todos.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function editaveis(Base $tela, Contexto $contexto, Definicao $grade): array
    {
        $formulario = self::formulario($tela, $contexto);
        if ($formulario === null) {
            return array();
        }
        $campos = array_column(Desenho::formulario($formulario, array(), null, null, array(), $contexto)['campos'], null, 'id');
        $editaveis = array();
        foreach ($grade->colunas as $coluna) {
            $id = is_array($coluna) && !empty($coluna['colunaEditar']) ? (string) ($coluna['colunaValor'] ?? '') : '';
            if (!self::editavel($formulario, $id) || !isset($campos[$id])) {
                continue;
            }
            $editaveis[$id] = array_intersect_key($campos[$id], array_flip(array('tipo', 'opcoes', 'casas', 'maximo', 'maiusculas')))
                + array('todos' => !empty($coluna['colunaEditarTodos']));
        }
        return $editaveis;
    }

    /** POST celula/: grava o campo da linha {chave} e devolve o texto que a lista passa a mostrar. */
    public static function celula(Base $tela, Contexto $contexto, ?Definicao $grade, array $post): array
    {
        $campo = (string) ($post['campo'] ?? '');
        $chave = trim((string) ($post['chave'] ?? ''));
        $alvo = self::alvo($tela, $contexto, $grade, $campo, false);
        if ($alvo === null || $chave === '' || is_array($post['valor'] ?? null)) {
            return Json::erro(404, 'Não encontrado.');
        }
        [$coluna, $formulario] = $alvo;
        $resultado = self::gravar($tela, $contexto, $formulario, $campo, $chave, (string) ($post['valor'] ?? ''), false);
        if (!$resultado->gravou) {
            return array('status' => 200, 'dados' => array('ok' => false, 'erro' => self::mensagem($resultado->erros)));
        }
        // Pelas ligadas também: o campo da conta (D014) numa lista da projeção (T018).
        $linhas = $contexto->banco?->consultar(Tabelas::leitura($formulario, array($campo), $resultado->id, $contexto->empresa));
        $linha = is_array($linhas) && is_array($linhas[0] ?? null) ? $linhas[0] : array();
        $editavel = self::editaveis($tela, $contexto, new Definicao('grade', colunas: array($coluna)))[$campo] ?? array();
        return array('status' => 200, 'dados' => array('ok' => true, 'chave' => $resultado->id, 'celula' => self::rotulo($editavel, Celula::texto($coluna, $linha))));
    }

    /** O texto da célula de escolha é o rótulo da opção (o 2 do grupo DRE, "2-Despesas administrativas"). */
    public static function rotulo(array $editavel, string $texto): string
    {
        if (($editavel['tipo'] ?? '') !== 'escolha') {
            return $texto;
        }
        foreach ($editavel['opcoes'] ?? array() as $opcao) {
            if ((string) ($opcao['valor'] ?? '') === $texto) {
                return (string) ($opcao['rotulo'] ?? $texto);
            }
        }
        return $texto;
    }

    /**
     * POST coluna/: o editar todos. As linhas são as da lista com os filtros da query, todas as
     * páginas; cada uma grava pelo caminho da célula, e uma recusada desfaz todas.
     */
    public static function coluna(Base $tela, Contexto $contexto, ?Definicao $grade, string $query, array $post): array
    {
        $campo = (string) ($post['campo'] ?? '');
        $modo = (string) ($post['modo'] ?? 'valor');
        $alvo = self::alvo($tela, $contexto, $grade, $campo, true);
        $chaveDaGrade = '';
        foreach ($grade?->colunas ?? array() as $coluna) {
            if (is_array($coluna) && !empty($coluna['chavePrimaria'])) {
                $chaveDaGrade = (string) ($coluna['colunaValor'] ?? '');
            }
        }
        if ($alvo === null || $grade === null || $chaveDaGrade === '' || !in_array($modo, self::MODOS, true) || is_array($post['valor'] ?? null)) {
            return Json::erro(404, 'Não encontrado.');
        }
        [, $formulario] = $alvo;
        $definido = $formulario->campos[$campo];
        $valor = (string) ($post['valor'] ?? '');
        $casas = FormularioGravacao::casas($definido);
        $percentual = null;
        if ($modo !== 'valor') {
            if (($definido['type'] ?? '') !== 'moeda') {
                return array('status' => 200, 'dados' => array('ok' => false, 'erro' => self::MODO_SO_EM_VALOR));
            }
            $percentual = trim($valor) === '' ? null : Validacao::convertido('moeda', $valor, 4);
            if ($percentual === null) {
                return array('status' => 200, 'dados' => array('ok' => false, 'erro' => self::SEM_PERCENTUAL));
            }
        }
        $banco = $contexto->banco;
        $resposta = Motor::abrir($contexto, $grade, new Pedido($tela->rota(), Consulta::filtro($query, $grade->filtros), exportar: true));
        if ($resposta->erros !== array()) {
            return Json::erro(500, Json::FALHA_LEITURA);
        }
        if ($banco === null || !$banco->iniciar()) {
            return array('status' => 200, 'dados' => array('ok' => false, 'erro' => self::FALHA_BANCO));
        }
        $recusadas = array();
        $auditorias = array();
        $alteradas = 0;
        foreach ($resposta->linhas as $linha) {
            $chave = is_array($linha) ? trim((string) ($linha[$chaveDaGrade] ?? '')) : '';
            if ($chave === '') {
                continue;
            }
            $novo = $valor;
            if ($percentual !== null) {
                $fator = $modo === 'desconto' ? 1 - (float) $percentual / 100 : 1 + (float) $percentual / 100;
                $novo = number_format((float) ($linha[$campo] ?? 0) * $fator, $casas, ',', '');
            }
            $resultado = self::gravar($tela, $contexto, $formulario, $campo, $chave, $novo, true);
            if (!$resultado->gravou) {
                $recusadas[] = array('chave' => $chave, 'erro' => self::mensagem($resultado->erros));
                continue;
            }
            $alteradas++;
            array_push($auditorias, ...$resultado->auditorias);
        }
        if ($recusadas !== array()) {
            $banco->desfazer();
            return array('status' => 200, 'dados' => array('ok' => false, 'recusadas' => $recusadas));
        }
        if (!$banco->confirmar()) {
            $banco->desfazer();
            return array('status' => 200, 'dados' => array('ok' => false, 'erro' => self::FALHA_BANCO));
        }
        // A T162 é MyISAM e não entra na transação: só audita o que foi confirmado.
        foreach ($auditorias as $auditoria) {
            $banco->executar($auditoria);
        }
        return array('status' => 200, 'dados' => array('ok' => true, 'alteradas' => $alteradas));
    }

    /** O Formulario da tela com as camadas aplicadas, ou null. */
    private static function formulario(Base $tela, Contexto $contexto): ?Definicao
    {
        $formulario = $tela->formulario($contexto);
        return $formulario === null ? null : Pilha::aplicar($formulario, $contexto->camadas);
    }

    /** A coluna simples que é campo do Formulario e grava na tabela dele (a auxiliar <T>A ainda não). */
    private static function editavel(Definicao $formulario, string $id): bool
    {
        return preg_match('/^[A-Za-z]\w*$/', $id) === 1
            && is_array($formulario->campos[$id] ?? null)
            // A auxiliar e a ligada gravam pela ficha (ADR 0026); campo de nenhuma tabela, não.
            && Tabelas::de($formulario, $id) !== null;
    }

    /**
     * A coluna $campo editável desta grade e o Formulario restrito a ela, ou null.
     *
     * @return array{0: array, 1: Definicao}|null
     */
    private static function alvo(Base $tela, Contexto $contexto, ?Definicao $grade, string $campo, bool $todos): ?array
    {
        $formulario = $grade === null ? null : self::formulario($tela, $contexto);
        if ($formulario === null || !self::editavel($formulario, $campo)) {
            return null;
        }
        foreach ($grade->colunas as $coluna) {
            if (is_array($coluna) && ($coluna['colunaValor'] ?? '') === $campo && !empty($coluna['colunaEditar'])
                && (!$todos || !empty($coluna['colunaEditarTodos']))) {
                $restrito = clone $formulario;
                $restrito->campos = array($campo => $formulario->campos[$campo]);
                return array($coluna, $restrito);
            }
        }
        return null;
    }

    /** O caminho da ficha, só com o campo: pertence, recusa, validação, Regras::erros, gatilhos e T162. */
    private static function gravar(Base $tela, Contexto $contexto, Definicao $formulario, string $campo, string $chave, string $valor, bool $emLote): Resultado
    {
        // As camadas já estão no $formulario: a gravação não as aplica de novo.
        $semCamadas = clone $contexto;
        $semCamadas->camadas = array();
        return Gravacao::executar($tela, clone $formulario, $semCamadas, 'acaoId=' . rawurlencode($chave), array($campo => $valor), true, null, $emLote);
    }

    /** @param array<string, string> $erros */
    private static function mensagem(array $erros): string
    {
        return (string) (reset($erros) ?: self::FALHA_BANCO);
    }
}
