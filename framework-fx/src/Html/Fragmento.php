<?php

namespace Fx\Framework\Html;

use Fx\Framework\Definicao;
use Fx\Framework\Grade\Celula;
use Fx\Framework\Pedido;
use Fx\Framework\Resposta;

final class Fragmento
{
    public static function grade(Definicao $definicao, Resposta $resposta, Pedido $pedido): string
    {
        $incluir = '';
        $clique = '';
        $resto = array();
        foreach ($resposta->comandos as $comando) {
            if (!is_array($comando)) {
                continue;
            }
            $acao = (string) ($comando['acao'] ?? '');
            $quando = (string) ($comando['quando'] ?? '');
            if ($acao === 'abrir' && $quando === 'incluir') {
                $incluir .= self::abrir($comando, false);
                continue;
            }
            if ($acao === 'abrir' && $quando === 'clique') {
                $clique .= self::abrir($comando, true);
                continue;
            }
            $resto[] = $comando;
        }
        $html = '';
        if (isset($resposta->erros['sql']) && $resposta->erros['sql'] !== '') {
            $html .= '<p class="erro">' . htmlspecialchars((string) $resposta->erros['sql'], ENT_QUOTES, 'UTF-8') . '</p>';
        }
        $html .= self::filtro($definicao, $pedido);
        $html .= '<div class="buttonsBottomTop">' . $incluir . '</div>';
        $html .= self::tabela($definicao, $resposta, $pedido);
        $html .= $clique;
        if ($resposta->total !== null) {
            $html .= '<span class="total">Registros: ' . $resposta->total . '</span>';
        }
        $html .= self::paginas($resposta, $pedido);
        $html .= self::comandos($resto, $pedido);
        return $html;
    }

    public static function formulario(Resposta $resposta, Pedido $pedido, bool $edicao = false): string
    {
        if ($edicao) {
            return self::edicao($resposta, $pedido);
        }
        return self::comandos($resposta->comandos, $pedido);
    }

    public static function comandos(array $comandos, Pedido $pedido): string
    {
        $html = '';
        foreach ($comandos as $comando) {
            if (!is_array($comando)) {
                continue;
            }
            $acao = (string) ($comando['acao'] ?? '');
            if ($acao === 'abrir' && ($comando['quando'] ?? '') === 'incluir') {
                $html .= self::abrir($comando, false);
            }
            if ($acao === 'abrir' && ($comando['quando'] ?? '') === 'clique') {
                $html .= self::abrir($comando, true);
            }
            if ($acao === 'fechar') {
                // Fecha a janela onde a resposta foi posta (o ERP não tem dialog() solto).
                $html .= '<span class="fx-fechar"></span><script>jQuery(\'.fx-fechar\').last().closest(\'.ui-dialog-content\').dialog(\'close\');</script>';
            }
            if ($acao === 'atualizar') {
                $alvo = htmlspecialchars($pedido->divId !== '' ? $pedido->divId : 'pai', ENT_QUOTES, 'UTF-8');
                $html .= '<script>divRefresh(\'' . $alvo . '\', true);</script>';
            }
            if ($acao === 'abas') {
                $html .= '<nav class="abas">';
                foreach ($comando['filhas'] ?? array() as $filha) {
                    if (!is_array($filha)) {
                        continue;
                    }
                    $rota = htmlspecialchars((string) ($filha['rota'] ?? ''), ENT_QUOTES, 'UTF-8');
                    $titulo = htmlspecialchars((string) ($filha['titulo'] ?? ''), ENT_QUOTES, 'UTF-8');
                    $html .= '<a href="' . $rota . '">' . $titulo . '</a>';
                }
                $html .= '</nav>';
            }
        }
        return $html;
    }

