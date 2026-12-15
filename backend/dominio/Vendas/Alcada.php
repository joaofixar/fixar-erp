<?php

namespace Fx\Dominio\Vendas;

/**
 * A alçada comercial de um orçamento ou pedido, sem banco: as faixas da C031 (alcadaVenda_* para
 * vendedor, alcadaVendaSupervisor_* para supervisor) e o desconto contra o que o documento tem.
 * Porte do VEN001::verificaAlcadaNovo (VEN001.php:11531-12365) sem a gravação, que fica em
 * AlcadaDoDocumento.
 *
 * Como o legado:
 *  - perfil (C007_Flag_Vendedor) D é diretor: sempre dentro;
 *  - N, V e C conferem as faixas do vendedor; fora delas (ou com frete que pede alçada) sobem para
 *    as do supervisor; S confere direto as do supervisor. A faixa é a primeira que contém o total;
 *    total fora de todas as faixas não pesa;
 *  - a forma de pagamento (parcelas, prazo médio e portador) só pesa no orçamento quando a C031
 *    obrigatorioGerarParcelaOrcamento é S; no pedido, sempre;
 *  - o desconto usa os limites do supervisor (à vista quando 1 parcela e prazo médio até 7 dias):
 *    acima do mínimo pede supervisor (S), acima do máximo pede diretor (D);
 *  - o documento já aprovado (liberação 2) continua aprovado enquanto desconto, prazo médio e frete
 *    não passarem do aprovado;
 *  - fora: a alçada pedida é D, ou S com quem não é supervisor. A liberação vai a 4; dentro, a 0.
 *
 * Diferenças de propósito: limite de desconto vazio vale zero (o legado comparava número com texto
 * vazio e caía sempre no diretor); o documento aprovado lista todas as diferenças, e não só a última;
 * o portador do supervisor também compara em maiúsculas.
 */
final class Alcada
{
    public const DENTRO = '0';
    public const FORA = '4';
    public const APROVADA = '2';

