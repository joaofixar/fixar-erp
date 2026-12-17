<?php

namespace Fx\Prog\Est\Srm;

use Fx\Framework\Contexto;
use Fx\Framework\Json\Desenho;

/**
 * Abre o S.R.M. do fornecedor a partir da nota, da cotação, da ordem
 * (est004/outro.php:51, est015/outro.php:83, est016/outro.php:82) e do cadastro
 * (cad001/outro.php:37-47).
 */
final class Chamada
{
    public const SEM_FORNECEDOR = 'Não há fornecedor para abrir o S.R.M.';

    private const COLUNA = array(
        'T013' => 'T013_D024_Id',
        'T218' => 'T218_D024_Id',
        'T224' => 'T224_D024_Id',
    );

    /** @return array{nome: string, rotulo: string, permissao: int} */
    public static function comando(): array
    {
        return array('nome' => 'srm', 'rotulo' => 'S.R.M.', 'permissao' => 181);
    }

    /** @return array{ok: bool, geral?: string, chave?: string, abrir?: array{chave: string, titulo: string, rota: string}} */
    public static function abrir(Contexto $contexto, string $tabela, string $id): array
    {
        if (!$contexto->pode(181)) {
            return array('ok' => false, 'geral' => Desenho::SEM_PERMISSAO_DO_COMANDO);
        }
        $coluna = self::COLUNA[$tabela] ?? '';
        if ($contexto->banco === null || $coluna === '' || !ctype_digit($id)) {
            return array('ok' => false, 'geral' => self::SEM_FORNECEDOR);
        }
        $linhas = $contexto->banco->consultar(
            'SELECT ' . $coluna . ', D024_Nome_Empresa FROM ' . $tabela
            . ' LEFT JOIN D024 ON D024_Id = ' . $coluna
            . ' WHERE ' . $tabela . '_Id = ' . $id . ' AND ' . $tabela . '_C004_Id = ' . $contexto->empresa
            . ' /* fx_srm_chamada */',
        );
        $linha = is_array($linhas) && isset($linhas[0]) && is_array($linhas[0]) ? $linhas[0] : array();
        $fornecedor = (string) ($linha[$coluna] ?? '');
        if (!ctype_digit($fornecedor) || (int) $fornecedor <= 0) {
            return array('ok' => false, 'geral' => self::SEM_FORNECEDOR);
        }
        $nome = trim((string) ($linha['D024_Nome_Empresa'] ?? ''));
        return self::resposta($id, $fornecedor, $nome);
    }

    /**
     * O cadastro já é o fornecedor (cad001/outro.php:45). $id e $nome vêm do registro conferido
     * pela tela.
     *
     * @return array{ok: bool, geral?: string, chave?: string, abrir?: array{chave: string, titulo: string, rota: string}}
     */
    public static function doFornecedor(Contexto $contexto, string $id, string $nome): array
    {
        if (!$contexto->pode(181)) {
            return array('ok' => false, 'geral' => Desenho::SEM_PERMISSAO_DO_COMANDO);
        }
        if (!ctype_digit($id) || (int) $id <= 0) {
            return array('ok' => false, 'geral' => self::SEM_FORNECEDOR);
        }
        return self::resposta($id, $id, trim($nome));
    }

    /** @return array{ok: true, chave: string, abrir: array{chave: string, titulo: string, rota: string}} */
    private static function resposta(string $chave, string $fornecedor, string $nome): array
    {
        return array(
            'ok' => true,
            'chave' => $chave,
            'abrir' => array(
                'chave' => $fornecedor,
                'titulo' => $nome !== '' ? $nome : 'S.R.M.',
                'rota' => '/fx/est/srm/',
            ),
        );
    }
}
