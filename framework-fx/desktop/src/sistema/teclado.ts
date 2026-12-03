// @ts-nocheck
// Teclado e foco.

/** O evento que o atalho entrega ao eventosTeclado. Só isto é usado dele. */
type EventoDeTecla = { target?: unknown; stopPropagation(): void; preventDefault(): void };

// tecla é o nome que a partida dá ao atalho: "Up", "Down", "Enter", "Esc", "Tab",
// "Shift_Tab"… interna só chega true nas chamadas que o eventosTeclado faz a si mesmo.
function eventosTeclado(tecla: string, evento: EventoDeTecla, interna?: boolean) {
  var interna = typeof interna == "undefined" ? false : interna,
    _0x3ef70c = $(":focus");
  if (
    !interna &&
    _0x3ef70c.size() > 0 &&
    (_0x3ef70c.is("textarea") ||
      _0x3ef70c.hasClass("nicEdit-main") ||
      _0x3ef70c.is("select") ||
      (evento.target && $(evento.target).is("select")) ||
      (_0x3ef70c.hasClass("campo_input_pesquisa") &&
        $(".ui-autocomplete:visible:first").size() != 0)) &&
    tecla != "Tab" &&
    tecla != "Shift_Tab"
  ) {
    if (
      evento.target &&
      $(evento.target).is("select") &&
      $(evento.target).closest("tr.linhaSelecionada").size() > 0
    ) {
      if (tecla == "Esc") {
        evento.stopPropagation();
        evento.preventDefault();
        $(evento.target).blur();
        return true;
      } else {
        if (tecla == "Left" || tecla == "Right") $(evento.target).blur();
        else return true;
      }
    } else return true;
  }
  var _0xd66d54 = false;
  if (!_0xd66d54) {
    if (_0x3ef70c.is(".ui-dialog")) {
      _0xd66d54 = _0x3ef70c.find(".ui-dialog-content:first").attr("id");
    } else {
      _0xd66d54 = _0x3ef70c.closest(".ui-dialog").find(".ui-dialog-content:first").attr("id");
    }
  }
  if (!_0xd66d54)
    for (var _0x88215e in windows) {
      for (var _0x25b6fe in windows[_0x88215e]) {
        if (windows[_0x88215e][_0x25b6fe].active) {
          _0xd66d54 = _0x25b6fe;
        }
      }
    }
  var _0x4e8f2a = $("#topoMenu #barra li a.hover");
  if (_0x4e8f2a.size() != 0) {
    if (tecla == "Up" || tecla == "Down") {
      var _0x1a1ef2 = _0x4e8f2a.closest(".menuvertical"),
        _0x5a67f5 = _0x1a1ef2.find("a"),
        _0x114e9b = _0x5a67f5.index(_0x4e8f2a),
        _0x4a6712 = tecla == "Up" ? _0x114e9b - 1 : _0x114e9b + 1;
      if (_0x4a6712 > -1 && _0x4a6712 < _0x5a67f5.size()) {
        var _0x513be4 = _0x5a67f5.eq(_0x4a6712);
        _0x4e8f2a.trigger("mouseout");
        _0x513be4.trigger("mouseover");
      } else {
        $("#topoMenu #barra li a.hover").trigger("mouseout");
        if (_0xd66d54 && $(":focus").size() == 0) {
          var _0x1c8e52 = $("#" + _0xd66d54);
          escolherFoco(_0x1c8e52);
        }
      }
    } else {
      if (tecla == "Left" || tecla == "Right") {
        _0x4e8f2a = _0x4e8f2a.closest(".menuvertical").find("a:first");
        var _0x1a1ef2 = _0x4e8f2a.closest("#barra"),
          _0x5a67f5 = _0x1a1ef2.find(".menuvertical > a"),
          _0x114e9b = _0x5a67f5.index(_0x4e8f2a),
          _0x4a6712 = tecla == "Left" ? _0x114e9b - 1 : _0x114e9b + 1;
        if (_0x4a6712 > -1 && _0x4a6712 < _0x5a67f5.size()) {
          var _0x513be4 = _0x5a67f5.eq(_0x4a6712);
          _0x4e8f2a.trigger("mouseout");
          _0x513be4.trigger("mouseover");
        }
      } else {
        if (tecla == "Esc") {
          $("#topoMenu #barra li a.hover").trigger("mouseout");
          if (_0xd66d54 && $(":focus").size() == 0) {
            var _0x1c8e52 = $("#" + _0xd66d54);
            escolherFoco(_0x1c8e52);
          }
        } else {
          if (tecla == "Enter") {
            evento.preventDefault();
            evento.stopPropagation();
            if (_0x4e8f2a.attr("onclick")) {
              _0x4e8f2a.trigger("click");
            }
            $("#topoMenu #barra li a.hover").trigger("mouseout");
            if (_0xd66d54 && $(":focus").size() == 0) {
              var _0x1c8e52 = $("#" + _0xd66d54);
              escolherFoco(_0x1c8e52);
            }
          }
        }
      }
    }
    return true;
  }
  if (_0xd66d54) {
    var _0x1c8e52 = $("#" + _0xd66d54);
    if ($(".popover").size() > 0) {
      $("body").trigger("mousedown");
      if (tecla == "Esc" || tecla == "Enter") {
        evento.preventDefault();
        evento.stopPropagation();
        return true;
      }
    }
    var _0x2d804a = ["Up", "Down", "Tab", "Shift_Tab", "Enter", "Right", "Left"],
      _0x4e33a3 = false;
    if (_0x3ef70c.size() == 0) {
      _0x4e33a3 = true;
      _0x3ef70c = _0x1c8e52.find(".grid:visible .linhaSelecionada:visible:first");
      _0x2d804a = ["Tab", "Shift_Tab", "Up", "Down"];
    }
    if (_0x2d804a.includes(tecla)) {
      var _0x52dadd = _0x1c8e52.find(".grid:visible tr.linhaSelecionada:first");
      if (_0x4e33a3 && tecla == "Up" && _0x52dadd.attr("count") == 1) {
        $gridMaxBtn = $(".gridTheadMaximizar:visible:last");
        if ($gridMaxBtn.find("span").hasClass("ui-icon-triangle-1-s")) return true;
        var _0x22dc90 = _0x52dadd.find("td.colunaSelecionada");
        _0x22dc90.data("backgroundColunaSelecionada", _0x22dc90.css("background"));
        _0x22dc90.css("background", _0x22dc90.data("background"));
        $novoFoco = _0x1c8e52.find(
          ".gridFiltroBotoes:visible:not([disabled]) button:visible:not([disabled]):first",
        );
        if ($novoFoco.size() > 0) {
          $novoFoco.focus();
        } else {
          escolherFoco(_0x1c8e52);
        }
        return true;
      }
      _0x1bd9e6 = parseInt(_0x52dadd.attr("count"));
      if (
        _0x4e33a3 &&
        tecla == "Down" &&
        $("#" + _0xd66d54 + " .grid:visible:last")
          .find('tr[count="' + (_0x1bd9e6 + 1) + '"]')
          .size() == 0
      ) {
        var _0x22dc90 = _0x52dadd.find("td.colunaSelecionada");
        if (_0x22dc90 != 0) {
          _0x22dc90.data("backgroundColunaSelecionada", _0x22dc90.css("background"));
          _0x22dc90.css("background", _0x22dc90.data("background"));
        }
      }
      if (_0x4e33a3 && (tecla == "Shift_Tab" || tecla == "Tab")) {
        var _0x22dc90 = _0x52dadd.find("td.colunaSelecionada");
        _0x22dc90.data("backgroundColunaSelecionada", _0x22dc90.css("background"));
        _0x22dc90.css("background", _0x22dc90.data("background"));
      }
      if (_0x3ef70c.size() > 0) {
        var _0x2634ac = _0x3ef70c.closest(
          ".buttonsBottomTop:visible:not([disabled]), " +
            ".ui-tabs-nav:visible:not([disabled]), " +
            ".gridFiltro:visible:not([disabled]), " +
            ".gridFiltroBotoes:visible:not([disabled]), " +
            ".formFormulario:visible:not([disabled]), " +
            ".grid:visible:last, " +
            ".buttonsBottom:visible:not([disabled]), " +
            ".ui-dialog-buttonpane",
        );
        if (
          _0x2634ac.hasClass("buttonsBottomTop") ||
          _0x2634ac.hasClass("ui-tabs-nav") ||
          _0x2634ac.hasClass("gridFiltro") ||
          _0x2634ac.hasClass("gridFiltroBotoes") ||
          _0x2634ac.hasClass("formFormulario") ||
          _0x2634ac.hasClass("buttonsBottom") ||
          _0x2634ac.hasClass("ui-dialog-buttonpane") ||
          (_0x2634ac.hasClass("grid") &&
            !_0x3ef70c.hasClass("input-editar-campo") &&
            !_0x3ef70c.hasClass("formInput") &&
            !_0x3ef70c.hasClass("input-editar-campo-rapido"))
        ) {
          if (
            tecla != "Enter" &&
            tecla != "Right" &&
            tecla != "Left" &&
            !_0x2634ac.hasClass("formFormulario")
          ) {
            evento.stopPropagation();
            evento.preventDefault();
          }
          if ((!_0x4e33a3 || interna) && (tecla == "Up" || tecla == "Down")) {
            if (_0x2634ac.hasClass("ui-dialog-buttonpane")) {
              if (_0x2634ac.closest(".ui-dialog").find(".dialogConfirm").size() > 0) return true;
            }
            var _0x5a67f5 = _0x1c8e52.find(
                ".buttonsBottomTop:visible:not([disabled]), " +
                  ".ui-tabs-nav:visible:not([disabled]), " +
                  ".gridFiltro:visible:not([disabled]), " +
                  ".gridFiltroBotoes:visible:not([disabled]), " +
                  ".formFormulario:visible:not([disabled]), " +
                  ".grid:visible:last, " +
                  ".buttonsBottom:visible:not([disabled])",
              ),
              _0x45f073 = null;
            for (var _0x1d5923 = 0; _0x1d5923 < _0x5a67f5.size(); _0x1d5923++) {
              if (_0x5a67f5.eq(_0x1d5923).hasClass("formFormulario")) _0x45f073 = _0x1d5923;
              else {
                if (_0x5a67f5.eq(_0x1d5923).hasClass("ui-tabs-nav") && _0x45f073 != null) {
                  var _0x25c37f = _0x5a67f5[_0x45f073];
                  _0x5a67f5[_0x45f073] = _0x5a67f5[_0x1d5923];
                  _0x5a67f5[_0x1d5923] = _0x25c37f;
                }
              }
            }
            var _0x114e9b = _0x5a67f5.index(_0x2634ac),
              _0x4a6712 = tecla == "Up" ? _0x114e9b - 1 : _0x114e9b + 1,
              _0x513be4 = _0x5a67f5.eq(_0x4a6712),
              _0x639025 = 0;
            while (
              _0x639025 < 10 &&
              _0x4a6712 > -1 &&
              _0x4a6712 < _0x5a67f5.size() &&
              (((_0x513be4.hasClass("buttonsBottomTop") || _0x513be4.hasClass("buttonsBottom")) &&
                _0x513be4.find("button:visible:not([disabled]):first").size() == 0) ||
                (_0x513be4.hasClass("grid") && _0x513be4.find("tbody tr").size() == 0) ||
                (_0x513be4.hasClass("formFormulario") &&
                  _0x513be4
                    .find(
                      "input:visible:not([disabled]):not([type=hidden]):first, textarea:visible:not([disabled]):not([type=hidden]):first",
                    )
                    .size() == 0) ||
                (_0x513be4.hasClass("gridFiltro") &&
                  _0x513be4.find("input:visible:not([disabled]):not([type=hidden]):first").size() ==
                    0))
            ) {
              _0x639025++;
              _0x4a6712 = tecla == "Up" ? _0x4a6712 - 1 : _0x4a6712 + 1;
              _0x513be4 = _0x5a67f5.eq(_0x4a6712);
            }
            if (_0x3ef70c.hasClass("campo_input_data")) _0x3ef70c.datepicker("hide");
            else if (_0x3ef70c.hasClass("campo_input_datahora")) {
              _0x3ef70c.datetimepicker("hide");
            }
            _0x3ef70c.blur();
            if (_0x4a6712 > -1 && _0x4a6712 < _0x5a67f5.size()) {
              if (_0x513be4.hasClass("buttonsBottomTop"))
                _0x513be4.find("button:visible:not([disabled]):first").focus();
              else {
                if (_0x513be4.hasClass("ui-tabs-nav"))
                  _0x513be4.find("li.ui-tabs-selected:visible:not([disabled])").focus();
                else {
                  if (_0x513be4.hasClass("gridFiltro"))
                    _0x513be4.find("input:visible:not([disabled]):first").first().focus();
                  else {
                    if (_0x513be4.hasClass("gridFiltroBotoes"))
                      _0x513be4.find("button:visible:not([disabled]):first").first().focus();
                    else {
                      if (_0x513be4.hasClass("formFormulario"))
                        _0x513be4
                          .find(
                            "input:visible:not([disabled]):not([type=hidden]):first, textarea:visible:not([disabled]):not([type=hidden]):first",
                          )
                          .first()
                          .focus();
                      else if (_0x513be4.hasClass("buttonsBottom")) {
                        _0x513be4.find("button:visible:not([disabled]):first").focus();
                      }
                    }
                  }
                }
              }
              if (_0x513be4.hasClass("grid")) {
                if (tecla != "Esc") {
                  _0x22dc90 = _0x52dadd.find("td.colunaSelecionada");
                  _0x22dc90.css("background", _0x22dc90.data("backgroundColunaSelecionada"));
                }
              } else return true;
            }
            if (tecla == "Up" && _0x4a6712 <= -1) {
              if ($("#topoMenu #barra li a.hover").size() == 0) {
                $("#topoMenu #barra .menuvertical:eq(0) a:first").trigger("mouseover");
              }
              return true;
            } else {
              if (_0x52dadd.size() == 0) {
              } else return true;
            }
          } else {
            if (
              tecla == "Tab" ||
              tecla == "Shift_Tab" ||
              tecla == "Right" ||
              tecla == "Left"
            ) {
              if (_0x2634ac.hasClass("buttonsBottomTop"))
                var _0x2d3f00 = _0x2634ac.find("button:visible:not([disabled])");
              else {
                if (_0x2634ac.hasClass("ui-tabs-nav"))
                  var _0x2d3f00 = _0x2634ac.find("li:visible:not([disabled])");
                else {
                  if (_0x2634ac.hasClass("gridFiltro")) {
                    if (tecla == "Right" || tecla == "Left") return true;
                    var _0x2d3f00 = _0x2634ac.find("input:visible:not([disabled])");
                  } else {
                    if (_0x2634ac.hasClass("gridFiltroBotoes"))
                      var _0x2d3f00 = _0x2634ac.find("button:visible:not([disabled])");
                    else {
                      if (_0x2634ac.hasClass("formFormulario")) return true;
                      else {
                        if (_0x2634ac.hasClass("buttonsBottom"))
                          var _0x2d3f00 = _0x2634ac.find("button:visible:not([disabled])");
                        else {
                          if (_0x2634ac.hasClass("grid")) {
                            if (tecla == "Tab") {
                              eventosTeclado("Down", evento, true);
                            } else {
                              eventosTeclado("Up", evento, true);
                            }
                            return true;
                          } else {
                            if (_0x2634ac.hasClass("ui-dialog-buttonpane"))
                              var _0x2d3f00 = _0x2634ac.find("button:visible:not([disabled])");
                          }
                        }
                      }
                    }
                  }
                }
              }
              var _0x362d2d = _0x2d3f00.index(_0x3ef70c),
                _0x279ceb =
                  tecla == "Tab" || tecla == "Right" ? _0x362d2d + 1 : _0x362d2d - 1;
              if (_0x279ceb == -1) {
                if (!_0x2634ac.hasClass("ui-dialog-buttonpane")) {
                  eventosTeclado("Up", evento, true);
                }
              } else {
                if (_0x279ceb == _0x2d3f00.size()) {
                  if (!_0x2634ac.hasClass("ui-dialog-buttonpane")) {
                    eventosTeclado("Down", evento, true);
                  }
                } else {
                  var _0x479bb5 = _0x2d3f00.eq(_0x279ceb);
                  _0x479bb5.focus();
                }
              }
              return true;
            } else {
              if (tecla == "Enter") {
                if (_0x2634ac.hasClass("ui-tabs-nav")) {
                  _0x3ef70c.find("a:visible:not([disabled]):first").trigger("click");
                  evento.stopPropagation();
                  evento.preventDefault();
                  return true;
                }
              }
            }
          }
        } else {
          if (_0x52dadd.size() == 0) {
            escolherFoco(_0x1c8e52, true);
            return true;
          }
        }
      } else {
        if (_0x3ef70c.size() == 0 && _0x52dadd.size() == 0) {
          escolherFoco(_0x1c8e52, true);
          return true;
        }
      }
    }
    if (
      (tecla == "Right" || tecla == "Left" || tecla == "Home" || tecla == "End") &&
      (_0x3ef70c.hasClass("input-editar-campo") ||
        _0x3ef70c.hasClass("formInput") ||
        _0x3ef70c.hasClass("input-editar-campo-rapido"))
    )
      return true;
    var _0x3d36ee = $("#" + _0xd66d54 + " .grid:visible:last");
    if (_0x3ef70c.size() != 0 && _0x3ef70c.closest(".grid:visible").size() != 0)
      _0x3d36ee = _0x3ef70c.closest(".grid:visible");
    else if ($("#" + _0xd66d54 + " .grid:visible tr.linhaSelecionada:first").size() != 0) {
      _0x3d36ee = _0x52dadd.closest(".grid:visible");
    }
    if (
      _0x3d36ee.closest(".ui-dialog").find(".ui-dialog-content:first").attr("id") !=
      $(".ui-dialog:visible:last .ui-dialog-content:visible:first").attr("id")
    )
      return true;
    if (_0x3d36ee.size() > 0) {
      var _0x52dadd = _0x3d36ee.find(".linhaSelecionada");
      if (!currentFocus && tecla != "Enter" && tecla != "Esc") {
        evento.stopPropagation();
        evento.preventDefault();
      }
      if (tecla != "Esc") {
        _0x22dc90 = _0x52dadd.find("td.colunaSelecionada");
        if (_0x22dc90.data("backgroundColunaSelecionada")) {
          _0x22dc90.css("background", _0x22dc90.data("backgroundColunaSelecionada"));
          _0x22dc90.data("backgroundColunaSelecionada", 0);
        }
      }
      if (
        tecla == "Esc" &&
        evento.target &&
        $(evento.target).hasClass("input-editar-campo")
      ) {
        evento.stopPropagation();
        evento.preventDefault();
        $(currentFocus).val($(currentFocus).data("oldValue"));
        $(currentFocus).blur();
        return false;
      }
      if (tecla == "Esc" && _0x52dadd.size() > 0) {
        var _0x1587c1 = $.Event("keydown", {
          keyCode: 27,
        });
        _0x1c8e52.trigger(_0x1587c1);
      }
      var _0x1bd9e6, _0x54f214;
      if (_0x52dadd.size() > 0) {
        _0x1bd9e6 = parseInt(_0x52dadd.attr("count"));
        if (linhaSelecionadaModoCelula) {
          _0x54f214 = _0x52dadd.find("td").index(_0x52dadd.find("td.colunaSelecionada"));
        }
      } else if (tecla == "Down") {
        _0x1bd9e6 = 0;
        _0x54f214 = 0;
      } else {
        _0x1bd9e6 = 1;
        _0x54f214 = 0;
      }
      var _0x4a2c50 = false,
        _0xbe8da8 = false;
      if (tecla == "Page_up") {
        if (_0x1bd9e6 == 1) {
          _0x1c8e52.find(".gridFiltro input:visible:first").focus();
          _0x3d36ee.find("tr.linhaSelecionada").removeClass("linhaSelecionada");
          return false;
        }
        var _0x4a2c50 = _0x3d36ee.find('tr[count="' + (_0x1bd9e6 - 10) + '"]');
        if (_0x4a2c50.size() == 0) {
          _0x1bd9e6 = 2;
          var _0x4a2c50 = _0x3d36ee.find('tr[count="' + (_0x1bd9e6 - 1) + '"]');
        }
        if (linhaSelecionadaModoCelula) {
          _0xbe8da8 = _0x4a2c50.find("td:eq(" + _0x54f214 + ")");
        }
      } else {
        if (tecla == "Page_down") {
          if (currentFocus) {
            $(currentFocus).blur();
          }
          var _0x4a2c50 = _0x3d36ee.find('tr[count="' + (_0x1bd9e6 + 10) + '"]');
          if (_0x4a2c50.size() == 0) {
            _0x4a2c50 = _0x3d36ee.find("tr:not('.trLoading'):last");
            if (_0x3d36ee.find("tr.trLoading").size() > 0) {
              _0x3d36ee.parent().scrollTop(_0x3d36ee.height() + 100);
            }
          }
          if (_0x4a2c50.size() == 0) return false;
          if (linhaSelecionadaModoCelula) {
            _0xbe8da8 = _0x4a2c50.find("td:eq(" + _0x54f214 + ")");
          }
        } else {
          if (tecla == "Up") {
            _0x3ef70c.blur();
            var _0x4a2c50 = _0x3d36ee.find('tr[count="' + (_0x1bd9e6 - 1) + '"]');
            if (_0x1bd9e6 == 1) return false;
            if (linhaSelecionadaModoCelula) {
              _0xbe8da8 = _0x4a2c50.find("td:eq(" + _0x54f214 + ")");
            }
          } else {
            if (tecla == "Down") {
              _0x3ef70c.blur();
              var _0x4a2c50 = _0x3d36ee.find('tr[count="' + (_0x1bd9e6 + 1) + '"]');
              if (_0x4a2c50.size() == 0) {
                if (_0x3d36ee.find("tr.trLoading").size() > 0) {
                  _0x3d36ee.parent().scrollTop(_0x3d36ee.height() + 100);
                  return false;
                }
                eventosTeclado("Down", evento, true);
                return true;
              }
              if (linhaSelecionadaModoCelula) {
                _0xbe8da8 = _0x4a2c50.find("td:eq(" + _0x54f214 + ")");
              }
            } else {
              if (tecla == "Enter") {
                if (
                  _0x3ef70c.hasClass("input-editar-campo") &&
                  !_0x3ef70c.hasClass("input-editar-campo-rapido")
                ) {
                  if (_0x3ef70c.closest("tr").next().size() > 0) {
                    eventosTeclado("Down", evento);
                  }
                  return true;
                }
                if (currentFocus && !_0x3ef70c.hasClass("linhaSelecionada")) return true;
                if (_0x3ef70c.hasClass("ui-button")) {
                  _0x3ef70c.removeClass("ui-state-active");
                  return true;
                }
                setTimeout(function () {
                  if (!linhaSelecionadaModoCelula)
                    _0x3d36ee.find("tr.linhaSelecionada:visible:first").trigger("click");
                  else {
                    var _0x45d58b = _0x3d36ee.find(
                        "tr.linhaSelecionada:first td.colunaSelecionada:first",
                      ),
                      _0x2fb5ed = _0x45d58b.find('input[type="checkbox"]');
                    if (_0x45d58b.find("*[onclick]").size() > 0) {
                      _0x45d58b.find("*[onclick]")[0].onclick();
                      if (_0x2fb5ed.size() > 0) {
                        _0x2fb5ed.prop("checked", _0x2fb5ed.prop("checked") ? false : true);
                      }
                    } else {
                      if (_0x45d58b.attr("onclick")) _0x45d58b.trigger("click");
                      else if (_0x2fb5ed.size() > 0) {
                        _0x2fb5ed.prop("checked", _0x2fb5ed.prop("checked") ? false : true);
                      } else {
                        _0x3d36ee.find("tr.linhaSelecionada:visible:first").trigger("click");
                      }
                    }
                  }
                }, 10);
                return false;
              } else {
                if (tecla == "Home") {
                  if (!linhaSelecionadaModoCelula) {
                    var _0x277d99 = _0x1c8e52.find(".divToScroll:visible").scrollLeft(),
                      _0x4a901c = _0x1c8e52.find(".divToScroll:visible").width();
                    _0x1c8e52.find(".divToScroll:visible").scrollLeft(_0x277d99 - _0x4a901c * 0.8);
                  } else {
                    _0x3ef70c.blur();
                    if (_0x52dadd.size() > 0) {
                      var _0x4a2c50 = _0x52dadd;
                      _0xbe8da8 = _0x4a2c50.find("td:eq(" + (_0x54f214 - 4) + ")");
                      if (_0xbe8da8.size() == 0) {
                        _0xbe8da8 = _0x4a2c50.find("td:first");
                      }
                    }
                  }
                } else {
                  if (tecla == "End") {
                    if (!linhaSelecionadaModoCelula) {
                      var _0x277d99 = _0x1c8e52.find(".divToScroll:visible").scrollLeft(),
                        _0x4a901c = _0x1c8e52.find(".divToScroll:visible").width();
                      _0x1c8e52
                        .find(".divToScroll:visible")
                        .scrollLeft(_0x277d99 + _0x4a901c * 0.8);
                    } else {
                      _0x3ef70c.blur();
                      if (_0x52dadd.size() > 0) {
                        var _0x4a2c50 = _0x52dadd;
                        _0xbe8da8 = _0x4a2c50.find("td:eq(" + (_0x54f214 + 4) + ")");
                        if (_0xbe8da8.size() == 0) {
                          _0xbe8da8 = _0x4a2c50.find("td:last");
                        }
                      }
                    }
                  } else {
                    if (tecla == "Alt_E") {
                      var _0x52dadd = _0x3d36ee.find(".linhaSelecionada");
                      if (_0x52dadd.size() > 0) {
                        _0x52dadd.find(".campoEditavel:first").trigger("click");
                      }
                    } else {
                      if (tecla == "Alt_D") {
                        var _0x52dadd = _0x3d36ee.find(".linhaSelecionada");
                        if (_0x52dadd.size() > 0) {
                          _0x52dadd.find(".ui-icon-circle-close:first").parent().trigger("click");
                        }
                      } else {
                        if (tecla == "Tab" || tecla == "Shift_Tab") {
                          ultimoCampoTab = [];
                          if (
                            ($(currentFocus).hasClass("input-editar-campo") ||
                              $(currentFocus).hasClass("formInput")) &&
                            !$(currentFocus).hasClass("input-editar-campo-rapido")
                          ) {
                            if (tecla == "Tab")
                              var _0x4c1cd6 = $(currentFocus)
                                .closest("td")
                                .nextAll(".campoEditavel:first");
                            else
                              var _0x4c1cd6 = $(currentFocus)
                                .closest("td")
                                .prevAll(".campoEditavel:first");
                            if (_0x4c1cd6.size() == 0) {
                              if (tecla == "Tab")
                                var _0x4c1cd6 = $(currentFocus)
                                  .closest("tr")
                                  .next()
                                  .find(".campoEditavel:first");
                              else
                                var _0x4c1cd6 = $(currentFocus)
                                  .closest("tr")
                                  .prev()
                                  .find(".campoEditavel:last");
                              if (_0x4c1cd6.size() > 0) {
                                if (tecla == "Tab") {
                                  eventosTeclado("Down", evento);
                                } else {
                                  eventosTeclado("Up", evento);
                                }
                                evento.stopPropagation();
                                evento.preventDefault();
                              }
                            } else {
                              if (linhaSelecionadaModoCelula) {
                                var _0x4a2c50 = _0x52dadd;
                                _0xbe8da8 = _0x4c1cd6;
                              }
                              ultimoCampoTab = [
                                _0x4c1cd6.closest("tr").attr("id"),
                                _0x4c1cd6.closest("tr").find("td").index(_0x4c1cd6),
                              ];
                              _0x4c1cd6.trigger("click");
                              evento.stopPropagation();
                              evento.preventDefault();
                            }
                          }
                        } else {
                          if (tecla == "Left") {
                            _0x3ef70c.blur();
                            if (linhaSelecionadaModoCelula && _0x52dadd.size() > 0) {
                              var _0x4a2c50 = _0x52dadd;
                              _0xbe8da8 = _0x4a2c50.find("td:eq(" + (_0x54f214 - 1) + ")");
                            }
                          } else {
                            if (tecla == "Right") {
                              _0x3ef70c.blur();
                              if (linhaSelecionadaModoCelula && _0x52dadd.size() > 0) {
                                var _0x4a2c50 = _0x52dadd;
                                _0xbe8da8 = _0x4a2c50.find("td:eq(" + (_0x54f214 + 1) + ")");
                              }
                            }
                          }
                        }
                      }
                    }
                  }
                }
              }
            }
          }
        }
      }
      if (_0x4a2c50) {
        if (linhaSelecionadaModoCelula && _0xbe8da8.size() == 0) return true;
        _0x52dadd.removeClass("linhaSelecionada").removeClass("linhaModoCelula");
        var _0x22dc90 = _0x52dadd.find("td.colunaSelecionada");
        _0x22dc90.removeClass("colunaSelecionada");
        _0x22dc90.css("background", _0x22dc90.data("background"));
        _0x4a2c50.addClass("linhaSelecionada");
        if (linhaSelecionadaModoCelula) {
          _0x4a2c50.addClass("linhaModoCelula");
          _0xbe8da8.data("background", _0xbe8da8.css("background"));
          _0xbe8da8.addClass("colunaSelecionada");
          _0xbe8da8.css("background", colunaSelecionadaBackgroud);
        }
        if (_0x4a2c50.hasClass("color1")) {
        }
        var _0x41ac77 = 0,
          _0x377fd7 = 0;
        if (_0x1c8e52.find(".divToScroll:visible:last tr.linhaSelecionada").size() > 0)
          var _0x41ac77 = _0x1c8e52
              .find(".divToScroll:visible:last tr.linhaSelecionada")
              .offset().top,
            _0x377fd7 = _0x1c8e52
              .find(".divToScroll:visible:last tr.linhaSelecionada")
              .outerHeight();
        var _0x39f8a7 = _0x1c8e52.find(".divToScroll:visible:last").offset().top,
          _0x8a10da = _0x1c8e52.find(".divToScroll:visible:last").outerHeight(),
          _0x32f07a = _0x1c8e52.find(".divToScroll:visible:last").scrollTop();
        if (_0x41ac77 - _0x39f8a7 + _0x377fd7 > _0x8a10da - 20)
          _0x1c8e52
            .find(".divToScroll:visible:last")
            .scrollTop(1 + _0x32f07a + _0x41ac77 - _0x39f8a7 + _0x377fd7 - (_0x8a10da - 20));
        else if (_0x41ac77 - _0x39f8a7 < 0) {
          _0x1c8e52
            .find(".divToScroll:visible:last")
            .scrollTop(1 + _0x32f07a + (_0x41ac77 - _0x39f8a7) - 10);
        }
        if (linhaSelecionadaModoCelula) {
          var _0x4e763d = _0xbe8da8.offset().left,
            _0x277d99 = _0x1c8e52.find(".divToScroll:visible:last").offset().left,
            _0x4a901c = _0x1c8e52.find(".divToScroll:visible:last").width(),
            _0xcda591 = _0xbe8da8.outerWidth(),
            _0x45e8c5 = _0x1c8e52.find(".divToScroll:visible:last").scrollLeft();
          if (_0x4e763d - _0x277d99 + _0xcda591 > _0x4a901c - 20)
            _0x1c8e52
              .find(".divToScroll:visible:last")
              .scrollLeft(_0x45e8c5 + _0x4e763d - _0x277d99 + _0xcda591 - (_0x4a901c - 20));
          else if (_0x4e763d - _0x277d99 < 0) {
            _0x1c8e52
              .find(".divToScroll:visible:last")
              .scrollLeft(_0x45e8c5 + (_0x4e763d - _0x277d99) - 10);
          }
        }
        return false;
      }
      return true;
    }
  } else {
    if ($("#topoMenu #barra li a.hover").size() == 0) {
      if (tecla == "Up" || tecla == "Down" || tecla == "Left")
        $("#topoMenu #barra .menuvertical:eq(0) a:first").trigger("mouseover");
      else if (tecla == "Right") {
        $("#topoMenu #barra .menuvertical:eq(1) a:first").trigger("mouseover");
      }
    }
    return true;
  }
}