    private static function filtro(Definicao $definicao, Pedido $pedido): string
    {
        if ($definicao->filtros === array()) {
            return '';
        }
        $acao = $pedido->rota !== '' && str_starts_with($pedido->rota, '/')
            ? $pedido->rota
            : '/fx/cad/cad007/';
        $html = '<form class="gridFiltro ui-corner-all" method="get" action="'
            . htmlspecialchars($acao, ENT_QUOTES, 'UTF-8') . '">';
        foreach ($definicao->filtros as $campo => $filtro) {
            if (!is_array($filtro)) {
                continue;
            }
            $nome = (string) $campo;
            $titulo = htmlspecialchars((string) ($filtro['titulo'] ?? $nome), ENT_QUOTES, 'UTF-8');
            $tipo = strtolower((string) ($filtro['tipo'] ?? 'texto'));
            $html .= '<label>' . $titulo . ' ';
            if ($tipo === 'select' && is_array($filtro['select'] ?? null)) {
                $valor = $pedido->filtro[$nome] ?? '';
                $html .= self::campoSelect($nome, is_array($valor) ? '' : (string) $valor, $filtro['select']);
            } elseif ($tipo === 'data') {
                $valor = $pedido->filtro[$nome] ?? array();
                $de = is_array($valor) ? (string) ($valor[0] ?? '') : '';
                $ate = is_array($valor) ? (string) ($valor[1] ?? '') : '';
                $html .= self::campoTexto($nome . '[0]', $de);
                $html .= ' até ';
                $html .= self::campoTexto($nome . '[1]', $ate);
            } else {
                $valor = $pedido->filtro[$nome] ?? '';
                $html .= self::campoTexto($nome, is_array($valor) ? '' : (string) $valor);
            }
            $html .= '</label>';
        }
        $html .= '<button type="submit">Filtrar</button>';
        $html .= '<button type="button" class="limparFiltro">Limpar</button>';
        $html .= '</form>';
        $html .= <<<'HTML'
<script>
if (window.jQuery) {
  jQuery(function () {
    jQuery('.gridFiltro').last().bind('submit', function (evento) {
      evento.preventDefault();
      var form = this;
      var painel = jQuery(form).closest('.ui-dialog-content');
      var consulta = jQuery(form).serialize();
      var destino = form.getAttribute('action') || '';
      if (consulta) {
        destino += (destino.indexOf('?') >= 0 ? '&' : '?') + consulta;
      }
      if (painel.length && painel.attr('id')) {
        painel.data('janelaHref', destino);
        divRefresh(painel.attr('id'), true);
        return;
      }
      window.location = destino;
    });
    jQuery('.limparFiltro').last().bind('click', function () {
      var form = jQuery(this).closest('form');
      var destino = form.attr('action') || '';
      destino += (destino.indexOf('?') >= 0 ? '&' : '?') + 'limpar=1';
      var painel = form.closest('.ui-dialog-content');
      if (painel.length && painel.attr('id')) {
        painel.data('janelaHref', destino);
        divRefresh(painel.attr('id'), true);
        return;
      }
      window.location = destino;
    });
  });
}
</script>
HTML;
        return $html;
    }

    private static function tabela(Definicao $definicao, Resposta $resposta, Pedido $pedido): string
    {
        $html = '<div class="divToScroll"><table class="grid"><thead><tr>';
        foreach ($resposta->colunas as $coluna) {
            if (!is_array($coluna)) {
                continue;
            }
            $titulo = htmlspecialchars((string) ($coluna['colunaTitulo'] ?? ''), ENT_QUOTES, 'UTF-8');
            $html .= '<th class="ui-widget-header ui-corner-all">' . $titulo . '</th>';
        }
        $html .= '</tr></thead><tbody>';
        foreach ($resposta->linhas as $linha) {
            if (!is_array($linha)) {
                continue;
            }
            $id = self::idLinha($definicao, $linha);
            $attr = $id !== '' ? ' id="' . htmlspecialchars($id, ENT_QUOTES, 'UTF-8') . '"' : '';
            foreach ($definicao->classeLinha as $coluna => $classes) {
                $classe = is_array($classes) ? ($classes[(string) ($linha[$coluna] ?? '')] ?? '') : '';
                if ($classe !== '') {
                    $attr .= ' class="' . htmlspecialchars((string) $classe, ENT_QUOTES, 'UTF-8') . '"';
                    break;
                }
            }
            $html .= '<tr' . $attr . '>';
            $livres = Celula::html($definicao, $linha, $pedido->divId);
            foreach ($resposta->colunas as $coluna) {
                if (!is_array($coluna)) {
                    continue;
                }
                $html .= '<td>' . self::celula($coluna, $linha, $livres) . '</td>';
            }
            $html .= '</tr>';
        }
        $html .= '</tbody></table></div>';
        return $html;
    }

