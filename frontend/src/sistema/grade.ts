// @ts-nocheck
// Grade: montagem, navegação entre registros, filtro, totais e as janelas que ela abre.

function corrigeGrid(_0x4dcec0, _0x19e43d) {
  _0x19e43d = typeof _0x19e43d == "undefined" ? false : _0x19e43d;
  var _0x55100a = $("#" + _0x4dcec0);
  setTimeout(function () {
    _0x55100a.find(".grid").each(function () {
      $this = $(this);
      if ($this.closest(".visuEmail").size() > 0) return false;
      $this.parent().prev().find(".dropdown-toggle").dropdown();
      if ($this.closest(".nicEdit-main").size() > 0) return true;
      $div = $this.parent();
      if (!$div.is(":visible")) {
        $('li [href="#' + _0x4dcec0 + '"]').one("click", function () {
          corrigeGrid(_0x4dcec0);
        });
        return true;
      }
      if (_0x19e43d) {
        $div.removeClass("divToScroll");
        $div.parent().find(".gridTheadMaximizar").remove();
      }
      if ($div.hasClass("divToScroll")) {
        if (!$this.hasClass("noScrollLoading")) {
          $div.unbind("scroll");
          $div.bind("scroll", function () {
            $(".colunaAcoes").remove();
            $(".popover").prev().popover("destroy").data("clicked", false).data("show", false);
            var _0xea7fee = $(this).find("table").height() - $(this).height();
            if ($(this).scrollTop() > 0 && $(this).scrollTop() + 100 > _0xea7fee) {
              var _0x55164a = false;
              if ($(this).scrollTop() > _0xea7fee) {
                _0x55164a = true;
              }
              var _0xcd0683 = gridPegarDivId($(this));
              $(this).unbind("scroll");
              $(
                '<tr class="trLoading"><td colspan="300" style="text-align: left; padding-left: 128px;">Carregando mais resultados! Por favor, aguarde ...</td></tr>',
              ).appendTo($(this).find("table.grid > tbody:last"));
              if (_0x55164a) {
                $(this).scrollTop($(this).find("table").height());
              }
              divRefresh(
                _0xcd0683,
                false,
                function (_0x13f4b4, _0x99052c) {
                  const _0x469fbb = _0x99052c.find(".divToScroll");
                  _0x469fbb.find("table.grid > tbody:last tr.trLoading").remove();
                  var _0x3dedfd = $(_0x13f4b4).find("table.grid > tbody:first > *");
                  if ($(_0x13f4b4).find("table.grid > tbody > *").size() > 0) {
                    _0x3dedfd.appendTo(_0x469fbb.find("table.grid > tbody"));
                    $("<div></div>")
                      .css({
                        display: "none",
                        width: 0,
                        height: 0,
                        position: "fixed",
                      })
                      .html(_0x13f4b4)
                      .appendTo("body")
                      .remove();
                    corrigeGrid(_0xcd0683);
                  } else {
                    _0x469fbb.bind("scroll", function () {
                      $(".popover")
                        .prev()
                        .popover("destroy")
                        .data("clicked", false)
                        .data("show", false);
                    });
                  }
                },
                false,
              );
            }
          });
        }
        if (
          !$this.hasClass("gridCabecalho") &&
          $this.find("tr").length > 0 &&
          !$div.parent().hasClass("removerGridTheadMaximizar")
        ) {
          $div
            .parent()
            .find(".gridTheadMaximizar")
            .css("top", $div.position().top - 2);
        }
        updateGridHeadersWidth($this);
        return true;
      }
      $parent = $div.parent();
      $div.addClass("divToScroll");
      $parent.css({
        overflow: "hidden",
        display: "flex",
        "flex-direction": "column",
      });
      $div.css({
        width: "100%",
        height: "100%",
      });
      if ($this.closest("#oneWindow").size() != 0) return false;
      if ($div.find(".naoProcessarThead").size() > 0) return false;
      if ($parent.data("divIdRoot") == "importacaoCSV") return false;
      if ($this.hasClass("gridCabecalho")) return false;
      if (
        !$this.hasClass("gridCabecalho") &&
        $this.find("tr").length > 0 &&
        !$div.parent().hasClass("removerGridTheadMaximizar")
      ) {
        var _0x1da70c = unique(),
          _0x2c9789 = $("<div>")
            .attr({
              id: _0x1da70c,
            })
            .css({
              top: $div.position().top - 2,
            })
            .addClass("gridTheadMaximizar");
        _0x2c9789.append(
          '<span class="ui-icon ui-icon-triangle-1-n" style="cursor: pointer;"></span>',
        );
        _0x2c9789.find("span").bind("click", function () {
          if ($(this).hasClass("ui-icon-triangle-1-n")) {
            $(this).removeClass("ui-icon-triangle-1-n").addClass("ui-icon-triangle-1-s");
            maximizarGrid(_0x4dcec0);
          } else {
            $(this).removeClass("ui-icon-triangle-1-s").addClass("ui-icon-triangle-1-n");
            minimizarGrid(_0x4dcec0);
          }
        });
        _0x2c9789.prependTo($div.parent());
      }
      var _0x114e3c = [],
        _0x526564 = 0,
        _0x373f5a = 0;
      $this.find("thead th.grid-column-header").each(function () {
        var _0xd6dfd2 = $(this),
          _0x5e5b2c = _0xd6dfd2.width();
        _0xd6dfd2.css("width", _0x5e5b2c + "px");
        if (_0xd6dfd2.hasClass("grid-column-freeze")) {
          _0x526564++;
          if (_0x526564 > 1) {
            _0x373f5a += _0xd6dfd2.prevAll(".grid-column-freeze").first().outerWidth();
            _0x114e3c.push(_0x373f5a);
          }
        }
      });
      if (_0x114e3c.length > 0) {
        $this.find("tr").each(function () {
          $(this)
            .find("th.grid-column-freeze, td.grid-column-freeze")
            .each(function (_0x52ba7d) {
              if (_0x52ba7d > 0) {
                $(this).css("left", 1 + _0x114e3c[_0x52ba7d - 1] + "px");
              }
            });
        });
      }
      const _0x436dca = $this.find("> thead tr");
      if (_0x436dca.length > 1) {
        _0x436dca.each(function (_0x5e51d3) {
          if (_0x5e51d3 == 0) return;
          var _0x5538c4 = 0;
          let _0x1da568 = $(this);
          _0x1da568.prevAll("tr").each(function () {
            _0x5538c4 += $(this).outerHeight(true);
          });
          _0x1da568.find("> th").each(function () {
            $(this).css("top", _0x5538c4 + "px");
          });
        });
      }
      if ($parent.data("divIdRoot") != "B.I.") {
        if (_0x436dca.length == 1) {
          var _0x342b7f =
            'th.grid-column-header:not([valor="Y291bnRMaW5oYQ=="]):not([valor="cm93RGF0YQ=="]):not([valor="YWRkQ29sdW5h"])';
          $this
            .find("> thead")
            .sortable({
              items: _0x342b7f,
              axis: "x",
              helper: "clone",
              opacity: 0.7,
              distance: 3,
              start: function (_0xbc6a8b, _0x2c0a84) {
                $(".colunaAcoes").remove();
                var _0x4b84af = $(_0x2c0a84.item[0]);
                if (_0x4b84af.hasClass("grid-column-freeze")) {
                  _0x4b84af.css("left", "");
                }
                $(_0x2c0a84.helper[0]).css("top", "auto");
                $(this).closest("table.grid").css("table-layout", "auto");
                var _0x2e117b = $(_0x2c0a84.item.context).attr("valor"),
                  _0x5807af = 0,
                  _0x35716b = 0;
                $(this)
                  .find("th")
                  .each(function () {
                    if (!$(this).attr("valor") || $(this).attr("valor") == "Y291bnRMaW5oYQ==")
                      return;
                    _0x35716b++;
                    if (_0x2e117b == $(this).attr("valor")) {
                      _0x5807af = _0x35716b;
                      return false;
                    }
                  });
                g.ordemAlteracao = false;
                g.colunaOrdemOriginal = _0x5807af;
              },
              stop: function (_0x1e308f, _0x38f7b9) {
                $(this)
                  .find(_0x342b7f)
                  .each(function () {
                    $(this).css("width", $(this).width() + "px");
                  });
                $(_0x38f7b9.item[0]).closest("table.grid").css("table-layout", "fixed");
                if (g.ordemAlteracao) {
                  var _0x3d4b71 = $(_0x38f7b9.item.context).attr("valor");
                  if (
                    !_0x3d4b71 ||
                    _0x3d4b71 == "Y291bnRMaW5oYQ==" ||
                    $(_0x38f7b9.item.context).data("disable-order")
                  )
                    return;
                  var _0x13461a = 0,
                    _0x472dd6 = 0;
                  $(this)
                    .find("th")
                    .each(function () {
                      if (!$(this).attr("valor") || $(this).attr("valor") == "Y291bnRMaW5oYQ==")
                        return;
                      _0x472dd6++;
                      if (_0x3d4b71 == $(this).attr("valor")) {
                        _0x13461a = _0x472dd6;
                      }
                    });
                  var _0x3790f4 = $(".content:visible:last");
                  if (_0x3790f4.find(".ui-tabs-panel:visible:last").size() > 0) {
                    _0x3790f4 = _0x3790f4.find(".ui-tabs-panel:visible:last");
                  }
                  $.getJSON(
                    "/sistema/personalizacaoGrid/form_func-ajax/personalizarGrid/?ajax=true&colunaValor=" +
                      encodeURIComponent(_0x3d4b71) +
                      "&grid=" +
                      encodeURIComponent(_0x3790f4.data("md5")) +
                      "&opcao=" +
                      encodeURIComponent("colunaOrdem") +
                      "&opcaoValor=" +
                      encodeURIComponent(_0x13461a) +
                      "&colunaOrdemAntigo=" +
                      encodeURIComponent(g.colunaOrdemOriginal) +
                      "&callback=?",
                    function (_0x29e077) {
                      return false;
                    },
                  );
                }
              },
              change: function (_0x479438, _0x4bc0c0) {
                g.ordemAlteracao = true;
              },
            })
            .disableSelection();
        }
        $this.find("> thead th.grid-column-header").each(function () {
          var _0x19c06a = $(this),
            _0x9605e9 = {
              handles: "e",
              start: function (_0x1aad82, _0x3ba2e5) {
                $(".colunaAcoes").remove();
              },
              stop: function (_0x270df4, _0xfda9d1) {
                var _0x4994b9 = $(".content:visible:last");
                if (_0x4994b9.find(".ui-tabs-panel:visible:last").size() > 0) {
                  _0x4994b9 = _0x4994b9.find(".ui-tabs-panel:visible:last");
                }
                var _0x2c47bb =
                  typeof _0x4994b9.data("pesquisaGridId") == "undefined"
                    ? ""
                    : _0x4994b9.data("pesquisaGridId");
                $.ajax({
                  url: "/sistema/personalizacaoGrid/form_func-ajax/width/",
                  dataType: "jsonp",
                  type: "post",
                  data:
                    "ajax=true&coluna=" +
                    encodeURIComponent($(this).attr("valor")) +
                    "&width=" +
                    encodeURIComponent($(this).width()) +
                    "&pesquisaGridId=" +
                    encodeURIComponent(_0x2c47bb) +
                    "&grid=" +
                    encodeURIComponent(_0x4994b9.data("href")) +
                    _0x4994b9.data("vars"),
                });
              },
            };
          if (_0x436dca.length > 1) {
            _0x9605e9.alsoResize = _0x19c06a
              .closest("thead")
              .find("tr:first th")
              .eq(_0x19c06a.index());
          }
          _0x19c06a.resizable(_0x9605e9);
        });
      }
      $div.unbind("scroll");
      $div.bind("scroll", function () {
        $(".colunaAcoes").remove();
        $(".popover").prev().popover("destroy").data("clicked", false).data("show", false);
        if ($(this).find(".grid").hasClass("noScrollLoading")) return true;
        var _0x454dfa = $(this).find("table").height() - $(this).height();
        if ($(this).scrollTop() > 0 && $(this).scrollTop() + 100 > _0x454dfa) {
          var _0x1fa41f = false;
          if ($(this).scrollTop() > _0x454dfa) {
            _0x1fa41f = true;
          }
          var _0x5a635f = gridPegarDivId($(this));
          $(this).unbind("scroll");
          $(
            '<tr class="trLoading"><td colspan="300" style="text-align: left; padding-left: 128px;">Carregando mais resultados! Por favor, aguarde ...</td></tr>',
          ).appendTo($(this).find("table.grid > tbody:last"));
          if (_0x1fa41f) {
            $(this).scrollTop($(this).find("table").height());
          }
          divRefresh(
            _0x5a635f,
            false,
            function (_0x2c3ed8, _0x4a3618) {
              const _0x31be01 = _0x4a3618.find(".divToScroll");
              _0x31be01.find("table.grid > tbody:last tr.trLoading").remove();
              var _0x39ebca = false,
                _0x436790;
              if (_0x31be01.find("table.grid thead.theadagrupamento").length > 0) {
                _0x39ebca = true;
                _0x436790 = $(_0x2c3ed8).find("table.grid > *");
              } else {
                _0x436790 = $(_0x2c3ed8).find("table.grid > tbody:first > *");
              }
              if ($(_0x2c3ed8).find("table.grid > tbody > *").size() > 0) {
                if (_0x39ebca) {
                  _0x436790.appendTo(_0x31be01.find("table.grid"));
                } else {
                  _0x436790.appendTo(_0x31be01.find("table.grid > tbody"));
                }
                $("<div></div>")
                  .css({
                    display: "none",
                    width: 0,
                    height: 0,
                    position: "fixed",
                  })
                  .html(_0x2c3ed8)
                  .appendTo("body")
                  .remove();
                corrigeGrid(_0x5a635f);
              } else {
                _0x31be01.bind("scroll", function () {
                  $(".popover")
                    .prev()
                    .popover("destroy")
                    .data("clicked", false)
                    .data("show", false);
                });
              }
            },
            false,
          );
        }
      });
      $(this).closest("table.grid").css("table-layout", "fixed");
      if (typeof gridTheadCallback != "undefined") {
        gridTheadCallback();
      }
      var _0x59f02d = 0;
      $('.gridFiltro input[type="submit"]:visible').each(function () {
        _0x59f02d = $(this).attr("tabindex") > _0x59f02d ? $(this).attr("tabindex") : _0x59f02d;
      });
      $parent.find(".gridFiltro .formInput:visible").each(function () {
        _0x59f02d++;
        $(this).attr("tabindex", _0x59f02d);
      });
      $parent.find('.gridFiltro input[type="submit"]').each(function () {
        _0x59f02d++;
        $(this).attr("tabindex", _0x59f02d);
      });
    });
  }, 100);
}

