<?php

namespace Fx\Prog\Ven\Notas;

use Fx\Dominio\Fiscal\ItensDaNota;
use Fx\Framework\Contexto;
use Fx\Framework\Literal;
use Fx\Prog\Ven\Crm\Apoio;
use Fx\Prog\Ven\Crm\Parcelas;

/**
 * Os comandos da ficha da nota aberta: refazer o imposto dos itens (atualizarAliquotasNF, VEN003.php:12436)
 * e gerar as parcelas (T118) pela condição (atualizarParcelas, VEN001.php:6054).
 */
final class Pagamento
{
    public const ALIQUOTAS = 'aliquotas';
    public const PARCELAS = 'parcelas';
    public const NAO_GERA_CONTAS = 'O CFOP desta nota não gera contas. Para ter parcelas, use um CFOP que gera contas a receber ou a pagar.';
    public const CONDICAO = 'Informe a condição em dias, em ordem, como 28/35/42, ou "a combinar".';
    public const PORTADOR = 'Escolha um portador da lista.';
    public const SEM_TOTAL = 'A nota ainda não tem total a dividir. Inclua os itens antes.';

    /** Os comandos da nota; travada, ficam desabilitados com o motivo. */
    public static function comandos(Contexto $contexto, string $nota): array
    {
        $motivo = Regras::trava($contexto, $nota);
        $n = $motivo === null ? self::nota($contexto, $nota) : null;
        return array(
            array('nome' => self::ALIQUOTAS, 'rotulo' => 'Atualizar alíquotas', 'permissao' => Tela::PERMISSAO, 'motivo' => $motivo,
                'descricao' => 'Recalcula o imposto de todos os itens com o cabeçalho gravado.'),
            array('nome' => self::PARCELAS, 'rotulo' => 'Gerar parcelas', 'permissao' => Tela::PERMISSAO, 'motivo' => $motivo,
                'descricao' => 'Troca as parcelas da nota pelas da condição, sobre o total de agora.',
                'campos' => array(
                    array('id' => 'condicao', 'rotulo' => 'Condição de pagamento', 'tipo' => 'texto', 'obrigatorio' => true, 'valor' => $n === null ? '' : self::condicaoPadrao($n)),
                    array('id' => 'portador', 'rotulo' => 'Portador', 'tipo' => 'escolha', 'opcoes' => array('' => '...') + (self::portadores($contexto) ?? array()),
                        'valor' => (int) ($n['T007_D027_Id'] ?? 0) > 0 ? (string) $n['T007_D027_Id'] : ''),
                )),
            Finalizacao::declaracao($contexto, $nota, $motivo),
        );
    }

    /** @param array<string, mixed> $dados os campos do comando */
    public static function executar(string $nome, Contexto $contexto, string $nota, array $dados): array
    {
        $trava = Regras::trava($contexto, $nota);
        if ($trava !== null) {
            return array('ok' => false, 'geral' => $trava);
        }
        $passos = $contexto->banco === null ? Acoes::FALHA
            : ($nome === self::ALIQUOTAS ? ItensDaNota::recalcular($contexto->banco, $nota) : self::gerar($contexto, $nota, $dados));
        if (is_string($passos)) {
            // O que a pessoa digitou errado aparece no campo dela.
            $campo = array(self::CONDICAO => 'condicao', self::PORTADOR => 'portador')[$passos] ?? null;
            return array('ok' => false) + ($campo === null ? array('geral' => $passos) : array('erros' => array($campo => $passos)));
        }
        if ($contexto->banco === null || Apoio::gravar($contexto->banco, array(Regras::aindaAberta($nota), ...$passos))[1] === null) {
            return array('ok' => false, 'geral' => Acoes::FALHA);
        }
        return array('ok' => true, 'chave' => $nota, 'mensagem' => $nome === self::ALIQUOTAS ? 'Alíquotas e totais atualizados.' : 'Parcelas gravadas.');
    }

    /** @return array<string, mixed>|null o que a nota diz do pagamento; null se a base não respondeu */
    public static function nota(Contexto $contexto, string $nota): ?array
    {
        $linhas = $contexto->banco?->consultar(
            'SELECT ' . Parcelas::totalComercialSql('T007') . ' AS TotalComercial, T007_Data_Emissao, T007_D027_Id, T007_Pgto_Parcelas, T007_Pgto_Primeiro_Vcto_Tipo,'
            . ' T007_Pgto_Primeiro_Vcto_Valor, T007_Pgto_Dias_Vcto_Tipo, T007_Pgto_Dias_Vcto_Valor, D006_Flag_Gera_Contas,'
            // O que a empresa ou o cliente manda cobrar inteiro na primeira parcela.
            . " IF(T007_Flag_Frete_Primeira_Parcela = 'S', IFNULL(T007_Valor_Frete, 0), 0) + IF(T007_Flag_ST_Primeira_Parcela = 'S', IFNULL(T007_Valor_ICMS_Substituicao_Retencao, 0), 0)"
            . " + IF(T007_Flag_IPI_Primeira_Parcela = 'S', IFNULL(T007_Valor_Total_IPI, 0), 0) AS NaPrimeira"
            . ' FROM T007 LEFT JOIN T007A ON T007A_T007_Id = T007_Id LEFT JOIN D006 ON D006_Id = T007_D006_Id WHERE T007_Id = ? AND T007_C004_Id = ?',
            array($nota, $contexto->empresa)
        );
        return is_array($linhas) ? ($linhas[0] ?? null) : null;
    }

