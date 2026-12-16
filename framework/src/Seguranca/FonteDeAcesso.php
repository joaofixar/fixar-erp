<?php

namespace Fx\Framework\Seguranca;

use Fx\Framework\Banco\Conexao;

/**
 * De onde vêm conta, empresas e permissões quando o acesso deixa de ser o do legado (docs/adr/0061).
 * O framework não conhece as tabelas próprias: o backend registra a fonte (Acesso::registrar) e,
 * enquanto ela disser que não está ativa, a sessão e as permissões seguem lendo C007, C019 e C030.
 *
 * As linhas voltam com os nomes de coluna do legado (C007_*, C019_*, C004_*), para a sessão
 * conferir senha, dia, horário e IP do mesmo jeito.
 */
interface FonteDeAcesso
{
    /** A fonte manda (depois da virada). */
    public function ativa(Conexao $conexao): bool;

    /**
     * A conta pelo login, com as colunas que Sessao::conferido lê, ou null se não existe ou não
     * entra pela porta nova.
     *
     * @return array<string, mixed>|null
     */
    public function conta(Conexao $conexao, string $login): ?array;

    /**
     * As ligações do usuário com empresas: C019_C004_Id, C019_C021_Id, C019_Ordem_Empresa e as C004_*.
     *
     * @return list<array<string, mixed>>
     */
    public function ligacoes(Conexao $conexao, int $usuario): array;

    /**
     * As C029 liberadas para o usuário com este perfil.
     *
     * @return list<int>
     */
    public function permissoes(Conexao $conexao, int $perfil, int $usuario): array;

    public function administrador(Conexao $conexao, int $usuario): bool;

    /**
     * O login conferiu: guarda o último acesso e, com $novoHash (a senha antiga em base64 que
     * acabou de conferir, já em bcrypt), troca a senha guardada.
     */
    public function entrou(Conexao $conexao, int $usuario, ?string $novoHash): void;

    /**
     * Uma tela do framework acabou de gravar (já confirmado) numa tabela de acesso do legado
     * (C007, C019, C021, C030). Chamado também antes da virada: o legado guarda essas tabelas em
     * cache e precisa reler.
     *
     * @param array<string, mixed> $registro a linha gravada ou apagada
     */
    public function refletir(Conexao $conexao, string $tabela, array $registro): void;
}
