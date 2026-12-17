<?php

namespace Fx\Prog\Est\Cotacaoprodutos;

use Fx\Framework\Contexto;

/**
 * O CFOP de compra do item: EST015::retornaCFOP com produto (src/hardness3/bibliotecas/classes/EST015.php:5175-5794),
 * pelas regras de compra (D145), não as de venda (D137) do C.R.M. Vale a regra válida com mais
 * condições (D145_Quantidade_Regras); nenhuma válida devolve o CFOP do fornecedor, ou nada.
 *
 * Diferenças: as listas da regra (fornecedores, empresas, revenda, origem) casam o item inteiro,
 * como o C.R.M. (ven/crm/Cfop.php); o legado procura "id," no texto e "1," casa "11,". A condição
 * D145_Flag_UF_Convenio_NCM_ST = 'N' não entra: no legado ela compara strpos com true e nunca recusa
 * (EST015.php:5579-5591). O demonstrativo (T219_D006_Id_Info) fica de fora.
 */
final class Cfop
{
    /** O D006_Id, ou '' sem regra nem CFOP do fornecedor. */
    public static function doItem(Contexto $contexto, string $fornecedor, string $produto, string $origem, string $destino): string
    {
        $banco = $contexto->banco;
        if ($banco === null || !ctype_digit($fornecedor) || !ctype_digit($produto)) {
            return '';
        }
        $empresa = (string) $contexto->empresa;
        // EST015.php:5182-5218: o que a regra compara.
        $linhas = $banco->consultar('SELECT D024_Flag_Contribuinte, D024_Flag_Pessoa_Fisica_Juridica, D024_Flag_Revenda_Consumidor,'
            . ' D024_Codigo_Regime_Tributario, D024_D006_Id, D018_UF, D018_Id, D053_Flag_ST_Compra, D001_Flag_Tipo,'
            . ' D001_Peso_Unitario_Kg, D001_D060_Id, D001_D003_Id, D049_Flag_Nacional_Importado, D049_Origem_Mercadoria,'
            . ' D149_Flag_ST, D149_UF_ST_Compras, D005_Id, D005_Classificacao_Fiscal, C004_Codigo_Regime_Tributario,'
            . ' C004_D018_Id, C004_Id, D149_Id FROM D024'
            . ' LEFT JOIN C004 ON C004_Id=' . $empresa . ' LEFT JOIN D018 ON D018_Id=D024_D018_Id LEFT JOIN D053 ON D053_D018_Id=D018_Id'
            . ' LEFT JOIN D009 ON D009_Id=' . $produto . ' LEFT JOIN D049 ON D049_Id=D009_D049_Id LEFT JOIN D001 ON D001_Id=D049_D001_Id'
            . ' LEFT JOIN D005 ON D005_Id=D001_D005_Id LEFT JOIN D149 ON D149_D005_Id=D005_Id AND D149_C004_Id=' . $empresa
            . ' WHERE D024_Id=' . $fornecedor . ' AND D053_C004_Id=' . $empresa . ' /* cfopDeCompra */');
        $regras = $banco->consultar("SELECT *, D145_Quantidade_Regras(D145_Id) AS qtdeRegras FROM D145 LEFT JOIN D006 ON D006_Id=D145_D006_Id"
            . " WHERE D145_Flag_Inativar='N' AND D006_Flag_Inativo='N' AND D145_Flag_Cabecalho_Item='I' ORDER BY D145_Id /* cfopDeCompra */");
        if (!is_array($linhas) || !is_array($regras)) {
            return '';
        }
        $r = $linhas[0] ?? array();
        if ($origem !== '') {
            $r['D049_Origem_Mercadoria'] = $origem;
        }
        $melhor = '';
        $prioridade = -1;
        foreach ($regras as $regra) {
            if (self::vale($regra, $r, $fornecedor, $empresa, $contexto->configuracao('multimarcas') === 'S', $destino) && (int) ($regra['qtdeRegras'] ?? 0) > $prioridade) {
                $melhor = (string) ($regra['D145_D006_Id'] ?? '');
                $prioridade = (int) ($regra['qtdeRegras'] ?? 0);
            }
        }
        if ($melhor !== '' && $melhor !== '0') {
            return $melhor;
        }
        return (int) ($r['D024_D006_Id'] ?? 0) > 0 ? (string) $r['D024_D006_Id'] : '';
    }