    private static function celula(array $coluna, array $linha, array $livres): string
    {
        $tipo = (string) ($coluna['colunaTipo'] ?? '');
        $callback = (string) ($coluna['callback'] ?? '');
        if ($tipo === 'livre' && $callback !== '' && isset($livres[$callback])) {
            return (string) $livres[$callback];
        }
        return htmlspecialchars(self::texto($coluna, $linha), ENT_QUOTES, 'UTF-8');
    }

    private static function texto(array $coluna, array $linha): string
    {
        $valor = trim((string) ($coluna['colunaValor'] ?? ''));
        $chaves = array();
        if ($valor !== '') {
            $chaves[] = $valor;
        }
        if (preg_match('/\bas\s+(`?)([A-Za-z_][A-Za-z0-9_]*)\1\s*$/i', $valor, $encaixe)) {
            $chaves[] = $encaixe[2];
        }
        foreach ($chaves as $chave) {
            if (array_key_exists($chave, $linha)) {
                return self::data((string) $linha[$chave]);
            }
        }
        return '';
    }

    private static function data(string $valor): string
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $valor, $encaixe)) {
            return $encaixe[3] . '/' . $encaixe[2] . '/' . $encaixe[1];
        }
        return $valor;
    }

    private static function idLinha(Definicao $definicao, array $linha): string
    {
        foreach ($definicao->colunas as $coluna) {
            if (!is_array($coluna) || empty($coluna['chavePrimaria'])) {
                continue;
            }
            $chave = (string) ($coluna['colunaValor'] ?? '');
            if ($chave !== '' && isset($linha[$chave]) && (string) $linha[$chave] !== '') {
                return $chave . '-' . (string) $linha[$chave];
            }
        }
        return '';
    }

    private static function paginas(Resposta $resposta, Pedido $pedido): string
    {
        if ($pedido->tamanho < 1 || $resposta->total === null) {
            return '';
        }
        $pagina = max(1, $pedido->pagina);
        $ultima = max(1, (int) ceil($resposta->total / $pedido->tamanho));
        $html = '<nav class="fx-pagina">';
        if ($pagina > 1) {
            $html .= '<button type="button" data-pagina="' . ($pagina - 1) . '">Anterior</button>';
        }
        $html .= '<span>Página ' . $pagina . '</span>';
        if ($pagina < $ultima) {
            $html .= '<button type="button" data-pagina="' . ($pagina + 1) . '">Próxima</button>';
        }
        $html .= '</nav>';
        $html .= <<<'HTML'
<script>
if (window.jQuery) {
  jQuery(function () {
    jQuery('.fx-pagina').last().delegate('button', 'click', function () {
      var pagina = jQuery(this).attr('data-pagina') || '1';
      var form = jQuery(this).closest('.ui-dialog-content').find('.gridFiltro').first();
      var destino = form.length ? (form.attr('action') || '') : window.location.pathname;
      var consulta = form.length ? form.serialize() : '';
      var partes = [];
      if (consulta) {
        partes.push(consulta);
      }
      partes.push('pagina=' + encodeURIComponent(pagina));
      destino += (destino.indexOf('?') >= 0 ? '&' : '?') + partes.join('&');
      var painel = jQuery(this).closest('.ui-dialog-content');
      if (painel.length && painel.attr('id')) {
        painel.data('janelaHref', destino);
        divRefresh(painel.attr('id'), true);
        return;
      }
      window.location = destino;
    });
  });
}
</script>
HTML;
        return $html;
    }

    private static function campoSelect(string $nome, string $valor, array $opcoes, string $atributos = ''): string
    {
        $html = '<select name="' . htmlspecialchars($nome, ENT_QUOTES, 'UTF-8') . '"' . $atributos . '>';
        foreach ($opcoes as $opcao) {
            if (!is_array($opcao)) {
                continue;
            }
            $valorOpcao = (string) ($opcao['value'] ?? '');
            $tituloOpcao = (string) ($opcao['title'] ?? $valorOpcao);
            $escolhido = $valor === $valorOpcao ? ' selected' : '';
            $html .= '<option value="' . htmlspecialchars($valorOpcao, ENT_QUOTES, 'UTF-8') . '"' . $escolhido . '>'
                . htmlspecialchars($tituloOpcao, ENT_QUOTES, 'UTF-8') . '</option>';
        }
        return $html . '</select>';
    }

    private static function campoTexto(string $nome, string $valor): string
    {
        return '<input type="text" name="' . htmlspecialchars($nome, ENT_QUOTES, 'UTF-8')
            . '" value="' . htmlspecialchars($valor, ENT_QUOTES, 'UTF-8') . '">';
    }

    private static function edicao(Resposta $resposta, Pedido $pedido): string
    {
        $acao = $pedido->rota !== '' && str_starts_with($pedido->rota, '/')
            ? $pedido->rota
            : '/fx/cad/cad007/form/';
        if ($pedido->acaoId !== null && $pedido->acaoId !== '') {
            $acao .= (str_contains($acao, '?') ? '&' : '?') . 'acaoId=' . rawurlencode($pedido->acaoId);
        }
        $html = '<form class="fx-form" method="post" enctype="multipart/form-data" action="'
            . htmlspecialchars($acao, ENT_QUOTES, 'UTF-8') . '">';
        $html .= '<input type="hidden" name="gravar" value="1">';
        // A gravação devolve o divIdParent para atualizar a grade que abriu a janela.
        if ($pedido->divId !== '') {
            $html .= '<input type="hidden" name="divIdParent" value="'
                . htmlspecialchars($pedido->divId, ENT_QUOTES, 'UTF-8') . '">';
        }
        if ($pedido->acaoId !== null && $pedido->acaoId !== '') {
            $html .= '<input type="hidden" name="acaoId" value="'
                . htmlspecialchars($pedido->acaoId, ENT_QUOTES, 'UTF-8') . '">';
        }
        foreach ($resposta->erros as $mensagem) {
            $html .= '<p class="erro">' . htmlspecialchars((string) $mensagem, ENT_QUOTES, 'UTF-8') . '</p>';
        }
        foreach ($resposta->colunas as $campo) {
            if (!is_array($campo)) {
                continue;
            }
            $id = (string) ($campo['id'] ?? '');
            if ($id === '') {
                continue;
            }
            $tipo = (string) ($campo['type'] ?? 'text');
            $bruto = $pedido->campos[$id] ?? '';
            $texto = is_array($bruto) ? '' : (string) $bruto;
            $nome = htmlspecialchars($id, ENT_QUOTES, 'UTF-8');
            $seguro = htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
            if ($tipo === 'hidden') {
                $html .= '<input type="hidden" name="' . $nome . '" value="' . $seguro . '">';
                continue;
            }
            if ($tipo === 'button' || $tipo === 'submit' || $tipo === 'titulo') {
                continue;
            }
            $rotulo = htmlspecialchars((string) ($campo['label'] ?? $id), ENT_QUOTES, 'UTF-8');
            // O servidor também não grava estes campos (Formulario\Gravacao::bloqueado).
            $bloqueio = !empty($campo['disabled']) ? ' disabled' : (!empty($campo['readonly']) ? ' readonly' : '');
            $html .= '<label>' . $rotulo;
            if ($tipo === 'file') {
                $html .= ' <input type="file" name="' . $nome . '"' . $bloqueio . '>';
            } elseif ($tipo === 'select' && is_array($campo['select'] ?? null)) {
                $html .= ' ' . self::campoSelect($id, $texto, $campo['select'], $bloqueio);
            } elseif ($tipo === 'textarea') {
                $html .= ' <textarea name="' . $nome . '"' . $bloqueio . '>' . $seguro . '</textarea>';
            } else {
                $html .= ' <input type="text" name="' . $nome . '" value="' . $seguro . '"' . $bloqueio . '>';
            }
            $html .= '</label>';
        }
        $html .= '<div class="buttonsBottomTop"><button type="submit">Gravar</button></div></form>';
        // O ERP roda jQuery 1.6.2: sem .on() (bind/delegate), e o envio com arquivo vai por XMLHttpRequest.
        $html .= <<<'HTML'
<script>
if (window.jQuery) {
  jQuery(function () {
    jQuery('form.fx-form').last().bind('submit', function (evento) {
      evento.preventDefault();
      var form = this;
      var painel = jQuery(form).closest('.ui-dialog-content');
      var pedido = new XMLHttpRequest();
      pedido.open('POST', form.action);
      pedido.onload = function () {
        var corpo = pedido.responseText;
        if (painel.length) {
          painel.html(corpo);
          if (window.reloadUI) {
            reloadUI(painel.attr('id'));
          }
          return;
        }
        document.open();
        document.write(corpo);
        document.close();
      };
      pedido.send(new FormData(form));
    });
  });
}
</script>
HTML;
        return $html;
    }

    private static function abrir(array $comando, bool $comId): string
    {
        $rota = self::js((string) ($comando['rota'] ?? ''));
        $titulo = self::js((string) ($comando['titulo'] ?? ''));
        $tamanho = $comando['tamanho'] ?? array(0, 0);
        $medida = '[' . (int) ($tamanho[0] ?? 0) . ',' . (int) ($tamanho[1] ?? 0) . ']';
        $quando = htmlspecialchars((string) ($comando['quando'] ?? ''), ENT_QUOTES, 'UTF-8');
        if ($comId) {
            $chamada = "abrirJanela(data, '', jQuery(this).closest('.ui-dialog-content').attr('id') || '', unique(), '', '" . $titulo . " - ID: ' + id, '" . $rota
                . "', '&acaoId=' + encodeURIComponent(id), " . $medida . ');';
            return '<script>if (window.jQuery) { jQuery(function () { jQuery(".divToScroll > table.grid").last().delegate("tbody tr", "click", function (data) { var id = String(this.id).split("-").pop(); '
                . $chamada . ' }); }); }</script>';
        }
        $script = "abrirJanela(event, '', jQuery(this).closest('.ui-dialog-content').attr('id') || '', unique(), '', '" . $titulo . "', '" . $rota . "', '', " . $medida . ');';
        $rotulo = ($comando['quando'] ?? '') === 'incluir' ? 'Incluir' : (string) ($comando['titulo'] ?? '');
        return '<button type="button" data-quando="' . $quando . '" onclick="'
            . htmlspecialchars($script, ENT_QUOTES, 'UTF-8') . '">'
            . htmlspecialchars($rotulo, ENT_QUOTES, 'UTF-8') . '</button>';
    }

    private static function js(string $valor): string
    {
        return str_replace(array('\\', "'", '<'), array('\\\\', "\\'", '\\x3C'), $valor);
    }
}