function filtroOcultar(_0x11eb2b, _0x23a454, _0x449a1e, _0x1631f6, _0x2077fa) {
  _0x11eb2b.stopPropagation();
  $("#" + _0x23a454).showLoading();
  $.getJSON(
    "/sistema/personalizacaoGrid/form_func-ajax/ocultar/?ajax=true&campo=" +
      encodeURIComponent(_0x1631f6) +
      "&grid=" +
      encodeURIComponent(_0x449a1e) +
      "&titulo=" +
      encodeURIComponent(_0x2077fa) +
      "&callback=?",
    function (_0x3b25f5) {
      $("#" + _0x23a454).hideLoading();
      if (_0x3b25f5.code) divRefresh(_0x23a454, true);
      else {
        var _0x5cddab = {
          Fechar: function () {
            $(this).dialog("destroy").remove();
          },
        };
        dialogConfirm("Erro", _0x3b25f5.data, _0x5cddab);
      }
    },
  );
  return false;
}

function filtroMostrar(_0xdf49a5, _0x1b55dd, _0x1e5b4e) {
  $("#" + _0xdf49a5).showLoading();
  $.getJSON(
    "/sistema/personalizacaoGrid/form_func-ajax/mostrar/?ajax=true&campo=" +
      encodeURIComponent(_0x1e5b4e) +
      "&grid=" +
      encodeURIComponent(_0x1b55dd) +
      "&callback=?",
    function (_0x289255) {
      $("#" + _0xdf49a5).hideLoading();
      if (_0x289255.code) divRefresh(_0xdf49a5, true);
      else {
        var _0x3bfe50 = {
          Fechar: function () {
            $(this).dialog("destroy").remove();
          },
        };
        dialogConfirm("Erro", _0x289255.data, _0x3bfe50);
      }
    },
  );
  return false;
}

