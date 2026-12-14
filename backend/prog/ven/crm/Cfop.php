<?php

namespace Fx\Prog\Ven\Crm;

use Fx\Framework\Contexto;

/**
 * O CFOP do item é o que retornaCFOP devolve para o cliente e o produto
 * (VEN001.php:8750). Sem produto, devolve 0 (8811). Com produto e nenhuma regra
 * válida, devolve falso: o CFOP do cliente é atribuído e em seguida sobrescrito
 * (9524-9528). Destino, UF, substituição tributária e regime entram na conta
 * (8898, 9081, 9155, 9028). Esta janela não usa o critério antigo do cabeçalho.
 */
final class Cfop
{
    public static function semRegra(string $produto): string
    {
        return $produto . ' ficou sem CFOP.';
    }

    /**
     * O D006_Id, 0 sem produto, ou false sem regra válida.
     * $destino é o da mercadoria (T004_Flag_Destino_Produto): 5 bonificação, 6 troca.
     * $ufEntrega é a UF do endereço de entrega (D148_D018_Id), vazia quando o documento não tem.
     * $estoque é a empresa do estoque do documento (T003/T005_C004_Id_Estoque).
     */
    public static function doItem(Contexto $contexto, string $clienteId, string $produtoId, string $destino = '', string $ufEntrega = '', string $estoque = ''): string|int|false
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
        $contextoItem['retido'] = self::retido($contexto, $produtoId);
        $contextoItem['origemEstoque'] = self::origemEstoque($contexto, $estoque);
        $melhor = null;
        $prioridade = -1;
        foreach ($regras as $regra) {
            if (!self::vale($regra, $contextoItem, $clienteId, (string) $contexto->empresa, $destino, $ufEntrega)) {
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
            . ' D137_NCM, D137_Origem_Mercadoria, D137_Flag_Destino_Produto,'
            . ' D137_Dentro_Fora_Estado, D137_Flag_Valida_Regra_Endereco_Entrega, D137_Estados_Especificos,'
            . ' D137_UF_Tem_ST, D137_NCM_Tem_ST, D137_Flag_UF_Convenio_NCM_ST,'
            . ' D137_C004_Codigo_Regime_Tributario, D137_D024_Codigo_Regime_Tributario,'
            . ' D137_Produzido_Adquirido, D137_Flag_Tipo_IPI, D137_Peso_Minimo, D137_Peso_Maximo,'
            . ' D137_Flag_Origem_Pedido, D137_Origem_Estoque, D137_ST_Retido, D137_D060_Ids, D137_D003_Ids'
            . ' FROM D137'
            . ' LEFT JOIN D006 ON D006_Id = D137_D006_Id'
            . " WHERE D137_Flag_Inativar = 'N' AND D006_Flag_Inativo = 'N'"
            . ' /* retornaCFOP */'
            . ' ORDER BY qtdeRegras DESC';
    }

    private static function sqlContexto(int $empresa, string $clienteId, string $produtoId): string
    {
        // O cadastro que a regra compara (VEN001.php:8775-8808). A empresa da ST fica
        // no WHERE, como lá: sem a linha de ICMS, o cliente não volta. O marcador é o
        // mesmo da lista de regras para o banco de teste responder os dois.
        return 'SELECT D024_Id, D024_D006_Id, D024_Flag_Contribuinte, D024_Flag_Pessoa_Fisica_Juridica,'
            . ' D024_Codigo_Regime_Tributario, D024_Flag_ICMS_Substituicao_Tributaria_Substituto,'
            . ' D018_UF, D018_Id, C004_D018_Id, C004_Codigo_Regime_Tributario,'
            . ' D053_Flag_ST, D149_Flag_ST, D149_UF_ST,'
            . ' D001_D005_Id, D005_Classificacao_Fiscal, D049_Origem_Mercadoria, D149_Id,'
            . ' D049_Flag_Tipo, D001_Flag_Tipo, D001_Peso_Unitario_Kg, D001_D060_Id, D001_D003_Id'
            . ' FROM D024'
            . ' LEFT JOIN C004 ON C004_Id = ' . $empresa
            . ' LEFT JOIN D018 ON D018_Id = D024_D018_Id'
            . ' LEFT JOIN D053 ON D053_D018_Id = D018_Id'
            . ' LEFT JOIN D009 ON D009_Id = ' . $produtoId
            . ' LEFT JOIN D049 ON D049_Id = D009_D049_Id'
            . ' LEFT JOIN D001 ON D001_Id = D049_D001_Id'
            . ' LEFT JOIN D005 ON D005_Id = D001_D005_Id'
            . ' LEFT JOIN D149 ON D149_D005_Id = D005_Id AND D149_C004_Id = ' . $empresa
            . ' WHERE D024_Id = ' . $clienteId . ' AND D053_C004_Id = ' . $empresa
            . ' /* retornaCFOP */';
    }

    /** @param array<string, mixed> $regra @param array<string, mixed> $registro */
    private static function vale(array $regra, array $registro, string $clienteId, string $empresa, string $destino, string $ufEntrega): bool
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
        // Não contribuinte (0 ou vazio) vale 9 na comparação (VEN001.php:8842).
        $contribuinte = (int) ($registro['D024_Flag_Contribuinte'] ?? 0);
        if (self::tem($regra, 'D137_D024_Flag_Contribuinte')
            && trim((string) $regra['D137_D024_Flag_Contribuinte']) !== (string) ($contribuinte === 0 ? 9 : $contribuinte)) {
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
            // A regra lista NCMs ou ids da D149 (VEN001.php:9343-9347).
            $lista = (string) $regra['D137_NCM'];
            $ncm = (string) ($registro['D005_Classificacao_Fiscal'] ?? '');
            $d149 = trim((string) ($registro['D149_Id'] ?? ''));
            if (!($ncm !== '' && str_contains($lista, $ncm)) && !($d149 !== '' && self::lista($lista, $d149))) {
                return false;
            }
        }
        if (self::tem($regra, 'D137_Origem_Mercadoria')
            && !self::lista((string) $regra['D137_Origem_Mercadoria'], (string) ($registro['D049_Origem_Mercadoria'] ?? ''))) {
            return false;
        }
        if (!self::destino($regra, $destino)) {
            return false;
        }
        if (!self::uf($regra, $registro, $ufEntrega)) {
            return false;
        }
        if (!self::substituicao($regra, $registro)) {
            return false;
        }
        if (!self::regime($regra, $registro)) {
            return false;
        }
        return self::produto($regra, $registro);
    }

