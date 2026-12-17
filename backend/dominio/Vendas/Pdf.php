<?php

declare(strict_types=1);

namespace Fx\Dominio\Vendas;

use Dompdf\Dompdf;
use Dompdf\Options;
use Fx\Framework\Banco\Conexao;

/**
 * O PDF do orçamento (T003) e do pedido (T005) no visual do FX (ADR 0063): faixa azul com a empresa e
 * o número, datas em cartões, cliente e contato, a tabela compacta (uma linha por item), pagamento,
 * observação e o total em destaque. O vendedor baixa, manda o link pelo WhatsApp ou, com o módulo de
 * e-mail, anexa. Sai pelo dompdf a partir de HTML com tabelas (o dompdf não tem grid nem flex).
 *
 * O legado (VEN001::montarEmailPdf) montava HTML e passava pelo wkhtmltopdf; os campos são os dele.
 */
final class Pdf
{
    public const NAO_ACHADO = 'Documento não encontrado.';
    public const SEM_PAGAMENTO = 'É necessário preencher a forma de pagamento.';
    public const PARCELAS_DIVERGEM = 'Valor das parcelas não confere com o total do documento.';

    private const ACCENT = '#2f5d9e';
    private const SOFT = '#eaf0f8';
    private const INK = '#1a1d21';
    private const MUTED = '#646d79';
    private const DIVISA = '#cfd5dc';
    private const ZEBRA = '#f8f9fb';

    /**
     * @param string $pastaDados dados_usuarios/{base}, onde fica a logo (imagens/logo/{C004_Id}.ext)
     * @return array{nome: string, conteudo: string}|string o PDF, ou o motivo
     */
    public static function orcamento(Conexao $banco, int $id, string $pastaDados = '', string $quem = ''): array|string
    {
        return self::gerar($banco, 'orcamento', $id, $pastaDados, $quem);
    }

    /** @return array{nome: string, conteudo: string}|string */
    public static function pedido(Conexao $banco, int $id, string $pastaDados = '', string $quem = ''): array|string
    {
        return self::gerar($banco, 'pedido', $id, $pastaDados, $quem);
    }

    /** @return array{nome: string, conteudo: string}|string */
    private static function gerar(Conexao $banco, string $tipo, int $id, string $pastaDados, string $quem): array|string
    {
        $dados = self::dados($banco, $tipo, $id);
        if (is_string($dados)) {
            return $dados;
        }
        $dados['logo'] = self::logo($dados['empresa'], $pastaDados);
        $dados['quem'] = $quem;
        $dados['agora'] = date('d/m/Y H:i');
        $html = self::html($dados);
        $opcoes = new Options();
        $opcoes->setIsRemoteEnabled(false);
        $opcoes->setDefaultFont('Helvetica');
        $opcoes->setChroot(array(sys_get_temp_dir()));
        $dompdf = new Dompdf($opcoes);
        $dompdf->setPaper('A4');
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->render();
        $canvas = $dompdf->getCanvas();
        $fonte = $dompdf->getFontMetrics()->getFont('Helvetica');
        $canvas->page_text(518, 818, 'Página {PAGE_NUM} de {PAGE_COUNT}', $fonte, 6.5, array(0.39, 0.43, 0.47));
        return array(
            'nome' => ($tipo === 'pedido' ? 'Pedido ' : 'Orçamento ') . $id . '.pdf',
            'conteudo' => (string) $dompdf->output(),
        );
    }