function escolherFoco(_0x5eab83, _0x2bfed0) {
  var _0x2bfed0 = typeof _0x2bfed0 == "undefined" ? false : _0x2bfed0,
    _0x349b05;
  if (_0x2bfed0) {
    _0x349b05 = _0x5eab83.find(".grid:visible:last tbody tr:visible:first");
    if (_0x349b05.size() > 0) {
      _0x349b05.addClass("linhaSelecionada");
      if (linhaSelecionadaModoCelula) {
        _0x349b05.addClass("linhaModoCelula");
        var _0x281316 = _0x349b05.find("td:visible:first");
        _0x281316.data("background", _0x281316.css("background"));
        _0x281316.addClass("colunaSelecionada");
        _0x281316.css("background", colunaSelecionadaBackgroud);
      }
      return true;
    }
  }
  _0x349b05 = _0x5eab83.find(
    ".gridFiltro:visible:not([disabled]) input:visible:not([disabled]):first",
  );
  if (_0x349b05.size() > 0) {
    _0x349b05.focus();
    return true;
  }
  _0x349b05 = _0x5eab83.find(
    ".formFormulario:visible:not([disabled]) input:visible:not([disabled]):not([type=hidden]):first",
  );
  if (_0x349b05.size() > 0) {
    _0x349b05.focus();
    return true;
  }
  _0x349b05 = _0x5eab83.find(
    ".formFormulario:visible:not([disabled]) textarea:visible:not([disabled]):not([type=hidden]):first",
  );
  if (_0x349b05.size() > 0) {
    _0x349b05.focus();
    return true;
  }
  _0x349b05 = _0x5eab83.find(
    ".buttonsBottomTop:visible:not([disabled]) button:visible:not([disabled]):first",
  );
  if (_0x349b05.size() > 0) {
    _0x349b05.focus();
    return true;
  }
  _0x349b05 = _0x5eab83.find(
    ".ui-tabs-nav:visible:not([disabled]):first li.ui-tabs-selected:visible:not([disabled]):first",
  );
  if (_0x349b05.size() > 0) {
    _0x349b05.focus();
    return true;
  }
  _0x349b05 = _0x5eab83.find(
    ".buttonsBottom:visible:not([disabled]) button:visible:not([disabled]):first",
  );
  if (_0x349b05.size() > 0) {
    _0x349b05.focus();
    return true;
  }
  _0x349b05 = _0x5eab83.find(".ui-dialog-buttonpane button:visible:not([disabled]):first");
  if (_0x349b05.size() > 0) {
    _0x349b05.focus();
    return true;
  }
}