function filtroOrdem(_0x46ea93, _0x56f06d, _0x407bbe, _0xc65229, _0x1062fa) {
  _0x46ea93.stopPropagation();
  $("#" + _0x56f06d).showLoading();
  var _0x133afc = "";
  if (_0x46ea93.ctrlKey) {
    _0x133afc = "true";
  }
  $.getJSON(
    "/sistema/funcoes/gridFiltro/ordenar/?ajax=true&ordem=" +
      encodeURIComponent(_0xc65229) +
      "&grid=" +
      encodeURIComponent(_0x407bbe) +
      "&ascdesc=" +
      encodeURIComponent(_0x1062fa) +
      "&ctrlKey=" +
      _0x133afc +
      "&callback=?",
    function (_0x57f9ba) {
      $("#" + _0x56f06d).hideLoading();
      if (_0x57f9ba.code) divRefresh(_0x56f06d, true);
      else {
        var _0x531981 = {
          Fechar: function () {
            $(this).dialog("destroy").remove();
          },
        };
        dialogConfirm("Erro", _0x57f9ba.data, _0x531981);
      }
    },
  );
  return false;
}

function gridAudit(_0x3a70e6, _0x8febfc, _0x43a135) {
  var _0x43a135 = typeof _0x43a135 == "undefined" ? "" : _0x43a135,
    _0x3c2659 = gridPegarDivId(_0x3a70e6),
    _0x4b10de = $("#" + _0x3c2659);
  abrirJanela(
    false,
    _0x4b10de.data("divIdRoot"),
    _0x4b10de.data("divId"),
    unique(),
    "",
    "Auditoria de inclusão/alteração/exclusão de registros",
    "/etc/etc007/content/etc007ContentAuditoria/",
    "&tabela=" + encodeURIComponent(_0x8febfc) + "&id=" + encodeURIComponent(_0x43a135),
  );
}

