<?php

namespace Fx\Prog\Ven\Notas;

use Fx\Dominio\Email\Envio;
use Fx\Dominio\Fiscal\Nfe\Cancelamento;
use Fx\Dominio\Fiscal\Nfe\CartaDeCorrecao;
use Fx\Dominio\Fiscal\Nfe\Danfe;
use Fx\Dominio\Fiscal\Nfe\EmailDaNota;
use Fx\Dominio\Fiscal\Nfe\Inutilizacao;
use Fx\Dominio\Fiscal\Nfe\PortaDaSefaz;
use Fx\Dominio\Fiscal\Nfe\Sefaz;
use Fx\Framework\Contexto;

/**
 * As ações sobre as notas marcadas da lista (ticket 03 de .scratch/vendas-notas): o "Imprimir
 * Marcadas" (ven003/grid_func-ajax.php:401-433), o "Baixar XML Marcadas" (grid_func-ajax.php:160-176,
 * VEN003::exportarXMLSelecionados, VEN003.php:10259) e o e-mail da nota (validaCampoEmail,
 * grid_func-callback.php:341-370), pelos módulos que a Expedição já usa. E o Cancelar (ticket 04,
 * VEN003::cancelarNotaFiscal), com a C029 169 do legado (VEN003.php:16966), e o Inutilizar da faixa
 * (ticket 05, a aba Inutilizar do ven003), que no legado não pede permissão além da tela. E a carta
 * de correção (ticket 06, a aba CC-e da nota), também sem permissão própria no legado.
 */
final class Acoes
{
    public const DANFE = 'danfe';
    public const XML = 'xml';
    public const EMAIL = 'email';
    public const CANCELAR = 'cancelar';
    public const INUTILIZAR = 'inutilizar';
    public const CORRIGIR = 'cce';
    public const PERMISSAO_CANCELAR = 169;
    public const UMA_NOTA = 'Marque uma nota só.';

    public const FALHA = 'A base não respondeu. Tente de novo.';
    public const NENHUMA = 'Nenhuma das notas marcadas tem o que baixar.';

    public static function comandos(): array
    {
        return array(
            array('nome' => self::DANFE, 'rotulo' => 'DANFE', 'onde' => 'selecao', 'permissao' => Tela::PERMISSAO, 'arquivo' => true,
                'descricao' => 'O DANFE das notas autorizadas: uma nota abre o PDF; várias vêm num zip, um PDF por nota.'),
            array('nome' => self::XML, 'rotulo' => 'Baixar XML', 'onde' => 'selecao', 'permissao' => Tela::PERMISSAO, 'arquivo' => true,
                'descricao' => 'O XML autorizado das notas marcadas, num zip.'),
            array('nome' => self::EMAIL, 'rotulo' => 'Enviar por e-mail', 'onde' => 'selecao', 'permissao' => Tela::PERMISSAO,
                'descricao' => 'Manda o XML e o DANFE das notas autorizadas ao e-mail de nota do cliente.'),
            array('nome' => self::CANCELAR, 'rotulo' => 'Cancelar nota', 'onde' => 'selecao', 'permissao' => self::PERMISSAO_CANCELAR,
                'descricao' => 'Cancela a nota marcada na Sefaz e desfaz títulos, estoque e pedido.',
                'campos' => array(array('id' => 'motivo', 'rotulo' => 'Motivo do cancelamento', 'tipo' => 'texto', 'obrigatorio' => true))),
            array('nome' => self::CORRIGIR, 'rotulo' => 'Carta de correção', 'onde' => 'selecao', 'permissao' => Tela::PERMISSAO,
                'descricao' => 'Manda à Sefaz a carta de correção (CC-e) da NF-e marcada.',
                'campos' => array(array('id' => 'correcao', 'rotulo' => 'Texto da correção', 'tipo' => 'texto', 'obrigatorio' => true))),
            array('nome' => self::INUTILIZAR, 'rotulo' => 'Inutilizar numeração', 'onde' => 'lista', 'permissao' => Tela::PERMISSAO,
                'descricao' => 'Inutiliza na Sefaz uma faixa de números da NF-e que não foram usados.',
                'campos' => array(
                    array('id' => 'serie', 'rotulo' => 'Série', 'tipo' => 'inteiro', 'valor' => '1', 'obrigatorio' => true),
                    array('id' => 'inicial', 'rotulo' => 'Numeração inicial', 'tipo' => 'inteiro', 'obrigatorio' => true),
                    array('id' => 'final', 'rotulo' => 'Numeração final', 'tipo' => 'inteiro', 'obrigatorio' => true),
                    array('id' => 'justificativa', 'rotulo' => 'Justificativa', 'tipo' => 'texto', 'obrigatorio' => true),
                )),
        );
    }

