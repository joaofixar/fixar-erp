<?php

namespace Fx\Prog\Fis\Simulador;

use Fx\Dominio\Fiscal\ImpostosDosItens;
use Fx\Framework\Banco\Conexao;
use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Validacao;
use Fx\Framework\Literal;
use Fx\Prog\Ven\Crm\Cabecalho;
use Fx\Prog\Ven\Crm\Cfop;

/**
 * O item simulado: escolhe o CFOP pela regra de CFOP (D137) quando a pessoa não escolhe, chama o
 * motor com a trilha e faz as contas simples de cada imposto sobre o valor do item (sem frete,
 * desconto nem despesas: é para entender a alíquota, não para fechar nota).
 */
final class Simulacao
{
    public const FALHA = 'Não foi possível simular na base.';

    /** Os documentos que mudam a conta (T003/T005_Flag_ACP). */
    public const DOCUMENTOS = array('6' => 'NF-e', '8' => 'NFC-e', '1' => 'Pedido comum', '3' => 'Sem nota');

    /** @return array{opcoes: list<array{valor: string, rotulo: string}>}|array{erro: string} */
    public static function cfops(Contexto $contexto, array $dados): array
    {
        $banco = $contexto->banco;
        if ($banco === null) {
            return array('erro' => self::FALHA);
        }
        $texto = trim((string) ($dados['q'] ?? ''));
        if ($texto === '') {
            return array('opcoes' => array());
        }
        $codigo = str_replace('.', '', $texto);
        $linhas = $banco->consultar(
            'SELECT D006_Id, D006_Codigo_CFOP, D006_Descricao FROM D006'
            . ' WHERE (REPLACE(D006_Codigo_CFOP, \'.\', \'\') LIKE ' . Literal::contem($codigo) . ' OR D006_Descricao LIKE ' . Literal::contem($texto) . ')'
            . ' ORDER BY D006_Codigo_CFOP, D006_Descricao LIMIT 30'
        );
        if ($linhas === false) {
            return array('erro' => self::FALHA);
        }
        return array('opcoes' => array_map(static fn (array $l): array => array(
            'valor' => (string) $l['D006_Id'],
            'rotulo' => self::codigoCfop((string) ($l['D006_Codigo_CFOP'] ?? '')) . ' · ' . trim((string) ($l['D006_Descricao'] ?? '')) . ' (#' . $l['D006_Id'] . ')',
        ), $linhas));
    }

    /** @return array{opcoes: list<array{valor: string, rotulo: string}>}|array{erro: string} */
    public static function faixas(Contexto $contexto): array
    {
        $banco = $contexto->banco;
        if ($banco === null) {
            return array('erro' => self::FALHA);
        }
        $linhas = $banco->consultar('SELECT T134_Id, T134_Tipo, T134_Faixa_Inicial, T134_Faixa_Final FROM T134 ORDER BY T134_Tipo, T134_Faixa_Inicial');
        if ($linhas === false) {
            return array('erro' => self::FALHA);
        }
        return array('opcoes' => array_map(static fn (array $l): array => array(
            'valor' => (string) $l['T134_Id'],
            'rotulo' => trim((string) ($l['T134_Tipo'] ?? '')) . ' ' . self::moeda((float) $l['T134_Faixa_Inicial']) . ' a ' . self::moeda((float) $l['T134_Faixa_Final']),
        ), $linhas));
    }

