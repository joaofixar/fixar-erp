<?php

namespace Fx\Framework\Construtor;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Leitor\Programa;

/**
 * Monta o formulário de uma tela sem o $form->formArray do form.php: o resultado é a mesma Definicao de sempre.
 */
final class Formulario
{
    private array $campos = array();
    private array $dependencias = array();

    private function __construct(private string $tabela, private string $chave)
    {
    }

    public static function de(string $tabela, string $chave): self
    {
        return new self($tabela, $chave);
    }

    /**
     * Parte do que o form.php do legado declara, para a tela ajustar. Só para a migração.
     * $aba restringe a uma aba; campo oculto no editor do layout não aparece nem grava (gerarSQLInsert).
     *
     * shortcut: só o $form_editor do programa; o arquivo de editor por base ainda não é lido.
     */
    public static function doLegado(string $arquivo, string $case, Contexto $contexto, ?string $aba = null): self
    {
        $capturado = Programa::capturar($contexto->raiz, $arquivo, $case, null, $contexto->g());
        $form = $capturado['form'] ?? null;
        $abas = (is_object($form) && isset($form->formArray['campos']) && is_array($form->formArray['campos']))
            ? $form->formArray['campos']
            : array();
        if ($aba !== null) {
            $abas = array($aba => $abas[$aba] ?? array());
        }
        $editor = is_array($capturado['form_editor'] ?? null) ? $capturado['form_editor'] : array();
        $formulario = new self((string) ($capturado['form_tabela'] ?? ''), (string) ($capturado['form_campo_pk'] ?? ''));
        foreach ($abas as $nomeAba => $lista) {
            if (!is_array($lista)) {
                continue;
            }
            $layout = json_decode((string) ($editor[$nomeAba] ?? ''), true);
            foreach ($lista as $id => $campo) {
                if (is_array($campo) && empty($layout[$id]['hidden'])) {
                    $formulario->campos[(string) $id] = $campo;
                }
            }
        }
        return $formulario;
    }

    /** Campo com as chaves do legado ($opcoes: required, length, readonly, uppercase...). */
    public function campo(string $id, string $tipo, string $rotulo, array $opcoes = array()): self
    {
        $this->campos[$id] = array('name' => $id, 'label' => $rotulo, 'type' => $tipo) + $opcoes;
        return $this;
    }

    public function texto(string $id, string $rotulo, array $opcoes = array()): self
    {
        return $this->campo($id, 'text', $rotulo, $opcoes);
    }

    public function areaDeTexto(string $id, string $rotulo, array $opcoes = array()): self
    {
        return $this->campo($id, 'textarea', $rotulo, $opcoes);
    }

    public function data(string $id, string $rotulo, array $opcoes = array()): self
    {
        return $this->campo($id, 'data', $rotulo, $opcoes + array('validacao' => 'data'));
    }

    public function dataHora(string $id, string $rotulo, array $opcoes = array()): self
    {
        return $this->campo($id, 'dataHora', $rotulo, $opcoes);
    }

    public function tempo(string $id, string $rotulo, array $opcoes = array()): self
    {
        return $this->campo($id, 'tempo', $rotulo, $opcoes);
    }

    /** O 'moeda' do legado: número com $casas decimais, mostrado como 1.234,56. */
    public function valor(string $id, string $rotulo, int $casas = 2, array $opcoes = array()): self
    {
        return $this->campo($id, 'moeda', $rotulo, $opcoes + array('casasDecimais' => $casas));
    }

    public function cnpj(string $id, string $rotulo, array $opcoes = array()): self
    {
        return $this->campo($id, 'cnpj', $rotulo, $opcoes + array('validacao' => 'cnpj'));
    }

    public function cpf(string $id, string $rotulo, array $opcoes = array()): self
    {
        return $this->campo($id, 'cpf', $rotulo, $opcoes + array('validacao' => 'cpf'));
    }

    public function cep(string $id, string $rotulo, array $opcoes = array()): self
    {
        return $this->campo($id, 'cep', $rotulo, $opcoes);
    }

    /** @param array<string, string> $opcoes valor => texto */
    public function escolha(string $id, string $rotulo, array $opcoes, array $extra = array()): self
    {
        $lista = array();
        foreach ($opcoes as $valor => $texto) {
            $lista[] = array('title' => $texto, 'value' => (string) $valor);
        }
        return $this->campo($id, 'select', $rotulo, array('select' => $lista) + $extra);
    }

    /** Escolha com as opções lidas da base na hora de abrir (o gGeraSelect do legado). */
    public function escolhaDaBase(
        string $id,
        string $rotulo,
        string $tabela,
        string $colunaId,
        string $colunaTexto,
        string $extra = '',
        bool $primeiraVazia = false,
    ): self {
        return $this->campo($id, 'select', $rotulo, array('select' => array('fxOpcoes' => array(
            'tabela' => $tabela,
            'id' => $colunaId,
            'texto' => $colunaTexto,
            'extra' => $extra,
            'primeira' => $primeiraVazia,
        ))));
    }

    /** As opções de $id ficam só as que têm $coluna igual ao valor do campo $campo (cidade pela UF). */
    public function dependeDe(string $id, string $coluna, string $campo): self
    {
        $this->dependencias[$id] = array('coluna' => $coluna, 'campo' => $campo);
        return $this;
    }

    public function somenteLeitura(string ...$ids): self
    {
        foreach ($ids as $id) {
            if (isset($this->campos[$id])) {
                $this->campos[$id]['readonly'] = true;
            }
        }
        return $this;
    }

    public function remover(string ...$ids): self
    {
        foreach ($ids as $id) {
            unset($this->campos[$id]);
        }
        return $this;
    }

    public function definicao(): Definicao
    {
        $definicao = Definicao::formulario($this->tabela, $this->chave, $this->campos);
        $definicao->dependencias = $this->dependencias;
        return $definicao;
    }
}
