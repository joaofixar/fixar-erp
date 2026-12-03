// @ts-nocheck
// Conteúdo que chega do servidor: recarregar a div, arrumar o que chegou e achar a div de cada coisa.

function reloadUI(_0x1d3878, _0x8c095b, _0x484eb8) {
  var _0x8c095b =
      typeof _0x8c095b == "undefined"
        ? $(":focus").hasClass("ui-button") || $(":focus").hasClass("input-editar-campo")
          ? false
          : true
        : _0x8c095b,
    _0x484eb8 = typeof _0x484eb8 == "undefined" ? "" : " ." + _0x484eb8,
    _0x53f278 = $("#" + _0x1d3878 + _0x484eb8);
  _0x53f278.find(".tabs").tabs({
    show: function (_0x3f9806, _0x4da6bd) {
      $(".colunaAcoes").remove();
      $(".list-options-form").remove();
      var _0xbefcfb = $(_0x4da6bd.tab).attr("href").replace(/^#/, ""),
        _0x335bde = $("#" + _0xbefcfb);
      _0x335bde.find(".content").each(function (_0x2fa675, _0x1b185e) {
        corrigeConteudo($(this).attr("id"));
        corrigeGrid($(this).attr("id"));
      });
      if (!_0x335bde.data("loadOnClick") && _0x335bde.data("loaded")) moveBtnsToContent(_0xbefcfb);
      else {
        if (_0x335bde.data("href").indexOf("naocarregar") !== -1) return;
        _0x335bde.showLoading();
        var _0x5a968f = $.ajax({
          url: _0x335bde.data("href"),
          dataType: "html",
          type: "POST",
          data:
            "ajax=true&divIdRoot=" +
            _0x335bde.data("divIdRoot") +
            "&divIdParent=" +
            _0x335bde.data("divIdParent") +
            "&divIdParentChain=" +
            _0x335bde.data("divIdParentChain") +
            "&divId=" +
            _0x335bde.data("divId") +
            "&divIdChain=" +
            _0x335bde.data("divIdChain") +
            _0x335bde.data("vars"),
          success: function (_0x191a78) {
            _0x335bde.hideLoading();
            _0x335bde.html(_0x191a78);
            reloadUI(_0x335bde.attr("id"));
            corrigeGrid(_0x335bde.attr("id"));
            _0x335bde.data({
              loaded: true,
            });
            moveBtnsToContent(_0x335bde.attr("id"));
            if (!isempty(_0x335bde.data("callback"))) {
              eval(_0x335bde.data("callback"));
            }
            return false;
          },
        });
        if (typeof requisicoesAjax[_0x335bde.data("divId")] == "undefined") {
          requisicoesAjax[_0x335bde.data("divId")] = [];
        }
        requisicoesAjax[_0x335bde.data("divId")].push(_0x5a968f);
      }
      if (
        _0x335bde.closest(".ui-dialog").find(".ui-dialog-content:first").attr("id") ==
        $(".ui-dialog:visible:last .ui-dialog-content:visible:first").attr("id")
      ) {
        var _0x2f59a3 = false;
        _0x335bde.find("label:visible").each(function () {
          if (_0x2f59a3) return false;
          var _0x7d22ae = $(this).find("input:visible,textarea:visible,select:visible");
          if (_0x7d22ae.size() != 0) {
            _0x2f59a3 = true;
            if (_0x7d22ae.closest(".ui-tabs-panel").data("divIdRoot") != "B.I.") {
              if (!_0x7d22ae.hasClass("campo_input_data")) {
                _0x7d22ae.focus();
              }
            }
          }
        });
      }
      corrigirDirectWrite();
    },
    create: function (_0x525ccc, _0x3e3c84) {
      _0x53f278.find(".tabs .ui-tabs-nav > li:visible:first > a").trigger("click");
    },
  });
  _0x53f278.find("button").button();
  if ($.timepicker && $.timepicker.regional && $.timepicker.regional["pt-BR"]) {
    $.timepicker.setDefaults($.timepicker.regional["pt-BR"]);
  }
  var _0x2849cf = _0x53f278.find(".campo_input_data");
  _0x2849cf.datepicker({
    dateFormat: "dd/mm/yy",
  });
  _0x2849cf.datepicker("option", "dayNamesMin", ["Dom", "Seg", "Ter", "Qua", "Qui", "Sex", "Sab"]);
  _0x2849cf.datepicker("option", "monthNames", [
    "Janeiro",
    "Fevereiro",
    "Março",
    "Abril",
    "Maio",
    "Junho",
    "Julho",
    "Agosto",
    "Setembro",
    "Outubro",
    "Novembro",
    "Dezembro",
  ]);
  var _0x65eb71 = _0x53f278.find(".campo_input_datahora");
  if (_0x65eb71.size() > 0 && $.fn.datetimepicker) {
    _0x65eb71.datetimepicker({
      dateFormat: "dd/mm/yy",
      timeFormat: "HH:mm:ss",
      controlType: "select",
      closeText: "Enviar",
      dayNamesMin: ["Dom", "Seg", "Ter", "Qua", "Qui", "Sex", "Sab"],
      monthNames: [
        "Janeiro",
        "Fevereiro",
        "Março",
        "Abril",
        "Maio",
        "Junho",
        "Julho",
        "Agosto",
        "Setembro",
        "Outubro",
        "Novembro",
        "Dezembro",
      ],
      timeInput: true,
      onClose: function () {
        var _0x2b00e3 = $(this);
        if (
          _0x2b00e3.hasClass("input-editar-campo") ||
          _0x2b00e3.hasClass("input-editar-campo-rapido")
        ) {
          _0x2b00e3.data("datetimepickerSubmit", true);
          _0x2b00e3.removeClass("campo_input_datahora");
          _0x2b00e3.trigger("blur");
        }
      },
    });
  }
  _0x53f278.find(".grid").each(function () {
    var _0x5a037c = $(this);
    if (_0x5a037c.hasClass("grid-select"))
      _0x5a037c.find("tbody > tr").css({
        cursor: "pointer",
      });
    else {
    }
  });
  _0x53f278.form();
  if (
    _0x53f278.closest(".ui-dialog").find(".ui-dialog-content:first").attr("id") ==
    $(".ui-dialog:visible:last .ui-dialog-content:last:first").attr("id")
  ) {
    if (_0x8c095b && $("#gGeraAlertMsgErroForm").size() == 0) {
      var _0x53f278 = $("#" + _0x1d3878),
        _0x9dafa5 = false;
      _0x53f278.find("label:visible").each(function () {
        if (_0x9dafa5) return false;
        var _0x398052 = $(this).find("input:visible,textarea:visible,select:visible");
        if (_0x398052.size() != 0) {
          _0x9dafa5 = true;
          if (_0x398052.closest(".ui-tabs-panel").data("divIdRoot") != "B.I.") {
            if (!_0x398052.hasClass("campo_input_data")) {
              _0x398052.focus();
            }
          }
        }
      });
    }
  }
  corrigirDirectWrite();
}

function corrigeConteudo(_0x425e5e) {
  var _0x4e5c71 = $("#" + _0x425e5e);
  if (_0x4e5c71.closest(".ui-dialog-content").data("callFixEditor") == "true") {
    fixEditorSize();
  }
  if (_0x4e5c71.hasClass("content")) {
    if (_0x4e5c71.hasClass("content-2rows")) _0x4e5c71.css("height", "49.9%");
    else if (_0x4e5c71.hasClass("content-3rows")) {
      _0x4e5c71.css("height", "33.3%");
    } else {
      _0x4e5c71.css("height", "100%");
    }
    var _0x12aeb6 = _0x4e5c71.parent(),
      _0x28c752 = _0x12aeb6.find("> .buttonsBottom");
    if (_0x28c752.length > 0) {
      if (
        !_0x4e5c71.hasClass("content-2rows") ||
        (_0x4e5c71.hasClass("content-2rows") && _0x4e5c71.hasClass("content-2rows-last"))
      ) {
        const _0x39d518 = getFullHeight(_0x28c752);
        _0x4e5c71.height(getFullHeight(_0x4e5c71) - _0x39d518 - 3);
        if (_0x12aeb6.closest(".content").size() != 0) {
          _0x28c752.css("bottom", "2px");
          _0x28c752.find(".buttonsRight").css("margin-right", "0");
        }
      }
    }
  }
  if (_0x4e5c71.hasClass("content-2rows")) {
    if (_0x4e5c71.css("overflow") == "hidden") {
      _0x4e5c71.css({
        height: "49.9%",
        overflow: "auto",
      });
    }
    if (_0x4e5c71.hasClass("content-2rows-width")) {
      var _0x490594 = _0x4e5c71.attr("class"),
        _0x22e8c0 = _0x490594.match(/content-2rows-width-([0-9]+)px/);
      _0x4e5c71.height(_0x22e8c0[1]);
    } else {
      if (_0x4e5c71.prev().hasClass("content-2rows-width")) {
        var _0x490594 = _0x4e5c71.prev().attr("class"),
          _0x22e8c0 = _0x490594.match(/content-2rows-width-([0-9]+)px/),
          _0x30d666 = _0x22e8c0[1],
          _0x12aeb6 = _0x4e5c71.parent(),
          _0x192dad = 0;
        if (!_0x12aeb6.hasClass("ui-tabs-panel")) {
          var _0x28c752 = _0x12aeb6.find("> .buttonsBottom");
          if (_0x28c752.length > 0) {
            _0x192dad = getFullHeight(_0x28c752);
          }
        }
        _0x4e5c71.height(getFullHeight(_0x12aeb6) - _0x30d666 - _0x192dad - 4);
      }
    }
    if (_0x4e5c71.find("> .divToScroll > .grid").size() != 0) {
      _0x4e5c71.css("overflow", "hidden");
    }
  }
  _0x4e5c71.find(".ui-tabs").each(function (_0x35b743, _0x37aa2f) {
    var _0xb6320 = $(this);
    if (_0xb6320.closest(".content").size() == 0) return false;
    var _0x35f09d = false;
    if (_0xb6320.parent().parent().hasClass("ui-tabs-hide")) {
      _0x35f09d = true;
      _0xb6320.parent().parent().removeClass("ui-tabs-hide");
    }
    var _0x478fe7 = getFullHeight(_0x4e5c71.find("> .contentCabecalho"));
    _0x478fe7 = getFullHeight(_0x4e5c71) - Number(_0x478fe7);
    if (_0xb6320.closest(".ui-dialog").is($(".ui-dialog:first"))) {
      _0xb6320.height("100%");
    } else {
      _0xb6320.height(_0x478fe7);
    }
    var _0x35eaa2 = _0xb6320.height(),
      _0x54c045 = getFullHeight(_0xb6320.find("> .ui-tabs-nav"));
    _0xb6320.find("> .ui-tabs-panel").each(function (_0x316382, _0x3c3ccf) {
      $(this).height(_0x35eaa2 - _0x54c045 - getExtraVerticalSpace($(this)));
    });
    if (_0x35f09d) {
      _0xb6320.parent().parent().addClass("ui-tabs-hide");
    }
  });
  if (_0x4e5c71.hasClass("content-3rows")) {
    _0x4e5c71.css({
      height: "33.3%",
      overflow: "auto",
    });
    if (_0x4e5c71.hasClass("content-3rows-width")) {
      var _0x490594 = _0x4e5c71.attr("class"),
        _0x22e8c0 = _0x490594.match(/content-3rows-width-([0-9]+)px/),
        _0x3189d4 = _0x4e5c71.height() - _0x22e8c0[1];
      if (_0x3189d4 > 0) {
        _0x4e5c71.height(_0x22e8c0[1]);
        _0x4e5c71.data({
          "3RowsHeightDiff": _0x3189d4,
        });
        _0x4e5c71.find(".ui-tabs").height(_0x4e5c71.find(".ui-tabs").height() - _0x3189d4);
        _0x4e5c71
          .find(".ui-tabs-panel")
          .height(_0x4e5c71.find(".ui-tabs-panel").height() - _0x3189d4);
      }
    } else {
      var _0x4d6c7a = 0,
        _0x42ffa4 = _0x4e5c71.parent().find(".content-3rows-width");
      if (_0x42ffa4.size() > 0) {
        _0x4d6c7a = _0x42ffa4.data("3RowsHeightDiff");
      }
      if (_0x4e5c71.hasClass("content-3rows-last")) {
        _0x4e5c71.css("margin-top", spaceBtw + "px");
        _0x4d6c7a = _0x4d6c7a - spaceBtw;
      }
      _0x4e5c71.height(_0x4e5c71.height() + _0x4d6c7a);
      _0x4e5c71.find(".ui-tabs").height(_0x4e5c71.find(".ui-tabs").height() + _0x4d6c7a);
      _0x4e5c71
        .find(".ui-tabs-panel")
        .height(_0x4e5c71.find(".ui-tabs-panel").height() + _0x4d6c7a);
    }
    if (_0x4e5c71.find("> .divToScroll > .grid").size() != 0) {
      _0x4e5c71.css("overflow", "hidden");
    }
  }
  if (_0x4e5c71.hasClass("content-2columns")) {
    _0x4e5c71.css({
      width: "10px",
    });
    _0x4e5c71.css({
      width: "49.9%",
      overflow: "auto",
    });
    if (_0x4e5c71.hasClass("content-2columns-width")) {
      var _0x490594 = _0x4e5c71.attr("class"),
        _0x22e8c0 = _0x490594.match(/content-2columns-width-([0-9]+)px/),
        _0x3189d4 = _0x4e5c71.width() - _0x22e8c0[1];
      if (_0x3189d4 > 0) {
        _0x4e5c71.width(_0x22e8c0[1]);
        _0x4e5c71.data({
          "2ColumnsHeightDiff": _0x3189d4,
        });
      }
    } else {
      var _0x4d6c7a = 0,
        _0x42ffa4 = _0x4e5c71.parent().find(".content-2columns-width");
      if (_0x42ffa4.size() > 0) {
        _0x4d6c7a = _0x42ffa4.data("2ColumnsHeightDiff");
      }
      _0x4e5c71.css({
        width: "10px",
      });
      _0x4e5c71.css({
        width: "49.9%",
        overflow: "auto",
      });
      _0x4e5c71.width(_0x4e5c71.width() + _0x4d6c7a);
    }
  }
}

function divRefresh(_0x4d1241, _0x458978, _0x10dc18, _0x48c026, _0x586d7e, _0x4e920c, _0x2dc38c) {
  var _0x458978 = typeof _0x458978 == "undefined" ? false : _0x458978,
    _0x10dc18 = typeof _0x10dc18 == "undefined" ? false : _0x10dc18,
    _0x48c026 = typeof _0x48c026 == "undefined" ? true : _0x48c026,
    _0x586d7e = typeof _0x586d7e == "undefined" ? false : _0x586d7e,
    _0x4e920c = typeof _0x4e920c == "undefined" ? false : _0x4e920c,
    _0x2dc38c = typeof _0x2dc38c == "undefined" ? true : _0x2dc38c,
    _0x33783b = $("#" + _0x4d1241);
  if (_0x33783b.size() == 0) return false;
  $(".colunaAcoes").remove();
  $(".list-options-form").remove();
  abortarRequisicoesAjax(_0x33783b);
  if (_0x33783b.hasClass("ui-dialog-content")) {
    _0x458978 = false;
  }
  if (_0x48c026 && _0x48c026 != 2) {
    if (_0x48c026 == "manual") {
      _0x33783b.append(
        $(
          '<div class="loading-indicator-overlay-manual" style="width: 100%; height: 100%; position: absolute; left: 0; top: 0;"><div class="loading-indicator-manual" style="margin: auto; height: 100%;"></div></div>',
        ),
      );
    } else {
      _0x33783b.showLoading();
      _0x33783b.data("loading", 0);
    }
  }
  var _0x58cd97 =
    "ajax=true&divIdRoot=" +
    _0x33783b.data("divIdRoot") +
    "&divIdParent=" +
    _0x33783b.data("divIdParent") +
    "&divIdParentChain=" +
    _0x33783b.data("divIdParentChain") +
    "&divId=" +
    _0x33783b.data("divId") +
    "&divIdChain=" +
    _0x33783b.data("divIdChain") +
    _0x33783b.data("vars");
  if (_0x33783b.hasClass("ui-dialog-content")) {
    _0x58cd97 =
      "ajax=true&divIdRoot=" +
      _0x33783b.data("janelaIdRoot") +
      "&divIdParent=" +
      _0x33783b.data("janelaIdParent") +
      "&divIdParentChain=" +
      _0x33783b.data("janelaIdParentChain") +
      "&divId=" +
      _0x33783b.data("janelaId") +
      _0x33783b.data("janelaVars");
  }
  if (_0x586d7e) {
    _0x58cd97 = _0x58cd97 + "&linhaGridId=" + encodeURIComponent(_0x586d7e);
  }
  if (!_0x586d7e && !_0x48c026) {
    var _0x1eea14 = isempty(_0x33783b.data("loading")) ? 0 : _0x33783b.data("loading");
    _0x33783b.data("loading", _0x1eea14 + 1);
    _0x58cd97 += "&loading=" + (_0x1eea14 + 1);
  }
  if (_0x586d7e && _0x2dc38c) {
    if (!_0x4e920c) var _0x4bbbcb = _0x33783b.find('tr[id="' + _0x586d7e + '"]:first');
    else
      var _0x4bbbcb = _0x33783b.find('tbody > tr[id*="' + _0x4e920c + "-" + _0x586d7e + '"]:first');
    _0x4bbbcb.addClass("gridLinhaRefresh");
  }
  var _0x53e475 = $.ajax({
    url: _0x33783b.hasClass("ui-dialog-content")
      ? _0x33783b.data("janelaHref")
      : _0x33783b.data("href"),
    dataType: "html",
    data: _0x58cd97,
    type: "post",
    success: function (_0x1407b2) {
      if (_0x48c026 && _0x48c026 != 2 && _0x48c026 != "manual") {
        _0x33783b.hideLoading();
      }
      if (_0x48c026 && _0x48c026 != "pular") {
        const _0x2666f0 = _0x33783b.data("maximizado");
        if (_0x2666f0) {
          minimizarGrid(_0x4d1241);
        }
        _0x33783b.html(_0x1407b2);
        reloadUI(_0x4d1241);
        corrigeConteudo(_0x4d1241);
        if (_0x458978) {
          _0x33783b.find("> .buttonsBottom").remove();
        }
        corrigeGrid(_0x4d1241);
        if (_0x2666f0) {
          setTimeout(function () {
            _0x33783b
              .find(".gridTheadMaximizar")
              .find("span")
              .removeClass("ui-icon-triangle-1-n")
              .addClass("ui-icon-triangle-1-s");
            maximizarGrid(_0x4d1241);
            $("#gridMaxOverlayReload").remove();
          }, 200);
        }
      }
      if (_0x586d7e) {
        var _0x42d866 = $("<div></div>").html(_0x1407b2);
        _0x42d866.find(".gridFiltroAvancado > table").remove();
        if (_0x2dc38c) {
          _0x42d866.find("tbody > tr:not(.grid-group-divisor):first").addClass("gridLinhaRefresh");
        }
        if (!_0x4e920c) var _0x219d65 = _0x33783b.find('tr[id="' + _0x586d7e + '"]:first');
        else
          var _0x219d65 = _0x33783b.find(
            'tbody > tr[id*="' + _0x4e920c + "-" + _0x586d7e + '"]:first',
          );
        if (_0x219d65.hasClass("linhaSelecionada")) {
          _0x42d866.find("tbody > tr:not(.grid-group-divisor):first").addClass("linhaSelecionada");
        }
        if (_0x42d866.find(".gridAgrupado").length > 0) {
          if (_0x219d65.find("td[rowspan]").length > 0) {
            _0x42d866
              .find("td[rowspan=1]")
              .attr("rowspan", _0x219d65.find("td[rowspan]:first").attr("rowspan"));
          } else {
            _0x42d866.find("td[rowspan=1]").remove();
          }
        }
        if (_0x219d65.size()) {
          if (_0x42d866.find("tbody > tr:not(.grid-group-divisor):first").size() > 0) {
            var _0x15f2ea = _0x219d65.closest(".grid").find("thead.theadnormal > tr:last"),
              _0x4d254b = _0x42d866.find("thead.theadnormal > tr:last"),
              _0x52acc7 = _0x42d866.find("tbody > tr:not(.grid-group-divisor):first");
            _0x15f2ea.find("> th").each(function () {
              var _0x54983d = $(this).index();
              if (
                $(this).attr("valor") !== _0x4d254b.find("th:eq(" + _0x54983d + ")").attr("valor")
              ) {
                _0x4d254b.find("th:eq(" + _0x54983d + ")").before($(this).clone());
                _0x219d65.find("td:eq(" + _0x54983d + ")").html("-");
                _0x52acc7
                  .find("td:eq(" + _0x54983d + ")")
                  .before(_0x219d65.find("td:eq(" + _0x54983d + ")").clone());
              } else if ($(this).hasClass("colunaNaoAtualizar")) {
                _0x52acc7
                  .find("td:eq(" + _0x54983d + ")")
                  .html(_0x219d65.find("td:eq(" + _0x54983d + ")").html());
              }
            });
            var _0x1413ea = _0x219d65.find("td.colunaSelecionada"),
              _0x1ee1b6 = _0x1413ea.data("background"),
              _0x4aa318 = _0x219d65.find("td").index(_0x1413ea),
              _0xd6fc3a = _0x219d65.hasClass("linhaModoCelula");
            _0x219d65.find("> td").each(function () {
              var _0x302ce6 = $(this).index(),
                _0x1c2a20 = $(this).css("left");
              if (_0x1c2a20 != "auto") {
                _0x52acc7.find("td:eq(" + _0x302ce6 + ")").css("left", $(this).css("left"));
              }
            });
            _0x219d65.html(_0x42d866.find("tbody > tr:not(.grid-group-divisor):first").html());
            _0x219d65.find("td:first span.linhaCount").html(_0x219d65.attr("count"));
            if (_0xd6fc3a && linhaSelecionadaModoCelula) {
              _0x219d65.addClass("linhaModoCelula");
              var _0x4e59c2 = _0x219d65.find("td:eq(" + _0x4aa318 + ")");
              _0x4e59c2.data("background", _0x1ee1b6);
              _0x4e59c2.addClass("colunaSelecionada").css("background", colunaSelecionadaBackgroud);
            }
            _0x42d866.remove();
            _0x33783b.find(".grid tbody tr").unbind("click");
            var _0x42d866 = $("<div></div>").html(_0x1407b2);
            if (ultimoCampoTab.length > 0 && ultimoCampoTab[0] == _0x4e920c + "-" + _0x586d7e) {
              _0x219d65.find("td:eq(" + ultimoCampoTab[1] + ")").trigger("click");
            }
          } else {
            _0x219d65.remove();
            var _0x1f136a = 0;
            _0x33783b.find(".grid tr[count]").each(function () {
              _0x1f136a++;
              $(this).attr("count", _0x1f136a);
              $(this).find("td:first span.linhaCount").html(_0x1f136a);
            });
          }
        } else {
          var _0x2fc462 = _0x42d866.find("tbody > tr:not(.grid-group-divisor):first").attr("id"),
            _0x2dadda = _0x33783b.find('tr[id*="' + _0x2fc462 + '"]:first');
          if (!_0x2dadda.size()) {
            _0x42d866
              .find("tbody > tr:not(.grid-group-divisor):first")
              .prependTo(_0x33783b.find(".grid tbody"));
          }
          _0x42d866.remove();
          _0x33783b.find(".grid tbody tr").unbind("click");
          var _0x42d866 = $("<div></div>").html(_0x1407b2),
            _0x1f136a = 0;
          _0x33783b.find(".grid tr[count]").each(function () {
            _0x1f136a++;
            $(this).attr("count", _0x1f136a);
            $(this).find("td:first span.linhaCount").html(_0x1f136a);
          });
        }
        corrigeGrid(_0x4d1241);
        _0x42d866.remove();
      }
      if (_0x10dc18) {
        _0x10dc18(_0x1407b2, _0x33783b);
      }
      return false;
    },
  });
  if (typeof requisicoesAjax[_0x4d1241] == "undefined") {
    requisicoesAjax[_0x4d1241] = [];
  }
  requisicoesAjax[_0x4d1241].push(_0x53e475);
}

function divSetarAcaoId(_0x597a1d, _0x2335e1, _0xe16699) {
  var _0xe16699 = typeof _0xe16699 == "undefined" ? "acaoId" : _0xe16699,
    _0x1c0126 = $("#" + _0x597a1d),
    _0x41ecc9 = _0x1c0126.data("vars"),
    _0xbdb259 = false;
  if (!_0x41ecc9) {
    _0x41ecc9 = _0x1c0126.data("janelaVars");
    if (_0x41ecc9) {
      _0xbdb259 = true;
    }
  }
  if (typeof _0x41ecc9 == "undefined") {
    _0x41ecc9 = "";
  }
  var _0x179a34 = "";
  if (_0x41ecc9.match(_0xe16699 + "=")) {
    var _0x1afd65 = _0x41ecc9.split("&");
    $.each(_0x1afd65, function (_0x270042, _0x4fd48e) {
      if (_0x270042 != 0) {
        if (_0x4fd48e.match(_0xe16699 + "=")) {
          var _0x3b5d59 = _0x4fd48e.split("=");
          _0x179a34 = _0x179a34 + "&" + _0x3b5d59[0] + "=" + _0x2335e1;
        } else _0x179a34 = _0x179a34 + "&" + _0x4fd48e;
      }
    });
    if (_0xbdb259) {
      _0x1c0126.data({
        janelaVars: _0x179a34,
      });
    } else {
      _0x1c0126.data({
        vars: _0x179a34,
      });
    }
  } else if (_0xbdb259) {
    _0x1c0126.data({
      janelaVars: _0x41ecc9 + "&" + _0xe16699 + "=" + _0x2335e1,
    });
  } else {
    _0x1c0126.data({
      vars: _0x41ecc9 + "&" + _0xe16699 + "=" + _0x2335e1,
    });
  }
  return true;
}

function moveBtnsToContent(_0x450289) {
  var _0x34a40e = $("#" + _0x450289);
  if (_0x34a40e.closest(".content").parent().find("> .buttonsBottom").size() > 0) {
    if (
      typeof _0x34a40e.closest(".content").parent().find("> .buttonsBottom").attr("id") ==
      "undefined"
    )
      return false;
    if (
      _0x34a40e.find(".buttonsBottom").attr("id") !=
      _0x34a40e.closest(".content").parent().find("> .buttonsBottom").attr("id")
    ) {
      var _0x58237f = _0x34a40e.closest(".content").parent().find("> .buttonsBottom"),
        _0x2542c3 = _0x58237f.attr("id").replace(/^btns\-/, "");
      _0x58237f.appendTo($("#" + _0x2542c3));
    }
    _0x34a40e.closest(".content").parent().find("> .buttonsBottom").remove();
  }
  if (_0x34a40e.find(".buttonsBottom").size() > 0) {
    if (
      _0x34a40e.closest(".content").size() == 0 ||
      typeof _0x34a40e.find(".buttonsBottom").attr("id") == "undefined"
    )
      return false;
    _0x34a40e.find(".buttonsBottom").appendTo(_0x34a40e.closest(".content").parent());
    _0x34a40e.find(".buttonsBottom").remove();
  }
  _0x34a40e
    .closest(".ui-dialog")
    .find(".content")
    .each(function (_0x49c7cb, _0x2dbcd1) {
      corrigeConteudo($(this).attr("id"));
    });
}

(function (_0x348bcb) {
  var _0x219a60 = _0x348bcb.fn.html;
  _0x348bcb.fn.html = function (_0x20f4e8) {
    return _0x219a60.call(this, _0x20f4e8);
  };
})(jQuery);

function getDivIdTab(_0x34d1cc) {
  if (_0x34d1cc.find("> thead").size() != 0) var _0x1e107c = _0x34d1cc.attr("id");
  else {
    if (_0x34d1cc.closest(".content-2rows").size() != 0) {
      var _0x1e107c = _0x34d1cc.closest(".content-2rows").attr("id");
      if (_0x34d1cc.parent().parent().parent().parent().parent().hasClass("ui-tabs-panel")) {
        var _0x1e107c = _0x34d1cc.closest(".ui-tabs-panel").attr("id");
        if (_0x34d1cc.closest(".ui-tabs-panel").find(".content").size() != 0)
          var _0x1e107c = _0x34d1cc.closest(".ui-tabs-panel").find(".content").attr("id");
      }
    } else {
      if (_0x34d1cc.closest(".content-3rows").size() != 0) {
        var _0x1e107c = _0x34d1cc.closest(".content-3rows").attr("id");
        if (_0x34d1cc.parent().parent().parent().parent().parent().hasClass("ui-tabs-panel")) {
          var _0x1e107c = _0x34d1cc.closest(".ui-tabs-panel").attr("id");
          if (_0x34d1cc.closest(".ui-tabs-panel").find(".content").size() != 0)
            var _0x1e107c = _0x34d1cc.closest(".ui-tabs-panel").find(".content").attr("id");
        }
      } else {
        if (_0x34d1cc.closest(".ui-tabs-panel").size() != 0) {
          var _0x1e107c = _0x34d1cc.closest(".ui-tabs-panel").attr("id");
          if (_0x34d1cc.closest(".ui-tabs-panel").find(".content").size() != 0)
            var _0x1e107c = _0x34d1cc.closest(".ui-tabs-panel").find(".content").attr("id");
        } else var _0x1e107c = _0x34d1cc.closest(".content").attr("id");
      }
    }
  }
  return _0x1e107c;
}

function divIdContentAcima(_0x15e371) {
  return $("#" + _0x15e371)
    .prev(".content")
    .attr("id");
}

function divIdContentAbaixo(_0x438f9b) {
  return $("#" + _0x438f9b)
    .next(".content")
    .attr("id");
}
