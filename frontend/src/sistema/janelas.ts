// @ts-nocheck
// Janelas do desktop: abrir, empilhar, fechar, medir e os botões da barra de título.

function fixDesktopSize() {
  if ($("#desktop").css("top") != "0px" && $("#desktop").css("top") != "auto") {
    oneWindow = false;
  }
  var _0x149886 = $("#desktop");
  _0x149886.css({
    width: "100%",
    height: "100%",
  });
  desktopHeight = _0x149886.height();
  desktopWidth = _0x149886.width();
  if (!oneWindow) {
    _0x149886.height(desktopHeight - (desktopUp + desktopDown));
    _0x149886.width(desktopWidth);
    desktopHeight = _0x149886.height();
  } else {
    desktopHeight = desktopHeight - 4;
    desktopWidth = desktopWidth - 17;
  }
}

/**
 * O primeiro argumento do abrirJanela: o evento do clique, do jQuery ou do navegador, ou
 * false. O abrirJanela só lê ctrlKey, currentTarget e target.
 */
type EventoDeAbrir = { ctrlKey?: boolean; currentTarget?: unknown; target?: unknown } | false;

/** "auto", "forcarAuto", "full" ou [largura, altura]. */
type TamanhoDeJanela = string | [largura: number, altura: number];

// Os tipos dos parâmetros saíram do corpo da função e das chamadas nas telas. Aqui dentro
// nada é conferido contra eles; quem chama de uma parte com checagem, é.
// Sem variaveis, tamanho, tamanhoMinimo, posicao e comMoldura valem "", "auto", false,
// "center" e true. Com Ctrl no evento, a tela abre em outra janela do navegador.
function abrirJanela(
  evento: EventoDeAbrir,
  raiz: string,
  pai: string | false | undefined,
  id: string,
  tituloDoBotao: string,
  tituloDaJanela: string,
  url: string,
  variaveis?: string,
  tamanho?: TamanhoDeJanela,
  tamanhoMinimo?: [largura: number, altura: number] | false,
  posicao?: string,
  comMoldura?: boolean,
) {
  if (
    tamanho != "forcarAuto" &&
    isset(g.tamanhosJanelas) &&
    isset(g.tamanhosJanelas[url])
  ) {
    if (typeof tamanho === "string") {
      tamanhoMinimo = [600, 400];
    } else {
      tamanhoMinimo = tamanho;
    }
    tamanho = g.tamanhosJanelas[url];
  }
  if (tamanho == "forcarAuto") {
    tamanho = "auto";
  }
  if (evento.ctrlKey) {
    nova_janela(
      url + "?oneWindow=true" + variaveis,
      0,
      0,
      1010,
      550,
      "no",
      "no",
      "no",
      "no",
      "yes",
      "yes",
      0,
    );
    return false;
  }
  fixDesktopSize();
  var variaveis = typeof variaveis == "undefined" ? "" : variaveis,
    tamanho = typeof tamanho == "undefined" ? "auto" : tamanho,
    tamanhoMinimo = typeof tamanhoMinimo == "undefined" ? false : tamanhoMinimo,
    pai = typeof pai == "undefined" ? "" : pai,
    posicao = typeof posicao == "undefined" ? "center" : posicao,
    comMoldura = typeof comMoldura == "undefined" ? true : comMoldura;
  if (!isset(windows[raiz])) {
    windows[raiz] = {};
  }
  if (isempty(windows[raiz])) {
  } else {
    var _0x1b31c7 = false,
      _0x31e818 = false,
      _0x3d211e = false;
    for (var _0x337aba in windows) {
      if (raiz == _0x337aba && !isempty(windows[_0x337aba])) {
        _0x31e818 = _0x337aba;
        for (var _0x247084 in windows[raiz]) {
          _0x3d211e = _0x247084;
          if (_0x247084 == id) {
            _0x1b31c7 = true;
          }
        }
      }
    }
    if (_0x1b31c7) {
      daBarra("toolbar-btn-", _0x31e818).trigger("click");
      return false;
    } else {
    }
    refreshBtns();
  }
  janelasDesativar();
  windows[raiz][id] = {
    open: true,
    active: true,
    tituloBtn: tituloDoBotao,
  };
  refreshBtns();
  setTimeout(function () {
    var _0x3dd7e6,
      _0x596949 = $(evento.currentTarget);
    if (!(_0x596949 && _0x596949.get(0) && _0x596949.get(0).nodeName && _0x596949.is("tr"))) {
      _0x596949 = $(evento.target);
    }
    if (
      variaveis.indexOf("naoAtualizarLinha") === -1 &&
      _0x596949 &&
      _0x596949.get(0) &&
      _0x596949.get(0).nodeName &&
      _0x596949.is("tr") &&
      _0x596949.closest("table").hasClass("grid")
    ) {
      _0x3dd7e6 = function () {
        divRefresh(pai, true, false, false, _0x596949.attr("id"), false);
      };
    }
    novoDialog(
      raiz,
      id,
      tituloDoBotao,
      tituloDaJanela,
      tamanho,
      tamanhoMinimo,
      posicao,
      comMoldura,
      url,
      _0x3dd7e6,
    );
    var _0x495400 = $("#" + pai).data("divIdChain");
    $("#" + id).data({
      janelaIdRoot: raiz,
      janelaIdParent: pai,
      janelaIdParentChain: _0x495400,
      janelaId: id,
      janelaHref: url,
      janelaVars: variaveis,
      janelaTituloBtn: tituloDoBotao,
      janelaTituloWin: tituloDaJanela,
      janelaPermissao: abrirJanelaPermissao,
    });
    if (!isempty(url)) {
      $("#" + id).showLoading();
      var _0xe17355 = $.ajax({
        url: url,
        dataType: "html",
        data:
          "ajax=true&divId=" +
          encodeURIComponent(id) +
          "&divIdParent=" +
          encodeURIComponent(pai) +
          "&divIdParentChain=" +
          encodeURIComponent(_0x495400) +
          "&divIdRoot=" +
          encodeURIComponent(raiz) +
          variaveis,
        type: "post",
        success: function (_0x4e9a04) {
          $("#" + id).hideLoading();
          $("#" + id).html(_0x4e9a04);
          reloadUI(id);
        },
      });
      if (typeof requisicoesAjax["{$value[0]}"] == "undefined") {
        requisicoesAjax[id] = [];
      }
      requisicoesAjax[id].push(_0xe17355);
    }
  }, 100);
  return true;
}

