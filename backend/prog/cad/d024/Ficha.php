<?php

namespace Fx\Prog\Cad\D024;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;

/**
 * A ficha de quem tem um papel na D024: um formulário só, em seções.
 *
 * Os campos vêm do cad001FormCadastro (src/hardness3/prog/cad/cad001/form.php:12-728): tipo e
 * opções de lá; o limite do texto é o menor entre o que o legado deixa digitar e o que a coluna
 * guarda. No Hardness, Cadastro, Comercial, Financeiro e Fiscal são abas do mesmo formulário
 * (tab.php:53-58); aqui são seções de uma tela, com um Gravar. Cada aba tem o perfil que só a
 * consulta (form.php:79-97): 231 Cadastro, 235 Comercial, 236 Financeiro, 234 Fiscal.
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
        $ficha = Construtor::de('D024', 'D024_Id')
            // O legado filtra a cidade pela UF gravada ($WHERE_D020, form.php:36-45).
            ->dependeDe('D024_D020_Id', 'D020_D018_Id', 'D024_D018_Id');
        self::cadastro($ficha, $contexto);
        // Comercial, Financeiro e Fiscal só aparecem para quem tem a 103 (tab.php:55-59).
        if ($contexto->pode(103)) {
            if ($papel->comercial) {
                self::comercial($ficha, $contexto->pode(235));
            }
            self::financeiro($ficha, $papel, $contexto);
            self::fiscal($ficha, $contexto->pode(234));
        }
        return $ficha->definicao();
    }

    private static function cadastro(Construtor $ficha, Contexto $contexto): void
    {
        $brasil = self::brasil($contexto);
        // O pré-cadastro trava para quem só faz pré-cadastro (183 sem 103) e para a 231 (form.php:47).
        $preCadastroTravado = ($contexto->pode(183) && !$contexto->pode(103)) || $contexto->pode(231);
        $ficha->secao('Cadastro', $contexto->pode(231))
            ->grupo('Identificação')
            ->escolha(self::PESSOA, 'Pessoa', array('' => '', 'J' => 'Jurídica', 'F' => 'Física', 'I' => 'Internacional'), array('largura' => 2, 'value' => 'J'))->obrigatorio(self::PESSOA) // D024.php:23
            ->cnpj('D024_Cnpj', 'CNPJ', array('largura' => 3, 'quando' => self::JURIDICA, 'confere' => 'documento', 'validacao' => 'cnpj', 'maximo' => 18))
            ->cpf('D024_Cpf', 'CPF', array('largura' => 3, 'quando' => self::FISICA, 'confere' => 'documento', 'validacao' => 'cpf', 'maximo' => 14))
            ->texto('D024_Nome_Empresa', 'Razão social', array('largura' => 7, 'calcula' => true, 'maximo' => 100))->obrigatorio('D024_Nome_Empresa') // D024.php:20
            ->texto('D024_Nome_Fantasia', 'Nome fantasia', array('largura' => 4, 'maximo' => 50))->obrigatorio('D024_Nome_Fantasia') // D024.php:26
            ->texto('D024_Inscricao_Estadual', 'Inscrição estadual', array('largura' => 2, 'maximo' => 20))
            ->texto('D024_Rg', 'RG', array('largura' => 2, 'quando' => self::FISICA, 'maximo' => 30))
            ->escolha('D024_Flag_Contribuinte', 'Tipo de contribuinte', array('' => '', 0 => '0 - Não contribuinte', 1 => '1 - Consumidor Final', 2 => '2 - Revenda', 3 => '3 - Produtor rural', 4 => '4 - Simples', 5 => '5 - Industria', 8 => '8 - Industria Triangular'), array('largura' => 3, 'value' => '5'))->obrigatorio('D024_Flag_Contribuinte') // D024.php:32
            ->escolha('D024_Codigo_Regime_Tributario', 'Regime tributário (CRT)', array('' => '', 1 => '1 - Simples Nacional', 2 => '2 - Simples Nacional é excesso de sublimite de receita bruta', 3 => '3 - Regime Normal'), array('largura' => 3))
            ->data('D024_Data_Fundacao', 'Fundação ou nascimento', array('largura' => 2))
            ->escolhaDaBase('D024_D046_Id', 'Grupo', 'D046', 'D046_Id', 'D046_Nome', '', true, array('largura' => 3))
            ->grupo('Endereço')
            ->cep('D024_Cep', 'CEP', array('largura' => 2, 'maximo' => 9))
            ->texto('D024_Endereco', 'Endereço', array('largura' => 5, 'maximo' => 40))
            ->texto('D024_Numero', 'Número', array('largura' => 2, 'maximo' => 15))
            ->texto('D024_Complemento', 'Complemento', array('largura' => 3, 'maximo' => 60))
            ->texto('D024_Bairro', 'Bairro', array('largura' => 3, 'maximo' => 25))->obrigatorio('D024_Bairro') // D024.php:142
            ->escolhaDaBase('D024_D018_Id', 'UF', 'D018', 'D018_Id', 'D018_UF', '', true, array('largura' => 2))->obrigatorio('D024_D018_Id') // D024.php:133
            ->escolhaDaBase('D024_D020_Id', 'Cidade', 'D020', 'D020_Id', 'D020_Nome_Cidade', 'WHERE D020_D018_Id = \'0\'', true, array('largura' => 4))->obrigatorio('D024_D020_Id') // D024.php:136
            ->escolhaDaBase('D024_D030_Id', 'País', 'D030', 'D030_Id', 'D030_Nome_Pais,D030_Codigo_Area', 'order by D030_Nome_Pais', true, array('largura' => 3) + ($brasil === '' ? array() : array('value' => $brasil)))->obrigatorio('D024_D030_Id') // D024.php:139
            ->grupo('Contato')
            ->texto('D024_Nome_Contato', 'Contato', array('largura' => 4, 'maximo' => 40))
            ->texto('D024_DDD_Telefone_1', 'DDD', array('largura' => 1, 'desenho' => 'inteiro', 'maximo' => 2))->obrigatorio('D024_DDD_Telefone_1') // D024.php:145
            ->texto('D024_Telefone_1', 'Telefone', array('largura' => 3, 'desenho' => 'telefone', 'maximo' => 14))->obrigatorio('D024_Telefone_1') // D024.php:148
            ->texto('D024_DDD_Celular', 'DDD', array('largura' => 1, 'desenho' => 'inteiro', 'vazio' => '0'))
            ->texto('D024_Celular', 'Celular', array('largura' => 3, 'desenho' => 'telefone', 'maximo' => 14))
            ->texto('D024_E_Mail', 'E-mail', array('largura' => 4, 'maximo' => 255))
            ->texto('D024_E_Mail_Nota', 'E-mail para NF-e', array('largura' => 4, 'maximo' => 255))
            ->texto('D024_E_Mail_Boleto', 'E-mail para boleto', array('largura' => 4, 'maximo' => 255))
            ->texto('D024_DDD_Telefone_2', 'DDD', array('largura' => 1, 'desenho' => 'inteiro', 'vazio' => '0', 'maximo' => 4))
            ->texto('D024_Telefone_2', 'Telefone 2', array('largura' => 3, 'desenho' => 'telefone', 'maximo' => 14))
            ->texto('D024_Web_Site', 'Site', array('largura' => 4, 'maximo' => 40))
            ->grupo('Situação')
            ->escolha('D024_Flag_Pre_Cadastro', 'Pré-cadastro', array('S' => 'Sim', 'N' => 'Não'), array('largura' => 2, 'value' => 'S', 'readonly' => $preCadastroTravado))->obrigatorio('D024_Flag_Pre_Cadastro') // D024.php:151
            ->data('D024_Data_Cadastro', 'Cadastrado em', array('largura' => 2, 'readonly' => true, 'value' => date('d/m/Y')))
            ->areaDeTexto('D024_Observacoes', 'Observação', array('largura' => 8));
    }

    private static function comercial(Construtor $ficha, bool $travada): void
    {
        $ficha->secao('Comercial', $travada)
            ->grupo('Venda')
            ->escolha('D024_Flag_Lista_Preco', 'Lista de preço', array('' => '', 1 => 'Preço 1', 2 => 'Preço 2', 3 => 'Preço 3', 4 => 'Preço 4', 5 => 'Preço 5'), array('largura' => 3, 'value' => '1'))->obrigatorio('D024_Flag_Lista_Preco') // D024.php:50
            ->valor('D024_IPV_1', 'IPV de venda', 4, array('largura' => 3, 'value' => '0,0000'))
            // Cada comissão ao lado de quem a recebe, como no layout do legado (form.php:62).
            ->escolhaDaBase('D024_C007_Vendedor_Interno', 'Vendedor principal', 'C007', 'C007_Id', 'C007_Primeiro_Nome', 'where (C007_Flag_Vendedor=\'V\' or C007_Flag_Vendedor=\'S\' or C007_Flag_Vendedor=\'D\') and C007_Ativo=\'S\' order by C007_Primeiro_Nome', true, array('largura' => 4))
            ->valor('D024_Percentual_Comissao_Interno', '% comissão', 2, array('largura' => 2, 'value' => '0,00'))
            ->escolhaDaBase('D024_C007_Vendedor_Externo', 'Vendedor externo', 'C007', 'C007_Id', 'C007_Primeiro_Nome', 'where (C007_Flag_Vendedor=\'V\' or C007_Flag_Vendedor=\'S\' or C007_Flag_Vendedor=\'D\') and C007_Ativo=\'S\' order by C007_Primeiro_Nome', true, array('largura' => 4))
            ->valor('D024_Percentual_Comissao_Externo', '% comissão', 2, array('largura' => 2, 'value' => '0,00'))
            ->escolhaDaBase('D024_D021_Id', 'Representante', 'D021', 'D021_Id', 'D021_Nome_Empresa', 'where D021_Data_Irregular=\'0000-00-00\' or  D021_Data_Irregular is null order by D021_Nome_Empresa', true, array('largura' => 4))
            ->valor('D024_Percentual_Comissao', '% comissão', 2, array('largura' => 2, 'value' => '0,00'))
            ->grupo('Entrega')
            ->escolhaDaBase('D024_D022_Id', 'Transportadora', 'D022', 'D022_Id', 'D022_Nome_Empresa', '', true, array('largura' => 4))
            ->escolha('D024_Flag_Frete', 'Frete', array('' => '', 0 => '0 - Contratação por conta do Remetente', 1 => '1 - Contratação por conta do Destinatário', 2 => '2 - Contratação por conta de Terceiros', 3 => '3 - Próprio por conta do Remetente', 4 => '4 - Próprio por conta do Destinatário', 9 => '9 - Sem frete'), array('largura' => 4, 'readonly' => false)) // O frete não trava com a 235 (form.php:444).
            ->escolha('D024_Flag_Destino_Produto', 'Destino do produto', array('' => '', 1 => '1 - INDUSTRIALIZAÇÃO', 2 => '2 - REVENDA', 3 => '3 - CONSUMO', 4 => '4 - ESPECIAL', 5 => '5 - BONIFICAÇÃO', 6 => '6 - TROCA', 7 => '7 - DEMONSTRAÇÃO', 8 => '8 - CONSIGNAÇÃO', 9 => '9 - VENDA FUTURA', 10 => '10 - VENDA CONTA E ORDEM', 11 => '11 - VENDA PRÓ-EMPREGO', 12 => '12 - REMESSA PARA CONSERTO', 13 => '13 - REMESSA PARA INDUSTRIALIZAÇÃO', 14 => '14 - OUTRAS SAÍDAS', 15 => '15 - AMOSTRA', 16 => '16 - DOAÇÃO', 17 => '17 - VENDA DE ATIVO IMOBILIZADO', 18 => '18 - TRANSFERÊNCIA ENTRE EMPRESAS', 19 => '19 - REMESSA TRIANGULAR', 20 => '20 - REMESSA VENDA FUTURA'), array('largura' => 4))
            ->grupo('Acompanhamento')
            ->escolha('D024_Flag_Comercial', 'Situação comercial', array('' => '', 'A' => 'Ativo', 'I' => 'Inativo'), array('largura' => 2))
            ->data('D024_Data_Ativo', 'Ativo desde', array('largura' => 2))
            ->data('D024_Data_Inativo', 'Inativo desde', array('largura' => 2))
            ->texto('D024_Dia_Visita', 'Dia de visita', array('largura' => 2, 'maximo' => 50))
            ->areaDeTexto('D024_Observacao_Comercial', 'Observação comercial', array('largura' => 12));
    }

    private static function financeiro(Construtor $ficha, Papel $papel, Contexto $contexto): void
    {
        $ficha->secao('Financeiro', $contexto->pode(236))
            ->escolha('D024_Flag_Ativo', 'Ativo', array('S' => 'Sim', 'N' => 'Não'), array('largura' => 2, 'value' => 'S'))->obrigatorio('D024_Flag_Ativo'); // D024.php:163
        if ($papel->nome === 'cliente') {
            $ficha->escolha('D024_Flag_Liberado', 'Crédito liberado', array('N' => 'Não', 'S' => 'Sim'), array('largura' => 2, 'value' => 'S'))
                ->escolha('D024_Flag_Protestar', 'Protestar', array('S' => 'Sim', 'N' => 'Não'), array('largura' => 2, 'value' => 'S'))
                ->escolhaDaBase('D024_D027_Id', 'Portador', 'D027', 'D027_Id', 'D027_Portador', 'LEFT JOIN D007 ON D007_Id = D027_D007_Id LEFT JOIN C004 ON C004_Id = D007_C004_Id WHERE D027_Flag_Ativo = "S" AND D027_Flag_Exibe_CRM = "S" AND (C004_Cnpj LIKE "%' . self::raizDoCnpj($contexto) . '%" OR ifnull(D027_D007_Id,0) = 0) order by D027_Portador', true, array('largura' => 3));
        }
        $ficha->valor('D024_Valor_Limite', 'Limite de crédito ou faturamento mínimo', 2, array('largura' => 3))
            ->escolha('D024_Flag_Empresas_Grupo', 'Empresa do grupo', array('S' => 'Sim', 'N' => 'Não'), array('largura' => 3, 'value' => 'S'))
            ->areaDeTexto('D024_Observacao_Administracao', 'Observação do financeiro', array('largura' => 12));
    }

    private static function fiscal(Construtor $ficha, bool $travada): void
    {
        $ficha->secao('Fiscal', $travada)
            ->texto('D024_Inscricao_Municipal', 'Inscrição municipal', array('largura' => 3, 'maximo' => 20))
            ->texto('D024_Numero_Suframa', 'Número Suframa', array('largura' => 3, 'maximo' => 35))
            ->texto('D024_Codigo_Beneficio_Fiscal', 'Benefício fiscal', array('largura' => 3, 'maximo' => 10))
            ->texto('D024_TTD', 'TTD', array('largura' => 3, 'maximo' => 40))
            ->texto('D024_Despacho_Concessorio', 'Despacho concessório', array('largura' => 3, 'maximo' => 40));
    }

    /** O CNPJ da empresa atual sem a filial: os portadores são os do banco dela (form.php:68-70). */
    private static function raizDoCnpj(Contexto $contexto): string
    {
        $linhas = $contexto->banco?->consultar('SELECT C004_Cnpj FROM C004 WHERE C004_Id = ' . $contexto->empresa);
        $cnpj = is_array($linhas) && isset($linhas[0]['C004_Cnpj']) ? (string) $linhas[0]['C004_Cnpj'] : '';
        // Só dígitos e pontuação de CNPJ entram no LIKE.
        return (string) preg_replace('#[^0-9./-]#', '', substr($cnpj, 0, -8));
    }

    /** O país com que o cadastro nasce (configuracoes/D024.php:171-177). */
    private static function brasil(Contexto $contexto): string
    {
        $linhas = $contexto->banco?->consultar("SELECT D030_Id FROM D030 WHERE D030_Nome_Pais = 'BRASIL'");
        return is_array($linhas) && count($linhas) === 1 && isset($linhas[0]['D030_Id']) ? (string) $linhas[0]['D030_Id'] : '';
    }
}
