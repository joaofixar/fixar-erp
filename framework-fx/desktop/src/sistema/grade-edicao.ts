// @ts-nocheck
// Edição na grade: campo, coluna, linha e totais.

function gExcluirLinha(_0x3b7c4a, _0x459f29, _0x413bdc, _0x580d4a, _0x326340, _0x2513ca) {
  var _0x515bd8 = {
    Deletar: function () {
      $("#" + _0x413bdc).showLoading();
      $.getJSON(
        "/sistema/funcoes/excluirLinha/excluir/?ajax=true&pk=" +
          encodeURIComponent(_0x3b7c4a) +
          "&pkValor=" +
          encodeURIComponent(_0x459f29) +
          "&divId=" +
          encodeURIComponent(_0x413bdc) +
          "&campoParent=" +
          encodeURIComponent(_0x580d4a) +
          "&valorParent=" +
          encodeURIComponent(_0x326340) +
          "&divReload=" +
          encodeURIComponent(_0x2513ca) +
          "&callback=?",
        function (_0x41ca3a) {
          $("#" + _0x413bdc).hideLoading();
          if (_0x41ca3a.code) {
            removerLinhaGrid(_0x413bdc, _0x41ca3a.data);
            divRefresh(_0x2513ca);
            reloadUI(_0x413bdc);
          } else {
            var _0x4a7cc4 = {
              Fechar: function () {
                $(this).dialog("destroy").remove();
              },
            };
            dialogConfirm("Erro ao Excluir Item", _0x41ca3a.data, _0x4a7cc4);
          }
        },
      );
      $(this).dialog("destroy").remove();
    },
    Cancelar: function () {
      $(this).dialog("destroy").remove();
    },
  };
  dialogConfirm("Deseja Remover?", "Atenção! Você deseja realmente remover este item?", _0x515bd8);
}