    /**
     * O que o PDF mostra, lido da base. Sem as parcelas que somam o total, quando a empresa exige
     * (C031 permitirOrcamentoEmailImpSemPagamento = N e o CFOP gera contas a receber), devolve o motivo,
     * como o legado (ven001/form_func-ajax.php:1382-1396).
     *
     * @return array<string, mixed>|string
     */
    public static function dados(Conexao $banco, string $tipo, int $id): array|string
    {
        $pedido = $tipo === 'pedido';
        $t = $pedido ? 'T005' : 'T003';
        $st = $pedido ? 'T005_Valor_ICMS_Substituicao' : 'T003_Valor_ST';
        $cab = $banco->consultar(
            "SELECT {$t}_Id AS Id, {$t}_C004_Id AS Empresa, {$t}_Data_Emissao AS Emissao, {$t}_Validade_Proposta AS Validade,"
            . " {$t}_Prazo_Entrega AS Entrega, {$t}_Ordem_Compra AS OC, {$t}_Observacao AS Observacao, {$t}_Flag_Frete AS FlagFrete,"
            . " {$t}_Valor_Total_Produtos AS Produtos, {$t}_Valor_Total_IPI AS IPI, {$st} AS ST, {$t}_Valor_Frete AS Frete,"
            . " {$t}_Valor_Despesas_Acessorias AS Despesas, {$t}_Valor_Desconto AS Desconto, {$t}_Valor_Total AS Total,"
            . ' D024_Nome_Empresa, D024_Nome_Fantasia, D024_Flag_Pessoa_Fisica_Juridica, D024_Cnpj, D024_Cpf, D024_Inscricao_Estadual,'
            . ' D024_Endereco, D024_Numero, D024_Complemento, D024_Bairro, D024_Cep, CidadeCliente.D020_Nome_Cidade AS CidadeCliente, UfCliente.D018_UF AS UfCliente,'
            . ' D024_DDD_Telefone_1, D024_Telefone_1, D024_DDD_Celular, D024_Celular, D024_E_Mail,'
            . ' D013_Nome_Contato, D013_DDD_Telefone_1, D013_Telefone_1, D013_DDD_Celular, D013_Celular, D013_E_Mail,'
            . ' Vendedor.C007_Nome AS Vendedor, D022_Nome_Empresa AS Transportadora, D027_Portador AS Portador,'
            . ' C004_Id, C004_Nome_Empresa, C004_Cnpj, C004_Inscricao_Estadual, C004_Logradouro, C004_Numero, C004_Bairro, C004_Cep,'
            . ' C004_DDD_Telefone, C004_Telefone, C004_E_Mail, C004_Site, C004_Logo_Marca,'
            . ' CidadeEmpresa.D020_Nome_Cidade AS CidadeEmpresa, UfEmpresa.D018_UF AS UfEmpresa,'
            . ' D006_Flag_Gera_Contas'
            . " FROM {$t}"
            . " LEFT JOIN D024 ON D024_Id = {$t}_D024_Id"
            . ' LEFT JOIN D020 AS CidadeCliente ON CidadeCliente.D020_Id = D024_D020_Id'
            . ' LEFT JOIN D018 AS UfCliente ON UfCliente.D018_Id = D024_D018_Id'
            . " LEFT JOIN D013 ON D013_Id = {$t}_D013_Id"
            . " LEFT JOIN C007 AS Vendedor ON Vendedor.C007_Id = {$t}_C007_Id_Vendedor_Interno"
            . " LEFT JOIN D022 ON D022_Id = {$t}_D022_Id"
            . " LEFT JOIN D027 ON D027_Id = {$t}_D027_Id"
            . " LEFT JOIN D006 ON D006_Id = {$t}_D006_Id"
            . " LEFT JOIN C004 ON C004_Id = {$t}_C004_Id"
            . ' LEFT JOIN D020 AS CidadeEmpresa ON CidadeEmpresa.D020_Id = C004_D020_Id'
            . ' LEFT JOIN D018 AS UfEmpresa ON UfEmpresa.D018_Id = C004_D018_Id'
            . " WHERE {$t}_Id = ?",
            array($id)
        );
        if (!is_array($cab) || !isset($cab[0])) {
            return self::NAO_ACHADO;
        }
        $c = $cab[0];
        $i = $pedido ? 'T006' : 'T004';
        $itens = $banco->consultar(
            "SELECT {$i}_Id AS Id, {$i}_Codigo_Substituto AS CodigoCliente, {$i}_Item AS Item, {$i}_Codigo_Produto AS Codigo, {$i}_Descricao_Produto AS Descricao, {$i}_Quantidade AS Quantidade,"
            . " {$i}_Valor_Preco_Unitario AS Unitario, {$i}_Valor_Total_Preco AS Total, {$i}_Aliquota_IPI AS AliquotaIPI, {$i}_Valor_IPI AS IPI,"
            . " {$i}_Observacao AS Observacao, COALESCE(NULLIF({$i}_Classificacao_Fiscal, ''), D005_Classificacao_Fiscal) AS NCM, D037_Unidade AS Unidade"
            . " FROM {$i} LEFT JOIN D005 ON D005_Id = {$i}_D005_Id"
            . " LEFT JOIN D037 ON D037_Id = {$i}_D037_Id"
            . " WHERE {$i}_{$t}_Id = ? ORDER BY {$i}_Item, {$i}_Id",
            array($id)
        );
        $p = $pedido ? 'T090' : 'T089';
        $parcelas = $banco->consultar(
            "SELECT {$p}_Numero_Parcela AS Numero, {$p}_Prazos_Dias AS Prazo, {$p}_Data_Vencimento AS Vencimento, {$p}_Valor_Parcela AS Valor"
            . " FROM {$p} WHERE {$p}_{$t}_Id = ? ORDER BY {$p}_Numero_Parcela",
            array($id)
        );
        $parcelas = is_array($parcelas) ? $parcelas : array();
        $exige = (string) ($c['D006_Flag_Gera_Contas'] ?? '') === 'R' && self::configuracao($banco, (int) $c['Empresa'], 'permitirOrcamentoEmailImpSemPagamento') === 'N';
        if ($exige) {
            $soma = array_sum(array_map(static fn (array $x): float => (float) $x['Valor'], $parcelas));
            if ($soma <= 0) {
                return self::SEM_PAGAMENTO;
            }
            if (abs($soma - (float) $c['Total']) > 0.009) {
                return self::PARCELAS_DIVERGEM;
            }
        }
        return array(
            'tipo' => $pedido ? 'Pedido' : 'Orçamento',
            'numero' => (string) $c['Id'],
            'empresa' => $c,
            'itens' => is_array($itens) ? $itens : array(),
            'parcelas' => $parcelas,
        );
    }


