<?php

namespace Fx\Prog\Cad\D024;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Formulario\Gravacao;

/**
 * A ficha de quem tem um papel na D024: um formulário só, em seções.
 *
 * Os campos são os do cad001FormCadastro (src/hardness3/prog/cad/cad001/form.php:12-728): tipo,
 * opções, tamanho e o que o perfil trava vêm de lá, pela captura do legado. O que esta classe
 * decide é o recorte e a arrumação: quais campos entram, em que seção e grupo, com que largura
 * e rótulo. No Hardness, Cadastro, Comercial, Financeiro e Fiscal são abas do mesmo formulário
 * (tab.php:53-58); aqui são seções de uma tela, com um Gravar.
 *
 * Ficam de fora, por ora: o que o layout do legado já esconde, fax, os campos de pesquisa
 * (Formulario\Gravacao ainda não grava esse tipo) e os da tabela auxiliar D024A.
 */
final class Ficha
{
    private const CADASTRO = 'Cadastro';
    private const COMERCIAL = 'Comercial';
    private const FINANCEIRO = 'Financeiro';
    private const FISCAL = 'Fiscal';

    private const PESSOA = 'D024_Flag_Pessoa_Fisica_Juridica';

    /**
     * Campo, largura (de 12) e o que muda em relação ao legado.
     * 'so' restringe o campo a um papel. 'obrigatorio' cita a linha da configuracoes/D024.php.
     */
    private const PLANO = array(
        self::CADASTRO => array(
            'Identificação' => array(
                array(self::PESSOA, 2, 'label' => 'Pessoa', 'obrigatorio' => 23),
                array('D024_Cnpj', 3, 'label' => 'CNPJ', 'quando' => array('J'), 'confere' => 'documento', 'validacao' => 'cnpj'),
                array('D024_Cpf', 3, 'label' => 'CPF', 'quando' => array('F'), 'confere' => 'documento', 'validacao' => 'cpf'),
                array('D024_Nome_Empresa', 7, 'label' => 'Razão social', 'obrigatorio' => 20),
                array('D024_Nome_Fantasia', 4, 'label' => 'Nome fantasia', 'obrigatorio' => 26),
                array('D024_Inscricao_Estadual', 2, 'label' => 'Inscrição estadual'),
                array('D024_Rg', 2, 'label' => 'RG', 'quando' => array('F')),
                array('D024_Flag_Contribuinte', 3, 'label' => 'Tipo de contribuinte', 'obrigatorio' => 32),
                array('D024_Codigo_Regime_Tributario', 3, 'label' => 'Regime tributário (CRT)'),
                array('D024_Data_Fundacao', 2, 'label' => 'Fundação ou nascimento'),
                array('D024_D046_Id', 3, 'label' => 'Grupo'),
            ),
            'Endereço' => array(
                array('D024_Cep', 2, 'label' => 'CEP'),
                array('D024_Endereco', 5, 'label' => 'Endereço'),
                array('D024_Numero', 2, 'label' => 'Número'),
                array('D024_Complemento', 3, 'label' => 'Complemento'),
                array('D024_Bairro', 3, 'label' => 'Bairro', 'obrigatorio' => 142),
                array('D024_D018_Id', 2, 'label' => 'UF', 'obrigatorio' => 133),
                array('D024_D020_Id', 4, 'label' => 'Cidade', 'obrigatorio' => 136),
                array('D024_D030_Id', 3, 'label' => 'País', 'obrigatorio' => 139),
            ),
            'Contato' => array(
                array('D024_Nome_Contato', 4, 'label' => 'Contato'),
                array('D024_DDD_Telefone_1', 1, 'label' => 'DDD', 'desenho' => 'inteiro', 'obrigatorio' => 145),
                array('D024_Telefone_1', 3, 'label' => 'Telefone', 'desenho' => 'telefone', 'obrigatorio' => 148),
                array('D024_DDD_Celular', 1, 'label' => 'DDD', 'desenho' => 'inteiro', 'vazio' => '0'),
                array('D024_Celular', 3, 'label' => 'Celular', 'desenho' => 'telefone'),
                array('D024_E_Mail', 4, 'label' => 'E-mail'),
                array('D024_E_Mail_Nota', 4, 'label' => 'E-mail para NF-e'),
                array('D024_E_Mail_Boleto', 4, 'label' => 'E-mail para boleto'),
                array('D024_DDD_Telefone_2', 1, 'label' => 'DDD', 'desenho' => 'inteiro', 'vazio' => '0'),
                array('D024_Telefone_2', 3, 'label' => 'Telefone 2', 'desenho' => 'telefone'),
                array('D024_Web_Site', 4, 'label' => 'Site'),
            ),
            'Situação' => array(
                array('D024_Flag_Pre_Cadastro', 2, 'label' => 'Pré-cadastro', 'obrigatorio' => 151),
                array('D024_Data_Cadastro', 2, 'label' => 'Cadastrado em', 'readonly' => true),
                array('D024_Observacoes', 8, 'label' => 'Observação'),
            ),
        ),
        self::COMERCIAL => array(
            'Venda' => array(
                // Cada comissão ao lado de quem a recebe, como no layout do legado (form.php:62).
                array('D024_Flag_Lista_Preco', 3, 'label' => 'Lista de preço', 'obrigatorio' => 50),
                array('D024_IPV_1', 3, 'label' => 'IPV de venda'),
                array('D024_C007_Vendedor_Interno', 4, 'label' => 'Vendedor principal'),
                array('D024_Percentual_Comissao_Interno', 2, 'label' => '% comissão'),
                array('D024_C007_Vendedor_Externo', 4, 'label' => 'Vendedor externo'),
                array('D024_Percentual_Comissao_Externo', 2, 'label' => '% comissão'),
                array('D024_D021_Id', 4, 'label' => 'Representante'),
                array('D024_Percentual_Comissao', 2, 'label' => '% comissão'),
            ),
            'Entrega' => array(
                array('D024_D022_Id', 4, 'label' => 'Transportadora'),
                array('D024_Flag_Frete', 4, 'label' => 'Frete'),
                array('D024_Flag_Destino_Produto', 4, 'label' => 'Destino do produto'),
            ),
            'Acompanhamento' => array(
                array('D024_Flag_Comercial', 2, 'label' => 'Situação comercial'),
                array('D024_Data_Ativo', 2, 'label' => 'Ativo desde'),
                array('D024_Data_Inativo', 2, 'label' => 'Inativo desde'),
                array('D024_Dia_Visita', 2, 'label' => 'Dia de visita'),
                array('D024_Observacao_Comercial', 12, 'label' => 'Observação comercial'),
            ),
        ),
        self::FINANCEIRO => array(
            '' => array(
                array('D024_Flag_Ativo', 2, 'label' => 'Ativo', 'obrigatorio' => 163),
                array('D024_Flag_Liberado', 2, 'label' => 'Crédito liberado', 'so' => 'cliente'),
                array('D024_Flag_Protestar', 2, 'label' => 'Protestar', 'so' => 'cliente'),
                array('D024_D027_Id', 3, 'label' => 'Portador', 'so' => 'cliente'),
                array('D024_Valor_Limite', 3, 'label' => 'Limite de crédito ou faturamento mínimo'),
                array('D024_Flag_Empresas_Grupo', 3, 'label' => 'Empresa do grupo'),
                array('D024_Observacao_Administracao', 12, 'label' => 'Observação do financeiro'),
            ),
        ),
        self::FISCAL => array(
            '' => array(
                array('D024_Inscricao_Municipal', 3, 'label' => 'Inscrição municipal'),
                array('D024_Numero_Suframa', 3, 'label' => 'Número Suframa'),
                array('D024_Codigo_Beneficio_Fiscal', 3, 'label' => 'Benefício fiscal'),
                array('D024_TTD', 3, 'label' => 'TTD'),
                array('D024_Despacho_Concessorio', 3, 'label' => 'Despacho concessório'),
            ),
        ),
    );