function trocarEmp(_0xc20158, _0x54d600, _0x2bf515) {
  var _0x2bf515 = typeof _0x2bf515 == "undefined" ? "" : _0x2bf515,
    _0x1fac8e = gridPegarDivId(_0xc20158),
    _0xa148a1 = $("#" + _0x1fac8e);
  abrirJanela(
    false,
    _0xa148a1.data("divIdRoot"),
    _0xa148a1.data("divId"),
    unique(),
    "",
    "Trocar para outra empresa",
    "/sistema/funcoes/trocarEmpresa/content/",
    "&tabela=" +
      encodeURIComponent(_0x54d600) +
      "&id=" +
      encodeURIComponent(_0x2bf515) +
      "&divRefresh=" +
      encodeURIComponent(_0xa148a1.data("divIdParent")),
    [550, 140],
  );
}

function voltarId(_0x15aa9e, _0xc27a72, _0xe8d081, _0x16d8a0) {
  var _0xc27a72 = typeof _0xc27a72 == "undefined" ? "" : _0xc27a72,
    _0x450009 = _0x15aa9e.find("form:first").attr("navSql"),
    _0x56ec82 = _0x15aa9e.find("form:first").attr("orderSql");
  $.getJSON(
    "/sistema/funcoes/controleFormulario/idAnterior/?ajax=true&id=" +
      encodeURIComponent(_0xc27a72) +
      "&tabela=" +
      encodeURIComponent(_0xe8d081) +
      "&navSql=" +
      encodeURIComponent(_0x450009) +
      "&orderSql=" +
      encodeURIComponent(_0x56ec82) +
      "&callback=?",
    function (_0x26d38a) {
      if (_0x26d38a.code) {
        var _0x419358 = _0x26d38a.data,
          _0x399779 = gridPegarDivId(_0x15aa9e);
        divSetarAcaoId(_0x399779, _0x419358);
        $(_0x16d8a0).data("id", _0x419358);
        divRefresh(_0x399779, true);
      }
    },
  );
}

function avancarId(_0xd54945, _0x13458f, _0x8788f0, _0x5a1d9a) {
  var _0x13458f = typeof _0x13458f == "undefined" ? "" : _0x13458f,
    _0x1a9943 = _0xd54945.find("form:first").attr("navSql"),
    _0x564730 = _0xd54945.find("form:first").attr("orderSql");
  $.getJSON(
    "/sistema/funcoes/controleFormulario/idProximo/?ajax=true&id=" +
      encodeURIComponent(_0x13458f) +
      "&tabela=" +
      encodeURIComponent(_0x8788f0) +
      "&navSql=" +
      encodeURIComponent(_0x1a9943) +
      "&orderSql=" +
      encodeURIComponent(_0x564730) +
      "&callback=?",
    function (_0x145bae) {
      if (_0x145bae.code) {
        var _0x104e59 = _0x145bae.data,
          _0x6e1dac = gridPegarDivId(_0xd54945);
        divSetarAcaoId(_0x6e1dac, _0x104e59);
        $(_0x5a1d9a).data("id", _0x104e59);
        divRefresh(_0x6e1dac, true);
      }
    },
  );
}