    private static function configuracao(Conexao $banco, int $empresa, string $campo): string
    {
        $linhas = $banco->consultar('SELECT C031_Valor FROM C031 WHERE C031_C004_Id = ? AND C031_Campo = ?', array($empresa, $campo));
        return is_array($linhas) && isset($linhas[0]) ? (string) $linhas[0]['C031_Valor'] : '';
    }

    /**
     * A logo em data URI. Na faixa azul vai a marca branca do shell (publico/fixar-branca.png); sem ela, a
     * logo da empresa como o legado (imagens/logo/{C004_Id}.{extensão do C004_Logo_Marca}), num quadro branco.
     *
     * @return array{src: string, branca: bool}|null
     */
    private static function logo(array $c, string $pastaDados): ?array
    {
        $branca = dirname(__DIR__, 2) . '/publico/fixar-branca.png';
        if (is_file($branca)) {
            return array('src' => 'data:image/png;base64,' . base64_encode((string) file_get_contents($branca)), 'branca' => true);
        }
        $extensao = strtolower(pathinfo((string) ($c['C004_Logo_Marca'] ?? ''), PATHINFO_EXTENSION));
        $caminho = $pastaDados . '/imagens/logo/' . (int) ($c['C004_Id'] ?? 0) . '.' . $extensao;
        if ($pastaDados === '' || !in_array($extensao, array('png', 'jpg', 'jpeg', 'gif'), true) || !is_file($caminho)) {
            return null;
        }
        $tipo = $extensao === 'jpg' ? 'jpeg' : $extensao;
        return array('src' => 'data:image/' . $tipo . ';base64,' . base64_encode((string) file_get_contents($caminho)), 'branca' => false);
    }

