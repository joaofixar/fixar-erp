<?php

declare(strict_types=1);

namespace Fx\Dominio\Fiscal\Nfe;

use Fx\Framework\Banco\Conexao;
use NFePHP\DA\NFe\Danfe as DanfeDaBiblioteca;

/**
 * O DANFE da NF-e autorizada, pela sped-da, a partir do XML com o protocolo (nfeProc).
 * Substitui o hardness/danfe/imprimir_danfe.php. Lê o XML de onde a nota estiver: a T007,
 * o arquivo gravado pela Autorizacao ou os caminhos do queueNF legado (xml/autorizado/{AAAA-MM}/{protocolo}.xml).
 */
final class Danfe
{
    public const SEM_AUTORIZACAO = 'A NF-e ainda não foi autorizada pela Sefaz; o DANFE sai depois da autorização.';
    public const NAO_MONTOU = 'Não foi possível montar o DANFE. Confira os dados da nota.';
    public const SEM_XML = 'Não encontrei o XML autorizado desta NF-e.';

    /**
     * @param string $dados a pasta dados_usuarios/{base} (logo em imagens/logo/{empresa}.{ext}, XML em nfe/)
     * @return array{pdf: string, nome: string, chave: string, xml: string}|string o PDF, ou o motivo
     */
    public static function gerar(Conexao $banco, int $nota, string $dados, bool $marcarImpresso = true): array|string
    {
        $linhas = $banco->consultar(
            'SELECT T007_Id, T007_C004_Id, T007_Numero_Nota_Fiscal, T007_Chave_Acesso_Nfe, T007_Numero_Protocolo_Nfe,'
            . ' T007_Data_Emissao, T007_Arquivo_XML, T007_Flag_Cancelada, C004_Logo_Marca'
            . ' FROM T007 LEFT JOIN C004 ON C004_Id = T007_C004_Id WHERE T007_Id = ?',
            array($nota)
        );
        if ($linhas === false) {
            return 'A base não respondeu.';
        }
        $linha = $linhas[0] ?? null;
        if ($linha === null) {
            return 'Nota ' . $nota . ' não encontrada.';
        }
        if (trim((string) ($linha['T007_Numero_Protocolo_Nfe'] ?? '')) === '') {
            return self::SEM_AUTORIZACAO;
        }
        $xml = self::xml($linha, rtrim($dados, '/'));
        if ($xml === null) {
            return self::SEM_XML;
        }
        $pdf = self::pdf($xml, $linha, $dados);
        if ($pdf === null) {
            return self::NAO_MONTOU;
        }
        if ($marcarImpresso) {
            $banco->executar("UPDATE T007 SET T007_Flag_Impresso = 'S' WHERE T007_Id = ?", array($nota));
        }
        return array(
            'pdf' => $pdf,
            'nome' => 'DANFE ' . $linha['T007_Numero_Nota_Fiscal'] . '.pdf',
            'chave' => (string) $linha['T007_Chave_Acesso_Nfe'],
            'xml' => $xml,
        );
    }

    /**
     * O DANFE da nota ainda não transmitida (o Pré-visualizar, ven003/content.php:215), do XML sem assinatura.
     * A biblioteca carimba "SEM VALOR FISCAL".
     *
     * @return array{pdf: string, nome: string}|string o PDF, ou o motivo
     */
    public static function previa(Conexao $banco, string $nota, string $dados): array|string
    {
        try {
            // O responsável técnico não aparece no DANFE, e o CSRT só existe no serviço nfe (ResponsavelTecnico).
            $xml = XmlDaNota::montar($banco, $nota, array('CNPJ' => '00000000000000', 'xContato' => '-', 'email' => '-', 'fone' => '0'));
        } catch (\Throwable $erro) {
            error_log('[fx danfe] ' . $erro->getMessage());
            return self::NAO_MONTOU;
        }
        if (is_string($xml)) {
            return $xml;
        }
        $linhas = $banco->consultar('SELECT T007_C004_Id, T007_Numero_Nota_Fiscal, C004_Logo_Marca FROM T007 LEFT JOIN C004 ON C004_Id = T007_C004_Id WHERE T007_Id = ?', array($nota));
        $pdf = isset($linhas[0]) ? self::pdf($xml['xml'], $linhas[0], $dados) : null;
        return $pdf === null ? self::NAO_MONTOU : array('pdf' => $pdf, 'nome' => trim('DANFE prévia ' . $linhas[0]['T007_Numero_Nota_Fiscal']) . '.pdf');
    }

    private static function pdf(string $xml, array $linha, string $dados): ?string
    {
        try {
            $danfe = new DanfeDaBiblioteca($xml);
            $danfe->debugMode(false);
            $danfe->creditsIntegratorFooter('FX ERP', false);
            if (($linha['T007_Flag_Cancelada'] ?? '') === 'S') {
                $danfe->setCancelFlag(true);
            }
            $logo = self::logo($linha, rtrim($dados, '/'));
            try {
                $pdf = $danfe->render($logo);
            } catch (\Throwable) {
                // Logo em formato que a biblioteca não aceita (só PNG e JPG): sai sem logo.
                $danfe = new DanfeDaBiblioteca($xml);
                $danfe->creditsIntegratorFooter('FX ERP', false);
                $pdf = $danfe->render('');
            }
            return $pdf;
        } catch (\Throwable $erro) {
            error_log('[fx danfe] ' . $erro->getMessage());
            return null;
        }
    }

    /** O nfeProc da nota: T007, depois o arquivo da Autorizacao, depois os do queueNF legado. */
    public static function xml(array $linha, string $dados): ?string
    {
        $daBase = (string) ($linha['T007_Arquivo_XML'] ?? '');
        if (str_contains($daBase, '<nfeProc') && str_contains($daBase, '</nfeProc>')) {
            return $daBase;
        }
        $pasta = $dados . '/nfe/xml/autorizado/';
        $chave = (string) ($linha['T007_Chave_Acesso_Nfe'] ?? '');
        $protocolo = (string) ($linha['T007_Numero_Protocolo_Nfe'] ?? '');
        $mes = substr((string) ($linha['T007_Data_Emissao'] ?? ''), 0, 7);
        $caminhos = array();
        if ($chave !== '') {
            $caminhos[] = $pasta . 'NFe' . $chave . '-procNFe.xml';
        }
        if ($protocolo !== '') {
            $caminhos[] = $pasta . $mes . '/' . $protocolo . '.xml';
            $caminhos[] = $pasta . $protocolo . '.xml';
        }
        foreach ($caminhos as $caminho) {
            if (basename($caminho) !== '.xml' && is_file($caminho)) {
                $conteudo = file_get_contents($caminho);
                if ($conteudo !== false && str_contains($conteudo, '<nfeProc')) {
                    return $conteudo;
                }
            }
        }
        return null;
    }

    /** A logo da empresa, como o legado: imagens/logo/{C004_Id}.{extensão do C004_Logo_Marca}. */
    private static function logo(array $linha, string $dados): string
    {
        $extensao = strtolower(pathinfo((string) ($linha['C004_Logo_Marca'] ?? ''), PATHINFO_EXTENSION));
        if ($extensao === '') {
            return '';
        }
        $caminho = $dados . '/imagens/logo/' . (int) $linha['T007_C004_Id'] . '.' . $extensao;
        return is_file($caminho) ? $caminho : '';
    }
}
