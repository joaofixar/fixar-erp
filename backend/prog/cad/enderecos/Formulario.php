<?php

namespace Fx\Prog\Cad\Enderecos;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * O cad001FormCadastroEndereco (src/hardness3/prog/cad/cad001/form.php:3398-3573), na ordem do
 * layout de lá. O limite do texto é o menor entre o length do legado e a coluna da D148. O
 * cliente vem da ficha (Tela\Filha). Fica de fora o botão de busca do CEP.
 */
final class Formulario implements Parte
{
    public const PESSOA = 'D148_Flag_Pessoa_Fisica_Juridica';
    private const JURIDICA = array('campo' => self::PESSOA, 'valores' => array('J'));
    private const FISICA = array('campo' => self::PESSOA, 'valores' => array('F'));

    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D148', 'D148_Id')
            ->dependeDe('D148_D020_Id', 'D020_D018_Id', 'D148_D018_Id')
            ->texto('D148_Nome', 'Nome / Descrição', array('largura' => 6, 'maximo' => 100))
            ->escolha(self::PESSOA, 'Pessoa', array('' => '', 'F' => 'FÍSICA', 'J' => 'JURÍDICA'), array('largura' => 2))
            ->cpf('D148_Cpf', 'CPF', array('largura' => 3, 'quando' => self::FISICA, 'validacao' => 'cpf', 'maximo' => 14))
            ->cnpj('D148_Cnpj', 'CNPJ', array('largura' => 3, 'quando' => self::JURIDICA, 'validacao' => 'cnpj', 'maximo' => 18))
            ->texto('D148_Inscricao_Estadual', 'Insc. Estadual', array('largura' => 3, 'maximo' => 20))
            ->cep('D148_Cep', 'CEP', array('largura' => 2, 'maximo' => 9))
            ->texto('D148_Rua', 'Endereço', array('largura' => 6, 'maximo' => 80))
            ->texto('D148_Numero', 'Número', array('largura' => 2, 'maximo' => 15))
            ->texto('D148_Complemento', 'Complemento', array('largura' => 3, 'maximo' => 50))
            ->texto('D148_Bairro', 'Bairro', array('largura' => 3, 'maximo' => 50))
            ->escolhaDaBase('D148_D018_Id', 'UF', 'D018', 'D018_Id', 'D018_UF', 'order by D018_UF', true, array('largura' => 2))
            ->escolhaDaBase('D148_D020_Id', 'Cidade', 'D020', 'D020_Id', 'D020_Nome_Cidade', 'order by D020_Nome_Cidade', true, array('largura' => 4))
            ->escolhaDaBase('D148_D030_Id', 'País', 'D030', 'D030_Id', 'D030_Nome_Pais,D030_Codigo_Area', 'order by D030_Nome_Pais', true, array('largura' => 3))
            ->texto('D148_DDD_Telefone', 'DDD', array('largura' => 1, 'maximo' => 2))
            ->texto('D148_Telefone', 'Telefone', array('largura' => 2, 'maximo' => 14))
            ->texto('D148_DDD_Fax', 'DDD Fax', array('largura' => 1, 'maximo' => 2))
            ->texto('D148_Fax', 'Fax', array('largura' => 2, 'maximo' => 14))
            ->texto('D148_Email', 'Email', array('largura' => 6, 'maximo' => 100, 'uppercase' => false))
            ->escolha('D148_Flag_Tipo', 'Endereço padrão para', array('' => '-', 'E' => 'ENTREGA', 'C' => 'COBRANÇA', 'R' => 'REDESPACHO'), array('largura' => 3))
            // src/hardness3/configuracoes/D148.php:9-55.
            ->obrigatorio('D148_Nome')
            ->obrigatorio('D148_Rua')
            ->obrigatorio('D148_Numero')
            ->obrigatorio('D148_Bairro')
            ->obrigatorio('D148_Cep')
            ->obrigatorio('D148_DDD_Telefone')
            ->obrigatorio('D148_Telefone')
            ->validar('D148_D018_Id', 'naoSelecionado')
            ->validar('D148_D020_Id', 'naoSelecionado')
            ->validar('D148_D030_Id', 'naoSelecionado')
            ->validar(self::PESSOA, 'naoSelecionado')
            ->definicao();
    }
}