    /** O HTML do PDF, puro (os testes conferem o texto sem passar pelo dompdf). */
    public static function html(array $d): string
    {
        $c = $d['empresa'];
        $e = static fn ($v): string => htmlspecialchars(trim((string) $v), ENT_QUOTES, 'UTF-8');
        $juntar = static fn (array $partes, string $sep = ' · '): string => implode($sep, array_map($e, array_filter($partes, static fn ($v): bool => trim((string) $v) !== '')));
        $fone = static fn ($ddd, $numero): string => trim((string) $numero) === '' ? '' : (trim((string) $ddd) !== '' ? '(' . trim((string) $ddd) . ') ' : '') . trim((string) $numero);

        $empresaLinha1 = $juntar(array(trim($c['C004_Logradouro'] . ', ' . $c['C004_Numero'], ', ') . ($c['C004_Bairro'] ? ' - ' . $c['C004_Bairro'] : ''), trim($c['C004_Cep'] . ' ' . $c['CidadeEmpresa'] . ($c['UfEmpresa'] ? ' - ' . $c['UfEmpresa'] : ''))));
        $empresaLinha2 = $juntar(array($c['C004_Cnpj'] ? 'CNPJ ' . $c['C004_Cnpj'] : '', $c['C004_Inscricao_Estadual'] ? 'IE ' . $c['C004_Inscricao_Estadual'] : '', $fone($c['C004_DDD_Telefone'], $c['C004_Telefone']), $c['C004_E_Mail']));
        $documento = (string) $c['D024_Flag_Pessoa_Fisica_Juridica'] === 'F' ? $c['D024_Cpf'] : $c['D024_Cnpj'];
        $endereco = $juntar(array(trim($c['D024_Endereco'] . ', ' . $c['D024_Numero'], ', ') . ($c['D024_Complemento'] ? ' ' . $c['D024_Complemento'] : '') . ($c['D024_Bairro'] ? ' - ' . $c['D024_Bairro'] : ''), trim($c['CidadeCliente'] . ($c['UfCliente'] ? ' - ' . $c['UfCliente'] : '')), $c['D024_Cep']));
        $contatoFone = $fone($c['D013_DDD_Celular'], $c['D013_Celular']) ?: $fone($c['D013_DDD_Telefone_1'], $c['D013_Telefone_1']) ?: $fone($c['D024_DDD_Celular'], $c['D024_Celular']) ?: $fone($c['D024_DDD_Telefone_1'], $c['D024_Telefone_1']);
        $email = trim((string) $c['D013_E_Mail']) ?: (string) $c['D024_E_Mail'];
        $frete = match ((string) $c['FlagFrete']) {
            '0' => 'CIF', '1' => 'FOB', '2' => 'Terceiros', '9' => 'Sem frete', default => '',
        };
        $freteTexto = $juntar(array($frete, $c['Transportadora']));

        $cartoes = array(
            'Emissão' => self::data($c['Emissao']),
            $d['tipo'] === 'Pedido' ? 'Validade' : 'Válido até' => self::data($c['Validade']),
            'Vendedor' => $c['Vendedor'],
            'Entrega' => self::data($c['Entrega']),
            'OC do cliente' => $c['OC'],
        );
        $cartoesHtml = '';
        foreach ($cartoes as $rotulo => $valor) {
            $cartoesHtml .= '<td class="card"><small>' . $e($rotulo) . '</small><b>' . ($e($valor) !== '' ? $e($valor) : '&nbsp;') . '</b></td>';
        }

        $linhas = '';
        $qtd = 0.0;
        $ipiTotal = 0.0;
        $prodTotal = 0.0;
        foreach ($d['itens'] as $n => $it) {
            $qtd += (float) $it['Quantidade'];
            $ipiTotal += (float) $it['IPI'];
            $prodTotal += (float) $it['Total'];
            $obs = trim((string) $it['Observacao']) !== '' ? '<div class="obs">' . $e($it['Observacao']) . '</div>' : '';
            if (trim((string) ($it['CodigoCliente'] ?? '')) !== '') {
                $obs = '<div class="obs">Seu código: ' . $e($it['CodigoCliente']) . '</div>' . $obs;
            }
            $linhas .= '<tr' . ($n % 2 === 1 ? ' class="z"' : '') . '><td class="mut">' . $e(str_pad((string) ($it['Item'] ?: $n + 1), 2, '0', STR_PAD_LEFT)) . '</td><td>' . $e($it['Codigo']) . '</td><td>' . $e($it['Descricao']) . $obs . '</td>'
                . '<td class="mut">' . $e(self::ncm($it['NCM'])) . '</td><td>' . $e($it['Unidade']) . '</td><td class="n">' . self::num($it['Quantidade'], -1) . '</td>'
                . '<td class="n">' . self::num($it['Unitario']) . '</td><td class="n">' . self::num($it['AliquotaIPI'], -1) . '</td><td class="n">' . self::num($it['IPI']) . '</td><td class="n">' . self::num($it['Total']) . '</td></tr>';
        }

        $prazos = array_values(array_filter(array_map(static fn (array $p): string => trim((string) $p['Prazo']), $d['parcelas']), static fn (string $v): bool => $v !== '' && $v !== '0'));
        $pagamento = $juntar(array($c['Portador'], $prazos !== array() ? implode('/', $prazos) . ' dias' : ''));
        $parcelasHtml = '';
        foreach ($d['parcelas'] as $p) {
            $parcelasHtml .= '<br><span class="mut">' . $e(str_pad((string) $p['Numero'], 3, '0', STR_PAD_LEFT)) . '</span> ' . $e(self::data($p['Vencimento'])) . ' · R$ ' . self::num($p['Valor']);
        }
        $totais = array('Produtos' => $c['Produtos'], 'IPI' => $c['IPI'], 'ST' => $c['ST'], 'Frete' => $c['Frete'], 'Despesas' => $c['Despesas'], 'Desconto' => $c['Desconto']);
        $totaisHtml = '';
        foreach ($totais as $rotulo => $valor) {
            if (in_array($rotulo, array('ST', 'Despesas'), true) && (float) $valor == 0.0) {
                continue;
            }
            $totaisHtml .= '<tr><td class="mut">' . $rotulo . '</td><td class="n">' . self::num($valor) . '</td></tr>';
        }
        $logo = is_array($d['logo'] ?? null) ? '<td class="logo"><img class="' . ($d['logo']['branca'] ? 'branca' : 'quadro') . '" src="' . $e($d['logo']['src']) . '"></td>' : '';
        $quem = trim((string) ($d['quem'] ?? '')) !== '' ? ' por ' . $e($d['quem']) : '';
        $observacao = nl2br($e($c['Observacao']));

        $A = self::ACCENT;
        $S = self::SOFT;
        $I = self::INK;
        $M = self::MUTED;
        $V = self::DIVISA;
        $Z = self::ZEBRA;
        return <<<HTML
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><style>
@page{margin:8mm 8mm 12mm}*{box-sizing:border-box}body{margin:0;font-family:Helvetica,Arial,sans-serif;color:{$I};font-size:8.4pt;line-height:1.3}
table{border-collapse:collapse;width:100%}.n{text-align:right}.mut{color:{$M}}
.faixa td{background:{$A};color:#fff;padding:8px 10px;vertical-align:middle}.faixa .logo{width:1%;padding-right:4px}.faixa .logo img.branca{height:28px}.faixa .logo img.quadro{height:30px;background:#fff;padding:3px}
.faixa .emp{font-size:7.4pt;line-height:1.35}.faixa .emp b{font-size:10.5pt}.faixa .num{text-align:right;white-space:nowrap}.faixa .num small{display:block;font-size:6.8pt;letter-spacing:1px;text-transform:uppercase}.faixa .num b{font-size:18pt}
.cards td{background:{$S};border:1px solid {$V};border-top:0;padding:4px 8px;width:20%}.cards small{display:block;font-size:6.2pt;text-transform:uppercase;letter-spacing:.5px;color:{$M}}.cards b{font-size:9.2pt}
.bloco{border:1px solid {$V};border-top:0;margin-bottom:8px}.bloco>tbody>tr>td{padding:4px 8px 5px;vertical-align:top}.bloco>tbody>tr>td+td{border-left:1px solid {$V}}
.h{font-size:6.8pt;text-transform:uppercase;letter-spacing:.5px;color:{$A};font-weight:bold;margin:0 0 2px}
.kv td{padding:0 4px 1px 0;vertical-align:top}.kv td.r{color:{$M};width:72px;white-space:nowrap}
.it{border:1px solid {$V};border-top:1px solid {$I}}.it thead{display:table-header-group}.it th{background:{$I};color:#fff;font-size:6.8pt;text-transform:uppercase;padding:5px 4px;text-align:left;border:1px solid {$I}}.it th.n{text-align:right}
.it td{padding:3px 4px;border-left:1px solid {$V};border-right:1px solid {$V};vertical-align:top}.it tr.z td{background:{$Z}}.it tfoot td{border-top:1px solid {$V};background:#eef1f5;font-weight:bold}
.it tr{page-break-inside:avoid}.obs{color:{$M};font-size:7.2pt}
.fim{border:1px solid {$V};margin-top:8px;page-break-inside:avoid}.fim>tbody>tr>td{padding:5px 8px;vertical-align:top}.fim>tbody>tr>td+td{border-left:1px solid {$V}}
.tot td{padding:1px 8px}.grande td{background:{$A};color:#fff;padding:6px 8px}.grande b{font-size:12.5pt}
.gerado{margin-top:12px;padding-top:4px;border-top:1px solid {$V};font-size:7pt;color:{$M}}
</style></head><body>
<table class="faixa"><tr>{$logo}<td class="emp"><b>{$e($c['C004_Nome_Empresa'])}</b><br>{$empresaLinha1}<br>{$empresaLinha2}</td><td class="num"><small>{$e($d['tipo'])}</small><b>Nº {$e($d['numero'])}</b></td></tr></table>
<table class="cards"><tr>{$cartoesHtml}</tr></table>
<table class="bloco"><tr><td style="width:58%"><p class="h">Cliente</p><table class="kv"><tr><td class="r">Razão social</td><td><b>{$e($c['D024_Nome_Empresa'])}</b></td></tr><tr><td class="r">CNPJ / IE</td><td>{$juntar(array($documento, $c['D024_Inscricao_Estadual']))}</td></tr><tr><td class="r">Endereço</td><td>{$endereco}</td></tr></table></td>
<td><p class="h">Contato</p><table class="kv"><tr><td class="r">Nome</td><td>{$e($c['D013_Nome_Contato'])}</td></tr><tr><td class="r">Telefone</td><td>{$e($contatoFone)}</td></tr><tr><td class="r">E-mail</td><td>{$e($email)}</td></tr><tr><td class="r">Frete</td><td>{$freteTexto}</td></tr></table></td></tr></table>
<table class="it"><thead><tr><th>#</th><th>Código</th><th>Descrição</th><th>NCM</th><th>Un</th><th class="n">Qtd</th><th class="n">Unit.</th><th class="n">IPI %</th><th class="n">IPI</th><th class="n">Total</th></tr></thead><tbody>{$linhas}</tbody>
<tfoot><tr><td colspan="5">{$e(count($d['itens']))} itens</td><td class="n">{$e(self::num($qtd, -1))}</td><td></td><td></td><td class="n">{$e(self::num($ipiTotal))}</td><td class="n">{$e(self::num($prodTotal))}</td></tr></tfoot></table>
<table class="fim"><tr><td style="width:36%"><p class="h">Pagamento</p>{$pagamento}{$parcelasHtml}</td><td><p class="h">Observação</p>{$observacao}</td>
<td style="width:30%;padding:5px 0 0"><table class="tot">{$totaisHtml}</table><table class="grande" style="margin-top:4px"><tr><td>Total</td><td class="n"><b>R$ {$e(self::num($c['Total']))}</b></td></tr></table></td></tr></table>
<div class="gerado">{$e($d['tipo'])} gerado pelo FX ERP em {$e($d['agora'] ?? '')}{$quem}</div>
</body></html>
HTML;
    }

    /** NCM de 8 dígitos como 7318.15.00; o resto como veio. */
    public static function ncm($valor): string
    {
        $v = trim((string) $valor);
        return preg_match('/^\d{8}$/', $v) === 1 ? substr($v, 0, 4) . '.' . substr($v, 4, 2) . '.' . substr($v, 6, 2) : $v;
    }

    public static function num($valor, int $casas = 2): string
    {
        $v = (float) $valor;
        if ($casas < 0) {
            $casas = abs($v - round($v)) < 0.00001 ? 0 : (abs($v * 100 - round($v * 100)) < 0.0001 ? 2 : 4);
        }
        return number_format($v, $casas, ',', '.');
    }

    public static function data($valor): string
    {
        $v = trim((string) $valor);
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $v, $m) === 1) {
            return $m[1] === '0000' ? '' : $m[3] . '/' . $m[2] . '/' . $m[1];
        }
        return $v;
    }
}