function novoDialog(
  _0x42b7f0,
  _0x40e4cd,
  _0xb41011,
  _0x5ace38,
  _0x5da3bc,
  _0x2cdc7b,
  _0x484a51,
  _0x27897c,
  _0x4bc5ba,
  _0x558951,
) {
  var _0x5da3bc = typeof _0x5da3bc == "undefined" ? "auto" : _0x5da3bc,
    _0x2cdc7b = typeof _0x2cdc7b == "undefined" || isempty(_0x2cdc7b) ? false : _0x2cdc7b,
    _0x484a51 = typeof _0x484a51 == "undefined" ? "center" : _0x484a51,
    _0x27897c = typeof _0x27897c == "undefined" ? true : _0x27897c,
    _0x4bc5ba = typeof _0x4bc5ba == "undefined" ? true : _0x4bc5ba;
  if ($("#" + _0x40e4cd).size() != 0) return false;
  if (_0x5da3bc == "auto" && _0x484a51 == "center") {
    if ($(".ui-dialog").size() == 0) {
      _0x5da3bc = "full";
      _0x484a51 = "topleft";
      _0x27897c = false;
    }
  }
  $("<div>")
    .attr({
      id: _0x40e4cd,
      title: _0x5ace38,
    })
    .css({
      display: "none",
      position: "relative",
    })
    .appendTo("#desktop");
  var _0x4452bf = $("#" + _0x40e4cd),
    _0x3ab516 = Math.floor(desktopWidth - 36),
    _0x4a1255 = Math.floor(desktopHeight - 36);
  if (typeof _0x5da3bc == "object") {
    _0x3ab516 = _0x5da3bc[0];
    _0x4a1255 = _0x5da3bc[1];
  }
  if (_0x5da3bc == "full" || oneWindow) {
    if (_0x27897c) {
      _0x3ab516 = desktopWidth - (desktopLeft + desktopRight) - dialogBorder * 4 + 2;
      _0x4a1255 = desktopHeight - 5;
    } else {
      _0x3ab516 = desktopWidth - (desktopLeft + desktopRight) - dialogBorder * 4;
      _0x4a1255 = desktopHeight - 12;
    }
    _0x293527 = [desktopLeft, desktopUpFull];
  } else {
    if (_0x484a51 == "topleft") var _0x293527 = [desktopLeft, desktopUp];
    else {
      if (_0x484a51 == "center")
        var _0x293527 = {
          my: "center",
          at: "center",
          of: $("#desktop"),
        };
      else {
        if (_0x484a51 == "auto")
          var _0x293527 = [
            mt_rand(desktopLeft, desktopWidth - _0x3ab516 - desktopRight),
            mt_rand(desktopUp, desktopHeight - _0x4a1255 - dialogBorder * 6 + desktopUp),
          ];
      }
    }
  }
  if (typeof _0x2cdc7b == "object")
    var _0x58aa6b = _0x2cdc7b[0],
      _0x1f94de = _0x2cdc7b[1];
  else
    var _0x58aa6b = _0x3ab516,
      _0x1f94de = _0x4a1255;
  _0x4452bf.data("minWidth", _0x58aa6b);
  _0x4452bf.data("minHeight", _0x1f94de);
  if (_0x5da3bc == "auto") {
    _0x4452bf.data("forceFull", true);
  }
  var _0x4c2b46 = false,
    _0x1f62c5 = true;
  if (_0x42b7f0 == "telaLogin") {
    _0x4c2b46 = true;
    _0x1f62c5 = false;
  }
  _0x4452bf.dialog({
    modal: _0x4c2b46,
    width: _0x3ab516,
    minWidth: 100,
    height: _0x4a1255,
    minHeight: 100,
    position: _0x293527,
    autoOpen: true,
    closeOnEscape: _0x1f62c5,
    dragStart: function (_0x73bd4d, _0x24b59f) {
      $(".colunaAcoes").remove();
      $(".list-options-form").remove();
    },
    dragStop: function (_0x18b447, _0x5db594) {
      var _0x41c35e = $(this);
      if (_0x5db594.position.left < desktopLeft) {
        _0x41c35e.dialog("option", "position", [desktopLeft, _0x5db594.position.top]);
        _0x5db594.position.left = desktopLeft;
      }
      if (_0x5db594.position.top < desktopUp) {
        _0x41c35e.dialog("option", "position", [_0x5db594.position.left, desktopUp]);
        _0x5db594.position.top = desktopUp;
      }
      var _0x24e226 = desktopWidth - _0x41c35e.parent().outerWidth(),
        _0x4502e4 = desktopHeight - _0x41c35e.parent().outerHeight() + 3;
      if (_0x5db594.position.left > _0x24e226 - (desktopRight + desktopLeft)) {
        _0x41c35e.dialog("option", "position", [
          _0x24e226 - (desktopRight + desktopLeft),
          _0x5db594.position.top,
        ]);
        _0x5db594.position.left = _0x24e226 - (desktopRight + desktopLeft);
      }
      if (_0x5db594.position.top > _0x4502e4 + desktopUp - dialogBorder * 2) {
        _0x41c35e.dialog("option", "position", [
          _0x5db594.position.left,
          _0x4502e4 + desktopUp - dialogBorder * 2,
        ]);
        _0x5db594.position.top = _0x4502e4 + desktopUp - dialogBorder * 2;
      }
    },
    resizeStart: function (_0xf834ab, _0x298b04) {
      $(".colunaAcoes").remove();
      $(".list-options-form").remove();
    },
    resizeStop: function (_0x1c19ea, _0x456252) {
      var _0x385c8e = $(this);
      _0x385c8e.data(
        "originalHeight",
        getComputedStyle(_0x385c8e[0]).getPropertyValue("height").replace("px", ""),
      );
      _0x385c8e.data(
        "originalWidth",
        getComputedStyle(_0x385c8e[0]).getPropertyValue("width").replace("px", ""),
      );
      if (
        _0x456252.size.width >
        desktopWidth - _0x456252.position.left - (desktopLeft + desktopRight) - dialogBorder * 2
      ) {
        _0x385c8e.dialog(
          "option",
          "width",
          desktopWidth - _0x456252.position.left - (desktopLeft + desktopRight) - dialogBorder * 2,
        );
      }
      if (
        _0x456252.size.height >
        desktopHeight - _0x456252.position.top + desktopUp - dialogBorder * 6
      ) {
        _0x385c8e.dialog(
          "option",
          "height",
          desktopHeight - _0x456252.position.top + desktopUp - dialogBorder * 6,
        );
      }
      _0x385c8e.find(".content:visible").each(function (_0x2319bd, _0x13b69e) {
        corrigeConteudo($(this).attr("id"));
        corrigeGrid($(this).attr("id"));
      });
      g.tamanhosJanelas[_0x385c8e.data("janelaHref")] = [
        _0x385c8e.dialog("option", "width"),
        _0x385c8e.dialog("option", "height"),
      ];
      $.ajax({
        url: "/sistema/funcoes/tamanhosJanelas/salvar/",
        dataType: "html",
        data: "ajax=true&json=" + encodeURIComponent(JSON.stringify(g.tamanhosJanelas)),
        type: "post",
      });
    },
    beforeClose: function (_0x371f91, _0x5ae4c5) {
      if (_0x371f91.keyCode == 27) {
        if (
          $(":focus").hasClass("input-editar-campo") ||
          ($(":focus").is("select") && $(":focus").closest("tr.linhaSelecionada").size() > 0)
        )
          return false;
        var _0x22fb15 = $(this),
          _0x166a09 = $(this).data("janelaHref");
        if (isset(g.janelasIgnorarESC[_0x166a09]) && g.janelasIgnorarESC[_0x166a09] == 1) {
          var _0x299033 = {
            Sim: function () {
              $(this).dialog("destroy").remove();
              _0x22fb15.closest(".ui-dialog-content").dialog("close");
            },
            Não: function () {
              $(this).dialog("destroy").remove();
              var _0x1fcf20 = false;
              _0x22fb15.find("label:visible").each(function () {
                if (_0x1fcf20) return false;
                var _0x172866 = $(this).find("input:visible,textarea:visible,select:visible");
                if (_0x172866.size() != 0) {
                  _0x1fcf20 = true;
                  if (_0x172866.closest(".ui-tabs-panel").data("divIdRoot") != "B.I.") {
                    if (!_0x172866.hasClass("campo_input_data")) {
                      _0x172866.focus();
                    }
                  }
                }
              });
            },
          };
          dialogConfirm("Atenção", "Deseja fechar esta janela? ", _0x299033);
          return false;
        }
      }
      $(".loading-indicator").remove();
      $(".loading-indicator-overlay").remove();
      abortarRequisicoesAjax($(this));
      return true;
    },
    close: function (_0xd55cdb, _0xd1d2e9) {
      $(".colunaAcoes").remove();
      $(".list-options-form").remove();
      var _0x1af2e4 = $(this);
      $(".popover").remove();
      if (_0x1af2e4.data("janelaIdRoot")) {
        currentFocus = null;
        var _0x401b5b = _0x1af2e4.data("janelaIdRoot"),
          _0x7a45fd = _0x1af2e4.data("janelaId");
        _0x1af2e4.hide();
        setTimeout(function () {
          if (!closeLastBtn) {
            janelasDesativar();
          }
          windows[_0x401b5b][_0x7a45fd].remove = true;
          refreshBtns();
        }, 100);
        setTimeout(function () {
          _0x1af2e4.remove();
          var _0x51e84d = $(".ui-dialog:visible:last > .ui-dialog-content"),
            _0x56bfee = _0x51e84d.data("janelaId");
          if (typeof _0x56bfee != "undefined") {
            var _0x23e081 = _0x51e84d.data("janelaIdRoot");
            $("#w-overlay-" + _0x56bfee).css({
              "z-index": $("#" + _0x56bfee)
                .parent()
                .css("z-index"),
            });
            janelasDesativar();
            for (var _0x56bfee in windows[_0x23e081]) {
              windows[_0x23e081][_0x56bfee].open = true;
            }
            windows[_0x23e081][_0x56bfee].active = true;
            if (_0x51e84d.hasClass("toolbar-btn-active")) {
              janelasAtivarUltima();
            }
            refreshBtns();
            refreshWins();
            janelasHistorico(_0x56bfee);
          }
        }, 200);
        if (!isempty(_0x1af2e4.data("janelaIdParent"))) {
          $(
            "#w-overlay-" +
              $("#" + _0x1af2e4.data("janelaIdParent"))
                .closest(".ui-dialog-content")
                .attr("id"),
          ).remove();
          var _0x5e941b = false;
          if (
            $("#" + _0x1af2e4.data("janelaIdParent"))
              .find(".grid:visible:last .linhaSelecionada")
              .size() == 0
          ) {
            $("#" + _0x1af2e4.data("janelaIdParent"))
              .find("label:visible")
              .each(function () {
                if (_0x5e941b) return false;
                var _0x50a07e = $(this).find(
                  "input:visible:not([disabled]), textarea:visible:not([disabled])",
                );
                if (_0x50a07e.size() != 0) {
                  if (_0x50a07e.closest(".ui-tabs-panel").data("divIdRoot") != "B.I.") {
                    if (!_0x50a07e.hasClass("campo_input_data")) {
                      _0x5e941b = true;
                      _0x50a07e.focus();
                    }
                  }
                }
              });
          }
        }
      }
      if (typeof _0x558951 === "function") {
        _0x558951();
      }
    },
    focus: function (_0x5223d9, _0x48be1b) {
      var _0x2143cd = $(this);
      if (_0x2143cd.data("janelaIdRoot")) {
        var _0x8112f1 = _0x2143cd.data("janelaId"),
          _0x69b8 = _0x2143cd.data("janelaIdRoot");
        $("#w-overlay-" + _0x8112f1).css({
          "z-index": $("#" + _0x8112f1)
            .parent()
            .css("z-index"),
        });
        janelasDesativar();
        for (var _0x8112f1 in windows[_0x69b8]) {
          windows[_0x69b8][_0x8112f1].open = true;
        }
        windows[_0x69b8][_0x8112f1].active = true;
        if (_0x2143cd.hasClass("toolbar-btn-active")) {
          janelasAtivarUltima();
        }
        refreshBtns();
        refreshWins();
        janelasHistorico(_0x8112f1);
      }
    },
    open: function (_0x255b8e, _0x233d67) {
      refreshWins();
      if ($(this).closest(".ui-dialog").is($(".ui-dialog:first"))) return false;
      var _0x95bf2c = $(this).data("dialog").options,
        _0x265dc2 = _0x95bf2c.width,
        _0x230df3 = _0x95bf2c.height;
      if (_0x265dc2 > desktopWidth || _0x230df3 > desktopHeight) {
        _0x4452bf.data("janelaHref", _0x4bc5ba);
        maximizeDialog($(this).closest(".ui-dialog"), true);
      }
    },
  });
  if (oneWindow) {
    if (_0x4452bf.attr("id") == "oneWindow") {
      _0x4452bf.dialog("option", "draggable", false);
      _0x4452bf.dialog("option", "resizable", false);
      _0x4452bf.dialog("option", "closeOnEscape", false);
      _0x4452bf
        .parent()
        .css({
          border: "none",
          "box-shadow": "none",
        })
        .removeClass("ui-corner-all")
        .width(_0x4452bf.parent().width() + 20)
        .find(".ui-dialog-titlebar")
        .remove();
      _0x4452bf
        .css({
          "padding-top": "1px",
        })
        .height(_0x4452bf.height() + 33);
    }
  }
  if (!_0x27897c) {
    _0x4452bf.dialog("option", "draggable", false);
    _0x4452bf.dialog("option", "resizable", false);
    _0x4452bf.dialog("option", "closeOnEscape", false);
    _0x4452bf
      .parent()
      .addClass("noBorder")
      .removeClass("ui-corner-all")
      .width(_0x4452bf.parent().width() + 8 - spaceBtw * 2)
      .find(".ui-dialog-titlebar")
      .remove();
    var _0x4eb436 = parseInt($("body").css("font-size")),
      _0x4d4720 = 44;
    if (_0x4eb436 == 13) {
      _0x4d4720 = 49;
    }
    if (_0x4eb436 == 14) {
      _0x4d4720 = 51;
    }
    _0x4452bf.height(_0x4452bf.height() + _0x4d4720 - spaceBtw * 2);
    _0x4452bf.parent().css("padding", spaceBtw + "px");
  }
  if (_0x42b7f0 == "telaLogin") {
    _0x4452bf.dialog("option", "draggable", false);
    _0x4452bf.dialog("option", "resizable", false);
    _0x4452bf.parent().removeClass("ui-corner-all").find(".ui-dialog-titlebar a").remove();
  }
  janelasHistorico(_0x40e4cd);
  return true;
}

