<?php

namespace Fx\Prog\Est\Cotacoes;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * O cabeçalho da cotação (est015FormOrcamento, src/hardness3/prog/est/est015/form.php:146-250), com
 * os campos que o layout de lá mostra (form.php:111, hidden 0). Ficam de fora os botões que abrem o
 * cadastro do fornecedor e a transportadora padrão. O CFOP, escondido lá e trazido do fornecedor por
 * carregaCFOP_Contatos (form_func-ajax.php:606-787), aparece para escolher até a parte de CFOP do
 * ticket 17.
 */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        $banco = $contexto->banco;
        return Construtor::de('T218', 'T218_Id')
            // Sem a seção, a ficha (que mostra só as seções declaradas) escondia o cabeçalho.
            ->secao('Cotação')
            ->escolha('T218_Flag_Destino_Produto', 'Destino', self::DESTINOS, array('largura' => 4))
            ->busca('T218_D024_Id', 'Fornecedor', 'cad/fornecedores', array('largura' => 8))
            ->data('T218_Data_Emissao', 'Emissão', array('value' => date('d/m/Y')))
            ->escolha('T218_Flag_Acp', 'Tipo documento', array(
                '0' => '...', '1' => 'NF', '2' => 'Romaneio', '3' => 'ACP', '4' => 'Cupom Fiscal', '5' => 'NF D1', '6' => 'NFe', '7' => 'NFSe',
            ), array('value' => '6', 'largura' => 3))
            // form.php:151-153: os contatos ativos do fornecedor escolhido.
            ->escolha('T218_D013_Id', 'Contato', array('' => ''), array('largura' => 6))
            ->dependeDeOpcoes('T218_D013_Id', 'T218_D024_Id', static fn (string $fornecedor): array => self::contatos($banco, $fornecedor))
            ->escolhaDaBase('T218_D006_Id', 'CFOP', 'D006', 'D006_Id', 'D006_Codigo_CFOP,D006_Descricao', "WHERE D006_Flag_Inativo != 'S' ORDER BY D006_Codigo_CFOP", true, array('largura' => 6))
            // form.php:174-176: quem compra, com o usuário da sessão já escolhido.
            ->escolhaDaBase('T218_C007_Id_Vendedor_Interno', 'Comprador', 'C007', 'C007_Id', 'C007_Login', "WHERE C007_Flag_Vendedor != ''", true, array('value' => (string) $contexto->usuario, 'largura' => 4))
            ->texto('T218_Prazo_Entrega', 'Prazo de entrega', array('maximo' => 50, 'largura' => 4))
            ->texto('T218_Forma_Pagamento', 'Forma de pagamento', array('maximo' => 50, 'largura' => 4))
            ->escolha('T218_Flag_Frete', 'Frete', array('0' => '0-EMITENTE', '1' => '1-DESTINATÁRIO', '2' => '2-TERCEIROS', '9' => '9-SEM FRETE'), array('largura' => 3))
            ->busca('T218_D022_Id', 'Transportadora', 'cad/transportadoras', array('largura' => 6))
            ->valor('T218_Valor_Frete', 'Valor frete', 2, array('largura' => 3))
            ->escolhaDaBase('T218_D036_Id', 'Tipo transporte', 'D036', 'D036_Id', 'D036_Tipo_Transporte', '', true, array('largura' => 3))
            ->data('T218_Data_Finalizado_Fornecedor', 'Fornecedor finalizou', array('largura' => 3))
            ->areaDeTexto('T218_Observacao', 'Observação')
            ->areaDeTexto('T218_Observacao_Pagamento', 'Observação do pagamento')
            // form.php:247: a hora da inclusão vai para a auxiliar.
            ->campo('T218A_Hora_Emissao', 'hidden', 'Hora emissão', array('value' => date('H:i:s')))
            // est015FormTotalOrcamento (form.php:1651-1760): os totais que a T218_Gravar_Totalizacao_3 grava,
            // só leitura. A alçada de desconto, herdada do orçamento de venda, fica de fora.
            ->secao('Totais', true)
            ->valor('T218_Valor_Total_Produtos_Sem_Desconto', 'Produtos sem desconto', 2, array('largura' => 3))
            ->valor('T218_Valor_Desconto', 'Desconto R$', 2, array('largura' => 3))
            ->valor('T218_Valor_Total_Produtos', 'Produtos', 2, array('largura' => 3))
            ->valor('T218_Valor_ST', 'S.T.', 2, array('largura' => 3))
            ->valor('T218_Valor_Total_IPI', 'IPI', 2, array('largura' => 3))
            ->valor('T218_Valor_Total_ICMS', 'ICMS', 2, array('largura' => 3))
            ->valor('T218_Valor_Total_Servicos', 'Serviços', 2, array('largura' => 3))
            ->valor('T218_Valor_Despesas_Acessorias', 'Dp. Acess.', 2, array('largura' => 3))
            ->valor('T218_Valor_Total_Agregados', 'Agregados', 2, array('largura' => 3))
            ->valor('T218_Valor_Troca', 'Trocas', 2, array('largura' => 3))
            ->valor('T218_Peso_Total', 'Peso total', 3, array('largura' => 3))
            ->valor('T218_Valor_Total', 'Total', 2, array('largura' => 3))
            // configuracoes/T218.php:28-55: fornecedor, data, comprador, CFOP, tipo de documento e contato.
            ->obrigatorio('T218_D024_Id', 'T218_Data_Emissao', 'T218_Flag_Acp')
            ->existe('T218_D024_Id', 'D024_Id')
            ->existe('T218_C007_Id_Vendedor_Interno', 'C007_Id')
            ->existe('T218_D006_Id', 'D006_Id')
            ->validar('T218_D013_Id', 'naoSelecionado')
            ->definicao();
    }

    /** CAD002::retornaDestinoProdutos (src/hardness3/bibliotecas/classes/CAD002.php:12359-12389). */
    public const DESTINOS = array(
            '' => '...', '1' => '1 - INDUSTRIALIZAÇÃO', '2' => '2 - REVENDA', '3' => '3 - CONSUMO', '4' => '4 - ESPECIAL',
            '5' => '5 - BONIFICAÇÃO', '6' => '6 - TROCA', '7' => '7 - DEMONSTRAÇÃO', '8' => '8 - CONSIGNAÇÃO', '9' => '9 - VENDA FUTURA',
            '10' => '10 - VENDA CONTA E ORDEM', '11' => '11 - VENDA PRÓ-EMPREGO', '12' => '12 - REMESSA PARA CONSERTO',
            '13' => '13 - REMESSA PARA INDUSTRIALIZAÇÃO', '14' => '14 - OUTRAS SAÍDAS', '15' => '15 - AMOSTRA', '16' => '16 - DOAÇÃO',
            '17' => '17 - VENDA DE ATIVO IMOBILIZADO', '18' => '18 - TRANSFERÊNCIA ENTRE EMPRESAS', '19' => '19 - REMESSA TRIANGULAR',
            '20' => '20 - REMESSA VENDA FUTURA', '21' => '21 - PRÓ-EMPREGO CONSUMO', '22' => '22 - PRÓ-EMPREGO SEM DESTAQUE',
            '23' => '23 - CONTA E CORDEM (TRANSFORMAÇÃO)', '24' => '24 - SUCATA', '25' => '25 - DRAWBACK', '26' => '26 - REIDI',
            '27' => '27 - MATERIAL PUBLICITARIO',
    );

    /** @return array<string, string> */
    public static function contatos(?\Fx\Framework\Banco\Conexao $banco, string $fornecedor): array
    {
        $opcoes = array('' => '');
        if ($banco === null || !ctype_digit($fornecedor)) {
            return $opcoes;
        }
        $linhas = $banco->consultar("SELECT D013_Id, CONCAT_WS(' - ', D013_Nome_Contato, D013_DDD_Telefone_1, D013_Telefone_1, D013_E_Mail) AS texto"
            . " FROM D013 WHERE D013_D024_Id = " . $fornecedor . " AND D013_Flag_Ativo = 'S' ORDER BY D013_Nome_Contato");
        foreach (is_array($linhas) ? $linhas : array() as $linha) {
            $opcoes[(string) ($linha['D013_Id'] ?? '')] = (string) ($linha['texto'] ?? '');
        }
        return $opcoes;
    }
}