    /**
     * Tipo do produto, tipo de IPI, peso, origem do pedido e do estoque, ST retida, setor e linha
     * (VEN001.php:9268-9419).
     *
     * @param array<string, mixed> $regra
     * @param array<string, mixed> $registro
     */
    private static function produto(array $regra, array $registro): bool
    {
        if (self::tem($regra, 'D137_Produzido_Adquirido')) {
            // Industrialização segue as regras de produzido.
            $tipo = trim((string) ($registro['D049_Flag_Tipo'] ?? ''));
            if (trim((string) $regra['D137_Produzido_Adquirido']) !== ($tipo === 'IN' ? 'PD' : $tipo)) {
                return false;
            }
        }
        if (self::tem($regra, 'D137_Flag_Tipo_IPI')) {
            $ipi = trim((string) $regra['D137_Flag_Tipo_IPI']) === '1' ? 'PRODUZIDO' : 'COMPRADO';
            if ($ipi !== trim((string) ($registro['D001_Flag_Tipo'] ?? ''))) {
                return false;
            }
        }
        $minimo = (float) ($regra['D137_Peso_Minimo'] ?? 0);
        $maximo = (float) ($regra['D137_Peso_Maximo'] ?? 0);
        if ($minimo > 0 || $maximo > 0) {
            $peso = (float) ($registro['D001_Peso_Unitario_Kg'] ?? 0);
            if ($peso < $minimo || $peso > $maximo) {
                return false;
            }
        }
        // O orçamento e o pedido chamam sem origem do pedido: regra com origem não casa.
        if (self::tem($regra, 'D137_Flag_Origem_Pedido')) {
            return false;
        }
        if (self::tem($regra, 'D137_Origem_Estoque')
            && trim((string) $regra['D137_Origem_Estoque']) !== (string) ($registro['origemEstoque'] ?? '')) {
            return false;
        }
        if (self::tem($regra, 'D137_ST_Retido')
            && trim((string) $regra['D137_ST_Retido']) !== (string) ($registro['retido'] ?? 'N')) {
            return false;
        }
        if (self::tem($regra, 'D137_D060_Ids')
            && !in_array(trim((string) ($registro['D001_D060_Id'] ?? '')), array_map('trim', explode(',', (string) $regra['D137_D060_Ids'])), true)) {
            return false;
        }
        if (self::tem($regra, 'D137_D003_Ids')
            && !str_contains((string) $regra['D137_D003_Ids'], trim((string) ($registro['D001_D003_Id'] ?? '')))) {
            return false;
        }
        return true;
    }

    /** ST retida: o produto tem saldo de entrada com base de ST (VEN001.php:8758). */
    private static function retido(Contexto $contexto, string $produtoId): string
    {
        $linhas = $contexto->banco?->consultar('SELECT T289_Id FROM T289 WHERE T289_D009_Id = ' . (int) $produtoId
            . ' AND T289_Quantidade_Saldo > 0 AND T289_Valor_Base_ICMS_Substituicao_Unitario > 0 LIMIT 1 /* stRetido */');
        return is_array($linhas) && (int) ($linhas[0]['T289_Id'] ?? 0) > 0 ? 'S' : 'N';
    }