// O botão e o separador de uma raiz na barra. A raiz entra no id como veio do menu, e há
// raiz com ponto ("B.I."): como seletor, "#toolbar-btn-B.I." é erro de sintaxe do jQuery 1.8
// em diante, e a tela não abria. No 1.6.2 o seletor não dava erro e não achava nada.
function daBarra(prefixo: string, raiz: string) {
  return $(document.getElementById(prefixo + raiz));
}

function refreshBtns() {
  for (var _0x260d6f in windows) {
    var _0x186e58 = daBarra("toolbar-btn-", _0x260d6f);
    if (_0x186e58.size())
      for (var _0x57415c in windows[_0x260d6f]) {
        if (windows[_0x260d6f][_0x57415c].remove) {
          delete windows[_0x260d6f][_0x57415c];
          if (countObj(windows[_0x260d6f]) == 0) {
            _0x186e58.remove();
            daBarra("toolbar-sep-", _0x260d6f).remove();
            janelasAtivarUltima();
            refreshBtns();
          } else
            for (var _0x5dcf1a in windows[_0x260d6f]) {
              windows[_0x260d6f][_0x5dcf1a].active = true;
              janelasHistorico(_0x57415c);
              $("#" + _0x5dcf1a).dialog("moveToTop");
            }
          refreshWins();
        }
        if ($("#toolbar > .toolbar-btn").size() == 0) {
          $("#toolbar").hide();
          windowsHistory = [];
        }
      }
    else
      for (var _0x57415c in windows[_0x260d6f]) {
        var _0x42bee4 = $("<div>")
          .attr({
            id: "toolbar-btn-" + _0x260d6f,
          })
          .addClass("toolbar-btn")
          .hover(
            function () {
              var _0x5647a1 = $(this);
              _0x5647a1.addClass("toolbar-btn-hover");
              _0x5647a1.find(".toolbar-btn-text").addClass("toolbar-btn-text-hover");
            },
            function () {
              var _0x49dbe6 = $(this);
              _0x49dbe6.removeClass("toolbar-btn-hover");
              _0x49dbe6.find(".toolbar-btn-text").removeClass("toolbar-btn-text-hover");
            },
          )
          .bind("click", function (_0xff41f7) {
            var _0x255236 = $(this),
              _0x40da7a = _0x255236.attr("id").replace(/^toolbar\-btn\-/, ""),
              _0xac1d3d = false;
            for (var _0x1bffde in windows[_0x40da7a]) {
              if (_0x255236.hasClass("toolbar-btn-active")) {
                windows[_0x40da7a][_0x1bffde].open = false;
                windows[_0x40da7a][_0x1bffde].active = false;
                $("#" + _0x1bffde)
                  .parent()
                  .hide();
              } else {
                windows[_0x40da7a][_0x1bffde].open = true;
                windows[_0x40da7a][_0x1bffde].active = true;
                $("#" + _0x1bffde)
                  .parent()
                  .show();
                _0xac1d3d = _0x1bffde;
              }
            }
            if (_0xac1d3d) {
              $("#" + _0xac1d3d).dialog("moveToTop");
              janelasHistorico(_0x1bffde);
            }
            if (_0x255236.hasClass("toolbar-btn-active")) {
              janelasAtivarUltima();
            }
            refreshBtns();
            refreshWins();
          });
        $("<div>")
          .addClass("toolbar-btn-text")
          .text(windows[_0x260d6f][_0x57415c].tituloBtn)
          .appendTo(_0x42bee4);
        var _0x175a63 = $("<div>")
          .attr({
            id: "toolbar-sep-" + _0x260d6f,
          })
          .addClass("toolbar-sep");
        _0x42bee4.appendTo("#toolbar");
        _0x175a63.appendTo("#toolbar");
        var _0x186e58 = daBarra("toolbar-btn-", _0x260d6f);
        if ($("#toolbar > .toolbar-btn").size() == 1) {
          $("#toolbar").show();
          _0x186e58.addClass("ui-corner-tl");
        }
        break;
      }
    for (var _0x57415c in windows[_0x260d6f]) {
      if (windows[_0x260d6f][_0x57415c].remove) {
        delete windows[_0x260d6f][_0x57415c];
      }
      if (isset(windows[_0x260d6f][_0x57415c]) && windows[_0x260d6f][_0x57415c].active) {
        if (!_0x186e58.hasClass("toolbar-btn-active")) {
          _0x186e58.addClass("toolbar-btn-active");
        }
        if (!_0x186e58.find(".toolbar-btn-text").hasClass("toolbar-btn-text-active")) {
          _0x186e58.find(".toolbar-btn-text").addClass("toolbar-btn-text-active");
        }
      } else {
        _0x186e58.removeClass("toolbar-btn-active");
        _0x186e58.find(".toolbar-btn-text").removeClass("toolbar-btn-text-active");
      }
    }
  }
}

function refreshWins() {
  var _0x147f5e, _0x41be6e;
  for (var _0x11fef9 in windows) {
    for (var _0x24c6fe in windows[_0x11fef9]) {
      if (windows[_0x11fef9][_0x24c6fe].active) {
        _0x147f5e = _0x11fef9;
        _0x41be6e = _0x24c6fe;
      }
    }
  }
  for (var _0x11fef9 in windows) {
    var _0x32db70 = 0,
      _0x4a06f6 = 0;
    for (var _0x24c6fe in windows[_0x11fef9]) {
      _0x4a06f6++;
    }
    for (var _0x24c6fe in windows[_0x11fef9]) {
      var _0x111f23 = $("#w-overlay-" + _0x24c6fe),
        _0xc2afa3 = $("#" + _0x24c6fe),
        _0x55cb9a = $("#" + _0x24c6fe).parent();
      if (_0x24c6fe == _0x41be6e) {
        _0x111f23.remove();
        _0x55cb9a.css({
          opacity: "1",
        });
        _0x55cb9a.removeClass("ui-widget-content-gray");
        _0x55cb9a.find(".ui-dialog-titlebar").removeClass("ui-widget-header-gray");
      } else {
        if (_0x11fef9 == _0x147f5e) {
          if (!_0x111f23.size()) {
            var _0x2785d = _0x55cb9a.position();
            $("<div>")
              .css({
                position: "fixed",
                width: _0x55cb9a.outerWidth() + "px",
                height: _0x55cb9a.outerHeight() + "px",
                top: _0x2785d.top,
                left: _0x2785d.left,
                "z-index": _0x55cb9a.css("z-index"),
                background: "black",
                opacity: "0.35",
                "border-radius": _0x55cb9a.css("border-radius"),
              })
              .attr("id", "w-overlay-" + _0x24c6fe)
              .addClass("w-overlay ui-dialog-overlay")
              .bind("click", function (_0x54df2e) {
                var _0x446952 = $(this)
                    .attr("id")
                    .replace(/^w\-overlay\-/, ""),
                  _0x2270d3 = $("#" + _0x446952).data("janelaIdRoot");
                for (var _0x446952 in windows[_0x2270d3]) {
                }
                $("#" + _0x446952).dialog("moveToTop");
              })
              .appendTo("body");
          }
          _0x55cb9a.removeClass("ui-widget-content-gray");
          _0x55cb9a.find(".ui-dialog-titlebar").removeClass("ui-widget-header-gray");
        } else if (closeLastBtn) {
          _0x111f23.remove();
          _0xc2afa3.dialog("close");
        } else {
          _0x32db70++;
          if (_0x32db70 == _0x4a06f6) {
            _0x111f23.remove();
          }
          _0x55cb9a.css({
            opacity: "1",
          });
          _0x55cb9a.addClass("ui-widget-content-gray");
          _0x55cb9a.find(".ui-dialog-titlebar").addClass("ui-widget-header-gray");
        }
      }
    }
  }
  fixZindex();
}

