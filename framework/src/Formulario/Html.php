<?php

namespace Fx\Framework\Formulario;

/**
 * O texto formatado (campo 'html', o editor Tiptap do desktop) passa por aqui antes de gravar:
 * só ficam as marcas, atributos e estilos da lista, links http(s)/mailto/tel e imagens http(s).
 * Script, evento (onclick), iframe, formulário e javascript: somem. O que não cabe no latin1 das
 * tabelas do legado vira entidade (&#8212;), para a gravação não falhar no modo estrito.
 */
final class Html
{
    /** marca => atributos aceitos (style é conferido à parte). */
    private const MARCAS = array(
        'p' => array('style', 'align'), 'div' => array('style', 'align'), 'span' => array('style'), 'br' => array(),
        'strong' => array(), 'b' => array(), 'em' => array(), 'i' => array(), 'u' => array(), 's' => array(),
        // O que o nicEdit do Hardness grava (rodapés da C004, por exemplo): sem isso o texto antigo perde a formatação.
        'font' => array('color', 'size', 'face'), 'strike' => array(), 'sub' => array(), 'sup' => array(),
        'h1' => array('style'), 'h2' => array('style'), 'h3' => array('style'), 'hr' => array(), 'blockquote' => array('style'),
        'ul' => array(), 'ol' => array(), 'li' => array('style'),
        'a' => array('href', 'target', 'title'),
        'img' => array('src', 'alt', 'width', 'height', 'style', 'title'),
        'table' => array('style', 'width', 'cellpadding', 'cellspacing', 'border'), 'tbody' => array(), 'thead' => array(),
        'tr' => array('style'), 'td' => array('style', 'colspan', 'rowspan', 'width', 'valign', 'align'), 'th' => array('style', 'colspan', 'rowspan'),
    );
    /** Marcas que somem com o conteúdo (as outras desconhecidas somem e deixam o texto). */
    private const FORA = array('script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'select', 'textarea', 'svg', 'math', 'head', 'title', 'meta', 'link');
    private const ESTILOS = array(
        'color', 'background-color', 'text-align', 'font-size', 'font-weight', 'font-style', 'font-family', 'text-decoration',
        'width', 'height', 'max-width', 'vertical-align', 'padding', 'padding-left', 'padding-right', 'padding-top', 'padding-bottom',
        'margin', 'margin-left', 'margin-right', 'margin-top', 'margin-bottom', 'border', 'border-collapse', 'line-height', 'display',
    );

    public static function limpar(string $html): string
    {
        $html = trim($html);
        if ($html === '' || $html === '<p></p>') {
            return '';
        }
        $documento = new \DOMDocument('1.0', 'UTF-8');
        $antes = libxml_use_internal_errors(true);
        $documento->loadHTML('<?xml encoding="UTF-8"><body><div id="fx-raiz">' . $html . '</div></body>', LIBXML_NONET | LIBXML_NOBLANKS);
        libxml_clear_errors();
        libxml_use_internal_errors($antes);
        $raiz = $documento->getElementById('fx-raiz');
        if ($raiz === null) {
            return '';
        }
        self::filhos($raiz);
        $saida = '';
        foreach ($raiz->childNodes as $no) {
            $saida .= (string) $documento->saveHTML($no);
        }
        return mb_encode_numericentity(trim($saida), array(0x100, 0x10FFFF, 0, 0x10FFFF), 'UTF-8');
    }

    private static function filhos(\DOMNode $pai): void
    {
        foreach (iterator_to_array($pai->childNodes) as $no) {
            if ($no instanceof \DOMComment || $no instanceof \DOMProcessingInstruction) {
                $pai->removeChild($no);
                continue;
            }
            if (!$no instanceof \DOMElement) {
                continue;
            }
            $marca = strtolower($no->nodeName);
            if (in_array($marca, self::FORA, true)) {
                $pai->removeChild($no);
                continue;
            }
            self::filhos($no);
            if (!isset(self::MARCAS[$marca])) {
                // Desconhecida (font, o:p do Word): sai a marca, fica o conteúdo.
                while ($no->firstChild !== null) {
                    $pai->insertBefore($no->firstChild, $no);
                }
                $pai->removeChild($no);
                continue;
            }
            self::atributos($no, self::MARCAS[$marca]);
            if ($marca === 'img' && !$no->hasAttribute('src')) {
                $pai->removeChild($no);
            }
        }
    }

    /** @param list<string> $aceitos */
    private static function atributos(\DOMElement $no, array $aceitos): void
    {
        foreach (iterator_to_array($no->attributes) as $atributo) {
            $nome = strtolower($atributo->nodeName);
            $valor = trim($atributo->nodeValue ?? '');
            if (!in_array($nome, $aceitos, true)) {
                $no->removeAttribute($atributo->nodeName);
                continue;
            }
            $limpo = match ($nome) {
                'href' => preg_match('#^(https?://|mailto:|tel:)#i', $valor) === 1 ? $valor : null,
                'src' => preg_match('#^https?://#i', $valor) === 1 ? $valor : null,
                'target' => $valor === '_blank' ? '_blank' : null,
                'style' => self::estilo($valor),
                'width', 'height', 'colspan', 'rowspan', 'cellpadding', 'cellspacing', 'border' => preg_match('/^\d{1,4}%?$/', $valor) === 1 ? $valor : null,
                'color' => preg_match('/^(#[0-9a-f]{3}|#[0-9a-f]{6}|[a-z]{3,20})$/i', $valor) === 1 ? $valor : null,
                'size' => preg_match('/^[1-7]$/', $valor) === 1 ? $valor : null,
                'face' => preg_match('/^[\w ,\'-]{1,60}$/u', $valor) === 1 ? $valor : null,
                'valign', 'align' => preg_match('/^(left|right|center|top|middle|bottom|justify)$/i', $valor) === 1 ? strtolower($valor) : null,
                default => mb_substr($valor, 0, 300),
            };
            if ($limpo === null || $limpo === '') {
                $no->removeAttribute($atributo->nodeName);
            } else {
                $no->setAttribute($nome, $limpo);
            }
        }
        if (strtolower($no->nodeName) === 'a' && $no->getAttribute('target') === '_blank') {
            $no->setAttribute('rel', 'noopener');
        }
    }

    private static function estilo(string $estilo): ?string
    {
        $aceitos = array();
        foreach (explode(';', $estilo) as $declaracao) {
            $partes = explode(':', $declaracao, 2);
            if (count($partes) !== 2) {
                continue;
            }
            $propriedade = strtolower(trim($partes[0]));
            $valor = trim($partes[1]);
            // Nada de url(), expression(), barra invertida ou aspas: só cores, medidas e palavras.
            if (!in_array($propriedade, self::ESTILOS, true) || preg_match('/^[#a-zA-Z0-9.,%\s()\-]+$/', $valor) !== 1 || preg_match('/url|expression/i', $valor) === 1) {
                continue;
            }
            $aceitos[] = $propriedade . ': ' . $valor;
        }
        return $aceitos === array() ? null : implode('; ', $aceitos);
    }
}
