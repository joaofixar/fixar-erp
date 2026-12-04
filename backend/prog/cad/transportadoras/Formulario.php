<?php

namespace Fx\Prog\Cad\Transportadoras;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * A ficha da transportadora: os campos do form1 da cad004 (src/hardness3/prog/cad/cad004/form.php:49-117),
 * arrumados em seções. As abas geral, mais e frete do legado viram Cadastro, Etiqueta e Frete.
 *
 * Os rótulos seguem o camposLabelForm (configuracoes/D022.php:15-19): na D022 o complemento é o nome
 * do contato, os telefones são o contato direto e o das coletas, e o fax guarda o e-mail.
 *
 * Ficam de fora os botões de busca (CNPJ e CEP), o DDD do fax (escondido no layout) e os campos da
 * D022A, prioridade e ativo (o fx ainda não grava em tabela auxiliar).
 */
final class Formulario implements Parte
{
    private const JURIDICA = array('campo' => 'D022_Flag_Pessoa_Fisica_Juridica', 'valores' => array('J'));
    private const FISICA = array('campo' => 'D022_Flag_Pessoa_Fisica_Juridica', 'valores' => array('F'));

    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::doLegado('prog/cad/cad004/form.php', 'form1', $contexto)
            // O legado recarrega as cidades ao trocar a UF (alteraEstadoTransportadoras, form.php:72).
            ->dependeDe('D022_D020_Id', 'D020_D018_Id', 'D022_D018_Id')
            ->secao('Cadastro')
            ->grupo('Identificação')
            ->usar('D022_Flag_Pessoa_Fisica_Juridica', 2, 'Pessoa', array('obrigatorio' => true)) // D022.php:7
            ->usar('D022_Cnpj', 3, 'CNPJ', array('quando' => self::JURIDICA, 'validacao' => 'cnpj'))
            ->usar('D022_Cpf', 3, 'CPF', array('quando' => self::FISICA, 'validacao' => 'cpf'))
            ->usar('D022_Nome_Empresa', 7, 'Nome', array('obrigatorio' => true)) // D022.php:10
            ->usar('D022_Inscricao_Estadual', 3, 'Inscrição estadual')
            ->usar('D022_D036_Id', 3, 'Tipo de transporte')
            ->grupo('Endereço')
            ->usar('D022_Cep', 2, 'CEP')
            ->usar('D022_Endereco', 6, 'Endereço')
            ->usar('D022_Bairro', 4, 'Bairro')
            ->usar('D022_D018_Id', 2, 'UF')
            ->usar('D022_D020_Id', 4, 'Cidade')
            ->usar('D022_D030_Id', 3, 'País', array('value' => '271')) // D022.php:21
            ->grupo('Contato')
            ->usar('D022_Complemento', 4, 'Contato')
            ->usar('D022_Fax', 4, 'E-mail')
            ->usar('D022_DDD_Telefone_1', 1, 'DDD', array('desenho' => 'inteiro', 'vazio' => '0'))
            ->usar('D022_Telefone_1', 3, 'Contato direto', array('desenho' => 'telefone'))
            ->usar('D022_DDD_Telefone_2', 1, 'DDD', array('desenho' => 'inteiro', 'vazio' => '0'))
            ->usar('D022_Telefone_2', 3, 'Coletas', array('desenho' => 'telefone'))
            ->secao('Etiqueta')
            ->usar('D022_Flag_Tipo_Etiqueta_Transporte', 4, 'Tipo de etiqueta')
            ->usar('D022_Url_Rastreio', 8, 'URL de rastreio')
            ->usar('D022_Descricao_Ecommerce', 12, 'Descrição no e-commerce')
            ->usar('D022_Logo_Etiqueta', 12, 'Logo da etiqueta')
            ->secao('Frete')
            ->grupo('Valores')
            ->usar('D022_Taxa_Frete', 3, 'Percentual da nota (%)')
            ->usar('D022_Valor_Frete_Peso', 3, 'Frete por kg (R$)')
            ->usar('D022_Valor_Frete_Cubagem', 3, 'Cubagem (kg/m³)')
            ->usar('D022_Valor_Frete_Minimo', 3, 'Frete mínimo (R$)')
            ->grupo('Pedágio')
            ->usar('D022_Valor_Taxa_Pedagio', 3, 'Pedágio (R$)')
            ->usar('D022_Valor_Fracao_Pedagio', 3, 'Fração do pedágio (kg)')
            ->grupo('Impostos e taxas')
            ->usar('D022_Taxa_ICMS_Dentro_Estado', 3, 'ICMS dentro do estado (%)')
            ->usar('D022_Taxa_ICMS_Fora_Estado', 3, 'ICMS fora do estado (%)')
            ->usar('D022_Taxa_GRIS', 3, 'GRIS (%)')
            ->recortar()
            ->definicao();
    }
}
