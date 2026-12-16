<?php

declare(strict_types=1);

namespace Fx\Dominio\Email;

/**
 * O corpo do e-mail no visual do FX (a bancada, modelo F): plano, faixa de cabeçalho com a empresa
 * e o código do documento, rótulos de região em caixa alta, tabela densa com linha de 1 px e
 * números alinhados à direita.
 *
 * O cliente de e-mail não lê CSS de fora nem variável: as cores e a fonte são as do tema claro
 * (frontend/src/tokens.css), escritas aqui no estilo de cada elemento. Tabela no lugar de flex,
 * porque é o que o Outlook desenha.
 */
final class Layout
{
    public const ACENTO = '#2f5d9e';
    public const TINTA = '#1a1d21';
    public const APAGADO = '#646d79';
    public const LINHA = '#e3e6ea';
    public const CABECA = '#fafbfc';
    public const FUNDO = '#f3f4f6';
    public const FONTE = "'Segoe UI', system-ui, -apple-system, Roboto, Arial, sans-serif";
    public const MONO = "Consolas, 'SFMono-Regular', Menlo, monospace";

    /**
     * @param array{documento: string, titulo: string, empresa: string, resumo: list<array{rotulo: string, valor: string}>,
     *     itens: array{colunas: list<string>, numericas: list<int>, linhas: list<list<string>>}|null, anexos: list<string>} $rascunho
     */
    public static function html(array $rascunho, string $texto, string $assinatura): string
    {
        $h = self::escapar(...);
        $partes = array();
        $partes[] = self::paragrafos($texto);
        if ($rascunho['resumo'] !== array()) {
            $partes[] = self::rotulo('Resumo') . self::resumo($rascunho['resumo']);
        }
        if ($rascunho['itens'] !== null && $rascunho['itens']['linhas'] !== array()) {
            $partes[] = self::rotulo('Itens') . self::itens($rascunho['itens']);
        }
        if ($rascunho['anexos'] !== array()) {
            $lista = implode('', array_map(
                static fn (string $nome): string => '<div style="font-family:' . self::MONO . ';font-size:12px;color:' . self::TINTA . ';padding:2px 0;">' . $h($nome) . '</div>',
                $rascunho['anexos']
            ));
            $partes[] = self::rotulo('Em anexo') . $lista;
        }
        if ($assinatura !== '') {
            // A assinatura é HTML que a própria pessoa gravou (Meu usuário): vai como está.
            $partes[] = '<div style="margin-top:20px;padding-top:12px;border-top:1px solid ' . self::LINHA . ';">' . $assinatura . '</div>';
        }
        $corpo = implode('', $partes);
        $empresa = $h($rascunho['empresa']);
        $documento = $h($rascunho['documento']);
        $titulo = $h($rascunho['titulo']);
        return '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width">'
            . '<title>' . $titulo . '</title></head>'
            . '<body style="margin:0;padding:0;background:' . self::FUNDO . ';">'
            // O respiro fica na célula: padding na tabela de 100% a faria passar da largura da tela.
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:' . self::FUNDO . ';">'
            . '<tr><td align="center" style="padding:24px 12px;">'
            . '<table role="presentation" width="640" cellpadding="0" cellspacing="0" style="width:640px;max-width:100%;background:#ffffff;border:1px solid ' . self::LINHA . ';border-radius:2px;font-family:' . self::FONTE . ';font-size:14px;line-height:1.5;color:' . self::TINTA . ';">'
            // Cabeçalho: a empresa à esquerda, o código do documento à direita, a linha de acento embaixo.
            . '<tr><td style="padding:12px 20px;background:' . self::CABECA . ';border-bottom:2px solid ' . self::ACENTO . ';">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>'
            . '<td style="font-size:15px;font-weight:600;color:' . self::TINTA . ';">' . $empresa . '</td>'
            . '<td align="right" style="font-family:' . self::MONO . ';font-size:13px;color:' . self::ACENTO . ';white-space:nowrap;">' . $documento . '</td>'
            . '</tr></table></td></tr>'
            . '<tr><td style="padding:20px;">' . $corpo . '</td></tr>'
            . '<tr><td style="padding:10px 20px;border-top:1px solid ' . self::LINHA . ';font-size:11px;color:' . self::APAGADO . ';">'
            . $titulo . ' · ' . $empresa . '</td></tr>'
            . '</table></td></tr></table></body></html>';
    }

