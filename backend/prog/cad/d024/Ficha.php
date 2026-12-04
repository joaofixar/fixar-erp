<?php

namespace Fx\Prog\Cad\D024;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;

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
 *
 * Os obrigatórios citam a linha da configuracoes/D024.php; os valores iniciais vêm do
 * camposValorPadrao (configuracoes/D024.php:170-181).
 */
final class Ficha
{
    private const PESSOA = 'D024_Flag_Pessoa_Fisica_Juridica';
    private const JURIDICA = array('campo' => self::PESSOA, 'valores' => array('J'));
    private const FISICA = array('campo' => self::PESSOA, 'valores' => array('F'));

    public static function definicao(Contexto $contexto, Papel $papel): Definicao
    {
        $ficha = Construtor::doLegado('prog/cad/cad001/form.php', 'cad001FormCadastro', $contexto)
            // O legado filtra a cidade pela UF gravada ($WHERE_D020, form.php:36-45).
            ->dependeDe('D024_D020_Id', 'D020_D018_Id', 'D024_D018_Id');
        self::cadastro($ficha, self::brasil($contexto));
        // Comercial, Financeiro e Fiscal só aparecem para quem tem a 103 (tab.php:55-59).
        if ($contexto->pode(103)) {
            if ($papel->comercial) {
                self::comercial($ficha);
            }
            self::financeiro($ficha, $papel);
            self::fiscal($ficha);
        }
        return $ficha->recortar()->definicao();
    }

    private static function cadastro(Construtor $ficha, string $brasil): void
    {
        $ficha->secao('Cadastro')
            ->grupo('Identificação')
            ->usar(self::PESSOA, 2, 'Pessoa', array('obrigatorio' => true, 'value' => 'J')) // D024.php:23
            ->usar('D024_Cnpj', 3, 'CNPJ', array('quando' => self::JURIDICA, 'confere' => 'documento', 'validacao' => 'cnpj'))
            ->usar('D024_Cpf', 3, 'CPF', array('quando' => self::FISICA, 'confere' => 'documento', 'validacao' => 'cpf'))
            ->usar('D024_Nome_Empresa', 7, 'Razão social', array('obrigatorio' => true, 'calcula' => true)) // D024.php:20
            ->usar('D024_Nome_Fantasia', 4, 'Nome fantasia', array('obrigatorio' => true)) // D024.php:26
            ->usar('D024_Inscricao_Estadual', 2, 'Inscrição estadual')
            ->usar('D024_Rg', 2, 'RG', array('quando' => self::FISICA))
            ->usar('D024_Flag_Contribuinte', 3, 'Tipo de contribuinte', array('obrigatorio' => true, 'value' => '5')) // D024.php:32
            ->usar('D024_Codigo_Regime_Tributario', 3, 'Regime tributário (CRT)')
            ->usar('D024_Data_Fundacao', 2, 'Fundação ou nascimento')
            ->usar('D024_D046_Id', 3, 'Grupo')
            ->grupo('Endereço')
            ->usar('D024_Cep', 2, 'CEP')
            ->usar('D024_Endereco', 5, 'Endereço')
            ->usar('D024_Numero', 2, 'Número')
            ->usar('D024_Complemento', 3, 'Complemento')
            ->usar('D024_Bairro', 3, 'Bairro', array('obrigatorio' => true)) // D024.php:142
            ->usar('D024_D018_Id', 2, 'UF', array('obrigatorio' => true)) // D024.php:133
            ->usar('D024_D020_Id', 4, 'Cidade', array('obrigatorio' => true)) // D024.php:136
            ->usar('D024_D030_Id', 3, 'País', array('obrigatorio' => true) + ($brasil === '' ? array() : array('value' => $brasil))) // D024.php:139
            ->grupo('Contato')
            ->usar('D024_Nome_Contato', 4, 'Contato')
            ->usar('D024_DDD_Telefone_1', 1, 'DDD', array('desenho' => 'inteiro', 'obrigatorio' => true)) // D024.php:145
            ->usar('D024_Telefone_1', 3, 'Telefone', array('desenho' => 'telefone', 'obrigatorio' => true)) // D024.php:148
            ->usar('D024_DDD_Celular', 1, 'DDD', array('desenho' => 'inteiro', 'vazio' => '0'))
            ->usar('D024_Celular', 3, 'Celular', array('desenho' => 'telefone'))
            ->usar('D024_E_Mail', 4, 'E-mail')
            ->usar('D024_E_Mail_Nota', 4, 'E-mail para NF-e')
            ->usar('D024_E_Mail_Boleto', 4, 'E-mail para boleto')
            ->usar('D024_DDD_Telefone_2', 1, 'DDD', array('desenho' => 'inteiro', 'vazio' => '0'))
            ->usar('D024_Telefone_2', 3, 'Telefone 2', array('desenho' => 'telefone'))
            ->usar('D024_Web_Site', 4, 'Site')
            ->grupo('Situação')
            ->usar('D024_Flag_Pre_Cadastro', 2, 'Pré-cadastro', array('obrigatorio' => true)) // D024.php:151
            ->usar('D024_Data_Cadastro', 2, 'Cadastrado em', array('readonly' => true))
            ->usar('D024_Observacoes', 8, 'Observação');
    }