function primeiroId(_0x5ab2d5, _0x40a46a, _0x396dd8, _0x83ffcf) {
  var _0x40a46a = typeof _0x40a46a == "undefined" ? "" : _0x40a46a,
    _0x7c57e5 = _0x5ab2d5.find("form:first").attr("navSql"),
    _0x144511 = _0x5ab2d5.find("form:first").attr("orderSql");
  $.getJSON(
    "/sistema/funcoes/controleFormulario/idPrimeiro/?ajax=true&id=" +
      encodeURIComponent(_0x40a46a) +
      "&tabela=" +
      encodeURIComponent(_0x396dd8) +
      "&navSql=" +
      encodeURIComponent(_0x7c57e5) +
      "&orderSql=" +
      encodeURIComponent(_0x144511) +
      "&callback=?",
    function (_0x57350) {
      if (_0x57350.code) {
        var _0x1ce989 = _0x57350.data,
          _0x2e4a59 = gridPegarDivId(_0x5ab2d5);
        divSetarAcaoId(_0x2e4a59, _0x1ce989);
        $(_0x83ffcf).data("id", _0x1ce989);
        divRefresh(_0x2e4a59, true);
      }
    },
  );
}

function ultimoId(_0x276f07, _0x30c7ed, _0x2dcbc1, _0x499c1a) {
  var _0x30c7ed = typeof _0x30c7ed == "undefined" ? "" : _0x30c7ed,
    _0x4427ab = _0x276f07.find("form:first").attr("navSql"),
    _0x39a387 = _0x276f07.find("form:first").attr("orderSql");
  $.getJSON(
    "/sistema/funcoes/controleFormulario/idUltimo/?ajax=true&id=" +
      encodeURIComponent(_0x30c7ed) +
      "&tabela=" +
      encodeURIComponent(_0x2dcbc1) +
      "&navSql=" +
      encodeURIComponent(_0x4427ab) +
      "&orderSql=" +
      encodeURIComponent(_0x39a387) +
      "&callback=?",
    function (_0x5138f5) {
      if (_0x5138f5.code) {
        var _0x39fa68 = _0x5138f5.data,
          _0x36d498 = gridPegarDivId(_0x276f07);
        divSetarAcaoId(_0x36d498, _0x39fa68);
        $(_0x499c1a).data("id", _0x39fa68);
        divRefresh(_0x36d498, true);
      }
    },
  );
}

function gridRefresh(_0x209704) {
  divRefresh(gridPegarDivId(_0x209704), true);
  return false;
}

function gridPegarDivId(_0x7f90e5) {
  var _0x329ae7 = $(_0x7f90e5),
    _0x331266 = false;
  if (_0x329ae7.closest(".gridOptTop").size() != 0) {
    _0x329ae7 = _0x329ae7.closest(".gridOptTop");
  }
  if (_0x329ae7.parent().hasClass("ui-tabs-panel")) var _0x331266 = _0x329ae7.parent().attr("id");
  else {
    if (_0x329ae7.closest(".content-2columnsOrcamento").size() != 0)
      var _0x331266 = _0x329ae7.closest(".content-2columnsOrcamento").attr("id");
    else {
      if (_0x329ae7.closest(".content-2columnsPedido").size() != 0)
        var _0x331266 = _0x329ae7.closest(".content-2columnsPedido").attr("id");
      else {
        if (_0x329ae7.closest(".content-2rows").size() != 0)
          var _0x331266 = _0x329ae7.closest(".content-2rows").attr("id");
        else {
          if (_0x329ae7.closest(".content-3rows").size() != 0)
            var _0x331266 = _0x329ae7.closest(".content-3rows").attr("id");
          else {
            if (_0x329ae7.closest(".ui-tabs-panel").size() != 0)
              var _0x331266 = _0x329ae7.closest(".ui-tabs-panel").attr("id");
            else {
              if (_0x329ae7.closest(".content").size() != 0)
                var _0x331266 = _0x329ae7.closest(".content").attr("id");
              else var _0x331266 = _0x329ae7.closest(".ui-dialog-content").attr("id");
            }
          }
        }
      }
    }
  }
  return _0x331266;
}

function abrirAgrupamento(_0x53fae8) {
  var _0x5cb9f2 = $(".content:visible:last");
  if (_0x5cb9f2.find(".ui-tabs-panel:visible:last").size() > 0) {
    _0x5cb9f2 = _0x5cb9f2.find(".ui-tabs-panel:visible:last");
  }
  var _0x4b3a25 = _0x5cb9f2.data("href") + "?ajax=true" + _0x5cb9f2.data("vars"),
    _0x3eb010 = $("#" + getDivIdTab(_0x5cb9f2))
      .data("titleTab")
      .split("||");
  _0x3eb010 = _0x3eb010[1];
  abrirJanela(
    false,
    _0x5cb9f2.data("divIdRoot"),
    _0x5cb9f2.data("divId"),
    unique(),
    "",
    "Agrupamento",
    "/sistema/funcoes/agrupamento/content/",
    "&dados=" +
      encodeURIComponent(_0x53fae8) +
      "&href=" +
      encodeURIComponent(_0x4b3a25) +
      "&tituloGrid=" +
      encodeURIComponent(_0x3eb010),
    [900, 480],
  );
}

function importacaoDeDados(_0x2e7f3b) {
  _0x2e7f3b = $("#" + gridPegarDivId(_0x2e7f3b));
  abrirJanela(
    false,
    _0x2e7f3b.data("divIdRoot"),
    _0x2e7f3b.data("divId"),
    unique(),
    "",
    "Importação de Dados",
    "/sistema/funcoes/importacaoDeDados/content/",
    "&href=" + encodeURIComponent(_0x2e7f3b.data("href")) + _0x2e7f3b.data("vars"),
  );
}