    /** O valor com que o campo nasce na inclusão (camposValorPadrao, configuracoes/D024.php:170-181). */
    private const INICIAIS = array(
        self::PESSOA => 'J',
        'D024_Flag_Contribuinte' => '5',
        'D024_Flag_Liberado' => 'S',
        'D024_Flag_Lista_Preco' => '1',
    );

    public static function definicao(Contexto $contexto, Papel $papel): Definicao
    {
        $legado = Construtor::doLegado('prog/cad/cad001/form.php', 'cad001FormCadastro', $contexto)
            // O legado filtra a cidade pela UF gravada ($WHERE_D020, form.php:36-45).
            ->dependeDe('D024_D020_Id', 'D020_D018_Id', 'D024_D018_Id')
            ->definicao();
        $maximos = self::tamanhos($contexto);
        $brasil = self::brasil($contexto);
        $campos = array();
        foreach (self::PLANO as $secao => $grupos) {
            // Comercial, Financeiro e Fiscal só aparecem para quem tem a 103 (tab.php:55-59).
            if ($secao !== self::CADASTRO && !$contexto->pode(103)) {
                continue;
            }
            if ($secao === self::COMERCIAL && !$papel->comercial) {
                continue;
            }
            foreach ($grupos as $grupo => $itens) {
                foreach ($itens as $item) {
                    $id = $item[0];
                    if (!isset($legado->campos[$id]) || (isset($item['so']) && $item['so'] !== $papel->nome)) {
                        continue;
                    }
                    $campo = $legado->campos[$id];
                    $campo['label'] = $item['label'];
                    $campo['secao'] = $secao;
                    $campo['grupo'] = $grupo;
                    $campo['largura'] = $item[1];
                    foreach (array('desenho', 'confere', 'readonly', 'vazio', 'validacao') as $chave) {
                        if (isset($item[$chave])) {
                            $campo[$chave] = $item[$chave];
                        }
                    }
                    if (isset($item['quando'])) {
                        $campo['quando'] = array('campo' => self::PESSOA, 'valores' => $item['quando']);
                    }
                    // Campo que o perfil não edita não chega no envio: exigir seria recusar sempre.
                    if (isset($item['obrigatorio']) && !Gravacao::bloqueado($campo)) {
                        $campo['validacao'] = 'naoVazio';
                    }
                    if (isset($maximos[strtolower($id)])) {
                        // No textarea o length do legado é linhas e colunas, não o limite do texto.
                        $digitavel = ($campo['type'] ?? '') === 'textarea' ? 0 : (int) ($campo['length'][1] ?? 0);
                        $guardado = $maximos[strtolower($id)];
                        $campo['maximo'] = $digitavel > 0 ? min($digitavel, $guardado) : $guardado;
                    }
                    if (isset($campo['select']) && is_array($campo['select']) && !isset($campo['select']['fxOpcoes'])) {
                        $campo['select'] = self::opcoes($campo['select']);
                    }
                    if (!isset($campo['value'])) {
                        $inicial = $id === 'D024_D030_Id' ? $brasil : (self::INICIAIS[$id] ?? self::primeira($campo));
                        if ($inicial !== '') {
                            $campo['value'] = $inicial;
                        }
                    }
                    $campos[$id] = $campo;
                }
            }
        }
        $definicao = Definicao::formulario($legado->tabela, $legado->chave, $campos);
        $definicao->dependencias = $legado->dependencias;
        return $definicao;
    }

