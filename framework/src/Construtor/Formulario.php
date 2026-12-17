<?php

namespace Fx\Framework\Construtor;

use Fx\Framework\Definicao;
use Fx\Framework\Formulario\Gravacao;
use Fx\Framework\Formulario\Validacao;

/**
 * Monta o formulário de uma tela sem o $form->formArray do form.php: o resultado é a mesma Definicao de sempre.
 */
final class Formulario
{
    private array $campos = array();
    private array $dependencias = array();
    private array $ligadas = array();
    private string $secao = '';
    private string $grupo = '';
    private bool $secaoTravada = false;

    private function __construct(private string $tabela, private string $chave)
    {
    }

    public static function de(string $tabela, string $chave): self
    {
        return new self($tabela, $chave);
    }

    /** Campo com as chaves do legado ($opcoes: required, length, readonly, uppercase...). */
    public function campo(string $id, string $tipo, string $rotulo, array $opcoes = array()): self
    {
        $campo = array('name' => $id, 'label' => $rotulo, 'type' => $tipo) + $opcoes;
        // O campo pode sair da trava declarando 'readonly' => false.
        if ($this->secaoTravada && $tipo !== 'hidden') {
            $campo += array('readonly' => true);
        }
        // A seção aberta vale para o campo declarado.
        if ($this->secao !== '' && !isset($campo['secao'])) {
            $campo['secao'] = $this->secao;
            $campo['grupo'] = $this->grupo;
            if (!isset($campo['largura']) && $tipo !== 'hidden') {
                $campo['largura'] = match ($tipo) {
                    'textarea', 'html' => 12,
                    'moeda', 'data', 'dataHora', 'tempo', 'cep', 'cnpj', 'cpf' => 3,
                    default => 4,
                };
            }
        }
        $this->campos[$id] = $campo;
        return $this;
    }

    /**
     * Campo de busca (lupa): grava o id de um registro de outra tela do framework e mostra o
     * nome dele. $rota é a tela de destino, "modulo/tela" (ex.: "cad/clientes").
     */
    public function busca(string $id, string $rotulo, string $rota, array $opcoes = array()): self
    {
        return $this->campo($id, 'busca', $rotulo, array('busca' => $rota) + $opcoes);
    }

    public function texto(string $id, string $rotulo, array $opcoes = array()): self
    {
        return $this->campo($id, 'text', $rotulo, $opcoes);
    }

    /**
     * Campo segredo (a senha do SMTP): grava o que vier preenchido, mas o valor guardado nunca volta
     * ao navegador, e o envio vazio mantém o que está na base. Sem maiúsculas.
     */
    public function segredo(string $id, string $rotulo, array $opcoes = array()): self
    {
        return $this->campo($id, 'text', $rotulo, array('segredo' => true, 'uppercase' => false) + $opcoes);
    }

    public function areaDeTexto(string $id, string $rotulo, array $opcoes = array()): self
    {
        return $this->campo($id, 'textarea', $rotulo, $opcoes);
    }

    /**
     * Texto formatado (o editor do desktop): grava HTML limpo por Formulario\Html, sem maiúsculas.
     * 'imagens' => nome do comando da tela que recebe a imagem colada ou escolhida e devolve o
     * endereço; sem ele, o editor não oferece imagem.
     */
    public function html(string $id, string $rotulo, array $opcoes = array()): self
    {
        return $this->campo($id, 'html', $rotulo, $opcoes + array('uppercase' => false));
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

    /**
     * O arquivo do registro (Regras::campoArquivo): a coluna guarda o nome; o arquivo vai para
     * Regras::destinoArquivo. $extensoes, sem ponto, as que o desktop oferece.
     *
     * @param list<string> $extensoes
     */
    public function arquivo(string $id, string $rotulo, array $extensoes, array $opcoes = array()): self
    {
        return $this->campo($id, 'arquivo', $rotulo, $opcoes + array('extensoes' => $extensoes, 'uppercase' => false));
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
        array $opcoes = array(),
    ): self {
        return $this->campo($id, 'select', $rotulo, array('select' => array('fxOpcoes' => array(
            'tabela' => $tabela,
            'id' => $colunaId,
            'texto' => $colunaTexto,
            'extra' => $extra,
            'primeira' => $primeiraVazia,
        ))) + $opcoes);
    }

    /**
     * Os campos com o prefixo $tabela (D049_...) são da tabela ligada: a ficha lê a primeira linha da
     * ligação e altera todas (Formulario\Tabelas, ADR 0026). $condicao liga a tabela à principal ou a
     * uma ligada declarada antes, com {chave} (a chave da principal) e {empresa}: 'D049_D001_Id = {chave}'.
     * Criar as linhas ligadas na inclusão é das Regras (depoisDeIncluir).
     */
    public function ligada(string $tabela, string $condicao): self
    {
        $this->ligadas[$tabela] = $condicao;
        return $this;
    }

    /** As opções de $id ficam só as que têm $coluna igual ao valor do campo $campo (cidade pela UF). */
    public function dependeDe(string $id, string $coluna, string $campo): self
    {
        $this->dependencias[$id] = array('coluna' => $coluna, 'campo' => $campo);
        return $this;
    }

    /**
     * As opções de $id vêm de código, pelo valor do campo $campo: $opcoes(valor) devolve valor => texto
     * (a classificação tributária pela CST, de um catálogo que não é tabela do banco).
     */
    public function dependeDeOpcoes(string $id, string $campo, \Closure $opcoes): self
    {
        $this->dependencias[$id] = array('campo' => $campo, 'opcoes' => $opcoes);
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

    /** Exige o campo preenchido. Campo que o perfil não edita não chega no envio: exigir seria recusar sempre. */
    public function obrigatorio(string ...$ids): self
    {
        foreach ($ids as $id) {
            if (isset($this->campos[$id]) && !Gravacao::bloqueado($this->campos[$id])) {
                $this->validar($id, 'naoVazio');
            }
        }
        return $this;
    }

    /**
     * Soma uma regra às do campo (Formulario\Validacao): naoVazio, naoSelecionado, maiorQueZero,
     * data, cnpj, cpf ou existe:<coluna>. A obrigatória vai na frente, a do formato fica.
     */
    public function validar(string $id, string $regra): self
    {
        if (!isset($this->campos[$id])) {
            return $this;
        }
        $regras = array_values(array_diff(Validacao::regras($this->campos[$id]), array($regra)));
        $this->campos[$id]['validacao'] = in_array($regra, array('naoVazio', 'naoSelecionado'), true)
            ? array_merge(array($regra), $regras)
            : array_merge($regras, array($regra));
        return $this;
    }

    /** O id gravado tem de existir na tabela da coluna (o rVerificaFK do legado): "D009_Id" confere na D009. */
    public function existe(string $id, string $coluna): self
    {
        return $this->validar($id, 'existe:' . $coluna);
    }

    /**
     * Os próximos campos vão para esta seção, sem grupo até grupo(). Seção $somenteLeitura (o perfil
     * que só consulta aquela parte) declara os campos dela sem edição.
     */
    public function secao(string $rotulo, bool $somenteLeitura = false): self
    {
        $this->secao = $rotulo;
        $this->secaoTravada = $somenteLeitura;
        $this->grupo = '';
        return $this;
    }

    public function grupo(string $rotulo): self
    {
        $this->grupo = $rotulo;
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
        $definicao->ligadas = $this->ligadas;
        return $definicao;
    }
}
