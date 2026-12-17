<?php

declare(strict_types=1);

namespace Fx\Dominio\Fiscal\Oficial;

use Fx\Framework\Banco\Conexao;

/**
 * Leva as linhas de uma fonte para a tabela dela, com vigência (Vigencia), e registra a
 * importação em fx_fis_importacao. Sem gravar, devolve só o impacto. Gravando, tudo numa
 * transação: ou entra a importação inteira, ou nada.
 */
final class Importador
{
    /** tabela, chave, valores */
    public const FONTES = array(
        'ncm' => array('fx_fis_ncm', array('codigo'), array('descricao', 'ato')),
        'tipi' => array('fx_fis_tipi', array('ncm', 'ex'), array('aliquota')),
        'cest' => array('fx_fis_cest', array('cest', 'ncm'), array('segmento', 'descricao')),
        'interestaduais' => array('fx_fis_icms_uf', array('uf_origem', 'uf_destino'), array('aliquota', 'aliquota_importado', 'fcp', 'fonte')),
        'internas' => array('fx_fis_icms_uf', array('uf_origem', 'uf_destino'), array('aliquota', 'aliquota_importado', 'fcp', 'fonte')),
    );

    /**
     * @param list<array<string, string>> $linhas
     * @return array{novas: int, mudadas: int, encerradas: int, iguais: int, exemplos: list<string>, importacao?: int}|string
     */
    public static function importar(Conexao $banco, string $fonte, array $linhas, string $vigencia, string $versao = '', string $sha = '', int $empresa = 0, bool $gravar = false): array|string
    {
        if (!isset(self::FONTES[$fonte])) {
            return 'fonte desconhecida: ' . $fonte;
        }
        if (!Estrutura::garantir($banco)) {
            return 'não criou as tabelas fx_fis_*: ' . $banco->erro();
        }
        [$tabela, $chave, $valores] = self::FONTES[$fonte];
        $filtro = $tabela === 'fx_fis_icms_uf' ? array('empresa' => $fonte === 'internas' ? $empresa : 0) : array();
        $impacto = Vigencia::aplicar($banco, $tabela, $chave, $valores, $linhas, $vigencia, $filtro);
        if (is_string($impacto) || !$gravar) {
            return $impacto;
        }
        if ($impacto['novas'] + $impacto['mudadas'] + $impacto['encerradas'] === 0) {
            return $impacto;
        }
        $banco->iniciar();
        $id = $banco->executar(
            'INSERT INTO fx_fis_importacao (fonte, versao, sha, vigencia, linhas, novas, mudadas, encerradas) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            array($fonte . ($fonte === 'internas' ? ':' . $empresa : ''), mb_substr($versao, 0, 200), $sha, $vigencia, count($linhas), $impacto['novas'], $impacto['mudadas'], $impacto['encerradas'])
        );
        if ($id === false) {
            $banco->desfazer();
            return 'não registrou a importação: ' . $banco->erro();
        }
        $feito = Vigencia::aplicar($banco, $tabela, $chave, $valores, $linhas, $vigencia, $filtro, true, (int) $id);
        if (is_string($feito)) {
            $banco->desfazer();
            return $feito;
        }
        $banco->confirmar();
        return $feito + array('importacao' => (int) $id);
    }
}