function duplicarGrid(_0xf665c5) {
  var _0x532384 = gridPegarDivId(_0xf665c5),
    _0x374bbe = $("#" + _0x532384),
    _0x1fd7ae = trim(
      $(_0xf665c5).closest(".tabs:visible").find(".ui-tabs-nav > li.ui-tabs-selected").text(),
    ),
    _0x31f21b = $(_0xf665c5).closest(".tabs:visible").closest(".content");
  if (!_0x1fd7ae) {
    _0x1fd7ae = "Grid";
  }
  divSetarAcaoId(_0x532384, _0x1fd7ae, "duplicarGrid");
  divSetarAcaoId(_0x532384, _0x31f21b.data("href"), "duplicarGridTabHref");
  divRefresh(
    _0x532384,
    true,
    function () {
      divSetarAcaoId(_0x532384, "", "duplicarGrid");
      divRefresh(_0x31f21b.data("divId"), false);
    },
    false,
  );
}

function inclusaoMultiProdutos(_0x5cb9f8) {
  _0x5cb9f8 = $("#" + gridPegarDivId(_0x5cb9f8));
  abrirJanela(
    false,
    _0x5cb9f8.data("divIdRoot"),
    _0x5cb9f8.data("divId"),
    unique(),
    "",
    "Inclusão de Produtos",
    "/sistema/funcoes/inclusaoMultiProdutos/content/",
    "&href=" + encodeURIComponent(_0x5cb9f8.data("href")) + _0x5cb9f8.data("vars"),
  );
}

function carregarTotais(_0x1bd51d) {
  var _0x3bc024 = $("#" + _0x1bd51d);
  $.ajax({
    url: _0x3bc024.data("href"),
    dataType: "html",
    data:
      "ajax=true" +
      "&divId=" +
      encodeURIComponent(_0x3bc024.data("divId")) +
      "&divIdChain=" +
      encodeURIComponent(_0x3bc024.data("divIdChain")) +
      "&divIdParent=" +
      encodeURIComponent(_0x3bc024.data("divIdParent")) +
      "&divIdParentChain=" +
      encodeURIComponent(_0x3bc024.data("divIdParentChain")) +
      "&divIdRoot=" +
      encodeURIComponent(_0x3bc024.data("divIdRoot")) +
      _0x3bc024.data("vars") +
      "&exibirTotais=true",
    success: function (_0x88174d) {
      var _0x3c62cd = $("<div></div>").html(_0x88174d);
      _0x3bc024.find(".exibirTotais").html(_0x3c62cd.find(".buttonsBottomTop").html());
      reloadUI(_0x1bd51d, true, "exibirTotais");
    },
  });
}

function chavePrimaria(_0x1708f5, _0x174d6f) {
  _0x1708f5 = _0x1708f5.split("|");
  var _0x2c25d8 = 0;
  $.each(_0x1708f5, function (_0x17ad2b, _0x520268) {
    var _0x476cfc = _0x520268.split("-");
    if (_0x476cfc[0] == _0x174d6f) {
      _0x2c25d8 = _0x476cfc[1];
    }
  });
  return _0x2c25d8;
}

function salvarGridGlobal(_0x15b389) {
  $("#" + _0x15b389).showLoading();
  var _0x6d6cf6 = $(".content:visible:last");
  if (_0x6d6cf6.find(".ui-tabs-panel:visible:last").size() > 0) {
    _0x6d6cf6 = _0x6d6cf6.find(".ui-tabs-panel:visible:last");
  }
  $.getJSON(
    "/sistema/personalizacaoGrid/form_func-ajax/salvarGridGlobal/?ajax=true&grid=" +
      encodeURIComponent(_0x6d6cf6.data("href")) +
      "&callback=?",
    function (_0x1eac96) {
      $("#" + _0x15b389).hideLoading();
      if (_0x1eac96.code) {
        var _0x31325d = {
          Fechar: function () {
            $(this).dialog("destroy").remove();
          },
        };
        dialogConfirm(
          "Operação Ok",
          "As configurações do grid foram salvas com sucesso!",
          _0x31325d,
        );
      } else {
        var _0x31325d = {
          Fechar: function () {
            $(this).dialog("destroy").remove();
          },
        };
        dialogConfirm("Erro", _0x1eac96.data, _0x31325d);
      }
    },
  );
  return false;
}

function maximizarGrid(_0x3363be) {
  var _0x42add2 = $("#" + _0x3363be),
    _0x5d1c61 = _0x42add2.find(".gridTheadMaximizar:first"),
    _0x2fd141 = _0x42add2.find("table.grid:first"),
    _0x51d3d7 = _0x5d1c61.closest(".ui-dialog").find(".content:first");
  _0x51d3d7.find(".ui-tabs-panel").css("overflow", "visible");
  _0x51d3d7.find(".content").css("overflow", "visible");
  _0x51d3d7.css("position", "relative");
  _0x51d3d7.find(".ui-tabs").css("position", "initial");
  _0x5d1c61.data("topOriginal", _0x5d1c61.css("top"));
  _0x5d1c61.css({
    "z-index": "100003",
    top: "5px",
  });
  _0x2fd141.parent().data("heightOriginal", _0x2fd141.parent().height());
  _0x2fd141.parent().data("widthOriginal", _0x2fd141.parent().width());
  _0x2fd141.parent().data("marginTopOriginal", _0x2fd141.parent().css("margin-top"));
  _0x2fd141.parent().css({
    "z-index": "100002",
    top: 7 + parseInt(_0x2fd141.parent().data("marginTopOriginal")),
    left: "0",
    right: "0",
    bottom: "0",
    position: "absolute",
    "margin-top": "",
    height: _0x51d3d7.height() - 7,
    overflow: "hidden",
  });
  setTimeout(function () {
    _0x2fd141.parent().css({
      overflow: "auto",
    });
  }, 100);
  $(
    '<div class="gridMaxOverlay" style="height: 100%; width: 100%; z-index: 100001; background: #EDE7E6 url(/hardness3/static/css/temas/padrao/images/ui-bg_dots-small_100_ede7de_2x2.png) 50% 50% repeat; position: absolute; top: 0;">',
  ).appendTo(_0x51d3d7);
  _0x42add2.data("maximizado", true);
}