function gEditarCampo(
  _0x3c88ed,
  _0x2d5df6,
  _0x28a193,
  _0x25f80a,
  _0x3fe9d4,
  _0x5520fd,
  _0x1bc54b,
  _0x10dbde,
  _0xb43d84,
) {
  var _0x28a193 = typeof _0x28a193 == "undefined" ? "" : _0x28a193,
    _0x25f80a = typeof _0x25f80a == "undefined" ? "" : _0x25f80a,
    _0x5520fd = typeof _0x5520fd == "undefined" ? "" : _0x5520fd,
    _0x3fe9d4 = typeof _0x3fe9d4 == "undefined" ? "" : _0x3fe9d4,
    _0x1bc54b = typeof _0x1bc54b == "undefined" ? true : _0x1bc54b,
    _0x10dbde = typeof _0x10dbde == "undefined" ? false : _0x10dbde,
    _0xb43d84 = typeof _0xb43d84 == "undefined" ? true : _0xb43d84,
    _0xa68780 = _0x2d5df6.closest("tr").attr("id"),
    _0x19393e = _0x2d5df6.data("pk");
  if (_0x19393e) {
    _0xa68780 = _0xa68780 ? _0xa68780 + "|" + _0x19393e : _0x19393e;
  }
  if (linhaSelecionadaModoCelula) {
    selecionarCelula(_0x2d5df6);
  }
  if (!isempty(_0x3fe9d4)) {
    $.getJSON(
      "/sistema/funcoes/editarCampo/gGeraSelect/?ajax=true&gGeraSelect=" +
        encodeURIComponent(_0x3fe9d4) +
        "&callback=?",
      function (_0x5120aa) {
        if (_0x2d5df6.prop("nodeName") != "TD") {
          _0x2d5df6 = _0x2d5df6.closest("td");
        }
        _0x2d5df6.css("width", "auto");
        _0x2d5df6.width(_0x2d5df6.width());
        if (typeof _0x2d5df6.find("span:eq(0)").data("valorAtual") == "undefined") {
          _0x2d5df6
            .find("span:eq(0)")
            .data("valorAtual", _0x2d5df6.find("span:eq(0)").find("div").text());
          _0x2d5df6.find("span:eq(0)").find("div").remove();
        }
        var _0x13b79c = _0x2d5df6.find("span:eq(0)").html(),
          _0x426a08 = _0x2d5df6.find("span:eq(0)").data("valorAtual");
        _0x2d5df6.html("");
        if (_0x2d5df6.find("select").size() == 0) {
          var _0x34ad81 = $("<select>")
            .html(_0x5120aa.data)
            .appendTo(_0x2d5df6)
            .bind("click", function (_0x4c8ab5) {
              _0x4c8ab5.stopPropagation();
            })
            .bind("change", function (_0x145645) {
              if (typeof _0x145645.originalEvent == "undefined") return true;
              var _0x507854 = $(this),
                _0x28016b = _0x507854.closest("td"),
                _0x55d5c4 = _0x507854.closest(".content");
              if (_0xb43d84) {
                _0x55d5c4.showLoading();
              }
              var _0x58e24d = _0x28016b.data("campo-original");
              $.getJSON(
                "/sistema/funcoes/editarCampo/editar/?ajax=true&chave=" +
                  encodeURIComponent(_0xa68780) +
                  "&campo=" +
                  encodeURIComponent(_0x3c88ed) +
                  "&valor=" +
                  encodeURIComponent(_0x507854.val()) +
                  "&tipo=" +
                  encodeURIComponent(_0x25f80a) +
                  "&insert=" +
                  encodeURIComponent(_0x10dbde) +
                  "&callback=?",
                function (_0x3c03ff) {
                  if (_0xb43d84) {
                    _0x55d5c4.hideLoading();
                  }
                  if (_0x3c03ff.code) {
                    var _0x113271 = _0x507854.data("oldValue"),
                      _0x4663ac = _0x507854.val();
                    _0x28016b.html("");
                    $("<span></span>")
                      .html(_0x507854.find("option:selected").text())
                      .appendTo(_0x28016b)
                      .data("valorAtual", _0x4663ac);
                    var _0x30440f = false;
                    _0x28016b.find("label:visible").each(function () {
                      if (_0x30440f) return false;
                      var _0x17c08a = $(this).find("input:visible,textarea:visible,select:visible");
                      if (_0x17c08a.size() != 0) {
                        _0x30440f = true;
                        if (_0x17c08a.closest(".ui-tabs-panel").data("divIdRoot") != "B.I.") {
                          if (!_0x17c08a.hasClass("campo_input_data")) {
                            _0x17c08a.focus();
                          }
                        }
                      }
                    });
                    if (!isempty(_0x28a193) && _0x28a193 !== "callback")
                      window[_0x28a193](_0xa68780, _0x3c88ed, _0x113271, _0x4663ac);
                    else {
                      if (_0x28a193 == "callback") {
                        const _0x4d1741 = gridPegarDivId(_0x28016b);
                        $.ajax({
                          url: "/sistema/personalizacaoGrid/form_func-ajax/colunaEditarCallback/",
                          dataType: "html",
                          type: "POST",
                          data: {
                            ajax: true,
                            divId: _0x4d1741,
                            divIdChain: $("#" + _0x4d1741).data("divIdChain"),
                            divIdParent: $("#" + _0x4d1741).data("divIdParent"),
                            divIdParentChain: $("#" + _0x4d1741).data("divIdParentChain"),
                            gridId: $("#" + _0x4d1741).data("md5"),
                            campoId: _0x58e24d ? _0x58e24d : _0x3c88ed,
                            campoAtual: _0x4663ac,
                            campoAtualAntigo: _0x113271,
                            todosCampos: _0x28016b.closest(".linha").attr("todosCampos"),
                          },
                          success: function (_0x4eccc8) {
                            $("#" + _0x4d1741).append(_0x4eccc8);
                            return false;
                          },
                        });
                      }
                    }
                  } else {
                    divRefresh(
                      gridPegarDivId(_0x28016b),
                      true,
                      false,
                      false,
                      _0xa68780,
                      false,
                      false,
                    );
                    var _0x2fd334 = {
                      Fechar: function () {
                        $(this).dialog("destroy").remove();
                      },
                    };
                    dialogConfirm("Erro ao Editar Campo", _0x3c03ff.data, _0x2fd334);
                  }
                },
              );
              _0x145645.stopPropagation();
            });
          if (_0x1bc54b) {
            _0x34ad81.val(_0x426a08);
          }
          corrigeGrid(_0x2d5df6.closest(".content").attr("id"));
          setTimeout(function () {
            _0x34ad81.focus();
          }, 100);
        }
        reloadUI(_0x2d5df6.closest(".content").attr("id"), false);
      },
    );
    return false;
  }
  var _0x21e67a = "",
    _0xbbfaf7 = "",
    _0x21712e = "";
  if (_0x25f80a.match("moeda")) {
    var _0x571b72 = _0x25f80a.split("-");
    _0xbbfaf7 = "return(Corrige_Valor(event, this," + _0x571b72[1] + "))";
    _0x21e67a = "return(Verifica_Caracter(event, this))";
  }
  if (_0x25f80a.match("tempo")) {
    _0x21712e = "return(Formatar_Tempo(this))";
  }
  if (_0x2d5df6.find("input").size() == 0) {
    var _0x5f520d = _0x2d5df6.attr("editarRapido");
    _0x2d5df6.css("width", "auto");
    _0x2d5df6.width(_0x2d5df6.width());
    var _0x1ab336 = _0x2d5df6.find("span:eq(0)").html();
    _0x2d5df6.html("");
    _0x366de2 = "none";
    if (_0x5f520d) var _0x366de2 = "1px solid silver";
    var _0x3e7c75 = $("<input>")
      .addClass("input-editar-campo")
      .css({
        width: _0x2d5df6.width() - 10 + "px",
        "text-transform": "none",
        border: _0x366de2,
      })
      .attr({
        type: "text",
        value: _0x1ab336,
        onchange: _0xbbfaf7,
        onkeypress: _0x21e67a,
        onkeyup: _0x21712e,
        tabindex: 999999,
      })
      .data({
        oldValue: _0x1ab336,
      })
      .appendTo(_0x2d5df6);
    if (_0x5520fd == true) {
      _0x3e7c75.css("text-transform", "uppercase");
    }
    if (_0x25f80a.match("moeda")) {
      _0x3e7c75.css("text-align", "right");
    }
    if (_0x25f80a.match("dataHora")) _0x3e7c75.addClass("campo_input_datahora");
    else if (_0x25f80a.match("data") && !_0x25f80a.match("dataHora")) {
      _0x3e7c75.addClass("campo_input_data");
    }
    reloadUI(_0x2d5df6.closest(".content").attr("id"), false);
    corrigeGrid(_0x2d5df6.closest(".content").attr("id"));
    _0x3e7c75
      .focus()
      .select()
      .bind("change", function (_0x2804e6) {
        var _0x3676f0 = $(this);
        if (_0x3676f0.hasClass("campo_input_data")) {
          _0x3676f0.removeClass("campo_input_data");
          _0x3676f0.trigger("focus");
          _0x3676f0.trigger("blur");
        } else {
          if (_0x3676f0.hasClass("campo_input_datahora")) {
            _0x3676f0.trigger("focus");
            return false;
          }
        }
      })
      .bind("blur", function (_0x2cc41a) {
        var _0x2933ec = $(this),
          _0x22ff2b = _0x2933ec.data("datetimepickerSubmit") === true;
        if (typeof _0x2cc41a.originalEvent == "undefined" && !_0x22ff2b) return true;
        if (_0x22ff2b) {
          _0x2933ec.removeData("datetimepickerSubmit");
        }
        if (_0x2933ec.hasClass("campo_input_data") || _0x2933ec.hasClass("campo_input_datahora"))
          return true;
        var _0x1df9ab = _0x2933ec.closest("td"),
          _0x5be8a4 = _0x2933ec.closest(".content"),
          _0x493d70 = _0x1df9ab.data("campo-original");
        if (_0x2933ec.data("oldValue") == _0x2933ec.val()) {
          if (!_0x5f520d) {
            _0x1df9ab.html("");
            $("<span></span>").html(_0x1ab336).appendTo(_0x1df9ab);
          }
          return true;
        }
        if (_0xb43d84) {
          _0x5be8a4.showLoading();
        }
        if (prevenirColunaEditarDuplo) return true;
        prevenirColunaEditarDuplo = true;
        $.getJSON(
          "/sistema/funcoes/editarCampo/editar/?ajax=true&chave=" +
            encodeURIComponent(_0xa68780) +
            "&campo=" +
            encodeURIComponent(_0x3c88ed) +
            "&valor=" +
            encodeURIComponent(_0x2933ec.val()) +
            "&tipo=" +
            encodeURIComponent(_0x25f80a) +
            "&uppercase=" +
            encodeURIComponent(_0x5520fd) +
            "&insert=" +
            encodeURIComponent(_0x10dbde) +
            "&callback=?",
          function (_0xcbf902) {
            prevenirColunaEditarDuplo = false;
            if (_0xb43d84) {
              _0x5be8a4.hideLoading();
            }
            if (_0xcbf902.code) {
              var _0x26b7ef = _0x2933ec.data("oldValue");
              if (isset(_0xcbf902.valor)) var _0x302961 = _0xcbf902.valor;
              else var _0x302961 = _0x2933ec.val();
              if (_0x5520fd == true) {
                _0x302961 = _0x302961.toUpperCase();
              }
              if (!_0x5f520d) {
                _0x1df9ab.html("");
                $("<span></span>").html(_0x302961).appendTo(_0x1df9ab);
              }
              corrigeGrid(_0x5be8a4.attr("id"));
              if (!isempty(_0x28a193) && _0x28a193 !== "callback")
                window[_0x28a193](_0xa68780, _0x3c88ed, _0x26b7ef, _0x302961);
              else {
                if (_0x28a193 == "callback") {
                  const _0xc717ee = gridPegarDivId(_0x1df9ab);
                  $.ajax({
                    url: "/sistema/personalizacaoGrid/form_func-ajax/colunaEditarCallback/",
                    dataType: "html",
                    type: "POST",
                    data: {
                      ajax: true,
                      divId: _0xc717ee,
                      divIdChain: $("#" + _0xc717ee).data("divIdChain"),
                      divIdParent: $("#" + _0xc717ee).data("divIdParent"),
                      divIdParentChain: $("#" + _0xc717ee).data("divIdParentChain"),
                      gridId: $("#" + _0xc717ee).data("md5"),
                      campoId: _0x493d70 ? _0x493d70 : _0x3c88ed,
                      campoAtual: _0x302961,
                      campoAtualAntigo: _0x26b7ef,
                      todosCampos: _0x1df9ab.closest(".linha").attr("todosCampos"),
                    },
                    success: function (_0x42f271) {
                      $("#" + _0xc717ee).append(_0x42f271);
                      return false;
                    },
                  });
                }
              }
            } else {
              divRefresh(gridPegarDivId(_0x1df9ab), true, false, false, _0xa68780, false, false);
              var _0xaedebd = {
                Fechar: function () {
                  $(this).dialog("destroy").remove();
                },
              };
              dialogConfirm("Erro ao Editar Campo", _0xcbf902.data, _0xaedebd);
            }
          },
        );
      });
  }
  return false;
}