    /** @return array<string, mixed> */
    public static function simular(Contexto $contexto, array $dados): array
    {
        $banco = $contexto->banco;
        if ($banco === null) {
            return array('erro' => self::FALHA);
        }
        $cliente = trim((string) ($dados['cliente'] ?? ''));
        $produto = trim((string) ($dados['produto'] ?? ''));
        if (!ctype_digit($cliente) || !ctype_digit($produto)) {
            return array('erro' => 'Escolha o cliente e o produto.');
        }
        $acp = (string) ($dados['documento'] ?? '6');
        if (!isset(self::DOCUMENTOS[$acp])) {
            $acp = '6';
        }
        $data = Validacao::dataIso((string) ($dados['data'] ?? '')) ?? date('Y-m-d');
        $valor = self::numero($dados['valor'] ?? '');
        if ($valor <= 0) {
            $valor = 1000.0;
        }

        $passosCfop = array();
        $cfop = trim((string) ($dados['cfop'] ?? ''));
        if (ctype_digit($cfop) && (int) $cfop > 0) {
            $passosCfop[] = 'escolhido na simulação (D006 #' . $cfop . ')';
        } else {
            // O destino entra nas regras como no orçamento: o escolhido ou o padrão do cliente
            // (Cabecalho::destinoDoCliente). Sem ele, regra que pede destino não casa.
            $destino = trim((string) ($dados['destino'] ?? ''));
            if (!isset(Cabecalho::DESTINOS[$destino])) {
                $linhas = $banco->consultar('SELECT D024_Flag_Destino_Produto, D024_Flag_Contribuinte FROM D024 WHERE D024_Id = ' . (int) $cliente);
                $destino = is_array($linhas) && isset($linhas[0]) ? Cabecalho::destinoDoCliente($contexto, $linhas[0]) : '';
                if ($destino !== '') {
                    $passosCfop[] = 'destino ' . Cabecalho::DESTINOS[$destino] . ' (padrão do cliente)';
                }
            } else {
                $passosCfop[] = 'destino ' . Cabecalho::DESTINOS[$destino] . ' (escolhido na simulação ou do item da nota)';
            }
            $achado = Cfop::doItem($contexto, $cliente, $produto, $destino);
            if ($achado === false || (string) $achado === '0') {
                return array('erro' => 'Nenhuma regra de CFOP (D137) vale para este cliente e produto. Escolha o CFOP para simular.');
            }
            $cfop = (string) $achado;
            $passosCfop[] = 'escolhido pelas regras de CFOP (D137): a regra com mais critérios batendo levou ao D006 #' . $cfop;
        }

        $r = ImpostosDosItens::simular($banco, array(
            'empresa' => $contexto->empresa, 'cliente' => $cliente, 'produto' => $produto, 'cfop' => $cfop,
            'acp' => $acp, 'data' => $data, 'faixa' => (string) ($dados['faixa'] ?? ''), 'origem' => (string) ($dados['origem'] ?? ''),
        ));
        if (is_string($r)) {
            return array('erro' => $r);
        }
        $i = $r['impostos'];
        $codigo = self::codigoCfop((string) ($r['cfop']['D006_Codigo_CFOP'] ?? ''));
        $passosCfop[] = $codigo . ' · ' . trim((string) ($r['cfop']['D006_Descricao'] ?? ''));
        $trilha = array('CFOP' => $passosCfop) + $r['trilha'];

        $ipi = round($valor * (float) $i['Aliquota_IPI'] / 100, 2);
        // IPI na base do ICMS: no pedido, quando a CFOP manda (D006_Flag_Somar_IPI_Base_ICMS, rotina
        // T006_Gravar_Totalizacao_4); na nota, quando o cliente compra para consumo
        // (D024_Flag_Revenda_Consumidor 'C' → T007, rotina T008_Gravar_Totalizacao_4:306).
        $pelaCfop = ($r['cfop']['D006_Flag_Somar_IPI_Base_ICMS'] ?? '') === 'S';
        $peloCliente = ($r['cabecalho']['D024_Flag_Revenda_Consumidor'] ?? '') === 'C';
        $somaIpi = $pelaCfop || $peloCliente;
        if ($somaIpi && $ipi > 0) {
            $passosIpi = 'IPI de ' . self::moeda($ipi) . ' somado à base ('
                . ($peloCliente ? 'cliente compra para consumo, D024_Flag_Revenda_Consumidor C' : 'D006_Flag_Somar_IPI_Base_ICMS da CFOP') . ')';
            $trilha['ICMS'][] = $passosIpi;
        }
        $baseIcms = ($valor + ($somaIpi ? $ipi : 0.0)) * (1 - (float) $i['Percentual_Reducao_ICMS'] / 100);
        $icms = round($baseIcms * (float) $i['Aliquota_ICMS'] / 100, 2);
        $basePis = $valor * (1 - (float) $i['Percentual_Reducao_PIS'] / 100);
        $baseCofins = $valor * (1 - (float) $i['Percentual_Reducao_COFINS'] / 100);
        $pis = $i['Flag_Isento_PIS'] === 'S' ? 0.0 : round($basePis * (float) $i['Aliquota_PIS'] / 100, 2);
        $cofins = $i['Flag_Isento_COFINS'] === 'S' ? 0.0 : round($baseCofins * (float) $i['Aliquota_COFINS'] / 100, 2);
        $cbs = round($valor * (float) $i['Aliquota_CBS'] * (1 - (float) $i['Percentual_Reducao_CBS'] / 100) / 100, 2);
        $ibs = round($valor * ((float) $i['Aliquota_IBS_UF'] * (1 - (float) $i['Percentual_Reducao_IBS_UF'] / 100)
            + (float) $i['Aliquota_IBS_Municipal'] * (1 - (float) $i['Percentual_Reducao_IBS_Municipal'] / 100)) / 100, 2);

        $linhas = array(
            self::linha('CFOP', $codigo, null, null, null, $trilha['CFOP'] ?? array()),
            self::linha('ICMS', (string) $i['Flag_Situacao_Tributaria'], $baseIcms, (float) $i['Aliquota_ICMS'], $icms, $trilha['ICMS'] ?? array()),
            self::linha('ST', $i['Flag_ST'] === 'S' ? 'sim' : 'não', null, $i['Flag_ST'] === 'S' ? (float) $i['ST_VA'] : null, null, $trilha['ST'] ?? array(), 'MVA'),
            self::linha('FCP', '', null, (float) $i['Percentual_FCP'], null, $trilha['FCP'] ?? array()),
            self::linha('DIFAL', '', null, (float) $i['ST_ICMS_Interno'], null, $trilha['DIFAL'] ?? array(), 'interna'),
            self::linha('IPI', (string) $i['Situacao_Tributaria_IPI'], $valor, (float) $i['Aliquota_IPI'], $ipi, $trilha['IPI'] ?? array()),
            // Isento sai com alíquota zero no XML, mesmo com a alíquota da NCM gravada no item.
            self::linha('PIS', (string) $i['Situacao_Tributaria_PIS'], $basePis, $i['Flag_Isento_PIS'] === 'S' ? 0.0 : (float) $i['Aliquota_PIS'], $pis, $trilha['PIS'] ?? array()),
            self::linha('COFINS', (string) $i['Situacao_Tributaria_COFINS'], $baseCofins, $i['Flag_Isento_COFINS'] === 'S' ? 0.0 : (float) $i['Aliquota_COFINS'], $cofins, $trilha['COFINS'] ?? array()),
            self::linha('CBS', (string) $i['Situacao_Tributaria_CBS_IBS'], $valor, (float) $i['Aliquota_CBS'], $cbs, $trilha['IBS/CBS'] ?? array()),
            self::linha('IBS', (string) $i['Classificacao_Tributaria_CBS_IBS'], $valor, (float) $i['Aliquota_IBS_UF'] + (float) $i['Aliquota_IBS_Municipal'], $ibs, array()),
        );
        if (isset($trilha['IBPT'])) {
            $linhas[] = self::linha('IBPT', '', null, (float) $i['Percentual_Trib_Federal'] + (float) $i['Percentual_Trib_Estadual'] + (float) $i['Percentual_Trib_Municipal'], null, $trilha['IBPT']);
        }
        $cab = $r['cabecalho'];
        return array(
            'cfop' => $cfop,
            'resumo' => array(
                'uf' => (string) ($cab['D018_UF'] ?? ''),
                'contribuinte' => (string) ($cab['D024_Flag_Contribuinte'] ?? ''),
                'regime' => (string) ($cab['D024_Codigo_Regime_Tributario'] ?? ''),
                'ncm' => (string) ($r['produto']['D005_Classificacao_Fiscal'] ?? ''),
                'origem' => $r['origem'],
                'documento' => self::DOCUMENTOS[$acp],
                'data' => $data,
                'valor' => self::moeda($valor),
            ),
            'linhas' => $linhas,
            'total' => self::moeda($valor + $ipi),
        );
    }