function minimizarGrid(_0x48e969) {
  var _0x42f0ed = $("#" + _0x48e969),
    _0x1d9af1 = _0x42f0ed.find(".gridTheadMaximizar:first"),
    _0x27e318 = _0x42f0ed.find("table.grid:first"),
    _0x2f49e2 = _0x1d9af1.closest(".ui-dialog").find(".content:first");
  _0x2f49e2.find(".ui-tabs-panel").css("overflow", "");
  _0x2f49e2.find(".content").css("overflow", "");
  _0x2f49e2.css("position", "");
  _0x2f49e2.find(".ui-tabs").css("position", "");
  _0x1d9af1.css({
    "z-index": "",
    top: _0x1d9af1.data("topOriginal"),
  });
  _0x27e318.parent().css({
    "z-index": "",
    top: "",
    left: "",
    right: "",
    bottom: "",
    position: "",
    "margin-top": parseInt(_0x27e318.parent().data("marginTopOriginal")),
    height: _0x27e318.parent().data("heightOriginal"),
  });
  _0x2f49e2.find(".gridMaxOverlay").remove();
  _0x42f0ed.data("maximizado", false);
}

function removerLinhaGrid(_0x444374, _0x1eab8a, _0x14e60f) {
  var _0x3cef1e = $("#" + _0x444374),
    _0x379b94;
  if (_0x14e60f) {
    _0x379b94 = _0x3cef1e.find('tr[id*="' + _0x1eab8a + "-" + _0x14e60f + '"]');
  } else {
    _0x379b94 = _0x3cef1e.find('tr[id*="' + _0x1eab8a + '"]');
  }
  if (_0x379b94.hasClass("linhaSelecionada")) {
    var _0x2946d2;
    _0x2946d2 = _0x379b94.prev().size() > 0 ? _0x379b94.prev() : _0x379b94.next();
    _0x2946d2.addClass("linhaSelecionada");
    if (linhaSelecionadaModoCelula) {
      _0x2946d2.addClass("linhaModoCelula");
      var _0x19ec27 = _0x2946d2.find(
        "td:eq(" + _0x379b94.find("td").index(_0x379b94.find("td.colunaSelecionada")) + ")",
      );
      _0x19ec27.data("background", _0x19ec27.css("background"));
      _0x19ec27.addClass("colunaSelecionada").css("background", colunaSelecionadaBackgroud);
    }
  }
  _0x379b94.remove();
  var _0x3af3f4 = 0;
  _0x3cef1e.find(".grid tr[count]").each(function () {
    _0x3af3f4++;
    $(this).attr("count", _0x3af3f4);
    $(this).find("td:first span.linhaCount").html(_0x3af3f4);
  });
}

function selecionarCelula(_0x4d8845) {
  var _0x4de094 = _0x4d8845.closest("table.grid");
  if (_0x4d8845.size() > 0 && _0x4de094.size() > 0) {
    var _0x121edd = _0x4d8845.closest("tr");
    _0x4de094
      .find("tr.linhaSelecionada")
      .removeClass("linhaSelecionada")
      .removeClass("linhaModoCelula");
    _0x121edd.addClass("linhaSelecionada");
    if (linhaSelecionadaModoCelula) {
      _0x121edd.addClass("linhaModoCelula");
      var _0x2a5ba = _0x4de094.find("td.colunaSelecionada:first");
      if (_0x2a5ba.size() > 0) {
        _0x2a5ba.removeClass("colunaSelecionada");
        _0x2a5ba.css("background", _0x2a5ba.data("background"));
      }
      _0x4d8845.data("background", _0x4d8845.css("background"));
      _0x4d8845.addClass("colunaSelecionada");
      _0x4d8845.css("background", colunaSelecionadaBackgroud);
    }
  }
}

