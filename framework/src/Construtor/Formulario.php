<?php

namespace Fx\Framework\Construtor;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Formulario\Gravacao;
use Fx\Framework\Formulario\Validacao;
use Fx\Framework\Leitor\Programa;

/**
 * Monta o formulário de uma tela sem o $form->formArray do form.php: o resultado é a mesma Definicao de sempre.
 */
final class Formulario
{
    private array $campos = array();
    private array $dependencias = array();
    /** @var array<string, true> os campos que a tela usou, na ordem em que usou */
    private array $usados = array();
    private string $secao = '';
    private string $grupo = '';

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
                    $formulario->campos[(string) $id] = self::escolhaDoLegado($campo);
                }
            }
        }
        $formulario->limitarAColuna($contexto);
        return $formulario;
    }

    /**
     * O select do legado usa "..." como texto da opção vazia, e às vezes repete o valor da primeira
     * opção com esse texto (pré-cadastro: S "...", S "Sim", N "Não"). Fica uma opção por valor, e a
     * vazia sem texto. O campo nasce na opção que o legado marca com 'selected' ou, sem opção
     * vazia, na primeira, como o select do navegador.
     */
    private static function escolhaDoLegado(array $campo): array
    {
        if (!is_array($campo['select'] ?? null) || isset($campo['select']['fxOpcoes'])) {
            return $campo;
        }
        $porValor = array();
        $marcada = null;
        foreach ($campo['select'] as $opcao) {
            if (!is_array($opcao) || !array_key_exists('value', $opcao)) {
                continue;
            }
            $valor = (string) $opcao['value'];
            if (!empty($opcao['selected']) && $marcada === null) {
                $marcada = $valor;
            }
            $texto = trim((string) ($opcao['title'] ?? ''));
            $texto = $texto === '...' ? '' : $texto;
            if (!isset($porValor[$valor]) || $porValor[$valor]['title'] === '') {
                $porValor[$valor] = array('title' => $texto, 'value' => $valor);
            }
        }
        $campo['select'] = array_values($porValor);
        $valores = array_column($campo['select'], 'value');
        if (!isset($campo['value'])) {
            $inicial = $marcada ?? (in_array('', $valores, true) ? '' : (string) ($valores[0] ?? ''));
            if ($inicial !== '') {
                $campo['value'] = $inicial;
            }
        }
        return $campo;
    }

    /**
     * O limite do texto é o menor entre o que o legado deixa digitar e o que a coluna guarda: o
     * legado deixa digitar 255 no nome da D024, que guarda 100, e a base corta o resto sem avisar.
     */
    private function limitarAColuna(Contexto $contexto): void
    {
        if (preg_match('/^\w+$/', $this->tabela) !== 1) {
            return;
        }
        $linhas = $contexto->banco?->consultar(
            'SELECT COLUMN_NAME AS coluna, CHARACTER_MAXIMUM_LENGTH AS tamanho FROM information_schema.COLUMNS'
            . " WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '{$this->tabela}' AND CHARACTER_MAXIMUM_LENGTH IS NOT NULL"
        );
        $guardados = array();
        foreach (is_array($linhas) ? $linhas : array() as $linha) {
            if (isset($linha['coluna'], $linha['tamanho']) && (int) $linha['tamanho'] > 0) {
                $guardados[strtolower((string) $linha['coluna'])] = (int) $linha['tamanho'];
            }
        }
        foreach ($this->campos as $id => $campo) {
            $guardado = $guardados[strtolower($id)] ?? 0;
            if ($guardado === 0) {
                continue;
            }
            // No textarea o length do legado é linhas e colunas, não o limite do texto.
            $digitavel = ($campo['type'] ?? '') === 'textarea' ? 0 : (int) ($campo['length'][1] ?? 0);
            $this->campos[$id]['maximo'] = $digitavel > 0 ? min($digitavel, $guardado) : $guardado;
        }
    }

    /** Campo com as chaves do legado ($opcoes: required, length, readonly, uppercase...). */
    public function campo(string $id, string $tipo, string $rotulo, array $opcoes = array()): self
    {
        $campo = array('name' => $id, 'label' => $rotulo, 'type' => $tipo) + $opcoes;
        // A seção aberta vale para o campo declarado, como o usar() vale para o campo do legado.
        if ($this->secao !== '' && !isset($campo['secao'])) {
            $campo['secao'] = $this->secao;
            $campo['grupo'] = $this->grupo;
            if (!isset($campo['largura']) && $tipo !== 'hidden') {
                $campo['largura'] = match ($tipo) {
                    'textarea' => 12,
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

    /** Os próximos campos usados vão para esta seção, sem grupo até grupo(). */
    public function secao(string $rotulo): self
    {
        $this->secao = $rotulo;
        $this->grupo = '';
        return $this;
    }

    public function grupo(string $rotulo): self
    {
        $this->grupo = $rotulo;
        return $this;
    }

    /**
     * Põe o campo na seção e no grupo atuais, com $largura de 12 e o rótulo da tela.
     * $opcoes são chaves do campo (desenho, confere, quando, readonly, vazio, validacao, value...);
     * 'obrigatorio' => true é o obrigatorio(). Campo que o legado não tem, ou que o layout esconde,
     * fica de fora sem erro.
     */
    public function usar(string $id, int $largura, string $rotulo, array $opcoes = array()): self
    {
        if (!isset($this->campos[$id])) {
            return $this;
        }
        $obrigatorio = !empty($opcoes['obrigatorio']);
        unset($opcoes['obrigatorio']);
        $this->campos[$id] = array_merge($this->campos[$id], $opcoes, array('label' => $rotulo, 'largura' => $largura));
        if ($this->secao !== '') {
            $this->campos[$id]['secao'] = $this->secao;
            $this->campos[$id]['grupo'] = $this->grupo;
        }
        $this->usados[$id] = true;
        return $obrigatorio ? $this->obrigatorio($id) : $this;
    }

    /** Ficam só os campos usados, na ordem em que a tela os usou. */
    public function recortar(): self
    {
        $recortados = array();
        foreach (array_keys($this->usados) as $id) {
            // O usado e depois removido continua fora.
            if (isset($this->campos[$id])) {
                $recortados[$id] = $this->campos[$id];
            }
        }
        $this->campos = $recortados;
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
