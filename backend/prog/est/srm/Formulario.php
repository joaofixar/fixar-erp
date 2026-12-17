<?php

namespace Fx\Prog\Est\Srm;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * A visão do fornecedor (srm001ContentPrincipalSRM) na ficha genérica do modelo F: os dados do
 * cadastro só para ler (outro.php:16-60) e, nas abas ao lado, as listas do fornecedor (Tela::filhas).
 * Gravar é recusado (Regras): o cadastro é em Cadastros > Fornecedores.
 */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D024', 'D024_Id')
            ->secao('Fornecedor', true)
            ->texto('D024_Nome_Empresa', 'Razão social')
            ->texto('D024_Nome_Fantasia', 'Fantasia')
            ->texto('D024_Cnpj', 'CNPJ')
            ->texto('D024_Cpf', 'CPF')
            ->texto('D024_Inscricao_Estadual', 'Inscrição estadual')
            ->texto('D024_Nome_Contato', 'Contato')
            ->texto('D024_DDD_Telefone_1', 'DDD')
            ->texto('D024_Telefone_1', 'Telefone')
            ->texto('D024_E_Mail', 'E-mail')
            ->texto('D024_Endereco', 'Endereço')
            ->texto('D024_Numero', 'Número')
            ->texto('D024_Bairro', 'Bairro')
            ->secao('Observações', true)
            ->areaDeTexto('D024_Observacao_Comercial', 'Comercial')
            ->areaDeTexto('D024_Observacao_Financeiro', 'Financeiro')
            ->definicao();
    }
}