function executarCallbackRegistroGrid(
  _0x2ecf33,
  _0x56906d,
  _0x57bf68,
  _0x2cbd90,
  _0x409034,
  _0x462c37,
  _0xed300e,
  _0x554053,
  _0x560c87,
  _0xe57e35,
) {
  var _0x130630 = $(this),
    _0x3a07e9 = unique(),
    _0x3c4d7b =
      typeof _0x2ecf33 === "object"
        ? gridPegarDivId($(_0x2ecf33.target).closest(".frameworkBotoes"))
        : _0x2ecf33,
    _0x152458 = $("#" + _0x3c4d7b);
  if (_0xed300e) {
    const _0x264749 = {
      titulo: _0x56906d,
      gridId: _0x57bf68,
      id: _0x2cbd90,
      recarregar: _0x409034,
      lote: _0x462c37,
      divId: _0x3c4d7b,
      parametros: _0x560c87,
      confirmacao: _0xe57e35,
    };
    _0xed300e = _0xed300e.split(";");
    abrirJanela(
      false,
      divIdRootAberto(),
      "",
      menuId("botaoGridForm"),
      "",
      "Entrada de parâmetros",
      _0xed300e[0].replace("/form/", "/content/"),
      "&executarCallbackRegistroGrid=" + encodeURIComponent(JSON.stringify(_0x264749)),
      _0xed300e[1] ? JSON.parse(_0xed300e[1]) : [700, 200],
    );
    return;
  }
  _0x130630.prop("disabled", true);
  if (_0x462c37 === 0) {
    var _0x49e309 = _0xe57e35 ? _0xe57e35 : "Deseja iniciar o processamento?",
      _0x47715c = {
        Sim: function () {
          $(this).dialog("destroy").remove();
          idProgressBar = dialogAlert(
            _0x56906d,
            "<div id='progressBar' style='margin: 40px 10px; display: flex'><div><img src='/hardness3/static/img/loading.gif' style='width: 24px; height: 24px; margin: 6px; float: left;' /></div><div style='margin-left: 10px; line-height: 32px;'>Processando...</div></div>",
          );
          processaEtapasLoopGrid(
            idProgressBar,
            0,
            _0x56906d,
            false,
            false,
            _0x57bf68,
            _0x2cbd90,
            _0x3c4d7b,
            _0x462c37,
            _0x554053,
            _0x560c87,
            _0x3a07e9,
          );
        },
        Não: function () {
          $(this).dialog("destroy").remove();
        },
      };
    $(this).dialog("destroy").remove();
    dialogConfirm(_0x56906d, _0x49e309, _0x47715c);
  } else {
    if (_0x462c37 === "js") {
      if (_0xe57e35) {
        var _0x47715c = {
          Sim: function () {
            $(this).dialog("destroy").remove();
            processaEtapasLoopGrid(
              false,
              0,
              _0x56906d,
              false,
              false,
              _0x57bf68,
              _0x2cbd90,
              _0x3c4d7b,
              _0x462c37,
              _0x554053,
              _0x560c87,
              _0x3a07e9,
            );
          },
          Não: function () {
            $(this).dialog("destroy").remove();
          },
        };
        $(this).dialog("destroy").remove();
        dialogConfirm(_0x56906d, _0xe57e35, _0x47715c);
      } else
        processaEtapasLoopGrid(
          false,
          0,
          _0x56906d,
          false,
          false,
          _0x57bf68,
          _0x2cbd90,
          _0x3c4d7b,
          _0x462c37,
          _0x554053,
          _0x560c87,
          _0x3a07e9,
        );
    } else {
      divSetarAcaoId(_0x3c4d7b, _0x3a07e9, "cacheDados");
      divRefresh(
        _0x152458.attr("id"),
        true,
        function (_0x3cf7da) {
          var _0x1cd4cb = _0x3cf7da.match(/cacheDados \[([0-9]+)\]/);
          if (_0x1cd4cb) {
            _0x1cd4cb = _0x1cd4cb[1];
            divSetarAcaoId(_0x3c4d7b, "", "cacheDados");
            processarEtapasGrid(
              _0x56906d,
              _0x1cd4cb,
              _0x3a07e9,
              _0x57bf68,
              _0x2cbd90,
              _0x409034 ? _0x3c4d7b : false,
              _0x462c37,
              _0x554053,
              _0x560c87,
              _0x3a07e9,
              _0xe57e35,
            );
          }
        },
        "pular",
      );
    }
  }
}

function acaoClickLinha(_0x2c6050, _0x58fae5) {
  let _0x147c32 = false;
  $("#" + _0x2c6050 + " .grid tr")
    .unbind("click")
    .unbind("click")
    .bind("click", function (_0x2e84ad) {
      if (_0x147c32) return false;
      _0x147c32 = true;
      setTimeout(function () {
        _0x147c32 = false;
      }, 500);
      if (_0x2e84ad.target.nodeName != "TD" && _0x2e84ad.target.nodeName != "TR") return true;
      const _0x211e5a = JSON.parse($(this).closest(".linha").attr("todosCampos")),
        _0x51278f = gridPegarDivId($(this)),
        _0x420ec7 = {};
      let _0x4bc0cf = $("#" + _0x51278f)
        .data("vars")
        .split("&");
      $.each(_0x4bc0cf, function (_0x373712, _0x21d45d) {
        let _0x41ffdb = _0x21d45d.split("=");
        if (!_0x41ffdb[0]) return;
        _0x420ec7[_0x41ffdb[0]] = _0x41ffdb[1];
      });
      _0x58fae5(_0x2e84ad, {
        todosCampos: _0x211e5a,
        divId: $("#" + _0x51278f).data("divId"),
        divIdChain: $("#" + _0x51278f).data("divIdChain"),
        divIdRoot: $("#" + _0x51278f).data("divIdRoot"),
        divIdParent: $("#" + _0x51278f).data("divIdParent"),
        divIdParentChain: $("#" + _0x51278f).data("divIdParentChain"),
        href: $("#" + _0x51278f).data("href"),
        md5: $("#" + _0x51278f).data("md5"),
        parametros: _0x420ec7,
      });
    });
}

function atualizarLinhaGrid(_0x37b75a) {
  divRefresh(
    _0x37b75a,
    true,
    false,
    false,
    $("#" + _0x37b75a + " .grid .linhaSelecionada:first").attr("id"),
    false,
  );
}

function updateGridHeadersWidth(_0xbd4bb) {
  _0xbd4bb.css("table-layout", "auto");
  _0xbd4bb.find("thead:first th").css("width", "");
  _0xbd4bb.find("thead:first th").each(function () {
    var _0x539348 = $(this),
      _0x42cc83 = _0x539348.width();
    _0x539348.css("width", _0x42cc83 + "px");
  });
  _0xbd4bb.css("table-layout", "fixed");
}
