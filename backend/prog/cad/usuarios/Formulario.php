<?php

namespace Fx\Prog\Cad\Usuarios;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * A ficha do usuário: as seções Usuário (cad030FormCadastroUsuario, prog/cad/cad030/form.php:15-395)
 * e Parâmetros (cad030FormParametrosUsuario, form.php:1270-1428). A senha de login não entra na
 * ficha nem na resposta (Seguranca\Senha::COLUNAS): só a senha inicial, na inclusão, e o comando
 * Alterar senha da Tela. A senha do SMTP é campo segredo. Fica de fora o botão do CEP (buttonSearchCep1).
 */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        $semMaiusculas = array('uppercase' => false);
        $simNao = array('S' => 'Sim', 'N' => 'Não');
        $ativos = "where C007_Ativo = 'S' order by C007_Primeiro_Nome";
        $formulario = Construtor::de('C007', 'C007_Id')
            ->secao('Usuário')
            ->grupo('Cadastro')
            ->escolha('C007_Flag_Vendedor', 'Tipo', array('N' => 'Normal', 'V' => 'Vendedor', 'C' => 'Comprador', 'S' => 'Supervisor', 'D' => 'Diretor'), array('value' => 'N'))
            ->escolha('C007_Flag_Departamento', 'Departamento', array('' => '...', 'G' => 'GERAL', 'C' => 'COMPRAS', 'E' => 'ESTOQUE', 'V' => 'VENDAS', 'F' => 'FINANCEIRO'))
            ->escolha('C007_Ativo', 'Ativo', $simNao, array('value' => 'S'))
            ->texto('C007_Login', 'Login', array('length' => array(33, 60)) + $semMaiusculas)
            // form.php:86 e 273-278: a senha da inclusão passa pela política. Não é coluna: a
            // Regras grava o hash; na alteração a senha se troca pelo comando Alterar senha.
            ->segredo(Regras::SENHA, 'Senha inicial', array('reject' => true, 'length' => array(33, 20)))
            ->segredo(Regras::CONFIRMACAO, 'Confirme a senha inicial', array('reject' => true, 'length' => array(33, 20)))
            ->texto('C007_Primeiro_Nome', 'Primeiro Nome', array('length' => array(33, 100)))
            ->texto('C007_Nome', 'Nome', array('length' => array(33, 60)))
            ->texto('C007_Cargo', 'Cargo', array('length' => array(33, 60)))
            ->texto('C007_DDD_Telefone', 'DDD', array('length' => array(33, 60)))
            ->texto('C007_Telefone', 'Telefone', array('length' => array(33, 60)))
            ->texto('C007A_Ramal', 'Ramal')
            ->texto('C007_Cpf', 'CPF', array('length' => array(33, 20)))
            ->texto('C007_Cnpj', 'CNPJ', array('length' => array(33, 20)))
            ->texto('C007_Crc', 'CRC', array('length' => array(33, 20)))
            ->texto('C007_Codigo_Barras', 'Código de Barras', array('length' => array(50, 60)))
            ->escolhaDaBase('C007_C007_Id', 'Supervisor 1', 'C007', 'C007_Id', 'C007_Primeiro_Nome', $ativos, true)
            ->escolhaDaBase('C007_C007_Id_2', 'Supervisor 2', 'C007', 'C007_Id', 'C007_Primeiro_Nome', $ativos, true)
            ->escolhaDaBase('C007_Id_Vendedor_Substituto', 'Vendedor Substituto', 'C007', 'C007_Id', 'C007_Primeiro_Nome', $ativos, true)
            ->escolha('C007_Flag_Ausente', 'Ausente', $simNao, array('value' => 'S'))
            ->escolha('C007_Flag_Expedicao', 'Expedição', array('' => '...', '1' => 'Comercial', '2' => 'Balcão'))
            ->valor('C007_IPV_1', 'IPV Venda', 4)
            ->grupo('Restrições de acesso')
            ->texto('C007_IP_Acesso', 'Faixa IP Acesso', array('length' => array(50, 60)))
            ->tempo('C007_Acesso_Hora_Inicio', 'Início Acesso')
            ->tempo('C007_Acesso_Hora_Fim', 'Fim Acesso')
            ->escolha('C007_Acesso_Dias_Nao_Uteis', 'Acesso dias não úteis', $simNao, array('value' => 'S'))
            ->escolhaDaBase('C007_D206_Id', 'Tabela Feriado', 'D206', 'D206_Id', 'D206_Descricao', '', true)
            ->escolha('C007_Dispositivo_Acesso', 'Acesso dispositivos', array('0' => 'TODOS', '1' => 'DESKTOP', '2' => 'MOBILE'))
            ->grupo('Endereço')
            ->cep('C007_Cep', 'CEP', array('length' => array(10, 15)))
            ->escolhaDaBase('C007_D018_Id', 'UF', 'D018', 'D018_Id', 'D018_UF', 'order by D018_UF', true)
            ->escolhaDaBase('C007_D020_Id', 'Cidade', 'D020', 'D020_Id', 'D020_Nome_Cidade', 'order by D020_Nome_Cidade', true)
            // form.php:108-113: a cidade vem da UF escolhida (alteraEstado).
            ->dependeDe('C007_D020_Id', 'D020_D018_Id', 'C007_D018_Id')
            ->texto('C007_Bairro', 'Bairro', array('length' => array(25, 30)))
            ->texto('C007_Endereco', 'Endereço', array('length' => array(33, 60)))
            ->texto('C007_Numero', 'Número', array('length' => array(33, 20)))
            ->texto('C007_Complemento', 'Complemento', array('length' => array(33, 20)))
            ->grupo('Dados de Email')
            ->texto('C007_Email', 'E-mail', array('length' => array(50, 60)) + $semMaiusculas)
            ->texto('C007_Email_SMTP_Servidor', 'Servidor SMTP', array('length' => array(50, 60)) + $semMaiusculas)
            ->texto('C007_Email_SMTP_Porta', 'Porta SMTP', array('length' => array(50, 60)))
            ->texto('C007_Email_SMTP_Autenticacao', 'Autenticação', array('length' => array(50, 60)) + $semMaiusculas)
            ->texto('C007_Email_SMTP_Usuario', 'Usuário', array('length' => array(50, 60)) + $semMaiusculas)
            ->segredo('C007_Email_SMTP_Senha', 'Senha', array('length' => array(50, 60)))
            ->escolha('C007_Email_SMTP_Seguranca', 'Segurança SMTP', array('0' => 'Automático', '1' => 'SSL', '2' => 'TLS'));
        // form.php:173-176: o IMAP só aparece com o recebimento de e-mail ligado na C031.
        if ($contexto->configuracao('recebimentoEmail') === 'S') {
            $formulario
                ->texto('C007_Email_POP_Servidor', 'Servidor IMAP', array('length' => array(50, 60)) + $semMaiusculas)
                ->texto('C007_Email_POP_Porta', 'Porta IMAP', array('length' => array(6, 6), 'value' => '993'));
        }
        return $formulario
            // O legado edita a assinatura em HTML (nicEditor); aqui o texto vai como está.
            ->areaDeTexto('C007_Email_Assinatura', 'Assinatura do Email', array('length' => array(7, 65)) + $semMaiusculas)
            ->secao('Parâmetros')
            ->grupo('Vendas')
            ->areaDeTexto('C007_Programacao_Vendas', 'Programação de Vendas')
            ->valor('C007_Cota_Vendas_Mensal', 'Cota de Vendas Mensal')
            ->valor('C007_Cota_Vendas_Diaria', 'Cota de Vendas Diária')
            ->valor('C007_Percentual_Comissao', 'Percentual Comissão')
            ->texto('C007_Nome_Vendedor_Ecommerce', 'Nome e-commerce', $semMaiusculas)
            ->escolha('C007_Usuario_Acessos', 'Permite ativar cliente inativo na carteira do próprio vendedor', $simNao)
            ->escolha('C007_Flag_Tipo_Etiqueta_Transporte', 'Tipo Etiqueta Transporte', array('' => '...', '1' => 'Padrão do sistema', '2' => 'Controle Interno', '3' => 'Mercado Livre', 'T' => 'Definido pela transportadora'))
            ->escolhaDaBase('C007_D007_Id', 'Banco Padrão', 'D007', 'D007_Id', 'D007_Nome_Banco', '', true)
            ->grupo('Limites para compra nacional')
            ->escolha('C007_Alcada_OC_Empresa_Grupo', 'Verifica alçada ordem de compra por empresa ou grupo', array('E' => 'EMPRESA', 'G' => 'GRUPO'), array('value' => 'G'))
            ->valor('C007_Valor_Maximo_OC', 'Valor máximo da ordem de compra')
            ->valor('C007_Valor_Maximo_OC_Dia', 'Valor máximo de compra por dia')
            ->valor('C007_Valor_Maximo_OC_Mes', 'Valor máximo de compra por mês')
            ->valor('C007_Valor_Maximo_OC_Fornecedor', 'Valor máximo de compra do mês por fornecedor')
            ->grupo('Limites para compra internacional')
            ->valor('C007_Valor_Maximo_PO', 'Valor máximo da PO')
            ->valor('C007_Valor_Maximo_PO_Dia', 'Valor máximo de compra por dia')
            ->valor('C007_Valor_Maximo_PO_Mes', 'Valor máximo de compra por mês')
            ->valor('C007_Valor_Maximo_PO_Fornecedor', 'Valor máximo de compra do mês por fornecedor')
            // configuracoes/C007.php:8-34: primeiro nome, nome e tipo obrigatórios; CPF e CNPJ válidos quando preenchidos.
            ->obrigatorio('C007_Primeiro_Nome', 'C007_Nome', 'C007_Flag_Vendedor')
            ->validar('C007_Cpf', 'cpf')
            ->validar('C007_Cnpj', 'cnpj')
            ->definicao();
    }
}
