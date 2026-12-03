<?php

namespace Fx\Framework\Html;

/**
 * Todo o JavaScript que o fx põe na página do ERP. O ERP roda jQuery 1.6.2: sem .on() (bind/delegate),
 * janelas por abrirJanela/divRefresh do sistema.js, e nada de dialog() solto.
 */
final class Script
{
    /** Filtrar e limpar recarregam a própria janela com a query nova; "Mais filtros" abre e fecha os ocultos. */
    public const FILTRO = <<<'HTML'
<script>
if (window.jQuery) {
  jQuery(function () {
    jQuery('.gridFiltro .ocultarExibirFiltros').last().bind('click', function () {
      var botao = jQuery(this);
      var abrir = botao.hasClass('ui-icon-plusthick');
      botao.closest('.gridFiltro').find('.filtroOculto').css('display', abrir ? 'inline' : 'none');
      botao.toggleClass('ui-icon-plusthick', !abrir).toggleClass('ui-icon-minusthick', abrir);
      return false;
    });
    jQuery('.gridFiltro form').last().bind('submit', function (evento) {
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

    /** A página vai com o filtro da própria janela. */
    public const PAGINA = <<<'HTML'
<script>
if (window.jQuery) {
  jQuery(function () {
    jQuery('.fx-pagina').last().delegate('button', 'click', function () {
      var pagina = jQuery(this).attr('data-pagina') || '1';
      var form = jQuery(this).closest('.ui-dialog-content').find('.gridFiltro form').first();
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

    /** Gravar envia por XMLHttpRequest (com arquivo) e põe a resposta na própria janela. */
    public const ENVIO = <<<'HTML'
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

    /** Fecha a janela onde a resposta foi posta. */
    public const FECHAR = '<span class="fx-fechar"></span><script>jQuery(\'.fx-fechar\').last().closest(\'.ui-dialog-content\').dialog(\'close\');</script>';

    public static function atualizar(string $divId): string
    {
        return '<script>divRefresh(\'' . htmlspecialchars($divId, ENT_QUOTES, 'UTF-8') . '\', true);</script>';
    }

    /**
     * abrirJanela com a janela atual como pai, para a gravação atualizar a grade. A raiz é a da janela atual,
     * como no botoes.php do legado: sem ela o close do sistema.js não tira o véu do pai nem esquece a janela.
     */
    public static function abrirJanela(string $evento, string $titulo, string $rota, string $parametros, array $tamanho): string
    {
        $medida = '[' . (int) ($tamanho[0] ?? 0) . ',' . (int) ($tamanho[1] ?? 0) . ']';
        return 'abrirJanela(' . $evento . ", jQuery(this).closest('.ui-dialog-content').data('janelaIdRoot') || divIdRootAberto(), "
            . "jQuery(this).closest('.ui-dialog-content').attr('id') || '', unique(), '', "
            . $titulo . ", '" . self::js($rota) . "', " . $parametros . ', ' . $medida . ');';
    }

    /** O clique na linha abre a edição com o id da linha. */
    public static function cliqueNaLinha(string $chamada): string
    {
        return '<script>if (window.jQuery) { jQuery(function () { jQuery(".divToScroll > table.grid").last().delegate("tbody tr", "click", function (data) { var id = String(this.id).split("-").pop(); '
            . $chamada . ' }); }); }</script>';
    }

    /** Texto seguro dentro de aspas simples do JavaScript. */
    public static function js(string $valor): string
    {
        return str_replace(array('\\', "'", '<'), array('\\\\', "\\'", '\\x3C'), $valor);
    }
}
