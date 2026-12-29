<?php

namespace Fx\Framework\Tela;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;

/**
 * Regras.php da pasta da tela: o que o legado espalha entre o case do form.php e a configuracoes/<T>.php.
 * Cada gancho tem um padrão que não faz nada; a tela sobrescreve só o que usa.
 */
class Regras
{
    public const FALHA_ARQUIVO = 'Não foi possível realizar o upload, selecione o arquivo e tente novamente';

    /** Recusa além da C029 da tela (ex.: pré-cadastro). Texto = não grava. */
    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return null;
    }

    /**
     * O registro $id é desta tela? Duas telas sobre a mesma tabela (clientes e fornecedores na D024)
     * respondem cada uma pelo seu recorte. Não sendo, a tela não abre nem grava o registro.
     */
    public function pertence(Contexto $contexto, string $id): bool
    {
        return true;
    }

    /**
     * A chave marcada na aba $aba da lista é desta tela? A aba que lista outra tabela (as notas ao
     * lado da fila de pedidos) responde pela dela; as outras seguem o pertence.
     */
    public function pertenceNaAba(Contexto $contexto, string $id, string $aba): bool
    {
        return $this->pertence($contexto, $id);
    }

    /**
     * Recusa de excluir o registro $id (o restricaoTravar com operação excluir), antes da conferência
     * das referências. Texto = não exclui. Só vale para a tela que exclui().
     */
    public function recusaExcluir(Contexto $contexto, string $id): ?string
    {
        return null;
    }

    /**
     * SQL que roda na mesma transação, antes do DELETE do registro (os filhos que o legado apaga
     * primeiro). Os DELETE FROM daqui não travam a exclusão no restricaoExcluir.
     *
     * @return list<string>
     */
    public function antesDeExcluir(Contexto $contexto, string $id, array $registro): array
    {
        return array();
    }

    /**
     * Erros por campo, depois da validação do formulário e antes de gravar (o restricaoIncluirUpdate
     * da configuracoes/<T>.php). Lista vazia = pode gravar.
     *
     * @return array<string, string> campo => mensagem
     */
    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        return array();
    }

    /**
     * O que o servidor calcula a partir do que foi digitado (o func-js do legado). $campo é o campo de
     * onde a pessoa saiu, que o declara com 'calcula' => true; '' é a gravação, que refaz a conta e
     * não confia no navegador. Só valem os campos da tela que não são somente leitura.
     *
     * @return array{valores?: array<string, string>, aviso?: string}
     */
    public function calcular(Contexto $contexto, array $valores, string $campo): array
    {
        return array();
    }

    /**
     * SQL que roda na mesma transação, depois do INSERT (o insertAfter da configuracoes/<T>.php).
     * false desfaz a inclusão: a leitura do item recém-gravado falhou e o resto não pode seguir.
     *
     * @return list<string>|false
     */
    public function depoisDeIncluir(Contexto $contexto, string $id): array|false
    {
        return array();
    }

    /**
     * SQL que roda na mesma transação, depois do UPDATE (o updateAfter da configuracoes/<T>.php).
     * false desfaz a alteração, como em depoisDeIncluir.
     *
     * @return list<string>|false
     */
    public function depoisDeAlterar(Contexto $contexto, string $id): array|false
    {
        return array();
    }

    /**
     * SQL que roda na mesma transação, depois do DELETE. $registro é a linha apagada: por ela o
     * item sabe de que pedido era, para refazer o total. false não exclui: faltou ler o que refazer.
     *
     * @return list<string>|false
     */
    public function depoisDeExcluir(Contexto $contexto, string $id, array $registro): array|false
    {
        return array();
    }

    /** Coluna que recebe o nome do arquivo enviado; '' = a tela não recebe arquivo. */
    public function campoArquivo(): string
    {
        return '';
    }

    /** Recusa do arquivo enviado (extensão, conflito com outro campo). */
    public function recusaArquivo(string $nome, array $campos): ?string
    {
        return null;
    }

    /** Caminho onde o arquivo do registro $id fica guardado. $registro é a linha gravada, quando a pasta depende dela. */
    public function destinoArquivo(string $diretorio, string $id, string $nome, array $registro = array()): string
    {
        $extensao = pathinfo($nome, PATHINFO_EXTENSION);
        return rtrim($diretorio, "/\\") . DIRECTORY_SEPARATOR . $id . '.' . ($extensao !== '' ? $extensao : 'tmp');
    }
}