function fixZindex() {
  var _0x31a49e = null,
    _0x273970 = null;
  for (var _0x4fc4b3 in windows) {
    for (var _0x4f5736 in windows[_0x4fc4b3]) {
      if (windows[_0x4fc4b3][_0x4f5736].active) {
        _0x31a49e = _0x4f5736;
        _0x273970 = _0x4fc4b3;
      }
    }
  }
  for (var _0x4fc4b3 in windows) {
    if (_0x4fc4b3 == _0x273970) continue;
    for (var _0x4f5736 in windows[_0x4fc4b3]) {
      zIndex++;
      $("#" + _0x4f5736)
        .parent()
        .css({
          "z-index": zIndex,
        });
      $("#w-overlay-" + _0x4f5736).css({
        "z-index": zIndex,
      });
    }
  }
  for (var _0x4f5736 in windows[_0x273970]) {
    zIndex++;
    $("#" + _0x4f5736)
      .parent()
      .css({
        "z-index": zIndex,
      });
    $("#w-overlay-" + _0x4f5736).css({
      "z-index": zIndex,
    });
  }
}

function janelasDesativar() {
  for (var _0x4130bf in windows) {
    for (var _0x3650cf in windows[_0x4130bf]) {
      windows[_0x4130bf][_0x3650cf].active = false;
    }
  }
}

function janelasHistorico(_0x37104e) {
  var _0x253586 = windowsHistory.length;
  if (_0x253586 == 0) {
    windowsHistory[_0x253586] = _0x37104e;
  } else if (windowsHistory[_0x253586 - 1] != _0x37104e) {
    windowsHistory[_0x253586] = _0x37104e;
  }
}

function janelasAtivarUltima() {
  if ($("#toolbar > .toolbar-btn").size() > 0) {
    var _0xf08995 = false;
    for (i = windowsHistory.length - 1; i >= 0; i--) {
      var _0x483c8a = windowsHistory[i];
      for (var _0x3ef026 in windows) {
        for (var _0x2fc2cb in windows[_0x3ef026]) {
          if (
            _0x2fc2cb == _0x483c8a &&
            !isset(windows[_0x3ef026][_0x2fc2cb].remove) &&
            windows[_0x3ef026][_0x2fc2cb].open
          ) {
            windows[_0x3ef026][_0x2fc2cb].active = true;
            _0xf08995 = true;
          }
        }
      }
      if (_0xf08995) break;
    }
  }
}

function fecharJanela(_0x1ce1dc) {
  if ($("#" + _0x1ce1dc).hasClass("ui-dialog-content")) {
    if (oneWindow) {
      if ($("#" + _0x1ce1dc).attr("id") != "oneWindow") {
        $("#" + _0x1ce1dc).dialog("close");
      }
    } else {
      $("#" + _0x1ce1dc).dialog("close");
    }
  } else if (oneWindow) {
    if (
      $("#" + _0x1ce1dc)
        .closest(".ui-dialog-content")
        .attr("id") != "oneWindow"
    ) {
      $("#" + _0x1ce1dc)
        .closest(".ui-dialog-content")
        .dialog("close");
    }
  } else {
    $("#" + _0x1ce1dc)
      .closest(".ui-dialog-content")
      .dialog("close");
  }
}