    /**
     * O legado usa "..." como texto da opção vazia, e às vezes repete o valor da primeira opção
     * com esse texto (pré-cadastro: S "...", S "Sim", N "Não"). Fica uma opção por valor, e a
     * vazia sem texto.
     */
    private static function opcoes(array $select): array
    {
        $porValor = array();
        foreach ($select as $opcao) {
            if (!is_array($opcao) || !array_key_exists('value', $opcao)) {
                continue;
            }
            $valor = (string) $opcao['value'];
            $texto = trim((string) ($opcao['title'] ?? ''));
            $texto = $texto === '...' ? '' : $texto;
            if (!isset($porValor[$valor]) || $porValor[$valor]['title'] === '') {
                $porValor[$valor] = array('title' => $texto, 'value' => $valor);
            }
        }
        return array_values($porValor);
    }

    /** Escolha sem opção vazia nasce na primeira opção, como o select do legado. */
    private static function primeira(array $campo): string
    {
        $select = $campo['select'] ?? null;
        if (!is_array($select) || isset($select['fxOpcoes'])) {
            return '';
        }
        $valores = array_map(static fn(array $opcao): string => (string) $opcao['value'], $select);
        return $valores === array() || in_array('', $valores, true) ? '' : $valores[0];
    }

    /**
     * Quantos caracteres cada coluna de texto da D024 guarda. O legado deixa digitar 255 no nome
     * (form.php) numa coluna que guarda 100, e a base corta o resto sem avisar.
     *
     * @return array<string, int> coluna em minúsculas => tamanho
     */
    private static function tamanhos(Contexto $contexto): array
    {
        $linhas = $contexto->banco?->consultar(
            'SELECT COLUMN_NAME AS coluna, CHARACTER_MAXIMUM_LENGTH AS tamanho FROM information_schema.COLUMNS'
            . " WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'D024' AND CHARACTER_MAXIMUM_LENGTH IS NOT NULL"
        );
        $tamanhos = array();
        foreach (is_array($linhas) ? $linhas : array() as $linha) {
            if (isset($linha['coluna'], $linha['tamanho']) && (int) $linha['tamanho'] > 0) {
                $tamanhos[strtolower((string) $linha['coluna'])] = (int) $linha['tamanho'];
            }
        }
        return $tamanhos;
    }

    /** O país com que o cadastro nasce (configuracoes/D024.php:171-177). */
    private static function brasil(Contexto $contexto): string
    {
        $linhas = $contexto->banco?->consultar("SELECT D030_Id FROM D030 WHERE D030_Nome_Pais = 'BRASIL'");
        return is_array($linhas) && count($linhas) === 1 && isset($linhas[0]['D030_Id']) ? (string) $linhas[0]['D030_Id'] : '';
    }
}