    /** O dia de que os prazos contam: a emissão ou hoje, pela C031 (VEN001.php:6078). */
    public static function base(Contexto $contexto, array $nota): string
    {
        return $contexto->configuracao('dataPrimeiroVencimentoPadrao') === 'E' ? substr((string) $nota['T007_Data_Emissao'], 0, 10) : date('Y-m-d');
    }

    /**
     * O valor de cada parcela: o total dividido, com os juros da empresa, e a primeira com o que se
     * cobra inteiro nela.
     *
     * @return list<string>
     */
    public static function valores(Contexto $contexto, array $nota, int $quantas): array
    {
        $naPrimeira = (float) $nota['NaPrimeira'];
        $valores = Parcelas::valores($contexto, (float) $nota['TotalComercial'] - $naPrimeira, $quantas);
        $valores[0] = number_format((float) $valores[0] + $naPrimeira, 2, '.', '');
        return $valores;
    }

    /** @return array<string, string>|null o portador ativo, sem conta ou de conta de empresa do mesmo CNPJ raiz */
    public static function portadores(Contexto $contexto): ?array
    {
        $linhas = $contexto->banco?->consultar(
            'SELECT D027_Id, D027_Portador FROM D027 LEFT JOIN D007 ON D007_Id = D027_D007_Id LEFT JOIN C004 ON C004_Id = D007_C004_Id'
            . " WHERE D027_Flag_Ativo = 'S' AND (IFNULL(D027_D007_Id, 0) = 0 OR LEFT(C004_Cnpj, 10) = (SELECT LEFT(atual.C004_Cnpj, 10) FROM C004 AS atual WHERE atual.C004_Id = ?))"
            . ' ORDER BY D027_Portador',
            array($contexto->empresa)
        );
        return is_array($linhas) ? array_column($linhas, 'D027_Portador', 'D027_Id') : null;
    }

    /** @return list<string>|string */
    private static function gerar(Contexto $contexto, string $nota, array $dados): array|string
    {
        $n = self::nota($contexto, $nota);
        $portadores = self::portadores($contexto);
        if ($n === null || $portadores === null) {
            return Acoes::FALHA;
        }
        $condicao = is_scalar($dados['condicao'] ?? null) ? trim((string) $dados['condicao']) : '';
        $portador = is_scalar($dados['portador'] ?? null) ? trim((string) $dados['portador']) : '';
        if ($portador !== '' && !isset($portadores[$portador])) {
            return self::PORTADOR;
        }
        $prazos = Parcelas::aCombinar($condicao) ? array() : Parcelas::prazos($condicao);
        $emOrdem = $prazos ?? array();
        sort($emOrdem);
        if ($prazos === null || $prazos !== $emOrdem || count($prazos) > 120 || ($prazos !== array() && max($prazos) > 9999)) {
            return self::CONDICAO;
        }
        if ($prazos !== array() && !in_array((string) $n['D006_Flag_Gera_Contas'], array('P', 'R'), true)) {
            return self::NAO_GERA_CONTAS;
        }
        if ($prazos !== array() && (float) $n['TotalComercial'] - (float) $n['NaPrimeira'] <= 0) {
            return self::SEM_TOTAL;
        }
        $passos = Parcelas::aplicar($contexto, 'T118', 'T118_T007_Id', $nota, $condicao, self::base($contexto, $n), (float) $n['TotalComercial'] - (float) $n['NaPrimeira'], $portador);
        if (is_string($passos)) {
            return $passos;
        }
        if ($prazos !== array()) {
            $passos[] = 'UPDATE T118 SET T118_Valor_Parcela = ' . self::valores($contexto, $n, count($prazos))[0] . ' WHERE T118_T007_Id = ' . Literal::texto($nota) . ' AND T118_Numero_Parcela = 1';
        }
        $passos[] = 'UPDATE T007 SET T007_Pgto_Parcelas = ' . count($prazos) . ($portador === '' ? '' : ', T007_D027_Id = ' . Literal::texto($portador)) . ' WHERE T007_Id = ' . Literal::texto($nota);
        return $passos;
    }

    /** A condição que os padrões de pagamento da nota dão; vazia quando contam por data ou dia fixo. */
    private static function condicaoPadrao(array $n): string
    {
        $quantas = (int) $n['T007_Pgto_Parcelas'];
        if ($quantas <= 0) {
            return Parcelas::A_COMBINAR;
        }
        if ((string) $n['T007_Pgto_Primeiro_Vcto_Tipo'] !== 'DIAS' || ($quantas > 1 && (string) $n['T007_Pgto_Dias_Vcto_Tipo'] !== 'INTERVALO')) {
            return '';
        }
        $prazos = array();
        for ($i = 0; $i < min($quantas, 120); $i++) {
            $prazos[] = (int) $n['T007_Pgto_Primeiro_Vcto_Valor'] + $i * (int) $n['T007_Pgto_Dias_Vcto_Valor'];
        }
        return implode('/', $prazos);
    }
}