(function (_0x2cd00c) {
  var _0x4d9f73 = _0x2cd00c.ui.dialog.prototype._init;
  _0x2cd00c.ui.dialog.prototype._init = function () {
    var _0x5e38f8 = this;
    _0x4d9f73.apply(this, arguments);
    uiDialogTitlebar = this.uiDialogTitlebar;
    uiDialogTitlebar.append(
      '<a href="#" class="dialog-maximize ui-dialog-titlebar-max ui-corner-all" role="button"><span class="ui-icon ui-icon-newwin" title="Maximizar/Minimizar">maximizar</span></a>',
    );
    uiDialogTitlebar.append(
      '<a href="#" class="dialog-mais ui-dialog-titlebar-plu ui-corner-all" role="button"><i class="fa fa-bars" style="padding: 3px 4px 4px 4px;" title="Mais Opções"></i></a>',
    );
    uiDialogTitlebar.append(
      '<a href="#" class="dialog-refresh ui-dialog-titlebar-ref ui-corner-all" role="button"><span class="ui-icon ui-icon-refresh" title="Atualizar Janela">atualizar</span></a>',
    );
    this.uiDialogTitlebarMin = _0x2cd00c(".dialog-minimize", uiDialogTitlebar)
      .hover(
        function () {
          _0x2cd00c(this).addClass("ui-state-hover");
        },
        function () {
          _0x2cd00c(this).removeClass("ui-state-hover");
        },
      )
      .click(function () {
        _0x5e38f8.minimize();
        return false;
      });
    this.uiDialogTitlebarRest = _0x2cd00c(".dialog-maximize", uiDialogTitlebar)
      .hover(
        function () {
          _0x2cd00c(this).addClass("ui-state-hover");
        },
        function () {
          _0x2cd00c(this).removeClass("ui-state-hover");
        },
      )
      .click(function () {
        _0x5e38f8.maximize();
        return false;
      });
    this.uiDialogTitlebarRest = _0x2cd00c(".dialog-refresh", uiDialogTitlebar)
      .hover(
        function () {
          _0x2cd00c(this).addClass("ui-state-hover");
        },
        function () {
          _0x2cd00c(this).removeClass("ui-state-hover");
        },
      )
      .click(function () {
        _0x5e38f8.refresh();
        return false;
      });
    this.uiDialogTitlebarRest = _0x2cd00c(".dialog-info", uiDialogTitlebar)
      .hover(
        function () {
          _0x2cd00c(this).addClass("ui-state-hover");
        },
        function () {
          _0x2cd00c(this).removeClass("ui-state-hover");
        },
      )
      .click(function () {
        _0x5e38f8.info();
        return false;
      });
    this.uiDialogTitlebarRest = _0x2cd00c(".dialog-auditoria", uiDialogTitlebar)
      .hover(
        function () {
          _0x2cd00c(this).addClass("ui-state-hover");
        },
        function () {
          _0x2cd00c(this).removeClass("ui-state-hover");
        },
      )
      .click(function () {
        _0x5e38f8.auditoria();
        return false;
      });
    this.uiDialogTitlebarRest = _0x2cd00c(".dialog-mais", uiDialogTitlebar)
      .hover(
        function () {
          _0x2cd00c(this).addClass("ui-state-hover");
        },
        function () {
          _0x2cd00c(this).removeClass("ui-state-hover");
        },
      )
      .click(function () {
        _0x5e38f8.mais();
        return false;
      });
    this.uiDialogTitlebarRest = _0x2cd00c(".dialog-trocaremp", uiDialogTitlebar)
      .hover(
        function () {
          _0x2cd00c(this).addClass("ui-state-hover");
        },
        function () {
          _0x2cd00c(this).removeClass("ui-state-hover");
        },
      )
      .click(function () {
        _0x5e38f8.trocaremp();
        return false;
      });
    this.uiDialogTitlebarRest = _0x2cd00c(".dialog-anterior", uiDialogTitlebar)
      .hover(
        function () {
          _0x2cd00c(this).addClass("ui-state-hover");
        },
        function () {
          _0x2cd00c(this).removeClass("ui-state-hover");
        },
      )
      .click(function () {
        _0x5e38f8.anterior();
        return false;
      });
    this.uiDialogTitlebarRest = _0x2cd00c(".dialog-proximo", uiDialogTitlebar)
      .hover(
        function () {
          _0x2cd00c(this).addClass("ui-state-hover");
        },
        function () {
          _0x2cd00c(this).removeClass("ui-state-hover");
        },
      )
      .click(function () {
        _0x5e38f8.proximo();
        return false;
      });
    this.uiDialogTitlebarRest = _0x2cd00c(".dialog-primeiro", uiDialogTitlebar)
      .hover(
        function () {
          _0x2cd00c(this).addClass("ui-state-hover");
        },
        function () {
          _0x2cd00c(this).removeClass("ui-state-hover");
        },
      )
      .click(function () {
        _0x5e38f8.primeiro();
        return false;
      });
    this.uiDialogTitlebarRest = _0x2cd00c(".dialog-ultimo", uiDialogTitlebar)
      .hover(
        function () {
          _0x2cd00c(this).addClass("ui-state-hover");
        },
        function () {
          _0x2cd00c(this).removeClass("ui-state-hover");
        },
      )
      .click(function () {
        _0x5e38f8.ultimo();
        return false;
      });
    this.uiDialogTitlebarRest = _0x2cd00c(".dialog-incluir", uiDialogTitlebar)
      .hover(
        function () {
          _0x2cd00c(this).addClass("ui-state-hover");
        },
        function () {
          _0x2cd00c(this).removeClass("ui-state-hover");
        },
      )
      .click(function () {
        _0x5e38f8.incluir();
        return false;
      });
    this.uiDialogTitlebarRest = _0x2cd00c(".dialog-duplicar", uiDialogTitlebar)
      .hover(
        function () {
          _0x2cd00c(this).addClass("ui-state-hover");
        },
        function () {
          _0x2cd00c(this).removeClass("ui-state-hover");
        },
      )
      .click(function () {
        _0x5e38f8.duplicar();
        return false;
      });
    this.uiDialogTitlebarRest = _0x2cd00c(".dialog-procurar", uiDialogTitlebar)
      .hover(
        function () {
          _0x2cd00c(this).addClass("ui-state-hover");
        },
        function () {
          _0x2cd00c(this).removeClass("ui-state-hover");
        },
      )
      .click(function () {
        _0x5e38f8.procurar();
        return false;
      });
    this.uiDialogTitlebarRest = _0x2cd00c(".dialog-excluir", uiDialogTitlebar)
      .hover(
        function () {
          _0x2cd00c(this).addClass("ui-state-hover");
        },
        function () {
          _0x2cd00c(this).removeClass("ui-state-hover");
        },
      )
      .click(function () {
        _0x5e38f8.excluir();
        return false;
      });
  };
  _0x2cd00c.extend(_0x2cd00c.ui.dialog.prototype, {
    maximize: function () {
      maximizeDialog(_0x2cd00c(this.uiDialog));
    },
    minimize: function () {
      if (this.element.data("janelaIdRoot")) {
        var _0x233bf4 = this.element.data("janelaIdRoot");
        daBarra("toolbar-btn-", _0x233bf4).trigger("click");
      }
    },
    refresh: function () {
      _0x2cd00c(".list-options-form").remove();
      if (this.element.data("janelaId")) {
        var _0x2edee7 = this.element.data("janelaIdRoot"),
          _0x258112 = this.element.data("janelaId"),
          _0x2e498d = this.element.data("janelaIdParent"),
          _0x26b126 = this.element.data("janelaIdParentChain"),
          _0x1fe12a = this.element.data("janelaVars"),
          _0x13586a = this.element.data("janelaHref"),
          _0x5b2cd3 = _0x2cd00c.ajax({
            url: _0x13586a,
            dataType: "html",
            data:
              "ajax=true&divId=" +
              encodeURIComponent(_0x258112) +
              "&divIdRoot=" +
              encodeURIComponent(_0x2edee7) +
              "&divIdParent=" +
              encodeURIComponent(_0x2e498d) +
              "&divIdParentChain=" +
              encodeURIComponent(_0x26b126) +
              _0x1fe12a,
            type: "post",
            success: function (_0x3e6d8c) {
              _0x2cd00c("#" + _0x258112).html(_0x3e6d8c);
              reloadUI(_0x258112);
              corrigeGrid(_0x258112);
            },
          });
        if (typeof requisicoesAjax[_0x258112] == "undefined") {
          requisicoesAjax[_0x258112] = [];
        }
        requisicoesAjax[_0x258112].push(_0x5b2cd3);
      }
    },
    info: function () {
      diagramaPrimeraJanela(this.element);
    },
    auditoria: function () {
      if (this.element.data("janelaId")) {
        var _0x31dbd5 = _0x2cd00c(this.element).parent().find(".ui-icon-note");
        gridAudit(
          this.element.parent().find(".content:eq(0)"),
          _0x31dbd5.data("table"),
          _0x31dbd5.data("id"),
        );
      }
    },
    mais: function () {
      if (this.element.data("janelaId")) {
        var _0x1e7b0f = _0x2cd00c(this.element).parent().find(".fa-bars");
        janelaMaisOpcoes(_0x1e7b0f);
      }
    },
    trocaremp: function () {
      if (this.element.data("janelaId")) {
        var _0x46c312 = _0x2cd00c(this.element).parent().find(".ui-icon-note");
        trocarEmp(
          this.element.parent().find(".content:eq(0)"),
          _0x46c312.data("table"),
          _0x46c312.data("id"),
        );
      }
    },
    anterior: function () {
      if (this.element.data("janelaId")) {
        var _0x4f77c2 = _0x2cd00c(this.element).parent().find(".ui-icon-triangle-1-w"),
          _0x5ad0c8 = _0x4f77c2.data("table"),
          _0x2072a2 = _0x4f77c2.data("id");
        voltarId(this.element.parent().find(".content:eq(0)"), _0x2072a2, _0x5ad0c8, _0x4f77c2);
      }
    },
    proximo: function () {
      if (this.element.data("janelaId")) {
        var _0xe880b3 = _0x2cd00c(this.element).parent().find(".ui-icon-triangle-1-w"),
          _0x29e5d9 = _0xe880b3.data("table"),
          _0x8c3d55 = _0xe880b3.data("id");
        avancarId(this.element.parent().find(".content:eq(0)"), _0x8c3d55, _0x29e5d9, _0xe880b3);
      }
    },
    primeiro: function () {
      if (this.element.data("janelaId")) {
        var _0x255cfa = _0x2cd00c(this.element).parent().find(".ui-icon-triangle-1-w"),
          _0x593e45 = _0x255cfa.data("table"),
          _0x4aa494 = _0x255cfa.data("id");
        primeiroId(this.element.parent().find(".content:eq(0)"), _0x4aa494, _0x593e45, _0x255cfa);
      }
    },
    ultimo: function () {
      if (this.element.data("janelaId")) {
        var _0x26b0cd = _0x2cd00c(this.element).parent().find(".ui-icon-triangle-1-w"),
          _0x105215 = _0x26b0cd.data("table"),
          _0x4fe886 = _0x26b0cd.data("id");
        ultimoId(this.element.parent().find(".content:eq(0)"), _0x4fe886, _0x105215, _0x26b0cd);
      }
    },
    incluir: function () {
      if (this.element.data("janelaId")) {
        var _0x525422 = this.element
            .find(".content:eq(0)")
            .find(".ui-tabs-panel:visible:first")
            .data("divId"),
          _0x42ba07 = _0x2cd00c("#" + _0x525422 + " form:first")
            .parent()
            .data("href"),
          _0x102a23 = _0x2cd00c("#" + _0x525422 + " form:first")
            .parent()
            .data("divIdRoot");
        if (typeof _0x42ba07 == "undefined") {
          _0x42ba07 = _0x2cd00c("#" + _0x525422).data("href");
          _0x102a23 = _0x2cd00c("#" + _0x525422).data("divIdRoot");
        }
        if (typeof _0x42ba07 != "undefined") {
          var _0x4164fc = _0x42ba07.split("/");
          if (_0x4164fc[3] == "form") {
            classe = _0x4164fc[2].toUpperCase();
            method = _0x4164fc[4];
            _0x2cd00c.getJSON(
              "/sistema/funcoes/controleFormulario/novoRegistro/?ajax=true&classe=" +
                encodeURIComponent(classe) +
                "&case=" +
                encodeURIComponent(method) +
                "&divIdRoot=" +
                encodeURIComponent(_0x102a23) +
                "&divId=" +
                encodeURIComponent(_0x525422) +
                "&callback=?",
              function (_0x1e8499) {
                eval(_0x1e8499.data);
              },
            );
          }
        }
      }
    },
    duplicar: function () {
      janelaElem = this.element;
      if (this.element.data("janelaId")) {
        var _0x30bd1d = this.element
            .find(".content:eq(0)")
            .find(".ui-tabs-panel:visible:first")
            .data("divId"),
          _0x569ffe = _0x2cd00c(this.element).parent().find(".ui-icon-extlink"),
          _0x51d92a = _0x569ffe.data("table"),
          _0x379a51 = _0x569ffe.data("id"),
          _0x4fb9b0 = _0x2cd00c("#" + _0x30bd1d + " form:first")
            .parent()
            .data("href"),
          _0x386a1b = _0x2cd00c("#" + _0x30bd1d + " form:first")
            .parent()
            .data("divIdRoot");
        if (typeof _0x4fb9b0 == "undefined") {
          _0x4fb9b0 = _0x2cd00c("#" + _0x30bd1d).data("href");
          _0x386a1b = _0x2cd00c("#" + _0x30bd1d).data("divIdRoot");
        }
        if (typeof _0x4fb9b0 != "undefined") {
          var _0x20dcb5 = _0x4fb9b0.split("/");
          if (_0x20dcb5[3] == "form") {
            classe = _0x20dcb5[2].toUpperCase();
            method = _0x20dcb5[4];
            var _0x25b8c0 = {
              Sim: function () {
                _0x2cd00c.getJSON(
                  "/sistema/funcoes/controleFormulario/duplicarRegistro/?ajax=true&classe=" +
                    encodeURIComponent(classe) +
                    "&case=" +
                    encodeURIComponent(method) +
                    "&divIdRoot=" +
                    encodeURIComponent(_0x386a1b) +
                    "&divId=" +
                    encodeURIComponent(_0x30bd1d) +
                    "&tabela=" +
                    encodeURIComponent(_0x51d92a) +
                    "&id=" +
                    encodeURIComponent(_0x379a51) +
                    "&callback=?",
                  function (_0x3a1655) {
                    eval(_0x3a1655.data);
                  },
                );
                _0x2cd00c(this).dialog("destroy").remove();
              },
              Não: function () {
                _0x2cd00c(this).dialog("destroy").remove();
              },
            };
            dialogConfirm("Atenção", "Você deseja duplicar este registro? ", _0x25b8c0);
          }
        }
      }
    },
    procurar: function () {
      if (this.element.data("janelaId")) {
        var _0x174ca1 = this.element.find(".content:eq(0)").data("divId"),
          _0x5e08e8 = this.element
            .find(".content:eq(0)")
            .find(".ui-tabs-panel:visible:first")
            .data("divId"),
          _0x28958c = this.element.attr("id");
        _0x28958c = _0x2cd00c("#" + _0x28958c).data("janelaHref");
        var _0x27e205 = _0x2cd00c("#" + _0x5e08e8 + " form:first")
            .parent()
            .data("divIdRoot"),
          _0x37d7d0 = _0x2cd00c("#" + _0x5e08e8 + " form:first")
            .parent()
            .data("divId"),
          _0x58cd09 = _0x2cd00c("#" + _0x5e08e8 + " form:first")
            .parent()
            .data("href");
        if (typeof _0x58cd09 == "undefined") {
          _0x58cd09 = _0x2cd00c("#" + _0x5e08e8).data("href");
          _0x27e205 = _0x2cd00c("#" + _0x5e08e8).data("divIdRoot");
          _0x37d7d0 = _0x2cd00c("#" + _0x5e08e8).data("divId");
        }
        if (typeof _0x58cd09 != "undefined") {
          var _0x3bc877 = _0x58cd09.split("/");
          if (_0x3bc877[3] == "form") {
            var _0x1a4877 = _0x2cd00c("#" + _0x37d7d0).data("sqlPesquisa"),
              _0x3ba3cf = _0x2cd00c("#" + _0x37d7d0).data("labelPesquisa"),
              _0x595608 = _0x2cd00c("#" + _0x37d7d0).data("sqlExtra");
            if (_0x1a4877) {
              eval(
                "var _0x5cfb89 = _0xfb237c;abrirJanela(![], _0x27e205, _0x5e08e8, unique(), '', _0x5cfb89(862), _0x5cfb89(915), '&sql=' + encodeURIComponent(_0x1a4877) + _0x5cfb89(910) + encodeURIComponent(_0x595608) + '&labels=' + encodeURIComponent(_0x3ba3cf) + '&divIdAberto=' + encodeURIComponent(_0x174ca1), [\n    375,\n    75\n]);",
              );
            }
          }
        }
      }
    },
    excluir: function () {
      if (this.element.data("janelaId")) {
        var _0x85745d = this.element
            .find(".content:eq(0)")
            .find(".ui-tabs-panel:visible:first")
            .data("divId"),
          _0x2bce3a = _0x2cd00c(this.element).parent().find(".ui-icon-trash"),
          _0x2b94ee = _0x2bce3a.data("table"),
          _0x2913d9 = _0x2bce3a.data("id"),
          _0x2a4a7f = _0x2cd00c("#" + _0x85745d + " form:first")
            .parent()
            .data("href");
        if (typeof _0x2a4a7f == "undefined") {
          _0x2a4a7f = _0x2cd00c("#" + _0x85745d).data("href");
        }
        if (typeof _0x2a4a7f != "undefined") {
          var _0x3f0d97 = _0x2a4a7f.split("/");
          if (_0x3f0d97[3] == "form") {
            classe = _0x3f0d97[2].toUpperCase();
            method = _0x3f0d97[4];
            var _0x32f7ad = {
              Sim: function () {
                _0x2cd00c.getJSON(
                  "/sistema/funcoes/controleFormulario/excluirRegistro/?ajax=true&classe=" +
                    encodeURIComponent(classe) +
                    "&case=" +
                    encodeURIComponent(method) +
                    "&divId=" +
                    encodeURIComponent(_0x85745d) +
                    "&tabela=" +
                    encodeURIComponent(_0x2b94ee) +
                    "&id=" +
                    encodeURIComponent(_0x2913d9) +
                    "&callback=?",
                  function (_0x34020d) {
                    eval(_0x34020d.data);
                  },
                );
                _0x2cd00c(this).dialog("destroy").remove();
              },
              Não: function () {
                _0x2cd00c(this).dialog("destroy").remove();
              },
            };
            dialogConfirm("Atenção", "Você deseja excluir este registro? ", _0x32f7ad);
          }
        }
      }
    },
  });
})(jQuery);

