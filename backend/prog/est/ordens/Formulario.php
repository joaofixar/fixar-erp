<?php

namespace Fx\Prog\Est\Ordens;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Est\Cotacoes\Formulario as DaCotacao;

/**
 * O cabeçalho da OC (est016form01, src/hardness3/prog/est/est016/form.php:21-353, e est016FormIncluirOC,
 * form.php:5207-5568), com os campos que o layout da edição mostra (form.php:87, hidden 0). Ficam de
 * fora os botões que abrem o cadastro do fornecedor e a transportadora padrão, e os campos da importação
 * (T224A, só com a C031 habilitaComprasImportacao). O CFOP, escondido lá e trazido do fornecedor por
 * carregaCFOP_Contatos, aparece para escolher, como na cotação.
 */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        $banco = $contexto->banco;
        return Construtor::de('T224', 'T224_Id')
            // Sem a seção, a ficha (que mostra só as seções declaradas) escondia o cabeçalho.
            ->secao('Ordem')
            ->escolha('T224_Flag_Destino_Produto', 'Destino', DaCotacao::DESTINOS, array('largura' => 4))
            ->busca('T224_D024_Id', 'Fornecedor', 'cad/fornecedores', array('largura' => 8))
            ->data('T224_Data_Emissao', 'Emissão', array('value' => date('d/m/Y')))
            ->escolha('T224_Flag_ACP', 'Tipo documento', array(
                '0' => '...', '1' => 'NF', '2' => 'Romaneio', '3' => 'ACP', '4' => 'Cupom Fiscal', '5' => 'NF D1', '6' => 'NFe', '7' => 'NFSe',
            ), array('value' => '6', 'largura' => 3))
            ->escolha('T224_D013_Id', 'Contato', array('' => ''), array('largura' => 6))
            ->dependeDeOpcoes('T224_D013_Id', 'T224_D024_Id', static fn (string $fornecedor): array => DaCotacao::contatos($banco, $fornecedor))
            ->escolhaDaBase('T224_D006_Id', 'CFOP', 'D006', 'D006_Id', 'D006_Codigo_CFOP,D006_Descricao', "WHERE D006_Flag_Inativo != 'S' ORDER BY D006_Codigo_CFOP", true, array('largura' => 6))
            // form.php:121-123: os compradores ativos, com o usuário da sessão já escolhido.
            ->escolhaDaBase('T224_C007_Id_Vendedor_Interno', 'Comprador', 'C007', 'C007_Id', 'C007_Login', "WHERE C007_Flag_Vendedor != '' AND C007_Ativo = 'S'", true, array('value' => (string) $contexto->usuario, 'largura' => 4))
            ->data('T224_Data_Entrega', 'Data de entrega', array('largura' => 3))
            ->texto('T224_Prazo_Entrega', 'Prazo de entrega', array('maximo' => 40, 'largura' => 4))
            // form.php:138: o campo posta T224_Prazos_Entregas, que não existe; quem grava é o T224_Prazos das parcelas.
            ->texto('T224_Prazos_Pagamentos', 'Forma de pagamento', array('largura' => 4, 'disabled' => true))
            ->escolha('T224_Flag_Frete', 'Frete', array('0' => '0-EMITENTE', '1' => '1-DESTINATÁRIO', '2' => '2-TERCEIROS', '9' => '9-SEM FRETE'), array('largura' => 3))
            ->busca('T224_D022_Id', 'Transportadora', 'cad/transportadoras', array('largura' => 6))
            ->valor('T224_Valor_Frete', 'Valor frete', 2, array('largura' => 3))
            ->escolhaDaBase('T224_D036_Id', 'Tipo transporte', 'D036', 'D036_Id', 'D036_Tipo_Transporte', '', true, array('largura' => 3))
            ->valor('T224_Valor_Despesas_Acessorias', 'Desp. acessórias', 2, array('largura' => 3))
            ->escolha('T224_Flag_Transporte_Coleta', 'Tipo coleta', array('' => '...', '1' => 'MOTO', '2' => 'CARRO'), array('largura' => 3))
            ->escolhaDaBase('T224_D109_Id', 'Motorista', 'D109', 'D109_Id', 'D109_Nome', "WHERE D109_Funcao = 'MOTORISTA'", true, array('largura' => 4))
            ->tempo('T224_Hora_Coleta', 'Hora coleta', array('largura' => 2))
            // form.php:145-148: as quatro observações, que o restricaoTravar deixa mudar mesmo na OC travada.
            ->areaDeTexto('T224_Observacao', 'Observação ao fornecedor')
            ->areaDeTexto('T224_Observacao_Comercial', 'Observação comercial interna')
            ->areaDeTexto('T224_Observacao_Nota_Fiscal', 'Observação da nota fiscal')
            ->areaDeTexto('T224_Observacao_1', 'Observação do almoxarifado')
            ->areaDeTexto('T224_Observacao_Pagamento', 'Observação do pagamento')
            // est016FormTotais (form.php:1807-2109): os totais que a T224_Gravar_Totalizacao_3 grava, só leitura.
            // O frete e as despesas acessórias, que lá se repetem, ficam no cabeçalho.
            ->secao('Totais', true)
            ->valor('T224_Valor_Total_Produtos_Sem_Desconto', 'Produtos', 2, array('largura' => 3))
            ->valor('T224_Valor_Desconto', 'Desconto R$', 2, array('largura' => 3))
            ->valor('T224_Valor_Total_Servicos', 'Serviços', 2, array('largura' => 3))
            ->valor('T224_Valor_ICMS_Substituicao_Retencao', 'S.T.', 2, array('largura' => 3))
            ->valor('T224_Valor_Total_IPI', 'IPI', 2, array('largura' => 3))
            ->valor('T224_Valor_Total_ICMS', 'ICMS', 2, array('largura' => 3))
            ->valor('T224_Valor_Total_Agregados', 'Agregados', 2, array('largura' => 3))
            ->valor('T224_Valor_Troca', 'Trocas', 2, array('largura' => 3))
            ->valor('T224_IPV', 'IPV', 4, array('largura' => 3))
            ->valor('T224_Peso_Liquido', 'Peso KG', 3, array('largura' => 3))
            ->valor('T224_Valor_Total', 'Total', 2, array('largura' => 3))
            // configuracoes/T224.php:14-16: o tipo de documento; o fornecedor e a emissão, como na cotação.
            ->obrigatorio('T224_D024_Id', 'T224_Data_Emissao', 'T224_Flag_ACP')
            ->validar('T224_Flag_ACP', 'naoSelecionado')
            ->existe('T224_D024_Id', 'D024_Id')
            ->existe('T224_C007_Id_Vendedor_Interno', 'C007_Id')
            ->existe('T224_D006_Id', 'D006_Id')
            ->definicao();
    }
}