    /**
     * @param list<string> $porque
     * @return array{imposto: string, cst: string, base: string, aliquota: string, valor: string, porque: list<string>, rotuloAliquota: string}
     */
    private static function linha(string $imposto, string $cst, ?float $base, ?float $aliquota, ?float $valor, array $porque, string $rotulo = ''): array
    {
        return array(
            'imposto' => $imposto,
            'cst' => $cst,
            'base' => $base === null ? '' : self::moeda($base),
            'aliquota' => $aliquota === null ? '' : number_format($aliquota, 2, ',', '.') . '%',
            'valor' => $valor === null ? '' : self::moeda($valor),
            'porque' => $porque,
            'rotuloAliquota' => $rotulo,
        );
    }

    private static function codigoCfop(string $codigo): string
    {
        // D006_Codigo_CFOP é decimal(5,3): '5.102'.
        $digitos = preg_replace('/\D/', '', $codigo) ?? '';
        return strlen($digitos) >= 4 ? substr($digitos, 0, 1) . '.' . substr($digitos, 1, 3) : $codigo;
    }

    /**
     * Troca os documentos da nota pelos registros da base: o CNPJ do emitente pela empresa (C004),
     * o CNPJ/CPF do destinatário pelo cliente (D024) e o código do produto (cProd) pelo D009 da
     * empresa. Os cenários tirados dos XMLs (ferramentas/cenarios-do-xml.php) vêm assim.
     *
     * @param array<string, string> $entrada
     * @param bool $cfopDaNota usa o CFOP (D006) que o item da nota gravou, em vez das regras
     * @return array<string, string>|string a entrada com empresa/cliente/produto, ou o que faltou
     */
    public static function resolver(Conexao $banco, array $entrada, bool $cfopDaNota = false): array|string
    {
        $digitos = static fn (string $coluna): string => 'REPLACE(REPLACE(REPLACE(' . $coluna . ', \'.\', \'\'), \'/\', \'\'), \'-\', \'\')';
        if (($entrada['empresa'] ?? '') === '' && ($entrada['emitente'] ?? '') !== '') {
            $l = $banco->consultar('SELECT C004_Id FROM C004 WHERE ' . $digitos('C004_Cnpj') . ' = ? ORDER BY C004_Id LIMIT 1', array($entrada['emitente']));
            if (!is_array($l) || $l === array()) {
                return 'empresa com CNPJ ' . $entrada['emitente'] . ' não está na C004';
            }
            $entrada['empresa'] = (string) $l[0]['C004_Id'];
        }
        if (($entrada['cliente'] ?? '') === '' && ($entrada['documento_cliente'] ?? '') !== '') {
            $doc = $entrada['documento_cliente'];
            // CPF chega como sha256:<hash> (os cenários dos XMLs não guardam CPF em claro).
            $porHash = str_starts_with($doc, 'sha256:');
            $onde = $porHash
                ? 'SHA2(' . $digitos('D024_Cpf') . ', 256) = ?'
                : '(' . $digitos('D024_Cnpj') . ' = ? OR ' . $digitos('D024_Cpf') . ' = ?)';
            $l = $banco->consultar(
                'SELECT D024_Id FROM D024 WHERE D024_Flag_Cliente = \'S\' AND ' . $onde
                . ' ORDER BY D024_Flag_Ativo = \'S\' DESC, D024_Id DESC LIMIT 1',
                $porHash ? array(substr($doc, 7)) : array($doc, $doc)
            );
            if (!is_array($l) || $l === array()) {
                return 'cliente ' . $doc . ' não está na D024';
            }
            $entrada['cliente'] = (string) $l[0]['D024_Id'];
        }
        if (($entrada['produto'] ?? '') === '' && ($entrada['codigo_produto'] ?? '') !== '') {
            $l = $banco->consultar(
                'SELECT D009_Id FROM D009 INNER JOIN D049 ON D049_Id = D009_D049_Id INNER JOIN D001 ON D001_Id = D049_D001_Id'
                . ' WHERE D001_Codigo_Produto = ? AND D009_C004_Id = ? ORDER BY D009_Id LIMIT 1',
                array($entrada['codigo_produto'], (int) ($entrada['empresa'] ?? 0))
            );
            if (!is_array($l) || $l === array()) {
                return 'produto ' . $entrada['codigo_produto'] . ' não está na D009 da empresa';
            }
            $entrada['produto'] = (string) $l[0]['D009_Id'];
        }
        // O item da nota na base (pela chave de acesso e pelo cProd) dá o destino que o vendedor
        // usou, que as regras de CFOP comparam. Com o CFOP da nota, a conferência separa "a regra
        // escolheu outro CFOP" de "o imposto saiu diferente": usa o D006 que o item gravou.
        if (($entrada['chave'] ?? '') !== '' && (($entrada['destino'] ?? '') === '' || ($cfopDaNota && ($entrada['cfop'] ?? '') === ''))) {
            $l = $banco->consultar(
                'SELECT T008_D006_Id, T008_Flag_Destino_Produto FROM T007 INNER JOIN T008 ON T008_T007_Id = T007_Id'
                . ' INNER JOIN D009 ON D009_Id = T008_D009_Id INNER JOIN D049 ON D049_Id = D009_D049_Id INNER JOIN D001 ON D001_Id = D049_D001_Id'
                . ' WHERE T007_Chave_Acesso_Nfe = ? AND D001_Codigo_Produto = ? ORDER BY T008_Id LIMIT 1',
                array($entrada['chave'], (string) ($entrada['codigo_produto'] ?? ''))
            );
            $item = is_array($l) && $l !== array() ? $l[0] : null;
            // Sem o item na base, o destino que o vendedor escolheu é desconhecido, e as regras
            // comparam o destino exato: a conferência pula o cenário em vez de acusar a regra.
            if ($item === null) {
                return 'nota ' . $entrada['chave'] . ' não está na T007/T008 desta base';
            }
            if (($entrada['destino'] ?? '') === '' && trim((string) $item['T008_Flag_Destino_Produto']) !== '') {
                $entrada['destino'] = trim((string) $item['T008_Flag_Destino_Produto']);
            }
            if ($cfopDaNota && ($entrada['cfop'] ?? '') === '') {
                if ((int) $item['T008_D006_Id'] === 0) {
                    return 'nota ' . $entrada['chave'] . ' não está na T007/T008 desta base';
                }
                $entrada['cfop'] = (string) $item['T008_D006_Id'];
            }
        }
        return $entrada;
    }