    /**
     * @param list<string> $chaves as notas marcadas, já conferidas pela Regras::pertence
     * @param array<string, mixed> $dados os campos do comando (o motivo do cancelamento)
     */
    public static function executar(string $nome, Contexto $contexto, array $chaves, array $dados = array(), ?\Closure $carteiro = null): ?array
    {
        return match ($nome) {
            self::DANFE => self::danfe($contexto, $chaves),
            self::XML => self::xml($contexto, $chaves),
            self::EMAIL => self::email($contexto, $chaves, $carteiro),
            self::CANCELAR => self::cancelar($contexto, $chaves, (string) ($dados['motivo'] ?? '')),
            self::INUTILIZAR => self::inutilizar($contexto, $dados),
            self::CORRIGIR => self::corrigir($contexto, $chaves, (string) ($dados['correcao'] ?? '')),
            default => null,
        };
    }

    private static function corrigir(Contexto $contexto, array $chaves, string $correcao): array
    {
        if (count($chaves) !== 1) {
            return array('ok' => false, 'geral' => self::UMA_NOTA);
        }
        $feito = CartaDeCorrecao::enviar($contexto->banco, $chaves[0], $contexto->usuario, $correcao, self::porta(), rtrim($contexto->dados, '/') . '/nfe');
        return $feito['ok']
            ? array('ok' => true, 'chave' => $chaves[0], 'mensagem' => $feito['mensagem'])
            : array('ok' => false, 'geral' => $feito['mensagem']);
    }

    private static function inutilizar(Contexto $contexto, array $dados): array
    {
        $inteiro = static fn (string $id): int => (int) preg_replace('/\D/', '', (string) ($dados[$id] ?? ''));
        $feito = Inutilizacao::inutilizar($contexto->banco, $contexto->empresa, $inteiro('serie'), $inteiro('inicial'), $inteiro('final'),
            (string) ($dados['justificativa'] ?? ''), self::porta());
        return $feito['ok']
            ? array('ok' => true, 'chave' => '', 'mensagem' => $feito['mensagem'])
            : array('ok' => false, 'geral' => $feito['mensagem']);
    }

    private static function porta(): \Closure
    {
        return static fn (array $empresa): PortaDaSefaz => new PortaDaSefaz(Sefaz::ferramentas($empresa, $empresa['pfx'], $empresa['senha']));
    }

    private static function cancelar(Contexto $contexto, array $chaves, string $motivo): array
    {
        if (count($chaves) !== 1) {
            return array('ok' => false, 'geral' => self::UMA_NOTA);
        }
        $feito = Cancelamento::cancelar($contexto->banco, $chaves[0], $motivo, self::porta(), rtrim($contexto->dados, '/') . '/nfe');
        return $feito['ok']
            ? array('ok' => true, 'chave' => $chaves[0], 'mensagem' => $feito['mensagem'])
            : array('ok' => false, 'geral' => $feito['mensagem']);
    }