    private static function comercial(Construtor $ficha): void
    {
        $ficha->secao('Comercial')
            ->grupo('Venda')
            ->usar('D024_Flag_Lista_Preco', 3, 'Lista de preço', array('obrigatorio' => true, 'value' => '1')) // D024.php:50
            ->usar('D024_IPV_1', 3, 'IPV de venda')
            // Cada comissão ao lado de quem a recebe, como no layout do legado (form.php:62).
            ->usar('D024_C007_Vendedor_Interno', 4, 'Vendedor principal')
            ->usar('D024_Percentual_Comissao_Interno', 2, '% comissão')
            ->usar('D024_C007_Vendedor_Externo', 4, 'Vendedor externo')
            ->usar('D024_Percentual_Comissao_Externo', 2, '% comissão')
            ->usar('D024_D021_Id', 4, 'Representante')
            ->usar('D024_Percentual_Comissao', 2, '% comissão')
            ->grupo('Entrega')
            ->usar('D024_D022_Id', 4, 'Transportadora')
            ->usar('D024_Flag_Frete', 4, 'Frete')
            ->usar('D024_Flag_Destino_Produto', 4, 'Destino do produto')
            ->grupo('Acompanhamento')
            ->usar('D024_Flag_Comercial', 2, 'Situação comercial')
            ->usar('D024_Data_Ativo', 2, 'Ativo desde')
            ->usar('D024_Data_Inativo', 2, 'Inativo desde')
            ->usar('D024_Dia_Visita', 2, 'Dia de visita')
            ->usar('D024_Observacao_Comercial', 12, 'Observação comercial');
    }

    private static function financeiro(Construtor $ficha, Papel $papel): void
    {
        $ficha->secao('Financeiro')
            ->usar('D024_Flag_Ativo', 2, 'Ativo', array('obrigatorio' => true)); // D024.php:163
        if ($papel->nome === 'cliente') {
            $ficha->usar('D024_Flag_Liberado', 2, 'Crédito liberado', array('value' => 'S'))
                ->usar('D024_Flag_Protestar', 2, 'Protestar')
                ->usar('D024_D027_Id', 3, 'Portador');
        }
        $ficha->usar('D024_Valor_Limite', 3, 'Limite de crédito ou faturamento mínimo')
            ->usar('D024_Flag_Empresas_Grupo', 3, 'Empresa do grupo')
            ->usar('D024_Observacao_Administracao', 12, 'Observação do financeiro');
    }

    private static function fiscal(Construtor $ficha): void
    {
        $ficha->secao('Fiscal')
            ->usar('D024_Inscricao_Municipal', 3, 'Inscrição municipal')
            ->usar('D024_Numero_Suframa', 3, 'Número Suframa')
            ->usar('D024_Codigo_Beneficio_Fiscal', 3, 'Benefício fiscal')
            ->usar('D024_TTD', 3, 'TTD')
            ->usar('D024_Despacho_Concessorio', 3, 'Despacho concessório');
    }

    /** O país com que o cadastro nasce (configuracoes/D024.php:171-177). */
    private static function brasil(Contexto $contexto): string
    {
        $linhas = $contexto->banco?->consultar("SELECT D030_Id FROM D030 WHERE D030_Nome_Pais = 'BRASIL'");
        return is_array($linhas) && count($linhas) === 1 && isset($linhas[0]['D030_Id']) ? (string) $linhas[0]['D030_Id'] : '';
    }
}