function dialogConfirm(
  _0x3dcd80,
  _0x5216b5,
  _0x578520,
  _0x226278,
  _0x31bfcb,
  _0x363aac,
  _0x509b02,
) {
  var _0x226278 = typeof _0x226278 == "undefined" || !_0x226278 ? false : _0x226278,
    _0x31bfcb = typeof _0x31bfcb == "undefined" || !_0x31bfcb ? false : _0x31bfcb,
    _0x509b02 = typeof _0x509b02 == "undefined" || !_0x509b02 ? false : _0x509b02,
    _0x363aac = typeof _0x363aac == "undefined" || !_0x363aac ? false : _0x363aac;
  if (typeof _0x578520 == "undefined" || !_0x578520 || _0x509b02) {
    if (_0x509b02)
      var _0x578520 = {
        Fechar: function () {
          $(this).dialog("destroy").remove();
        },
      };
    else
      var _0x578520 = {
        Fechar: function () {
          $(this).dialog("destroy").remove();
        },
      };
  }
  if (typeof _0x363aac != "undefined" && _0x363aac) {
    _0x5216b5 = _0x363aac.html();
  }
  var _0xcb14bc = unique(),
    _0x4c7257 = $("<div>")
      .addClass("dialogConfirm")
      .attr({
        id: "dc-" + _0xcb14bc,
      })
      .appendTo("body");
  if (_0x31bfcb) {
    $("<p id='" + _0x31bfcb + "'>")
      .html(_0x5216b5)
      .appendTo(_0x4c7257);
  } else {
    $("<p>").html(_0x5216b5).appendTo(_0x4c7257);
  }
  $("#dc-" + _0xcb14bc).dialog({
    width: "auto",
    height: "auto",
    minWidth: 250,
    resizable: false,
    modal: true,
    title: _0x3dcd80,
    buttons: _0x578520,
    zIndex: 9999,
    dialogClass: _0x226278 ? "ui-dialog-big" : _0x509b02 ? "ui-dialog-error" : "",
    open: function (_0x351089, _0x2fd1cc) {
      var _0x560e1f = $(this).parent().find("button:first");
      _0x560e1f.focus();
    },
  });
  var _0x23093a = $("#dc-" + _0xcb14bc).parent();
  _0x23093a.find(".ui-dialog-titlebar a").remove();
  if (_0x509b02) {
    _0x23093a
      .find(".ui-dialog-buttonset")
      .css("width", "100%")
      .find("button:last")
      .css("float", "left");
    _0x23093a.find(".ui-dialog-buttonset").find("button:first").css("float", "right");
  }
  return _0xcb14bc;
}

function dialogAlert(_0x18b13c, _0x25a5b4, _0xd874b8, _0x4c86d1, _0x30e385, _0x1ff868, _0x272061) {
  var _0x4c86d1 = typeof _0x4c86d1 == "undefined" || !_0x4c86d1 ? false : _0x4c86d1,
    _0x30e385 = typeof _0x30e385 == "undefined" || !_0x30e385 ? false : _0x30e385,
    _0x272061 = typeof _0x272061 == "undefined" || !_0x272061 ? false : _0x272061,
    _0x1ff868 = typeof _0x1ff868 == "undefined" || !_0x1ff868 ? false : _0x1ff868;
  if (_0x18b13c.match(/erro/gi)) {
    _0x272061 = true;
  }
  if (typeof _0x1ff868 != "undefined" && _0x1ff868) {
    _0x25a5b4 = _0x1ff868.html();
  }
  var _0x120797 = unique(),
    _0x3b6fc0 = $("<div>")
      .addClass("dialogConfirm")
      .attr({
        id: "dc-" + _0x120797,
      })
      .appendTo("body");
  if (_0x30e385) {
    $("<p id='" + _0x30e385 + "'>")
      .html(_0x25a5b4)
      .appendTo(_0x3b6fc0);
  } else {
    $("<p>").html(_0x25a5b4).appendTo(_0x3b6fc0);
  }
  $("#dc-" + _0x120797).dialog({
    width: "auto",
    height: "auto",
    minWidth: 250,
    resizable: false,
    modal: true,
    title: _0x18b13c,
    zIndex: 9999,
    dialogClass: _0x4c86d1 ? "ui-dialog-big" : _0x272061 ? "ui-dialog-error" : "",
  });
  var _0x1b064f = $("#dc-" + _0x120797).parent();
  _0x1b064f.find(".ui-dialog-titlebar a").remove();
  if (_0x272061) {
    _0x1b064f
      .find(".ui-dialog-buttonset")
      .css("width", "100%")
      .find("button:last")
      .css("float", "left");
    _0x1b064f.find(".ui-dialog-buttonset").find("button:first").css("float", "right");
  }
  return _0x120797;
}