    /**
     * @param array<string, string> $config chaves da C031 (usarAlcada, obrigatorioGerarParcelaOrcamento,
     *   alcadaVenda_*, alcadaVendaSupervisor_*)
     * @param array{tipo: string, valorTotal: float, parcelas: int, prazoMedio: float, portador: string,
     *   desconto: float, freteRequer: bool, rateiaFrete: bool, freteCalculado: float, freteDigitado: float,
     *   liberacao: string, liberadoDesconto: float, liberadoPrazoMedio: float, liberadoFrete: float} $d
     * @return array{status: ?string, alcada: ?string, motivo: ?string, motivos: list<string>, fora: bool}
     *   status/alcada/motivo null: fica como está. motivos: só as razões, em texto.
     */
    public static function avaliar(array $config, string $perfil, array $d): array
    {
        $pedido = $d['tipo'] === 'pedido';
        if (!$pedido && ($config['usarAlcada'] ?? '') === 'N') {
            return self::resultado(null, null, null, array());
        }
        if ($perfil === 'D') {
            return self::resultado(self::DENTRO, '', null, array());
        }

        $motivos = array();
        $alcada = null;
        $porVendedor = in_array($perfil, array('N', 'V', 'C'), true);
        if ($pedido || ($config['obrigatorioGerarParcelaOrcamento'] ?? '') === 'S') {
            if ($porVendedor) {
                $alcada = 'S';
                if ($d['valorTotal'] <= 0) {
                    $alcada = 'D';
                    $motivos[] = 'O valor total da venda deve ser maior que 0.';
                } else {
                    $motivos = self::conferirFaixa($config, 'alcadaVenda_', $d);
                }
                if ($d['freteRequer']) {
                    $motivos[] = 'Frete por conta do remetente. Calculado: R$ ' . self::numero($d['freteCalculado'])
                        . ' - Digitado: R$ ' . self::numero($d['freteDigitado'])
                        . ' (' . ($d['rateiaFrete'] ? 'rateado no custo' : 'não rateado no custo') . ').';
                }
                if ($motivos === array()) {
                    $alcada = 'V';
                }
            }
            if ($perfil === 'S' || $alcada === 'S') {
                $alcada = 'D';
                $doSupervisor = $d['valorTotal'] <= 0
                    ? array('O valor total da venda deve ser maior que 0.')
                    : self::conferirFaixa($config, 'alcadaVendaSupervisor_', $d);
                if ($doSupervisor === array()) {
                    $alcada = 'S';
                } else {
                    $motivos = $doSupervisor;
                }
            }
        }

        $aVista = $d['parcelas'] === 1 && $d['prazoMedio'] <= 7;
        $sufixo = $aVista ? 'AVista' : '';
        $minimo = self::valor($config, 'alcadaVendaSupervisor_descontoMinimoSupervisor' . $sufixo);
        $maximo = self::valor($config, 'alcadaVendaSupervisor_descontoMaximoSupervisor' . $sufixo);
        $desconto = round($d['desconto'], 2);
        if ($alcada !== 'D' && $desconto > $minimo && $desconto <= $maximo) {
            $alcada = 'S';
            $motivos[] = 'O desconto de ' . self::numero($desconto) . '% passa de ' . self::numero($minimo) . '% (até ' . self::numero($maximo) . '%).';
        }
        if ($desconto > $maximo) {
            $alcada = 'D';
            $motivos[] = 'O desconto de ' . self::numero($desconto) . '% passa de ' . self::numero($maximo) . '%.';
        }

        $regras = self::regras($config, $porVendedor ? 'alcadaVenda_' : ($perfil === 'S' ? 'alcadaVendaSupervisor_' : ''));
        $regras[] = 'DESCONTO ATÉ ' . self::numero($minimo) . '%';
        $titulo = 'Motivo caiu na liberação (Alçadas):';

        if (trim($d['liberacao']) === self::APROVADA) {
            $diferencas = array();
            if ($desconto > round($d['liberadoDesconto'], 2)) {
                $diferencas[] = 'O desconto passou do aprovado. Aprovado: ' . self::numero($d['liberadoDesconto']) . '%, agora: ' . self::numero($desconto) . '%.';
            }
            if (round($d['prazoMedio'], 2) !== round($d['liberadoPrazoMedio'], 2)) {
                $diferencas[] = 'O prazo médio mudou depois da aprovação. Aprovado: ' . self::numero($d['liberadoPrazoMedio']) . ' dia(s), agora: ' . self::numero($d['prazoMedio']) . ' dia(s).';
            }
            if ($d['freteRequer'] && round($d['freteDigitado'], 2) !== round($d['liberadoFrete'], 2)) {
                $diferencas[] = 'O frete mudou depois da aprovação. Aprovado: R$ ' . self::numero($d['liberadoFrete']) . ', agora: R$ ' . self::numero($d['freteDigitado']) . '.';
            }
            if ($diferencas === array()) {
                // Continua aprovado; o motivo guarda por que pediu aprovação.
                return self::resultado(null, null, self::html($titulo, $motivos, $regras), array());
            }
            $motivos = $diferencas;
            $titulo = 'Motivo caiu para análise (alçadas):';
        }

        $fora = $alcada === 'D' || ($alcada === 'S' && $perfil !== 'S');
        $motivo = 'Perfil usuário: ' . $perfil . ' - Alçada requerida: ' . (string) $alcada . '<br />'
            . self::html($titulo, $motivos, $regras);
        return self::resultado($fora ? self::FORA : self::DENTRO, (string) $alcada, $motivo, $fora ? $motivos : array());
    }