    /** O laço das regras (EST015.php:5313-5745), na mesma ordem. */
    private static function vale(array $regra, array $r, string $fornecedor, string $empresa, bool $multimarcas, string $destino): bool
    {
        $tem = static fn (string $campo): bool => trim((string) ($regra[$campo] ?? '')) !== '';
        $preenchido = static fn (string $campo): bool => !in_array(trim((string) ($regra[$campo] ?? '')), array('', '0'), true);
        $contem = static fn (string $campo, string $valor): bool => $valor !== '' && str_contains((string) $regra[$campo], $valor);
        if ($tem('D145_Empresas_Destinatario') && !self::lista($regra['D145_Empresas_Destinatario'], $fornecedor)) {
            return false;
        }
        if ($tem('D145_Empresas_Destinatario_Ignorar') && self::lista($regra['D145_Empresas_Destinatario_Ignorar'], $fornecedor)) {
            return false;
        }
        if ((int) ($r['D024_D006_Id'] ?? 0) > 0 && ($regra['D145_Flag_Preferencial_Sobre_D024_D006_Id'] ?? '') !== 'S') {
            return false;
        }
        if ($tem('D145_Empresas') && !self::lista($regra['D145_Empresas'], $empresa)) {
            return false;
        }
        if ((int) ($regra['D145_C004_Id'] ?? 0) > 0 && (string) $regra['D145_C004_Id'] !== $empresa) {
            return false;
        }
        if ($tem('D145_Flag_Revenda_Consumidor') && !self::lista($regra['D145_Flag_Revenda_Consumidor'], (string) ($r['D024_Flag_Revenda_Consumidor'] ?? ''))) {
            return false;
        }
        if ($preenchido('D145_C004_Codigo_Regime_Tributario') && (string) $regra['D145_C004_Codigo_Regime_Tributario'] !== (string) ($r['C004_Codigo_Regime_Tributario'] ?? '')) {
            return false;
        }
        // EST015.php:5262: o não contribuinte (0) do cadastro é 9 na regra.
        $contribuinte = (string) ($r['D024_Flag_Contribuinte'] ?? '');
        $contribuinte = $contribuinte === '' || $contribuinte === '0' ? '9' : $contribuinte;
        if ($preenchido('D145_D024_Flag_Contribuinte') && (string) $regra['D145_D024_Flag_Contribuinte'] !== $contribuinte) {
            return false;
        }
        $dentro = (string) ($r['D018_Id'] ?? '') === (string) ($r['C004_D018_Id'] ?? '') ? 'D' : 'F';
        if ($tem('D145_Dentro_Fora_Estado') && $regra['D145_Dentro_Fora_Estado'] !== $dentro) {
            return false;
        }
        if ($tem('D145_Estados_Especificos') && !$contem('D145_Estados_Especificos', (string) ($r['D018_UF'] ?? ''))) {
            return false;
        }
        if ($tem('D145_UF_Tem_ST') && $regra['D145_UF_Tem_ST'] !== (string) ($r['D053_Flag_ST_Compra'] ?? '')) {
            return false;
        }
        $pessoa = array('F' => 'PF', 'J' => 'PJ', 'I' => 'PI')[(string) ($r['D024_Flag_Pessoa_Fisica_Juridica'] ?? '')] ?? '';
        if ($tem('D145_Pessoa_Fisica_Juridica') && $regra['D145_Pessoa_Fisica_Juridica'] !== $pessoa) {
            return false;
        }
        if ($tem('D145_Codigo_Regime_Tributario') && !$contem('D145_Codigo_Regime_Tributario', (string) ($r['D024_Codigo_Regime_Tributario'] ?? ''))) {
            return false;
        }
        if ($tem('D145_NCM_Tem_ST') && $regra['D145_NCM_Tem_ST'] !== (string) ($r['D149_Flag_ST'] ?? '')) {
            return false;
        }
        if (($regra['D145_Flag_UF_Convenio_NCM_ST'] ?? '') === 'S' && !(($r['D018_UF'] ?? '') !== '' && str_contains((string) ($r['D149_UF_ST_Compras'] ?? ''), (string) $r['D018_UF']))) {
            return false;
        }
        // EST015.php:5285-5299: produzido ou adquirido, pela marca (multimarcas) ou pelo tipo do produto.
        $tipo = $multimarcas
            ? (array('N' => 'A', 'I' => 'P')[(string) ($r['D049_Flag_Nacional_Importado'] ?? '')] ?? '')
            : (array('COMPRADO' => 'A', 'PRODUZIDO' => 'P')[(string) ($r['D001_Flag_Tipo'] ?? '')] ?? '');
        if ($tem('D145_Produzido_Adquirido') && $regra['D145_Produzido_Adquirido'] !== $tipo) {
            return false;
        }
        if ($tem('D145_Origem_Mercadoria') && !self::lista($regra['D145_Origem_Mercadoria'], (string) ($r['D049_Origem_Mercadoria'] ?? ''))) {
            return false;
        }
        $minimo = (float) ($regra['D145_Peso_Minimo'] ?? 0);
        $maximo = (float) ($regra['D145_Peso_Maximo'] ?? 0);
        $peso = (float) ($r['D001_Peso_Unitario_Kg'] ?? 0);
        if (($minimo > 0 || $maximo > 0) && ($peso < $minimo || $peso > $maximo)) {
            return false;
        }
        // EST015.php:5648-5662: a regra lista NCMs (o código ou o D149_Id).
        if ($tem('D145_NCM') && !$contem('D145_NCM', (string) ($r['D005_Classificacao_Fiscal'] ?? '')) && !self::lista($regra['D145_NCM'], (string) ($r['D149_Id'] ?? ''))) {
            return false;
        }
        if ((int) ($regra['D145_D005_Id'] ?? 0) > 0 && (string) $regra['D145_D005_Id'] !== (string) ($r['D005_Id'] ?? '')) {
            return false;
        }
        if ($tem('D145_D060_Ids') && !self::lista($regra['D145_D060_Ids'], (string) ($r['D001_D060_Id'] ?? ''))) {
            return false;
        }
        if ($tem('D145_D003_Ids') && !self::lista($regra['D145_D003_Ids'], (string) ($r['D001_D003_Id'] ?? ''))) {
            return false;
        }
        return !$tem('D145_Flag_Destino_Produto') || (string) $regra['D145_Flag_Destino_Produto'] === $destino;
    }

    private static function lista(mixed $lista, string $id): bool
    {
        return $id !== '' && in_array($id, array_map('trim', explode(',', (string) $lista)), true);
    }
}