function janelaMaisOpcoes(_0x5598b2) {
  $(".colunaAcoes").remove();
  $(".list-options-form").remove();
  $(".janelaMaisOpcoes").remove();
  $("body")
    .unbind("click.janelaMaisOpcoes")
    .bind("click.janelaMaisOpcoes", function (_0x375de6) {
      if (
        !$(_0x375de6.target).hasClass("gridTheadTh") &&
        !$(_0x375de6.target).hasClass("fa-bars")
      ) {
        $(".janelaMaisOpcoes").remove();
      }
    });
  var _0x494788 = $("<ul></ul>")
      .addClass("dropdown-menu pull-left janelaMaisOpcoes")
      .attr("role", "menu")
      .css({
        display: "block",
        top: "11px",
        left: "-134px",
        position: "absolute",
      }),
    _0x1999aa = 1,
    _0x463559 = 1,
    _0x39c165 = false,
    _0x20ce7c = _0x5598b2.data("exibirAuditoria") ? "" : "disabled";
  $(
    '<li class="' +
      _0x20ce7c +
      '" role="presentation" style="text-align: left;"><a role="menuitem" tabindex="-1" href="#" onclick="janelaMaisOpcoesExecutar(this, \'auditoria\');"><div class="icone ui-icon ui-icon-note" style="margin-left: -4px; margin-top: -1px"></div>&nbsp;Auditoria</a></li>',
  ).appendTo(_0x494788);
  if (_0x5598b2.data("exibirTrocarEmp"))
    var _0x20ce7c = "",
      _0x142b78 = "janelaMaisOpcoesExecutar(this, 'trocaremp');";
  else
    var _0x20ce7c = "disabled",
      _0x142b78 = "";
  $(
    '<li class="' +
      _0x20ce7c +
      '" role="presentation" style="text-align: left;"><a role="menuitem" tabindex="-1" href="#" onclick="' +
      _0x142b78 +
      '"><div class="icone ui-icon ui-icon-transfer-e-w" style="margin-left: -4px; margin-top: -1px"></div>&nbsp;Trocar de Empresa</a></li>',
  ).appendTo(_0x494788);
  var _0x20ce7c = _0x5598b2.data("exibirDuplicar") ? "" : "disabled";
  $(
    '<li class="' +
      _0x20ce7c +
      '" role="presentation" style="text-align: left;"><a role="menuitem" tabindex="-1" href="#" onclick="janelaMaisOpcoesExecutar(this, \'duplicar\');"><div class="icone ui-icon ui-icon-extlink" style="margin-left: -4px; margin-top: -1px"></div>&nbsp;Duplicar</a></li>',
  ).appendTo(_0x494788);
  $(
    '<li class="' +
      _0x20ce7c +
      '" role="presentation" style="text-align: left;" class="divider"></li>',
  ).appendTo(_0x494788);
  var _0x20ce7c = _0x5598b2.data("exibirBusca") ? "" : "disabled";
  $(
    '<li class="' +
      _0x20ce7c +
      '" role="presentation" style="text-align: left;"><a role="menuitem" tabindex="-1" href="#" onclick="janelaMaisOpcoesExecutar(this, \'busca\');"><div class="icone ui-icon ui-icon-search" style="margin-left: -4px; margin-top: -1px"></div>&nbsp;Pesquisar</a></li>',
  ).appendTo(_0x494788);
  var _0x20ce7c = _0x5598b2.data("exibirPrimeiro") ? "" : "disabled";
  $(
    '<li class="' +
      _0x20ce7c +
      '" role="presentation" style="text-align: left;"><a role="menuitem" tabindex="-1" href="#" onclick="janelaMaisOpcoesExecutar(this, \'primeiro\');"><div class="icone ui-icon ui-icon-seek-first" style="margin-left: -4px; margin-top: -1px"></div>&nbsp;Ir para o Primeiro Registro</a></li>',
  ).appendTo(_0x494788);
  var _0x20ce7c = _0x5598b2.data("exibirAnterior") ? "" : "disabled";
  $(
    '<li class="' +
      _0x20ce7c +
      '" role="presentation" style="text-align: left;"><a role="menuitem" tabindex="-1" href="#" onclick="janelaMaisOpcoesExecutar(this, \'anterior\');"><div class="icone ui-icon ui-icon-triangle-1-w" style="margin-left: -4px; margin-top: -1px"></div>&nbsp;Registro Anterior</a></li>',
  ).appendTo(_0x494788);
  var _0x20ce7c = _0x5598b2.data("exibirProximo") ? "" : "disabled";
  $(
    '<li class="' +
      _0x20ce7c +
      '" role="presentation" style="text-align: left;"><a role="menuitem" tabindex="-1" href="#" onclick="janelaMaisOpcoesExecutar(this, \'proximo\');"><div class="icone ui-icon ui-icon-triangle-1-e" style="margin-left: -4px; margin-top: -1px"></div>&nbsp;Próximo Registro</a></li>',
  ).appendTo(_0x494788);
  var _0x20ce7c = _0x5598b2.data("exibirUltimo") ? "" : "disabled";
  $(
    '<li class="' +
      _0x20ce7c +
      '" role="presentation" style="text-align: left;"><a role="menuitem" tabindex="-1" href="#" onclick="janelaMaisOpcoesExecutar(this, \'ultimo\');"><div class="icone ui-icon ui-icon-seek-end" style="margin-left: -4px; margin-top: -1px"></div>&nbsp;Ir para o Último Registro</a></li>',
  ).appendTo(_0x494788);
  $('<li role="presentation" style="text-align: left;" class="divider"></li>').appendTo(_0x494788);
  $(
    '<li role="presentation" style="text-align: left;"><a role="menuitem" tabindex="-1" href="#" onclick="wikiAjuda(\'' +
      _0x5598b2.closest(".ui-dialog").find(".ui-dialog-content:first").attr("id") +
      '\'); return false;"><div class="icone ui-icon ui-icon-help" style="margin-left: -4px; margin-top: -1px"></div>&nbsp;Ajuda</a></li>',
  ).appendTo(_0x494788);
  $(
    '<li role="presentation" style="text-align: left;"><a role="menuitem" tabindex="-1" href="#" onclick="janelaMaisOpcoesExecutar(this, \'fechar\');"><div class="icone ui-icon ui-icon-closethick" style="margin-left: -4px; margin-top: -1px"></div>&nbsp;Fechar</a></li>',
  ).appendTo(_0x494788);
  _0x494788.appendTo(_0x5598b2.parent());
}

function janelaMaisOpcoesExecutar(_0x30dbc3, _0x40af72) {
  var _0x3c4f4e = $(_0x30dbc3).parent().closest("a").find(".fa-bars"),
    _0x16dd6f = _0x3c4f4e.closest(".ui-dialog").find(".content:eq(0)"),
    _0x5bc0b4 = _0x3c4f4e.data("table"),
    _0x6f4a76 = _0x3c4f4e.data("id");
  if (_0x40af72 == "fechar")
    setTimeout(function () {
      $(".janelaMaisOpcoes").remove();
      $(".fa-bars").parent().removeClass("ui-state-hover");
    }, 100);
  else {
    if (_0x40af72 == "auditoria") {
      setTimeout(function () {
        $(".janelaMaisOpcoes").remove();
        $(".fa-bars").parent().removeClass("ui-state-hover");
      }, 100);
      gridAudit(_0x16dd6f, _0x5bc0b4, _0x6f4a76);
    } else {
      if (_0x40af72 == "trocaremp") {
        setTimeout(function () {
          $(".janelaMaisOpcoes").remove();
          $(".fa-bars").parent().removeClass("ui-state-hover");
        }, 100);
        trocarEmp(_0x16dd6f, _0x5bc0b4, _0x6f4a76);
      } else {
        if (_0x40af72 == "duplicar") {
          setTimeout(function () {
            $(".janelaMaisOpcoes").remove();
            $(".fa-bars").parent().removeClass("ui-state-hover");
          }, 100);
          var _0x4f5ede = _0x16dd6f.find(".ui-tabs-panel:visible:first").data("divId"),
            _0x21fc04 = $("#" + _0x4f5ede + " form:first")
              .parent()
              .data("href"),
            _0x4436d9 = $("#" + _0x4f5ede + " form:first")
              .parent()
              .data("divIdRoot");
          if (typeof _0x21fc04 == "undefined") {
            _0x21fc04 = $("#" + _0x4f5ede).data("href");
            _0x4436d9 = $("#" + _0x4f5ede).data("divIdRoot");
          }
          if (typeof _0x21fc04 != "undefined") {
            var _0x458df1 = _0x21fc04.split("/");
            if (_0x458df1[3] == "form") {
              classe = _0x458df1[2].toUpperCase();
              method = _0x458df1[4];
              var _0x373e2c = {
                Sim: function () {
                  $.getJSON(
                    "/sistema/funcoes/controleFormulario/duplicarRegistro/?ajax=true&classe=" +
                      encodeURIComponent(classe) +
                      "&case=" +
                      encodeURIComponent(method) +
                      "&divIdRoot=" +
                      encodeURIComponent(_0x4436d9) +
                      "&divId=" +
                      encodeURIComponent(_0x4f5ede) +
                      "&tabela=" +
                      encodeURIComponent(_0x5bc0b4) +
                      "&id=" +
                      encodeURIComponent(_0x6f4a76) +
                      "&callback=?",
                    function (_0x400ffc) {
                      eval(_0x400ffc.data);
                    },
                  );
                  $(this).dialog("destroy").remove();
                },
                Não: function () {
                  $(this).dialog("destroy").remove();
                },
              };
              dialogConfirm("Atenção", "Você deseja duplicar este registro? ", _0x373e2c);
            }
          }
        } else {
          if (_0x40af72 == "busca") {
            setTimeout(function () {
              $(".janelaMaisOpcoes").remove();
              $(".fa-bars").parent().removeClass("ui-state-hover");
            }, 100);
            var _0xe769d4 = _0x16dd6f.data("divId"),
              _0x4f5ede = _0x16dd6f.find(".ui-tabs-panel:visible:first").data("divId"),
              _0x7a66f = _0x3c4f4e.parent().find(".ui-dialog-content:first").attr("id");
            _0x7a66f = $("#" + _0x7a66f).data("janelaHref");
            var _0x4436d9 = $("#" + _0x4f5ede + " form:first")
                .parent()
                .data("divIdRoot"),
              _0x528b1c = $("#" + _0x4f5ede + " form:first")
                .parent()
                .data("divId"),
              _0x21fc04 = $("#" + _0x4f5ede + " form:first")
                .parent()
                .data("href");
            if (typeof _0x21fc04 == "undefined") {
              _0x21fc04 = $("#" + _0x4f5ede).data("href");
              _0x4436d9 = $("#" + _0x4f5ede).data("divIdRoot");
              _0x528b1c = $("#" + _0x4f5ede).data("divId");
            }
            if (typeof _0x21fc04 != "undefined") {
              var _0x458df1 = _0x21fc04.split("/");
              if (_0x458df1[3] == "form") {
                var _0x6396c9 = $("#" + _0x528b1c).data("sqlPesquisa"),
                  _0xf423d0 = $("#" + _0x528b1c).data("labelPesquisa"),
                  _0x36fbb1 = $("#" + _0x528b1c).data("sqlExtra");
                if (_0x6396c9) {
                  eval(
                    "var _0x529d95 = _0x9b9adc;abrirJanela(![], _0x4436d9, _0x4f5ede, unique(), '', 'Pesquisa', '/sistema/funcoes/contentPesquisaFormulario/contentPesquisaFormulario/', '&sql=' + encodeURIComponent(_0x6396c9) + _0x529d95(910) + encodeURIComponent(_0x36fbb1) + _0x529d95(1686) + encodeURIComponent(_0xf423d0) + _0x529d95(1299) + encodeURIComponent(_0xe769d4), [\n    375,\n    75\n]);",
                  );
                }
              }
            }
          } else {
            if (_0x40af72 == "primeiro") primeiroId(_0x16dd6f, _0x6f4a76, _0x5bc0b4, _0x3c4f4e);
            else {
              if (_0x40af72 == "anterior") voltarId(_0x16dd6f, _0x6f4a76, _0x5bc0b4, _0x3c4f4e);
              else {
                if (_0x40af72 == "proximo") avancarId(_0x16dd6f, _0x6f4a76, _0x5bc0b4, _0x3c4f4e);
                else if (_0x40af72 == "ultimo") {
                  ultimoId(_0x16dd6f, _0x6f4a76, _0x5bc0b4, _0x3c4f4e);
                }
              }
            }
          }
        }
      }
    }
  }
}

