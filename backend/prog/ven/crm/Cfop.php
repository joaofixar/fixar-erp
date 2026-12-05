<?php

namespace Fx\Prog\Ven\Crm;

use Fx\Framework\Contexto;

/**
 * O CFOP do item é o que retornaCFOP devolve para o cliente e o produto
 * (VEN001.php:8750). Sem produto, devolve 0 (8811). Com produto e nenhuma regra
 * válida, devolve falso: o CFOP do cliente é atribuído e em seguida sobrescrito
 * (9524-9528). Esta janela não usa o critério antigo do cabeçalho.
 */
final class Cfop
{
    public static function semRegra(string $produto): string
    {
        return $produto . ' ficou sem CFOP.';
    }

    /** O D006_Id, 0 sem produto, ou false sem regra válida. */
    public static function doItem(Contexto $contexto, string $clienteId, string $produtoId): string|int|false
    {
        if ($contexto->banco === null || $produtoId === '' || $clienteId === '') {
            return 0;
        }
        $regras = $contexto->banco->consultar(self::sqlRegras());
        $registro = $contexto->banco->consultar(self::sqlContexto($contexto->empresa, $clienteId, $produtoId));
        if ($regras === false || $registro === false) {
            return false;
        }
        $contextoItem = $registro[0] ?? array();
        $melhor = null;
        $prioridade = -1;
        foreach ($regras as $regra) {
            if (!self::vale($regra, $contextoItem, $clienteId, (string) $contexto->empresa)) {
                continue;
            }
            $id = trim((string) ($regra['D006_Id'] ?? ''));
            if ($id === '' || $id === '0') {
                continue;
            }
            $qtde = (int) ($regra['qtdeRegras'] ?? 0);
            if ($melhor === null || $qtde > $prioridade) {
                $melhor = $id;
                $prioridade = $qtde;
            }
        }
        return $melhor ?? false;
    }

    private static function sqlRegras(): string
    {
        // O select das regras ativas (VEN001.php:8911-8918), sem o demonstrativo.
        return 'SELECT D137_D006_Id AS D006_Id, D137_Quantidade_Regras(D137_Id) AS qtdeRegras,'
            . ' D137_Flag_Inativar, D006_Flag_Inativo, D137_Empresas_Destinatario,'
            . ' D137_Flag_Preferencial_Sobre_D024_D006_Id, D137_Empresas, D137_C004_Id,'
            . ' D137_D024_Flag_Contribuinte, D137_Pessoa_Fisica_Juridica, D137_D005_Id,'
            . ' D137_NCM, D137_Origem_Mercadoria, D137_Flag_Destino_Produto'
            . ' FROM D137'
            . ' LEFT JOIN D006 ON D006_Id = D137_D006_Id'
            . " WHERE D137_Flag_Inativar = 'N' AND D006_Flag_Inativo = 'N'"
            . ' /* retornaCFOP */'
            . ' ORDER BY qtdeRegras DESC';
    }

    private static function sqlContexto(int $empresa, string $clienteId, string $produtoId): string
    {
        // O cadastro que a regra compara (VEN001.php:8775-8808). O marcador é o mesmo
        // da lista de regras para o banco de teste responder os dois.
        return 'SELECT D024_Id, D024_D006_Id, D024_Flag_Contribuinte, D024_Flag_Pessoa_Fisica_Juridica,'
            . ' D001_D005_Id, D005_Classificacao_Fiscal, D049_Origem_Mercadoria'
            . ' FROM D024'
            . ' LEFT JOIN C004 ON C004_Id = ' . $empresa
            . ' LEFT JOIN D009 ON D009_Id = ' . $produtoId
            . ' LEFT JOIN D049 ON D049_Id = D009_D049_Id'
            . ' LEFT JOIN D001 ON D001_Id = D049_D001_Id'
            . ' LEFT JOIN D005 ON D005_Id = D001_D005_Id'
            . ' WHERE D024_Id = ' . $clienteId
            . ' /* retornaCFOP */';
    }

    /** @param array<string, mixed> $regra @param array<string, mixed> $registro */
    private static function vale(array $regra, array $registro, string $clienteId, string $empresa): bool
    {
        if (self::tem($regra, 'D137_Flag_Inativar') && (string) $regra['D137_Flag_Inativar'] !== 'N') {
            return false;
        }
        if (self::tem($regra, 'D006_Flag_Inativo') && (string) $regra['D006_Flag_Inativo'] !== 'N') {
            return false;
        }
        if (self::tem($regra, 'D137_Empresas_Destinatario') && !self::lista((string) $regra['D137_Empresas_Destinatario'], $clienteId)) {
            return false;
        }
        // Cliente com CFOP próprio só aceita regra preferencial (VEN001.php:8965). Sem regra, o falso ganha.
        $doCliente = (int) ($registro['D024_D006_Id'] ?? 0);
        if ($doCliente > 0 && (string) ($regra['D137_Flag_Preferencial_Sobre_D024_D006_Id'] ?? '') !== 'S') {
            return false;
        }
        if (self::tem($regra, 'D137_Empresas') && !self::lista((string) $regra['D137_Empresas'], $empresa)) {
            return false;
        }
        if ((int) ($regra['D137_C004_Id'] ?? 0) > 0 && (string) $regra['D137_C004_Id'] !== $empresa) {
            return false;
        }
        if (self::tem($regra, 'D137_D024_Flag_Contribuinte')
            && (string) $regra['D137_D024_Flag_Contribuinte'] !== (string) ($registro['D024_Flag_Contribuinte'] ?? '')) {
            return false;
        }
        if (self::tem($regra, 'D137_Pessoa_Fisica_Juridica')) {
            $pessoa = array('F' => 'PF', 'J' => 'PJ', 'I' => 'PI')[(string) ($registro['D024_Flag_Pessoa_Fisica_Juridica'] ?? '')] ?? '';
            if ((string) $regra['D137_Pessoa_Fisica_Juridica'] !== $pessoa) {
                return false;
            }
        }
        if ((int) ($regra['D137_D005_Id'] ?? 0) > 0 && (string) $regra['D137_D005_Id'] !== (string) ($registro['D001_D005_Id'] ?? '')) {
            return false;
        }
        if (self::tem($regra, 'D137_NCM')) {
            $ncm = (string) ($registro['D005_Classificacao_Fiscal'] ?? '');
            if ($ncm === '' || !str_contains($ncm, trim((string) $regra['D137_NCM']))) {
                return false;
            }
        }
        if (self::tem($regra, 'D137_Origem_Mercadoria')
            && !self::lista((string) $regra['D137_Origem_Mercadoria'], (string) ($registro['D049_Origem_Mercadoria'] ?? ''))) {
            return false;
        }
        if (self::tem($regra, 'D137_Flag_Destino_Produto')) {
            return false;
        }
        return true;
    }

    /** @param array<string, mixed> $regra */
    private static function tem(array $regra, string $campo): bool
    {
        return array_key_exists($campo, $regra) && trim((string) $regra[$campo]) !== '';
    }

    private static function lista(string $lista, string $id): bool
    {
        if ($id === '') {
            return false;
        }
        $limpa = str_replace(' ', '', $lista);
        return str_contains(',' . $limpa . ',', ',' . $id . ',');
    }
}