    /** Com venderEstoqueMatriz, D = estoque da própria empresa, F = de outra (VEN001.php:8886). */
    private static function origemEstoque(Contexto $contexto, string $estoque): string
    {
        if ($contexto->configuracao('venderEstoqueMatriz') !== 'S') {
            return '';
        }
        return $estoque === '' || $estoque === (string) $contexto->empresa ? 'D' : 'F';
    }

    /** Destino da mercadoria (VEN001.php:8898 e 9365). 5 e 6 só casam a regra desse destino. */
    /** @param array<string, mixed> $regra */
    private static function destino(array $regra, string $destino): bool
    {
        $daRegra = trim((string) ($regra['D137_Flag_Destino_Produto'] ?? ''));
        if ($destino === '5' || $destino === '6') {
            return $daRegra === $destino;
        }
        if ($daRegra === '5' || $daRegra === '6') {
            return false;
        }
        if ($daRegra === '') {
            return true;
        }
        return $daRegra === $destino;
    }

    /**
     * Dentro/fora do estado e UF específica (VEN001.php:9081 e 9137).
     * Com o flag de endereço de entrega, a UF comparada é a da entrega (VEN001.php:9082).
     * Sem essa UF, a regra não casa.
     *
     * @param array<string, mixed> $regra
     * @param array<string, mixed> $registro
     */
    private static function uf(array $regra, array $registro, string $ufEntrega): bool
    {
        if (self::tem($regra, 'D137_Dentro_Fora_Estado') && (string) ($regra['D137_Flag_Valida_Regra_Endereco_Entrega'] ?? '') === 'S') {
            $entrega = trim($ufEntrega);
            $empresa = trim((string) ($registro['C004_D018_Id'] ?? ''));
            if ($entrega === '' || $entrega === '0' || $empresa === '' || (string) $regra['D137_Dentro_Fora_Estado'] !== ($entrega === $empresa ? 'D' : 'F')) {
                return false;
            }
        } elseif (self::tem($regra, 'D137_Dentro_Fora_Estado')) {
            $cliente = trim((string) ($registro['D018_Id'] ?? ''));
            $empresa = trim((string) ($registro['C004_D018_Id'] ?? ''));
            $dentro = ($cliente !== '' && $cliente === $empresa) || ($cliente === '' && $empresa === '') ? 'D' : 'F';
            if ((string) $regra['D137_Dentro_Fora_Estado'] !== $dentro) {
                return false;
            }
        }
        if (self::tem($regra, 'D137_Estados_Especificos')) {
            $uf = (string) ($registro['D018_UF'] ?? '');
            if ($uf === '' || !str_contains((string) $regra['D137_Estados_Especificos'], $uf)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Substituição tributária da UF e da NCM (VEN001.php:8830, 9155 e 9207).
     * Cliente substituto trata a NCM como sem ST.
     *
     * @param array<string, mixed> $regra
     * @param array<string, mixed> $registro
     */
    private static function substituicao(array $regra, array $registro): bool
    {
        if (self::tem($regra, 'D137_UF_Tem_ST')
            && (string) $regra['D137_UF_Tem_ST'] !== (string) ($registro['D053_Flag_ST'] ?? '')) {
            return false;
        }
        $ncm = (string) ($registro['D149_Flag_ST'] ?? '');
        if ((string) ($registro['D024_Flag_ICMS_Substituicao_Tributaria_Substituto'] ?? '') === 'S') {
            $ncm = 'N';
        }
        if (self::tem($regra, 'D137_NCM_Tem_ST') && (string) $regra['D137_NCM_Tem_ST'] !== $ncm) {
            return false;
        }
        if ((string) ($regra['D137_Flag_UF_Convenio_NCM_ST'] ?? '') === 'S') {
            $convenio = (string) ($registro['D149_UF_ST'] ?? '');
            $uf = (string) ($registro['D018_UF'] ?? '');
            if ($convenio !== '' && ($uf === '' || !str_contains($convenio, $uf))) {
                return false;
            }
        }
        return true;
    }

    /**
     * Regime do emitente e do destinatário (VEN001.php:9028 e 9045).
     * No destinatário, zero não conta, como o vazio do Hardness.
     *
     * @param array<string, mixed> $regra
     * @param array<string, mixed> $registro
     */
    private static function regime(array $regra, array $registro): bool
    {
        if (self::tem($regra, 'D137_C004_Codigo_Regime_Tributario')
            && (string) $regra['D137_C004_Codigo_Regime_Tributario'] !== (string) ($registro['C004_Codigo_Regime_Tributario'] ?? '')) {
            return false;
        }
        $doCliente = trim((string) ($regra['D137_D024_Codigo_Regime_Tributario'] ?? ''));
        if ($doCliente !== '' && $doCliente !== '0'
            && $doCliente !== trim((string) ($registro['D024_Codigo_Regime_Tributario'] ?? ''))) {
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
