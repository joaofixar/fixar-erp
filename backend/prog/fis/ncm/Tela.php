<?php

namespace Fx\Prog\Fis\Ncm;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;

/**
 * Fiscal > NCM: as regras de NCM da empresa da sessão (D149, fis003GridNcm). A regra não inclui nem
 * exclui: nasce e sai com a NCM do cadastro (D005, FIS003::cadastrarNCM).
 * O "Aplicar regras ST" está comentado no legado e não veio. O menu ainda abre a do Hardness.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: NCM [42].
        return 42;
    }

    public function nome(): string
    {
        return 'Regras desta empresa';
    }

    public function titulo(): string
    {
        return 'Regra da NCM para esta empresa';
    }

    public function edicao(): string
    {
        return 'ficha';
    }

    /** A NCM é do cadastro (D005), de todas as empresas: aqui só aparece. */
    public function cabecalho(Contexto $contexto, array $valores, ?string $acaoId): array
    {
        $linhas = $acaoId === null ? null : $contexto->banco?->consultar(
            'SELECT D005_Classificacao_Fiscal, D005_Flag_Aplicacao, D005_Observacao FROM D149'
            . ' JOIN D005 ON D005_Id = D149_D005_Id WHERE D149_Id = ? AND D149_C004_Id = ?',
            array($acaoId, $contexto->empresa),
        );
        $ncm = is_array($linhas) ? ($linhas[0] ?? null) : null;
        if ($ncm === null) {
            return array();
        }
        return array(
            'titulo' => 'NCM ' . $ncm['D005_Classificacao_Fiscal'],
            'resumo' => array(
                array('rotulo' => 'EX', 'valor' => (string) $ncm['D005_Flag_Aplicacao']),
                array('rotulo' => 'Descrição', 'valor' => (string) $ncm['D005_Observacao']),
            ),
        );
    }

    public function comandos(Contexto $contexto, ?string $acaoId): array
    {
        return array(array('nome' => 'cadastro', 'rotulo' => 'Cadastro da NCM', 'permissao' => 42));
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        if ($nome !== 'cadastro') {
            return null;
        }
        $id = (string) ($dados['chave'] ?? '');
        $linhas = $contexto->banco?->consultar('SELECT D149_D005_Id FROM D149 WHERE D149_Id = ? AND D149_C004_Id = ?', array($id, $contexto->empresa));
        $ncm = (string) ($linhas[0]['D149_D005_Id'] ?? '');
        if (!ctype_digit($ncm)) {
            return array('ok' => false, 'geral' => 'NCM não encontrada.');
        }
        return array('ok' => true, 'chave' => $id, 'abrir' => array('chave' => $ncm, 'titulo' => 'Cadastro NCM', 'rota' => '/fx/fis/ncmcadastro/'));
    }

    /** fis003/tab.php:7-10. */
    public function abasDaLista(): array
    {
        return array('cadastro' => array('rotulo' => 'Cadastro (todas as empresas)', 'tela' => 'fis/ncmcadastro'));
    }

    public function inclui(): bool
    {
        return false;
    }
}