    private static function danfe(Contexto $contexto, array $chaves): array
    {
        $arquivos = array();
        $fora = array();
        foreach ($chaves as $chave) {
            $danfe = Danfe::gerar($contexto->banco, (int) $chave, $contexto->dados);
            if (is_string($danfe)) {
                $fora[] = 'Nota ' . $chave . ': ' . $danfe;
                continue;
            }
            $arquivos[$danfe['nome']] = $danfe['pdf'];
        }
        if ($arquivos === array()) {
            return array('ok' => false, 'geral' => implode("\n", $fora));
        }
        if (count($chaves) === 1) {
            return array('ok' => true, 'chave' => '', 'arquivo' => array('nome' => (string) array_key_first($arquivos), 'tipo' => 'application/pdf', 'conteudo' => (string) reset($arquivos)));
        }
        // shortcut: um zip com um PDF por nota, porque o framework não tem biblioteca que junte PDFs (o legado juntava com o PDFMerger); trocar por um PDF só se entrar uma.
        return self::zip($arquivos, $fora, 'danfe.zip');
    }

    private static function xml(Contexto $contexto, array $chaves): array
    {
        $arquivos = array();
        $fora = array();
        foreach ($chaves as $chave) {
            $linhas = $contexto->banco?->consultar(
                'SELECT T007_Id, T007_Numero_Nota_Fiscal, T007_Chave_Acesso_Nfe, T007_Numero_Protocolo_Nfe, T007_Data_Emissao, T007_Arquivo_XML FROM T007 WHERE T007_Id = ?',
                array($chave)
            );
            if (!is_array($linhas)) {
                return array('ok' => false, 'geral' => self::FALHA);
            }
            $linha = $linhas[0] ?? array();
            $xml = trim((string) ($linha['T007_Numero_Protocolo_Nfe'] ?? '')) === '' ? null : Danfe::xml($linha, rtrim($contexto->dados, '/'));
            if ($xml === null) {
                $fora[] = 'Nota ' . ($linha['T007_Numero_Nota_Fiscal'] ?? $chave) . ': sem XML autorizado.';
                continue;
            }
            $arquivos['NFe' . $linha['T007_Chave_Acesso_Nfe'] . '-procNFe.xml'] = $xml;
        }
        return self::zip($arquivos, $fora, 'xml_nfe.zip');
    }

    private static function email(Contexto $contexto, array $chaves, ?\Closure $carteiro): array
    {
        $linhas = array();
        $algum = false;
        foreach ($chaves as $chave) {
            $feito = Envio::enviar($contexto, new EmailDaNota(), (int) $chave, null, $carteiro);
            if ($feito['ok'] !== true) {
                $linhas[] = 'Nota ' . $chave . ': ' . ($feito['geral'] ?? implode(' ', $feito['erros'] ?? array()));
                continue;
            }
            $algum = true;
            $linhas[] = (string) $feito['mensagem'];
        }
        return $algum
            ? array('ok' => true, 'chave' => '', 'mensagem' => implode("\n", $linhas))
            : array('ok' => false, 'geral' => implode("\n", $linhas));
    }

    /**
     * @param array<string, string> $arquivos nome => conteúdo
     * @param list<string> $fora o que ficou de fora, no erros.txt
     */
    private static function zip(array $arquivos, array $fora, string $nome): array
    {
        if ($arquivos === array()) {
            return array('ok' => false, 'geral' => trim(self::NENHUMA . "\n" . implode("\n", $fora)));
        }
        $temporario = tempnam(sys_get_temp_dir(), 'fx');
        $zip = new \ZipArchive();
        if ($temporario === false || $zip->open($temporario, \ZipArchive::OVERWRITE) !== true) {
            return array('ok' => false, 'geral' => 'Não foi possível montar o zip.');
        }
        foreach ($arquivos as $arquivo => $conteudo) {
            $zip->addFromString($arquivo, $conteudo);
        }
        if ($fora !== array()) {
            $zip->addFromString('erros.txt', implode("\r\n", $fora));
        }
        $zip->close();
        $conteudo = (string) file_get_contents($temporario);
        unlink($temporario);
        return array('ok' => true, 'chave' => '', 'arquivo' => array('nome' => $nome, 'tipo' => 'application/zip', 'conteudo' => $conteudo));
    }
}