function nova_janela(
  _0x47f240,
  _0x4f81ae,
  _0x2803cc,
  _0x4a6aaa,
  _0x51a5b8,
  _0x1c8e0f,
  _0x45a098,
  _0x7d9fa4,
  _0x396526,
  _0x267e59,
  _0x45191b,
  _0x2a52e0,
) {
  if (!_0x1c8e0f) var _0x1c8e0f = "yes";
  if (!_0x267e59) var _0x267e59 = "yes";
  if (!_0x45191b) var _0x45191b = "yes";
  if (!_0x396526) var _0x396526 = "yes";
  param =
    "menubar=" +
    _0x45191b +
    ",toolbar=" +
    _0x45a098 +
    ",location=" +
    _0x7d9fa4 +
    ",status=" +
    _0x396526 +
    ",scrollbars=" +
    _0x267e59 +
    ",resizable=" +
    _0x1c8e0f +
    ",width=" +
    _0x4a6aaa +
    ",height=" +
    _0x51a5b8 +
    ",top=" +
    _0x4f81ae +
    ",left=" +
    _0x2803cc;
  window.open(_0x47f240, _0x2a52e0, param);
}

function divIdRootAberto() {
  var _0x22154c = $(".content:first").data("divIdRoot");
  if (isempty(_0x22154c)) {
    _0x22154c = unique();
  }
  return _0x22154c;
}

function acaoFecharJanela(_0x2c9c82, _0xa097ba) {
  $("#" + _0x2c9c82)
    .closest(".ui-dialog-content")
    .bind("dialogclose", _0xa097ba);
}

function abrirJanelaEnviarEmail(_0x13b943) {
  abrirJanela(
    false,
    divIdRootAberto(),
    false,
    unique(),
    "",
    "Enviar um Email",
    "/etc/etc020/content/etc020ContentEnviarEmail/",
    "&options=" + encodeURIComponent(JSON.stringify(_0x13b943)),
    [900, 550],
  );
}

function abortarRequisicoesAjax(_0x14ace6) {
  if (typeof requisicoesAjax[_0x14ace6.attr("id")] !== "undefined")
    for (const _0xd6368e of requisicoesAjax[_0x14ace6.attr("id")]) {
      _0xd6368e.abort();
    }
  _0x14ace6.find(".content, .ui-tabs-panel").each(function () {
    if (typeof requisicoesAjax[$(this).attr("id")] !== "undefined")
      for (const _0x384f3c of requisicoesAjax[$(this).attr("id")]) {
        _0x384f3c.abort();
      }
  });
}

function getFullHeight(_0x59c2b0) {
  if (_0x59c2b0.length == 0) return 0;
  const _0x2bc383 = _0x59c2b0[0],
    _0x230149 = _0x2bc383.getBoundingClientRect(),
    _0x5311f3 = window.getComputedStyle(_0x2bc383),
    _0x3ab4cc = (_0x5f13df) => parseFloat(_0x5f13df) || 0,
    _0x531f3d = _0x3ab4cc(_0x5311f3.marginTop),
    _0x506f31 = _0x3ab4cc(_0x5311f3.marginBottom);
  return _0x230149.height + _0x531f3d + _0x506f31;
}

function getExtraVerticalSpace(_0xf9e402) {
  if (_0xf9e402.length == 0) return 0;
  const _0x477ca0 = _0xf9e402[0],
    _0x14542c = window.getComputedStyle(_0x477ca0),
    _0x14283d = (_0x973cd9) => parseFloat(_0x973cd9) || 0;
  return (
    _0x14283d(_0x14542c.marginTop) +
    _0x14283d(_0x14542c.marginBottom) +
    _0x14283d(_0x14542c.borderTopWidth) +
    _0x14283d(_0x14542c.borderBottomWidth) +
    _0x14283d(_0x14542c.paddingTop) +
    _0x14283d(_0x14542c.paddingBottom)
  );
}

function getExtraHorizontalSpace(_0x5c7d0e) {
  if (_0x5c7d0e.length == 0) return 0;
  const _0x1d5014 = _0x5c7d0e[0],
    _0x4e2bed = window.getComputedStyle(_0x1d5014),
    _0xf450d7 = (_0x5e7de0) => parseFloat(_0x5e7de0) || 0;
  return (
    _0xf450d7(_0x4e2bed.marginLeft) +
    _0xf450d7(_0x4e2bed.marginRight) +
    _0xf450d7(_0x4e2bed.borderLeftWidth) +
    _0xf450d7(_0x4e2bed.borderRightWidth) +
    _0xf450d7(_0x4e2bed.paddingLeft) +
    _0xf450d7(_0x4e2bed.paddingRight)
  );
}

function maximizeDialog(_0x3a6b58, _0x492aca = false) {
  var _0x9af4c0 = _0x3a6b58.find(".ui-dialog-content:first"),
    _0x8e24ab = parseFloat(
      getComputedStyle(_0x9af4c0[0]).getPropertyValue("width").replace("px", ""),
    ),
    _0x45ba7d = parseFloat(
      getComputedStyle(_0x9af4c0[0]).getPropertyValue("height").replace("px", ""),
    );
  _0x3a6b58.hide();
  var _0x5773f7 = _0x9af4c0.data("minWidth"),
    _0x4d869d = _0x9af4c0.data("minHeight");
  if (
    g.tamanhosJanelas[_0x9af4c0.data("janelaHref")] != "full" ||
    _0x492aca ||
    _0x9af4c0.data("forceFull") == true
  ) {
    _0x9af4c0.data("forceFull", "");
    _0x3a6b58.addClass("is-maximized");
    _0x9af4c0.dialog(
      "option",
      "width",
      desktopWidth - (desktopLeft + desktopRight) - dialogBorder * 4,
    );
    _0x9af4c0.dialog("option", "height", desktopHeight - dialogBorder * 6 + 7);
    g.tamanhosJanelas[_0x9af4c0.data("janelaHref")] = "full";
    _0x3a6b58.css({
      display: "flex",
      "flex-direction": "column",
      height: "calc(100% - " + desktopUp + "px - " + getExtraVerticalSpace(_0x3a6b58) + "px)",
      width: "calc(100% - " + desktopLeft + "px - " + getExtraHorizontalSpace(_0x3a6b58) + "px)",
      top: desktopUp,
      left: desktopLeft,
    });
    _0x9af4c0.css({
      flex: "1",
    });
  } else {
    var _0xeab16a = false,
      _0x2cf298 = false;
    _0x3a6b58.removeClass("is-maximized");
    _0x9af4c0.data("originalHeight", _0x45ba7d);
    _0x9af4c0.data("originalWidth", _0x8e24ab);
    if (_0x5773f7 > desktopWidth) {
      _0xeab16a = true;
      _0x5773f7 = desktopWidth - getExtraHorizontalSpace(_0x3a6b58);
    }
    _0x9af4c0.dialog("option", "width", _0x5773f7);
    if (_0x4d869d > desktopHeight) {
      _0x2cf298 = true;
      _0x4d869d = desktopHeight - getExtraVerticalSpace(_0x3a6b58);
    }
    _0x9af4c0.dialog("option", "height", _0x4d869d);
    _0x9af4c0.dialog("option", "position", {
      my: "center",
      at: "center",
      of: $("#desktop"),
    });
    if (_0xeab16a && _0x2cf298) {
      g.tamanhosJanelas[_0x9af4c0.data("janelaHref")] = "full";
    } else {
      g.tamanhosJanelas[_0x9af4c0.data("janelaHref")] = [_0x5773f7, _0x4d869d];
    }
  }
  $.ajax({
    url: "/sistema/funcoes/tamanhosJanelas/salvar/",
    dataType: "html",
    data: "ajax=true&json=" + encodeURIComponent(JSON.stringify(g.tamanhosJanelas)),
    type: "post",
  });
  _0x3a6b58.show();
  _0x9af4c0.find(".content:visible").each(function (_0x56bc1d, _0x598fc1) {
    corrigeConteudo($(this).attr("id"));
    corrigeGrid($(this).attr("id"));
  });
  $(".colunaAcoes").remove();
  $(".list-options-form").remove();
}