    /**
     * A primeira faixa que contém o total, e o que nela não passa: parcelas, prazo médio e portador.
     * Faixa com início ou fim vazio (ou "0") não vale, como o empty() do legado.
     *
     * @return list<string>
     */
    private static function conferirFaixa(array $config, string $prefixo, array $d): array
    {
        for ($i = 1; $i <= 10; $i++) {
            $n = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $inicio = (string) ($config[$prefixo . 'valorInicial' . $n] ?? '');
            $fim = (string) ($config[$prefixo . 'valorFinal' . $n] ?? '');
            if (self::vazio($inicio) || self::vazio($fim) || $d['valorTotal'] < (float) $inicio || $d['valorTotal'] > (float) $fim) {
                continue;
            }
            $motivos = array();
            $parcelas = (string) ($config[$prefixo . 'qtdeParcelas' . $n] ?? '');
            if (!self::vazio($parcelas) && $d['parcelas'] > (float) $parcelas) {
                $motivos[] = 'A forma de pagamento tem mais de ' . $parcelas . ' parcela(s).';
            }
            $prazo = (string) ($config[$prefixo . 'prazoMedio' . $n] ?? '');
            if (!self::vazio($prazo) && round($d['prazoMedio'], 2) > (float) $prazo) {
                $motivos[] = 'O prazo médio passa de ' . $prazo . ' dia(s).';
            }
            $portadores = strtoupper(trim((string) ($config[$prefixo . 'portador' . $n] ?? '')));
            if (!self::vazio($portadores) && !str_contains($portadores, strtoupper($d['portador']))) {
                $motivos[] = 'O portador "' . $d['portador'] . '" deve constar em "' . $portadores . '".';
            }
            return $motivos;
        }
        return array();
    }

    /** As faixas de quem confere, para quem analisa (o "REGRAS" do legado). @return list<string> */
    private static function regras(array $config, string $prefixo): array
    {
        $regras = array();
        if ($prefixo === '') {
            return $regras;
        }
        for ($i = 1; $i <= 10; $i++) {
            $n = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $inicio = (string) ($config[$prefixo . 'valorInicial' . $n] ?? '');
            $fim = (string) ($config[$prefixo . 'valorFinal' . $n] ?? '');
            if (self::vazio($inicio) || self::vazio($fim) || (float) $fim <= 0) {
                continue;
            }
            $linha = 'DE R$ ' . self::numero((float) $inicio) . ' ATÉ ' . self::numero((float) $fim);
            $prazo = (string) ($config[$prefixo . 'prazoMedio' . $n] ?? '');
            if (!self::vazio($prazo)) {
                $linha .= ' - ATÉ ' . $prazo . ' DIA(S)';
            }
            $parcelas = (string) ($config[$prefixo . 'qtdeParcelas' . $n] ?? '');
            if (!self::vazio($parcelas)) {
                $linha .= ' - MÁXIMO ' . $parcelas . ' PARCELA(S)';
            }
            $portador = trim((string) ($config[$prefixo . 'portador' . $n] ?? ''));
            if (!self::vazio($portador)) {
                $linha .= ' - (' . strtoupper($portador) . ')';
            }
            $regras[] = $linha;
        }
        return $regras;
    }

    /**
     * O motivo como o legado grava (com <br />): quem lê é a lista da análise e o Documentos::motivo,
     * que mostram do "Motivo" até o "REGRAS".
     *
     * @param list<string> $motivos
     * @param list<string> $regras
     */
    private static function html(string $titulo, array $motivos, array $regras): string
    {
        $partes = $motivos === array() ? array() : array_merge(array($titulo), $motivos);
        $partes[] = 'REGRAS:';
        return implode('<br />', array_merge($partes, $regras));
    }

    /** @param list<string> $motivos */
    private static function resultado(?string $status, ?string $alcada, ?string $motivo, array $motivos): array
    {
        return array(
            'status' => $status,
            'alcada' => $alcada,
            'motivo' => $motivo,
            'motivos' => $motivos,
            'fora' => $status === self::FORA,
        );
    }

    private static function vazio(string $valor): bool
    {
        return $valor === '' || $valor === '0';
    }

    private static function valor(array $config, string $chave): float
    {
        $texto = trim((string) ($config[$chave] ?? ''));
        return is_numeric($texto) ? (float) $texto : 0.0;
    }

    private static function numero(float $valor): string
    {
        return number_format($valor, 2, ',', '.');
    }
}