function gEditarCampoRapido(
  _0x2308b7,
  _0x317dc7,
  _0x4f4104,
  _0x5dec90,
  _0x1f3f32,
  _0x4cedf9,
  _0x341cd1,
  _0x489473,
  _0x460a0e,
) {
  var _0x5dec90 = typeof _0x5dec90 == "undefined" ? "" : _0x5dec90,
    _0x4cedf9 = typeof _0x4cedf9 == "undefined" ? "" : _0x4cedf9,
    _0x489473 = typeof _0x489473 == "undefined" ? false : _0x489473,
    _0x480423 = _0x317dc7.closest("tr").attr("id"),
    _0x460a0e = typeof _0x460a0e == "undefined" ? true : _0x460a0e,
    _0x26246e = "",
    _0x42df9a = "",
    _0x2deda1 = "";
  if (_0x5dec90.match("moeda")) {
    var _0x321f87 = _0x5dec90.split("-");
    _0x42df9a = "return(Corrige_Valor(event, this," + _0x321f87[1] + "))";
    _0x26246e = "return(Verifica_Caracter(event, this))";
  }
  if (_0x5dec90.match("tempo")) {
    _0x2deda1 = "return(Formatar_Tempo(this))";
  }
  if (_0x317dc7.find("input").size() == 0) {
    _0x317dc7.css("width", "auto");
    _0x317dc7.width(_0x317dc7.width());
    var _0x4f5e48 = _0x317dc7.find("span:eq(0)").html();
    _0x317dc7.html("");
    var _0x3b9542 = $("<input>")
      .addClass("input-editar-campo-rapido")
      .css({
        width: _0x317dc7.width() - 10 + "px",
        "text-transform": "none",
        border: "1px solid silver",
      })
      .attr({
        type: "text",
        value: _0x4f5e48,
        onchange: _0x42df9a,
        onkeypress: _0x26246e,
        onkeyup: _0x2deda1,
        tabindex: 999999,
      })
      .data({
        oldValue: _0x4f5e48,
      })
      .appendTo(_0x317dc7);
    if (_0x4cedf9 == true) {
      _0x3b9542.css("text-transform", "uppercase");
    }
    if (_0x5dec90.match("moeda")) {
      _0x3b9542.css("text-align", "right");
    }
    if (_0x5dec90.match("dataHora")) _0x3b9542.addClass("campo_input_datahora");
    else if (_0x5dec90.match("data")) {
      _0x3b9542.addClass("campo_input_data");
    }
    _0x3b9542
      .bind("change", function (_0x1bd751) {
        var _0x4132bf = $(this);
        if (_0x4132bf.hasClass("campo_input_data")) {
          _0x4132bf.removeClass("campo_input_data");
          _0x4132bf.trigger("focus");
          _0x4132bf.trigger("blur");
        } else {
          if (_0x4132bf.hasClass("campo_input_datahora")) {
            _0x4132bf.trigger("focus");
            return false;
          }
        }
      })
      .bind("blur", function (_0x29b54a) {
        var _0x4056ed = $(this),
          _0x510a41 = _0x4056ed.data("datetimepickerSubmit") === true;
        if (typeof _0x29b54a.originalEvent == "undefined" && !_0x510a41) return true;
        if (_0x510a41) {
          _0x4056ed.removeData("datetimepickerSubmit");
        }
        if (_0x4056ed.hasClass("campo_input_data") || _0x4056ed.hasClass("campo_input_datahora"))
          return true;
        var _0x6577cc = _0x4056ed.closest("td"),
          _0x48b0f1 = _0x4056ed.closest(".content");
        if (_0x460a0e) {
          _0x48b0f1.showLoading();
        }
        if (prevenirColunaEditarDuplo) return true;
        prevenirColunaEditarDuplo = true;
        $.getJSON(
          "/sistema/funcoes/editarCampo/editar/?ajax=true&chave=" +
            encodeURIComponent(_0x480423) +
            "&campo=" +
            encodeURIComponent(_0x2308b7) +
            "&valor=" +
            encodeURIComponent(_0x4056ed.val()) +
            "&tipo=" +
            encodeURIComponent(_0x5dec90) +
            "&uppercase=" +
            encodeURIComponent(_0x4cedf9) +
            "&insert=" +
            encodeURIComponent(_0x489473) +
            "&callback=?",
          function (_0x30d11d) {
            prevenirColunaEditarDuplo = false;
            if (_0x460a0e) {
              _0x48b0f1.hideLoading();
            }
            if (!_0x30d11d.code) {
              campoTabela = _0x480423.split("-");
              divRefresh(
                gridPegarDivId(_0x6577cc),
                true,
                false,
                false,
                campoTabela[1],
                campoTabela[0],
                false,
              );
              var _0xb38d2 = {
                Fechar: function () {
                  $(this).dialog("destroy").remove();
                },
              };
              dialogConfirm("Erro ao Editar Campo", _0x30d11d.data, _0xb38d2);
            }
          },
        );
      });
  }
  return false;
}

