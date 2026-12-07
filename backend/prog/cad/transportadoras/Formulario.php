<?php

namespace Fx\Prog\Cad\Transportadoras;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * A ficha da transportadora: os campos do form1 da cad004 (src/hardness3/prog/cad/cad004/form.php:49-117),
 * com tipo e opções de lá, arrumados em seções. As abas geral, mais e frete do legado viram Cadastro, Etiqueta e Frete.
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
        return Construtor::de('D022', 'D022_Id')
            // O legado recarrega as cidades ao trocar a UF (alteraEstadoTransportadoras, form.php:72).
            ->dependeDe('D022_D020_Id', 'D020_D018_Id', 'D022_D018_Id')
            ->secao('Cadastro')
            ->grupo('Identificação')
            ->escolha('D022_Flag_Pessoa_Fisica_Juridica', 'Pessoa', array('' => '', 'J' => 'Jurídica', 'F' => 'Física'), array('largura' => 2))->obrigatorio('D022_Flag_Pessoa_Fisica_Juridica') // D022.php:7
            ->cnpj('D022_Cnpj', 'CNPJ', array('largura' => 3, 'quando' => self::JURIDICA, 'validacao' => 'cnpj', 'maximo' => 18))
            ->cpf('D022_Cpf', 'CPF', array('largura' => 3, 'quando' => self::FISICA, 'validacao' => 'cpf', 'maximo' => 14))
            ->texto('D022_Nome_Empresa', 'Nome', array('largura' => 7, 'maximo' => 40))->obrigatorio('D022_Nome_Empresa') // D022.php:10
            ->texto('D022_Inscricao_Estadual', 'Inscrição estadual', array('largura' => 3, 'maximo' => 20))
            ->escolhaDaBase('D022_D036_Id', 'Tipo de transporte', 'D036', 'D036_Id', 'D036_Tipo_Transporte', 'order by D036_Tipo_Transporte', true, array('largura' => 3))
            ->grupo('Endereço')
            ->cep('D022_Cep', 'CEP', array('largura' => 2, 'maximo' => 9))
            ->texto('D022_Endereco', 'Endereço', array('largura' => 6, 'maximo' => 40))
            ->texto('D022_Bairro', 'Bairro', array('largura' => 4, 'maximo' => 25))
            ->escolhaDaBase('D022_D018_Id', 'UF', 'D018', 'D018_Id', 'D018_UF', 'order by D018_UF', true, array('largura' => 2))
            ->escolhaDaBase('D022_D020_Id', 'Cidade', 'D020', 'D020_Id', 'D020_Nome_Cidade', 'order by D020_Nome_Cidade', true, array('largura' => 4))
            ->escolhaDaBase('D022_D030_Id', 'País', 'D030', 'D030_Id', 'D030_Codigo_Area,D030_Nome_Pais', '', false, array('largura' => 3, 'value' => '271')) // D022.php:21
            ->grupo('Contato')
            ->texto('D022_Complemento', 'Contato', array('largura' => 4, 'maximo' => 15))
            ->texto('D022_Fax', 'E-mail', array('largura' => 4, 'maximo' => 100))
            ->texto('D022_DDD_Telefone_1', 'DDD', array('largura' => 1, 'desenho' => 'inteiro', 'vazio' => '0'))
            ->texto('D022_Telefone_1', 'Contato direto', array('largura' => 3, 'desenho' => 'telefone', 'maximo' => 20))
            ->texto('D022_DDD_Telefone_2', 'DDD', array('largura' => 1, 'desenho' => 'inteiro', 'vazio' => '0'))
            ->texto('D022_Telefone_2', 'Coletas', array('largura' => 3, 'desenho' => 'telefone', 'maximo' => 20))
            ->secao('Etiqueta')
            ->escolha('D022_Flag_Tipo_Etiqueta_Transporte', 'Tipo de etiqueta', array('' => '', 1 => 'Padrão do sistema', 2 => 'Controle Interno', 3 => 'Mercado Livre'), array('largura' => 4))
            ->texto('D022_Url_Rastreio', 'URL de rastreio', array('largura' => 8, 'uppercase' => false))
            ->areaDeTexto('D022_Descricao_Ecommerce', 'Descrição no e-commerce', array('largura' => 12, 'maximo' => 250, 'uppercase' => false))
            ->areaDeTexto('D022_Logo_Etiqueta', 'Logo da etiqueta', array('largura' => 12, 'uppercase' => false))
            ->secao('Frete')
            ->grupo('Valores')
            ->valor('D022_Taxa_Frete', 'Percentual da nota (%)', 2, array('largura' => 3))
            ->valor('D022_Valor_Frete_Peso', 'Frete por kg (R$)', 2, array('largura' => 3))
            ->valor('D022_Valor_Frete_Cubagem', 'Cubagem (kg/m³)', 2, array('largura' => 3))
            ->valor('D022_Valor_Frete_Minimo', 'Frete mínimo (R$)', 2, array('largura' => 3))
            ->grupo('Pedágio')
            ->valor('D022_Valor_Taxa_Pedagio', 'Pedágio (R$)', 2, array('largura' => 3))
            ->valor('D022_Valor_Fracao_Pedagio', 'Fração do pedágio (kg)', 3, array('largura' => 3))
            ->grupo('Impostos e taxas')
            ->valor('D022_Taxa_ICMS_Dentro_Estado', 'ICMS dentro do estado (%)', 2, array('largura' => 3))
            ->valor('D022_Taxa_ICMS_Fora_Estado', 'ICMS fora do estado (%)', 2, array('largura' => 3))
            ->valor('D022_Taxa_GRIS', 'GRIS (%)', 2, array('largura' => 3))
            ->definicao();
    }
}
