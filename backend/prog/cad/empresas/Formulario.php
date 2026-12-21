<?php

namespace Fx\Prog\Cad\Empresas;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('C004', 'C004_Id')
            ->dependeDe('C004_D020_Id', 'D020_D018_Id', 'C004_D018_Id')
            ->secao('Geral')
            ->texto('C004_Nome_Empresa', 'Nome Empresa', array('length' => array(60, 80)))
            ->texto('C004_Nome_Abreviado', 'Nome Abreviado', array('length' => array(40, 60)))
            ->escolhaDaBase('C004_D018_Id', 'UF', 'D018', 'D018_Id', 'D018_UF,D018_Estado', 'order by D018_UF,D018_Estado', true)
            ->escolhaDaBase('C004_D020_Id', 'Cidade', 'D020', 'D020_Id', 'D020_Nome_Cidade', 'order by D020_Nome_Cidade', true)
            ->cnpj('C004_Cnpj', 'CNPJ')
            ->texto('C004_Inscricao_Estadual', 'Inscrição Estadual', array('length' => array(40, 60)))
            ->texto('C004_Inscricao_Municipal', 'Inscrição Municipal', array('length' => array(40, 60)))
            ->texto('C004_Numero_Suframa', 'Número Suframa', array('length' => array(40, 9)))
            ->escolha('C004_Matriz', 'Matriz', array(1 => 'Sim', 2 => 'Não'), array('value' => '2'))
            ->texto('C004_Logradouro', 'Endereço', array('length' => array(60, 60)))
            ->texto('C004_Numero', 'Número', array('length' => array(8, 8)))
            ->texto('C004_Complemento', 'Complemento', array('length' => array(40, 60)))
            ->texto('C004_Bairro', 'Bairro', array('length' => array(40, 60)))
            ->texto('C004_Cep', 'Cep', array('length' => array(9, 9)))
            ->texto('C004_DDD_Telefone', 'DDD', array('length' => array(2, 2)))
            ->texto('C004_Telefone', 'Telefone', array('length' => array(12, 12)))
            ->texto('C004_DDD_Fax', 'DDD Fax', array('length' => array(2, 2)))
            ->texto('C004_Fax', 'Fax', array('length' => array(12, 12)))
            ->texto('C004_Site', 'Site', array('length' => array(40, 60)))
            ->texto('C004_E_Mail', 'E-Mail', array('length' => array(40, 60)))
            ->escolha('C004_Flag_Ativo', 'Empresa ativa?', array('S' => 'Sim', 'N' => 'Não'), array('value' => 'S'))
            ->secao('Parâmetros')
            ->texto('C004_Casas_Decimais_Preco', 'Casas Decimais no Processo de Venda', array('length' => array(3, 5)))
            ->areaDeTexto('C004_Observacao_Fiscal', 'Observação Fiscal', array('length' => array(7, 60)))
            ->areaDeTexto('C004_Obs_Reduzido', 'Obs ICMS Reduzido', array('length' => array(3, 60)))
            ->areaDeTexto('C004_Observacao_Promocao', 'Observação Promoção', array('length' => array(3, 60)))
            ->areaDeTexto('C004_Observacao_Ordem_Compra', 'Observação Ordem de Compra', array('length' => array(7, 60), 'uppercase' => false))
            ->areaDeTexto('C004_Observacao_Cotacao', 'Observação Cotação', array('length' => array(7, 60), 'uppercase' => false))
            ->valor('C004_IPV_Padrao', 'IPV Padrão', 4)
            ->valor('C004_IPV_Padrao_Sem_Lucro', 'IPV Padrão sem lucro', 4)
            ->valor('C004_ICF_Padrao', 'ICF Padrão', 4)
            ->areaDeTexto('C004_IPV_Padrao_Demonstrativo', 'Demonstrativo IPV', array('length' => array(5, 5)))
            ->areaDeTexto('C004_Observao_Cotation', 'Observação Cotation (Important Remarks)', array('length' => array(7, 60), 'uppercase' => false))
            ->areaDeTexto('C004_Observao_Purchase_Order', 'Observação Purchase Order (Important Remarks)', array('length' => array(7, 60), 'uppercase' => false))
            ->areaDeTexto('C004_Invoice_Our_Bank', 'Our Bank', array('length' => array(6, 60), 'uppercase' => false))
            ->secao('Impostos')
            ->escolha('C004_Flag_Natureza_Pessoa_Juridica', 'Natureza da Pessoa Jurídica', array('00' => 'Pessoa jurídica em geral', '01' => 'Sociedade cooperativa', '02' => 'Entidade sujeita ao PIS/Pasep exclusivamente com base na Folha de Salários'), array('value' => '00'))
            ->escolha('C004_Flag_Tipo_Atividade', 'Tipo de Atividade', array('Industrial ou equiparado a industrial', 'Outros'), array('value' => '0'))
            ->escolha('C004_Flag_Incidencia_Tributaria', 'Incidência Tributária', array(1 => 'Não Cumulativo', 2 => 'Cumulativo', 3 => 'Ambos'), array('value' => '1'))
            ->escolha('C004_Flag_Metodo_Apropriacao_Credito', 'Método de Apropriação ao Crédito', array('Não possui', 'Método de Apropriação Direta', 'Método de Rateio Proporcional (Receita Bruta)'), array('value' => '0'))
            ->escolha('C004_Flag_Tipo_Contribuicao', 'Tipo de Contribuição', array(1 => 'Contribuição Exclusivamente a Alíquota Básica', 2 => 'Contribuição a Alíquotas Específicas (Diferenciadas e/ou por Unidade de Medida de Produto)'), array('value' => '1'))
            ->escolha('C004_Flag_Escrituracao_Contribuicao', 'Critério de Escrituração', array(9 => 'Regime de Competência - Escrituração detalhada', 1 => 'Regime de Caixa – Escrituração consolidada', 2 => 'Regime de Competência - Escrituração consolidada'), array('value' => '9'))
            ->escolha('C004_Codigo_Regime_Tributario', 'CRT', array(1 => '1 - Simples Nacional', 2 => '2 - Simples Nacional é excesso de sublimite de receita bruta', 3 => '3 - Regime Normal'), array('value' => '3'))
            ->escolha('C004_Flag_Empresa_Simples', 'Empresa Simples', array(1 => 'Sim', 2 => 'Não'), array('value' => '2'))
            ->escolha('C004_Flag_Isento_ICMS', 'Isento ICMS', array(1 => 'Sim', 2 => 'Não'), array('value' => '2'))
            ->escolha('C004_Flag_Isento_ISS', 'Isento ISS', array(1 => 'Sim', 2 => 'Não'), array('value' => '2'))
            ->escolha('C004_Flag_Isento_IPI', 'Isento IPI', array(1 => 'Sim', 2 => 'Não'), array('value' => '2'))
            ->valor('C004_Percentual_PIS', '% PIS', 2, array('length' => array(5, 10)))
            ->valor('C004_Percentual_COFINS', '% COFINS', 2, array('length' => array(5, 10)))
            ->valor('C004_Percentual_IRPJ', '% IRPJ', 2, array('length' => array(5, 10)))
            ->valor('C004_Percentual_CSLL', '% CSLL', 2, array('length' => array(5, 10)))
            ->escolha('C004_Classificacao_Contribuinte', 'Classificação do Contribuinte', array('00' => 'Industrial - Transformação', '01' => 'Industrial - Beneficiamento', '02' => 'Industrial - Montagem', '03' => 'Industrial - Acondicionamento ou Reacondicionamento', '04' => 'Industrial - Renovação ou Recondicionamento', '05' => 'Equiparado a industrial - Por opção', '06' => 'Equiparado a industrial - Importação Direta', '07' => 'Equiparado a industrial - Por lei específica', '08' => 'Equiparado a industrial - Não enquadrado nos códigos 05, 06 ou 07', '09' => 'Outros'), array('value' => '00'))
            ->escolha('C004_Flag_Tipo_Preenchimento_Reforma_Tributaria', 'Tipo Preenchimento Reforma Tributária', array('MANUAL', 'AUTOMÁTICO PELA NCM E CFOP'), array('value' => '0'))
            ->secao('Pedido de Venda')
            ->escolha('C004_PEDVEN_Botao_Liberar_Separacao', 'Observação de Pré-Separação', array('S' => 'Sim', 'N' => 'Não'), array('value' => 'N'))
            ->secao('Configurações')
            ->texto('C004_Caminho_Sistema', 'Caminho Sistema', array('length' => array(40, 80)))
            ->texto('C004_Banco_Dados', 'Banco de Dados', array('length' => array(10, 15)))
            ->texto('C004_Banco_Configuracao', 'Banco Configuração', array('length' => array(10, 15)))
            ->texto('C004_Responsavel_Contato', 'Contador Resposável', array('length' => array(40, 80)))
            ->texto('C004_CNAE_Fiscal', 'CNAE Fiscal', array('length' => array(10, 80)))
            // O .pfx entra pelo comando Enviar certificado (Certificado); aqui só a senha, que o legado deixa trocar sozinha (form.php:267).
            ->segredo('C004_Senha_Certificados', 'Senha Certificados')
            ->escolha('C004_Ambiente_NFe', 'Ambiente NFe', array(1 => '1 - Produção', 2 => '2 - Homologação'), array('value' => '2'))
            ->busca('C004_D024_Id', 'Cliente', 'cad/clientes')
            ->escolha('C004_Fuso_Horario', 'Fuso Horário', array('' => 'Padrão (Brasília)', 'America/Noronha' => 'Fernando de Noronha (UTC -2)', 'America/Sao_Paulo' => 'Brasília (UTC -3/ -2)', 'America/Recife' => 'Brasília (UTC -3)', 'America/Cuiaba' => 'Mato Grosso (UTC -4/-3)', 'America/Porto_Velho' => 'Rondônia (UTC -4)'), array('uppercase' => false))
            ->texto('C004_Identificacao_CSC', 'Id CSC')
            ->texto('C004_Codigo_CSC', 'CSC')
            ->texto('C004_Codigo_Agencia_Correios', 'Código da agência dos correios')
            ->texto('C004_Login_Portal_Postal', 'Login portal postal', array('uppercase' => false))
            ->segredo('C004_Senha_Portal_Postal', 'Senha portal postal')
            ->texto('C004_D024_Id_Hardness', 'ID Suporte')
            ->escolha('C004_Versao_NFe', 'Versão NFe', array('3.10' => '3.10', '4.00' => '4.00'), array('value' => '3.10'))
            ->escolha('C004_Flag_Usar_DANFE_RTC', 'Usar DANFE RTC', array('N' => 'Não (modelo atual)', 'S' => 'Sim'), array('value' => 'N'))
            ->escolha('C004_Tipo_DANFE', 'Orientação DANFE RTC', array('V' => 'Retrato', 'H' => 'Paisagem'), array('value' => 'V'))
            ->valor('C004_Ordem_Empresa', 'Ordem empresa', 0, array('length' => array(5, 5)))
            ->texto('C004_Ultimo_Numero_Cupom_Fiscal', 'Último Nº CF')
            ->texto('C004_Ultimo_Numero_ACP', 'Último Nº ACP')
            ->texto('C004_Ultimo_Numero_Nota_Fiscal_Eletronica', 'Último Nº NFe')
            ->texto('C004_Ultimo_Numero_Serie_NFE', 'Série NFe')
            ->texto('C004_Ultimo_Numero_NFCe', 'Último Nº NFCe')
            ->texto('C004_Ultimo_Numero_Serie_NFCE', 'Série NFCe')
            ->secao('Juros')
            ->valor('C004_Taxa_Juros', 'Taxa de juros', 2, array('length' => array(5, 10)))
            ->texto('C004_Parcelas_Isentas_Juros', 'Parcelas isentas', array('length' => array(5, 10)))
            ->escolha('C004_Tipo_Juros', 'Tipo de juros', array('S' => 'Simples', 'C' => 'Composto'), array('value' => 'S'))
            // cad031FormCadastroObservacoes (form.php:990-1130): o texto vai no fim do orçamento e do pedido.
            ->secao('Rodapé')
            ->html('C004_Observacao_Rodape_Orcamento', 'Rodapé do orçamento')
            ->html('C004_Observacao_Rodape_Pedido', 'Rodapé do pedido')
            // A logomarca e as imagens do B2B entram pelos comandos da ficha (Logo).
            ->secao('Visual')
            ->areaDeTexto('C004_Menu_Extra_Html', 'Menu Extra', array('uppercase' => false))
            ->areaDeTexto('C004_Logo_Etiqueta', 'Logo Etiqueta', array('uppercase' => false))
            // tab.php:50, form.php:328-384. Tipo de transporte e de carga o legado esconde ('type' => 'hidden').
            // As seguradoras e os veículos não saem filtrados pela empresa (o legado filtrava por D172_C004_Id e D170_C004_Id), porque a ficha não sabe o registro aberto; a gravação recusa
            // as de outra empresa (Regras). Os botões Incluir abriam o cadastro de seguradoras e de veículos.
            ->secao('MDF-e')
            ->escolha('C004_Flag_Emitente', 'Tipo de Emitente', array('' => '', '1' => '1 - Prestador de Serviço', '2' => '2 - Carga Própria'))
            ->escolha('C004_Flag_Transportador', 'Tipo do Transportador', array(
                '' => '',
                '1' => '1 - Empresas de Transporte Rodoviário de Carga (ETC)',
                '2' => '2 - Tranportador Autônomo de Cargas (TAC)',
                '3' => '3 - Cooperativa de Transporte Rodoviário de Cargas (CTC)',
            ))
            ->escolhaDaBase('C004_D172_Id', 'Seguradora Padrão', 'D172', 'D172_Id', 'D172_Nome', "WHERE D172_Flag_Ativo = 'S' ORDER BY D172_Nome", true)
            ->escolha('C004_D173_Id', 'Apólice Padrão', array())
            // As ativas da seguradora (carregaSeguradoraApolices, form_func-ajax.php:15); o dependeDe trocaria o filtro das ativas.
            ->dependeDeOpcoes('C004_D173_Id', 'C004_D172_Id', static fn (string $seguradora): array => self::apolices($contexto, $seguradora))
            ->escolhaDaBase('C004_D170_Id', 'Veículo Padrão', 'D170', 'D170_Id', 'D170_Identificacao_Veiculo', "WHERE D170_Flag_Ativo = 'S' ORDER BY D170_Identificacao_Veiculo", true)
            ->escolha('C004_Ambiente_MDFe', 'Ambiente MDF-e', array('1' => '1 - Produção', '2' => '2 - Homologação'), array('value' => '1'))
            ->escolha('C004_Versao_MDFe', 'Versão MDF-e', array('3.00' => '3.00'), array('value' => '3.00'))
            ->secao('CT-e')
            ->escolha('C004_Ambiente_CTe', 'Ambiente CT-e', array(1 => '1 - Produção', 2 => '2 - Homologação'), array('value' => '2'))
            ->escolha('C004_Versao_CTe', 'Versão CT-e', array('3.00' => '3.00', '4.00' => '4.00'), array('value' => '4.00'))
            ->texto('C004_Ultimo_Numero_CTe', 'Último Nº CT-e')
            ->texto('C004_Ultimo_Numero_Serie_CTe', 'Série CT-e')
            ->texto('C004_RNTRC', 'RNTRC')
            // src/hardness3/configuracoes/C004.php:2: restricaoIncluirUpdate de C004_Cnpj.
            ->obrigatorio('C004_Cnpj')
            ->validar('C004_Cnpj', 'cnpj')
            // src/hardness3/configuracoes/C004.php:5: restricaoIncluirUpdate de C004_Nome_Empresa.
            ->obrigatorio('C004_Nome_Empresa')
            // src/hardness3/configuracoes/C004.php:8: restricaoIncluirUpdate de C004_Nome_Abreviado.
            ->obrigatorio('C004_Nome_Abreviado')
            // src/hardness3/configuracoes/C004.php:11: restricaoIncluirUpdate de C004_D018_Id.
            ->obrigatorio('C004_D018_Id')
            ->existe('C004_D018_Id', 'D018_Id')
            // src/hardness3/configuracoes/C004.php:14: restricaoIncluirUpdate de C004_D020_Id.
            ->obrigatorio('C004_D020_Id')
            ->existe('C004_D020_Id', 'D020_Id')
            // src/hardness3/configuracoes/C004.php:17: restricaoIncluirUpdate de C004_Inscricao_Estadual.
            ->obrigatorio('C004_Inscricao_Estadual')
            // src/hardness3/configuracoes/C004.php:20: restricaoIncluirUpdate de C004_Matriz.
            ->obrigatorio('C004_Matriz')
            // src/hardness3/configuracoes/C004.php:23: restricaoIncluirUpdate de C004_Logradouro.
            ->obrigatorio('C004_Logradouro')
            // src/hardness3/configuracoes/C004.php:26: restricaoIncluirUpdate de C004_Numero.
            ->obrigatorio('C004_Numero')
            // src/hardness3/configuracoes/C004.php:29: restricaoIncluirUpdate de C004_Bairro.
            ->obrigatorio('C004_Bairro')
            // src/hardness3/configuracoes/C004.php:32: restricaoIncluirUpdate de C004_Cep.
            ->obrigatorio('C004_Cep')
            // src/hardness3/configuracoes/C004.php:35: restricaoIncluirUpdate de C004_Telefone.
            ->obrigatorio('C004_Telefone')
            // src/hardness3/configuracoes/C004.php:38: a restrição de C004_Emite_NF_Caixa fica de fora, o campo não está no formulário.
            // src/hardness3/configuracoes/C004.php:41: a restrição de C004_Flag_Emitir_MDFe fica de fora, o campo não está no formulário.
            // src/hardness3/configuracoes/C004.php:57: restricaoIncluirUpdate de C004_Codigo_Regime_Tributario.
            ->obrigatorio('C004_Codigo_Regime_Tributario')
            // src/hardness3/configuracoes/C004.php:60: restricaoIncluirUpdate de C004_Flag_Empresa_Simples.
            ->obrigatorio('C004_Flag_Empresa_Simples')
            // src/hardness3/configuracoes/C004.php:63: restricaoIncluirUpdate de C004_Flag_Isento_ICMS.
            ->obrigatorio('C004_Flag_Isento_ICMS')
            // src/hardness3/configuracoes/C004.php:66: restricaoIncluirUpdate de C004_Flag_Isento_ISS.
            ->obrigatorio('C004_Flag_Isento_ISS')
            // src/hardness3/configuracoes/C004.php:69: restricaoIncluirUpdate de C004_Flag_Isento_IPI.
            ->obrigatorio('C004_Flag_Isento_IPI')
            // src/hardness3/configuracoes/C004.php:72: restricaoIncluirUpdate de C004_PEDVEN_Botao_Liberar_Separacao.
            ->obrigatorio('C004_PEDVEN_Botao_Liberar_Separacao')
            // src/hardness3/configuracoes/C004.php:75: restricaoIncluirUpdate de C004_Caminho_Sistema.
            ->obrigatorio('C004_Caminho_Sistema')
            // src/hardness3/configuracoes/C004.php:78: restricaoIncluirUpdate de C004_Banco_Dados.
            ->obrigatorio('C004_Banco_Dados')
            // src/hardness3/configuracoes/C004.php:81: restricaoIncluirUpdate de C004_Banco_Configuracao.
            ->obrigatorio('C004_Banco_Configuracao')
            // src/hardness3/configuracoes/C004.php:84: restricaoIncluirUpdate de C004_Responsavel_Contato.
            ->obrigatorio('C004_Responsavel_Contato')
            // src/hardness3/configuracoes/C004.php:87: restricaoIncluirUpdate de C004_Ambiente_NFe.
            ->obrigatorio('C004_Ambiente_NFe')
            // src/hardness3/configuracoes/C004.php:90: restricaoIncluirUpdate de C004_Flag_Natureza_Pessoa_Juridica.
            ->obrigatorio('C004_Flag_Natureza_Pessoa_Juridica')
            // src/hardness3/configuracoes/C004.php:93: restricaoIncluirUpdate de C004_Flag_Tipo_Atividade.
            ->obrigatorio('C004_Flag_Tipo_Atividade')
            // src/hardness3/configuracoes/C004.php:96: restricaoIncluirUpdate de C004_Flag_Incidencia_Tributaria.
            ->obrigatorio('C004_Flag_Incidencia_Tributaria')
            // src/hardness3/configuracoes/C004.php:99: restricaoIncluirUpdate de C004_Flag_Metodo_Apropriacao_Credito.
            ->obrigatorio('C004_Flag_Metodo_Apropriacao_Credito')
            // src/hardness3/configuracoes/C004.php:102: restricaoIncluirUpdate de C004_Flag_Tipo_Contribuicao.
            ->obrigatorio('C004_Flag_Tipo_Contribuicao')
            // src/hardness3/configuracoes/C004.php:105: restricaoIncluirUpdate de C004_Flag_Escrituracao_Contribuicao.
            ->obrigatorio('C004_Flag_Escrituracao_Contribuicao')
            // src/hardness3/configuracoes/C004.php:108: restricaoIncluirUpdate de C004_Casas_Decimais_Preco.
            ->obrigatorio('C004_Casas_Decimais_Preco')
            ->definicao();
    }

    /** @return array<string, string> valor => texto, com a primeira vazia */
    private static function apolices(Contexto $contexto, string $seguradora): array
    {
        $linhas = $seguradora === '' || $contexto->banco === null ? array() : $contexto->banco->consultar(
            "SELECT D173_Id AS id, D173_Identificacao AS texto FROM D173 WHERE D173_D172_Id = ? AND D173_Flag_Ativo = 'S' ORDER BY D173_Identificacao",
            array($seguradora),
        );
        $opcoes = array('' => '');
        foreach (is_array($linhas) ? $linhas : array() as $linha) {
            if (isset($linha['id'])) {
                $opcoes[(string) $linha['id']] = (string) ($linha['texto'] ?? '');
            }
        }
        return $opcoes;
    }
}
