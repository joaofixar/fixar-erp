<?php

namespace Fx\Prog\Cad\Usuarios;

use Fx\Dominio\Usuario\CaixaDeEmail;
use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * A ficha do usuário na bancada (revisão de 16/12/2026; legado cad030FormCadastroUsuario e
 * cad030FormParametrosUsuario, prog/cad/cad030/form.php). Só o que a Fixar usa: identificação,
 * acesso, restrições, vendas, compras (só para o comprador) e a caixa de e-mail. As empresas e o
 * perfil em cada uma ficam na aba Empresas e perfis (cad/usuarioempresas); o supervisor vem da
 * equipe de vendas. Saíram da ficha, e as colunas continuam na C007 com o que já tinham: CPF, CNPJ,
 * CRC, código de barras, endereço, departamento, expedição, IPV, etiqueta de transporte, nome no
 * e-commerce, programação de vendas, supervisores, cota diária, ativar cliente inativo e alçada de
 * OC por empresa/grupo.
 *
 * A senha de login não entra na ficha nem na resposta (Seguranca\Senha::COLUNAS): só a senha
 * inicial, na inclusão, e o comando Alterar senha da Tela.
 */
final class Formulario implements Parte
{
    public const COMPRADOR = array('campo' => 'C007_Flag_Vendedor', 'valores' => array('C'));

    public function definicao(Contexto $contexto): Definicao
    {
        $semMaiusculas = array('uppercase' => false);
        $simNao = array('S' => 'Sim', 'N' => 'Não');
        $ativos = "where C007_Ativo = 'S' order by C007_Primeiro_Nome";
        $comprador = array('quando' => self::COMPRADOR);
        $formulario = Construtor::de('C007', 'C007_Id')
            ->secao('Usuário')
            ->grupo('Identificação')
            ->texto('C007_Nome', 'Nome completo', array('length' => array(33, 60), 'largura' => 12))
            ->texto('C007_Primeiro_Nome', 'Como é chamado', array('length' => array(33, 100)))
            ->texto('C007_Login', 'Login', array('length' => array(33, 60)) + $semMaiusculas)
            // form.php:86 e 273-278: a senha da inclusão passa pela política. Não é coluna: a
            // Regras grava o hash; na alteração a senha se troca pelo comando Alterar senha.
            ->segredo(Regras::SENHA, 'Senha inicial', array('reject' => true, 'length' => array(33, 20)))
            ->segredo(Regras::CONFIRMACAO, 'Confirme a senha', array('reject' => true, 'length' => array(33, 20)))
            ->texto('C007_Cargo', 'Cargo', array('length' => array(33, 60)))
            ->escolha('C007_Ativo', 'Ativo', $simNao, array('value' => 'S'))
            ->texto('C007_DDD_Telefone', 'DDD', array('length' => array(33, 60)))
            ->texto('C007_Telefone', 'Telefone', array('length' => array(33, 60)))
            ->texto('C007A_Ramal', 'Ramal')
            ->escolhaDaBase('C007_D007_Id', 'Banco padrão', 'D007', 'D007_Id', 'D007_Nome_Banco', '', true)
            ->grupo('Restrições de acesso')
            ->tempo('C007_Acesso_Hora_Inicio', 'Entra a partir de')
            ->tempo('C007_Acesso_Hora_Fim', 'Entra até')
            ->escolha('C007_Acesso_Dias_Nao_Uteis', 'Dias não úteis', $simNao, array('value' => 'S'))
            ->escolhaDaBase('C007_D206_Id', 'Feriados', 'D206', 'D206_Id', 'D206_Descricao', '', true)
            ->texto('C007_IP_Acesso', 'Faixa de IP', array('length' => array(50, 60)))
            ->escolha('C007_Dispositivo_Acesso', 'Dispositivo', array('0' => 'TODOS', '1' => 'DESKTOP', '2' => 'MOBILE'))
            ->grupo('Vendas')
            ->escolha('C007_Flag_Vendedor', 'Tipo', array('N' => 'Normal', 'V' => 'Vendedor', 'C' => 'Comprador', 'S' => 'Supervisor', 'D' => 'Diretoria (importado)'), array('value' => 'N'))
            ->escolhaDaBase('C007_Id_Vendedor_Substituto', 'Substituto', 'C007', 'C007_Id', 'C007_Primeiro_Nome', $ativos, true)
            // O Hardness propõe Sim (cad030/form.php:147): com a trava da porta, o usuário novo não entraria.
            ->escolha('C007_Flag_Ausente', 'Ausente', $simNao, array('value' => 'N', 'descricao' => 'Os pedidos vão ao substituto.'))
            ->valor('C007_Cota_Vendas_Mensal', 'Cota mensal')
            ->valor('C007_Percentual_Comissao', 'Comissão %')
            // Os limites da OC valem para qualquer tipo (escolha do Jhon, 17/12): cada um aprova até o seu.
            ->grupo('Compras')
            ->valor('C007_Valor_Maximo_OC', 'Máximo por OC', 2)
            ->valor('C007_Valor_Maximo_OC_Dia', 'OC por dia', 2)
            ->valor('C007_Valor_Maximo_OC_Mes', 'OC por mês', 2)
            ->valor('C007_Valor_Maximo_OC_Fornecedor', 'OC no mês por fornecedor', 2)
            ->valor('C007_Valor_Maximo_PO', 'Máximo por PO', 2, $comprador)
            ->valor('C007_Valor_Maximo_PO_Dia', 'PO por dia', 2, $comprador)
            ->valor('C007_Valor_Maximo_PO_Mes', 'PO por mês', 2, $comprador)
            ->valor('C007_Valor_Maximo_PO_Fornecedor', 'PO no mês por fornecedor', 2, $comprador);
        // ADR 0070: o provedor da caixa vem do ambiente, e a ficha não mostra o servidor nem o IMAP.
        return CaixaDeEmail::campos($formulario)
            // configuracoes/C007.php:8-34: primeiro nome, nome e tipo obrigatórios.
            ->obrigatorio('C007_Primeiro_Nome', 'C007_Nome', 'C007_Flag_Vendedor')
            ->definicao();
    }
}