function gEditarColuna(_0xed645d, _0x57dc0e, _0xe4df17, _0x1d221b, _0x950c56, _0x59ded6) {
  var _0xe4df17 = typeof _0xe4df17 == "undefined" ? "" : _0xe4df17,
    _0x1d221b = typeof _0x1d221b == "undefined" ? "" : _0x1d221b,
    _0x950c56 = typeof _0x950c56 == "undefined" ? "" : _0x950c56,
    _0x586bde = $(".divToScroll:visible:last").attr("gridsql"),
    _0x20b0f3 = gridPegarDivId(_0xed645d),
    _0x20b0f3 = gridPegarDivId($(".divToScroll:visible:last")),
    _0x27afb7 = $("#" + _0x20b0f3);
  $(".colunaAcoes").remove();
  if (_0xe4df17 == "form")
    abrirJanela(
      false,
      _0x27afb7.data("divIdRoot"),
      _0x27afb7.data("divId"),
      unique(),
      "",
      "Edição de todos campos da coluna",
      _0x1d221b[0],
      "&campo=" +
        encodeURIComponent(_0x57dc0e) +
        "&tipo=" +
        encodeURIComponent(_0xe4df17) +
        "&sql=" +
        encodeURIComponent(_0x586bde) +
        "&triggerPHP=" +
        encodeURIComponent(_0x59ded6),
      [_0x1d221b[1], _0x1d221b[2]],
    );
  else {
    if (_0xe4df17 == "flag") {
      var _0x20b363 = _0x1d221b.split("|"),
        _0x580eae = {
          "Marcar Todos": function () {
            $("#" + _0x20b0f3).showLoading();
            $.ajax({
              url: "/sistema/funcoes/editarColuna/update/",
              type: "POST",
              dataType: "jsonp",
              data: {
                ajax: true,
                campo: encodeURIComponent(_0x57dc0e),
                valor: encodeURIComponent(_0x20b363[0]),
                sql: encodeURIComponent(_0x586bde),
                triggerPHP: encodeURIComponent(_0x59ded6),
                operacao: "valor",
                tipo: encodeURIComponent(_0xe4df17),
                extra: encodeURIComponent(_0x1d221b),
                usuario: encodeURIComponent(_0x950c56),
              },
            }).done(function (_0x5a0312, _0x37ca6c, _0x4dc04c) {
              $("#" + _0x20b0f3).hideLoading();
              if (_0x5a0312.code) {
                divRefresh(_0x20b0f3);
              } else {
                dialogConfirm("Erro!", _0x5a0312.data);
              }
            });
            $(this).dialog("destroy").remove();
          },
          "Desmarcar Todos": function () {
            $("#" + _0x20b0f3).showLoading();
            $.ajax({
              url: "/sistema/funcoes/editarColuna/update/",
              type: "POST",
              dataType: "jsonp",
              data: {
                ajax: true,
                campo: encodeURIComponent(_0x57dc0e),
                valor: encodeURIComponent(_0x20b363[1]),
                sql: encodeURIComponent(_0x586bde),
                triggerPHP: encodeURIComponent(_0x59ded6),
                operacao: "valor",
                tipo: encodeURIComponent(_0xe4df17),
                extra: encodeURIComponent(_0x1d221b),
                usuario: encodeURIComponent(_0x950c56),
              },
            }).done(function (_0x54312a, _0x598344, _0x127019) {
              $("#" + _0x20b0f3).hideLoading();
              if (_0x54312a.code) {
                divRefresh(_0x20b0f3);
              } else {
                dialogConfirm("Erro!", _0x54312a.data);
              }
            });
            $(this).dialog("destroy").remove();
          },
          Cancelar: function () {
            $(this).dialog("destroy").remove();
          },
        };
      dialogConfirm("Marcar/Desmarcar Todos", "Você deseja marcar ou desmarcar todos?", _0x580eae);
    } else
      abrirJanela(
        false,
        _0x27afb7.data("divIdRoot"),
        _0x27afb7.data("divId"),
        unique(),
        "",
        "Edição de todos campos da coluna",
        "/sistema/funcoes/editarColuna/contentOpcoes/",
        "&campo=" +
          encodeURIComponent(_0x57dc0e) +
          "&tipo=" +
          encodeURIComponent(_0xe4df17) +
          "&extra=" +
          encodeURIComponent(_0x1d221b) +
          "&sql=" +
          encodeURIComponent(_0x586bde) +
          "&triggerPHP=" +
          encodeURIComponent(_0x59ded6),
        [580, 200],
      );
  }
  return false;
}