    /**
     * Confere um cenário de ouro (backend/ferramentas/cenarios-fiscais/modelo.json) com o cálculo de
     * hoje: uma linha por campo que difere da nota, com a trilha do imposto. Vazio = bateu.
     *
     * @param array{entrada: array<string, mixed>, esperado: array<string, mixed>} $cenario
     * @return list<string>|array{erro: string}
     */
    public static function conferir(Contexto $contexto, array $cenario): array
    {
        $entrada = array_map(static fn (mixed $v): string => is_scalar($v) ? (string) $v : '', $cenario['entrada']);
        $r = self::simular($contexto, $entrada);
        if (isset($r['erro'])) {
            return array('erro' => (string) $r['erro']);
        }
        /** @var list<array{imposto: string, porque: list<string>}> $linhas */
        $linhas = $r['linhas'];
        $porImposto = array_column($linhas, null, 'imposto');
        $diferencas = array();
        foreach ($cenario['esperado'] as $imposto => $campos) {
            foreach (is_array($campos) ? $campos : array() as $campo => $esperado) {
                $obtido = (string) ($porImposto[$imposto][$campo] ?? '');
                $esperado = is_scalar($esperado) ? (string) $esperado : '';
                if (self::normalizar((string) $campo, $obtido) !== self::normalizar((string) $campo, $esperado)) {
                    $diferencas[] = $imposto . ' ' . $campo . ': nota ' . $esperado . ', cálculo ' . ($obtido === '' ? '(vazio)' : $obtido)
                        . "\n    por quê: " . implode(' | ', $porImposto[$imposto]['porque'] ?? array());
                }
            }
        }
        return $diferencas;
    }

    /**
     * O texto de um campo para comparar com a nota: base, alíquota e valor viram número com duas
     * casas ("18", "18,0" e "18,00%" são o mesmo); CST e o resto só perdem espaços e caixa.
     */
    public static function normalizar(string $campo, string $texto): string
    {
        $texto = trim($texto);
        if (in_array($campo, array('base', 'aliquota', 'valor'), true) && $texto !== '') {
            return number_format(self::numero(rtrim($texto, '% ')), 2, ',', '');
        }
        return strtolower(str_replace(' ', '', $texto));
    }

    private static function moeda(float $valor): string
    {
        return number_format($valor, 2, ',', '.');
    }

    private static function numero(mixed $valor): float
    {
        $texto = trim((string) $valor);
        if (str_contains($texto, ',')) {
            $texto = str_replace(array('.', ','), array('', '.'), $texto);
        }
        return is_numeric($texto) ? (float) $texto : 0.0;
    }
}