    /**
     * A versão em texto puro (o AltBody), para quem lê sem HTML.
     *
     * @param array{titulo: string, empresa: string, resumo: list<array{rotulo: string, valor: string}>, anexos: list<string>} $rascunho
     */
    public static function texto(array $rascunho, string $texto, string $assinatura): string
    {
        $linhas = array(trim($texto), '');
        foreach ($rascunho['resumo'] as $par) {
            $linhas[] = $par['rotulo'] . ': ' . $par['valor'];
        }
        if ($rascunho['anexos'] !== array()) {
            $linhas[] = '';
            $linhas[] = 'Em anexo: ' . implode(', ', $rascunho['anexos']);
        }
        $semTags = trim(html_entity_decode(strip_tags((string) preg_replace('/<br\s*\/?>|<\/p>|<\/div>/i', "\n", $assinatura)), ENT_QUOTES, 'UTF-8'));
        if ($semTags !== '') {
            $linhas[] = '';
            $linhas[] = $semTags;
        }
        return trim(implode("\n", $linhas));
    }

    private static function escapar(mixed $valor): string
    {
        return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
    }

    /** O texto simples da janela em parágrafos: linha em branco separa, quebra simples vira <br>. */
    private static function paragrafos(string $texto): string
    {
        $saida = '';
        foreach (preg_split('/\R\s*\R/u', trim($texto)) ?: array() as $bloco) {
            $bloco = trim($bloco);
            if ($bloco === '') {
                continue;
            }
            $saida .= '<p style="margin:0 0 12px;">' . nl2br(self::escapar($bloco), false) . '</p>';
        }
        return $saida;
    }

    private static function rotulo(string $texto): string
    {
        return '<div style="margin:20px 0 6px;font-size:11px;font-weight:600;letter-spacing:0.06em;text-transform:uppercase;color:' . self::APAGADO . ';">'
            . self::escapar(mb_strtoupper($texto, 'UTF-8')) . '</div>';
    }

    /** @param list<array{rotulo: string, valor: string}> $pares */
    private static function resumo(array $pares): string
    {
        $linhas = '';
        foreach ($pares as $par) {
            $linhas .= '<tr>'
                . '<td style="padding:5px 12px 5px 0;border-bottom:1px solid ' . self::LINHA . ';font-size:12px;color:' . self::APAGADO . ';white-space:nowrap;width:30%;">' . self::escapar($par['rotulo']) . '</td>'
                . '<td style="padding:5px 0;border-bottom:1px solid ' . self::LINHA . ';font-size:13px;color:' . self::TINTA . ';">' . self::escapar($par['valor']) . '</td>'
                . '</tr>';
        }
        return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;border-top:1px solid ' . self::LINHA . ';">' . $linhas . '</table>';
    }

    /** @param array{colunas: list<string>, numericas: list<int>, linhas: list<list<string>>} $itens */
    private static function itens(array $itens): string
    {
        $alinhar = static fn (int $i): string => in_array($i, $itens['numericas'], true) ? 'right' : 'left';
        $cabeca = '';
        foreach ($itens['colunas'] as $i => $coluna) {
            $cabeca .= '<th align="' . $alinhar($i) . '" style="padding:5px 6px;background:' . self::CABECA . ';border-bottom:1px solid ' . self::LINHA . ';font-size:11px;font-weight:600;color:' . self::APAGADO . ';text-transform:uppercase;letter-spacing:0.04em;">'
                . self::escapar($coluna) . '</th>';
        }
        $corpo = '';
        foreach ($itens['linhas'] as $linha) {
            $corpo .= '<tr>';
            foreach ($linha as $i => $valor) {
                $numero = in_array($i, $itens['numericas'], true);
                $corpo .= '<td align="' . $alinhar($i) . '" style="padding:5px 6px;border-bottom:1px solid ' . self::LINHA . ';font-size:12px;color:' . self::TINTA . ';'
                    . ($numero ? 'white-space:nowrap;font-variant-numeric:tabular-nums;' : '') . '">' . self::escapar($valor) . '</td>';
            }
            $corpo .= '</tr>';
        }
        return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;border:1px solid ' . self::LINHA . ';">'
            . '<tr>' . $cabeca . '</tr>' . $corpo . '</table>';
    }
}