function gRecarregaSelect(_0x593fe7, _0x47b1ee, _0x523748) {
  var _0x1de7cc = $("#" + _0x593fe7 + " .itemForm-" + _0x47b1ee).val();
  $("#" + _0x593fe7).showLoading();
  $.getJSON(
    "/sistema/funcoes/recarregarSelect/refresh/?ajax=true&array=" +
      encodeURIComponent(_0x523748) +
      "&callback=?",
    function (_0x2b90d2) {
      $("#" + _0x593fe7).hideLoading();
      if (_0x2b90d2.code) {
        $("#" + _0x593fe7 + " .itemForm-" + _0x47b1ee).html(_0x2b90d2.data);
        $("#" + _0x593fe7 + " .itemForm-" + _0x47b1ee).val(_0x1de7cc);
      } else {
        var _0x2a31cd = {
          Fechar: function () {
            $(this).dialog("destroy").remove();
          },
        };
        dialogConfirm("Erro!", _0x2b90d2.data, _0x2a31cd);
      }
    },
  );
}

function editarTotais(_0x46c859, _0x131d05) {
  var _0x33ac95 = gridPegarDivId(_0x46c859.target),
    _0x238cf5 = $("#" + _0x33ac95);
  abrirJanela(
    _0x46c859,
    divIdRootAberto(),
    _0x33ac95,
    unique(),
    "",
    "Totais",
    "/sistema/personalizacaoLowCode/content/editarTotais/",
    "&gridId=" +
      encodeURIComponent(_0x238cf5.data("md5")) +
      "&acaoId=" +
      (_0x131d05 ? encodeURIComponent(_0x131d05) : "") +
      "&path=" +
      encodeURIComponent(_0x238cf5.data("href")),
    [700, 450],
    false,
    false,
    "center",
  );
}
