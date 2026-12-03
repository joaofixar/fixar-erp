// @ts-nocheck
// Aparência: zoom, tamanho da fonte, tema e layout.

function opcoesZoom() {
  $(".zoomButton")
    .unbind()
    .bind("click", function (_0x25a2d2) {
      if (!fontSizeOption) {
        var _0x10d761 = $(this);
        _0x10d761.css("z-index", 99999);
        var _0x90834 = $("<ul></ul>")
            .addClass("dropdown-menu pull-left zoomOptions")
            .attr("role", "menu")
            .css({
              display: "block",
              top: "32px",
              "margin-left": "-55px",
              position: "absolute",
              "min-width": "0px",
              width: "180px",
            }),
          _0x56784c = parseInt($("body").css("font-size")),
          _0x2b9c9d = "principal";
        $('link[rel~="stylesheet"]').each(function () {
          var _0x43af6d = ($(this).attr("href") || "").split(/[?#]/)[0],
            _0x42b0e0 = _0x43af6d.match(
              /\/static\/css\/tema-(2021|azul-claro-contraste|claro|escuro)\.css$/,
            );
          if (_0x42b0e0) {
            _0x2b9c9d = _0x42b0e0[1] == "2021" ? "azul-claro" : _0x42b0e0[1];
          }
        });
        var _0x235576 = $('<div id="layout">').appendTo("body").css("font-family");
        $(
          '<li style="color: var(--letra-dropdown-menu); text-align: center; border-bottom: 1px solid #e6e6e6; padding: 4px; margin-bottom: 4px;">Tamanho da fonte</li>',
        ).appendTo(_0x90834);
        $(
          '<li role="presentation" onclick="alterarTamanhoFonte(12);" style="text-align: left; padding: 0 10px 0 6px;"><button class="ui-button ui-widget ui-state-default ui-corner-all ui-button-text-only zoomButtonOption-P zoomButtonOption' +
            (_0x56784c == 12 ? " active" : "") +
            '">Pequena</button></li>',
        ).appendTo(_0x90834);
        $(
          '<li role="presentation" onclick="alterarTamanhoFonte(13);" style="text-align: left; padding: 0 10px 0 6px;"><button class="ui-button ui-widget ui-state-default ui-corner-all ui-button-text-only zoomButtonOption-M zoomButtonOption' +
            (_0x56784c == 13 ? " active" : "") +
            '">Média</button></li>',
        ).appendTo(_0x90834);
        $(
          '<li role="presentation" onclick="alterarTamanhoFonte(14);" style="text-align: left; padding: 0 10px 0 6px;"><button class="ui-button ui-widget ui-state-default ui-corner-all ui-button-text-only zoomButtonOption-G zoomButtonOption' +
            (_0x56784c == 14 ? " active" : "") +
            '">Grande</button></li>',
        ).appendTo(_0x90834);
        $(
          '<li style="color: var(--letra-dropdown-menu); text-align: center; border-bottom: 1px solid #e6e6e6; border-top: 1px solid #e6e6e6; padding: 4px; padding-top: 8px; margin-bottom: 4px; margin-top: 4px;">Tema de cores</li>',
        ).appendTo(_0x90834);
        $(
          '<li role="presentation" onclick="alterarTema(\'principal\');"            style="text-align: left; padding: 0 10px 0 6px;"><button class="ui-button ui-widget ui-state-default ui-corner-all ui-button-text-only zoomButtonOption-P zoomButtonOption' +
            (!_0x2b9c9d || _0x2b9c9d == "principal" ? " active" : "") +
            '">Padrão</button></li>',
        ).appendTo(_0x90834);
        $(
          '<li role="presentation" onclick="alterarTema(\'2021\');"                 style="text-align: left; padding: 0 10px 0 6px;"><button class="ui-button ui-widget ui-state-default ui-corner-all ui-button-text-only zoomButtonOption-P zoomButtonOption' +
            (_0x2b9c9d == "azul-claro" ? " active" : "") +
            '">Azul claro</button></li>',
        ).appendTo(_0x90834);
        $(
          '<li role="presentation" onclick="alterarTema(\'azul-claro-contraste\');" style="text-align: left; padding: 0 10px 0 6px;"><button class="ui-button ui-widget ui-state-default ui-corner-all ui-button-text-only zoomButtonOption-P zoomButtonOption' +
            (_0x2b9c9d == "azul-claro-contraste" ? " active" : "") +
            '">Azul claro contraste</button></li>',
        ).appendTo(_0x90834);
        $(
          '<li role="presentation" onclick="alterarTema(\'claro\');"                style="text-align: left; padding: 0 10px 0 6px;"><button class="ui-button ui-widget ui-state-default ui-corner-all ui-button-text-only zoomButtonOption-P zoomButtonOption' +
            (_0x2b9c9d == "claro" ? " active" : "") +
            '">Branco</button></li>',
        ).appendTo(_0x90834);
        $(
          '<li role="presentation" onclick="alterarTema(\'escuro\');"               style="text-align: left; padding: 0 10px 0 6px;"><button class="ui-button ui-widget ui-state-default ui-corner-all ui-button-text-only zoomButtonOption-P zoomButtonOption' +
            (_0x2b9c9d == "escuro" ? " active" : "") +
            '">Preto</button></li>',
        ).appendTo(_0x90834);
        $(
          '<li style="color: var(--letra-dropdown-menu); text-align: center; border-bottom: 1px solid #e6e6e6; border-top: 1px solid #e6e6e6; padding: 4px; padding-top: 8px; margin-bottom: 4px; margin-top: 4px;">Layout</li>',
        ).appendTo(_0x90834);
        $(
          '<li role="presentation" onclick="alterarLayout(\'padrao\');" style="text-align: left; padding: 0 10px 0 6px;"><button class="ui-button ui-widget ui-state-default ui-corner-all ui-button-text-only zoomButtonOption-P zoomButtonOption' +
            (!_0x235576 || _0x235576 == "padrao" ? " active" : "") +
            '">Padrão</button></li>',
        ).appendTo(_0x90834);
        $(
          '<li role="presentation" onclick="alterarLayout(\'expandido\');" style="text-align: left; padding: 0 10px 0 6px;"><button class="ui-button ui-widget ui-state-default ui-corner-all ui-button-text-only zoomButtonOption-P zoomButtonOption' +
            (!_0x235576 || _0x235576 == "expandido" ? " active" : "") +
            '">Expandido</button></li>',
        ).appendTo(_0x90834);
        fontSizeOption = true;
        _0x90834.appendTo(_0x10d761);
        $("body")
          .unbind("click.zoomButton")
          .bind("click.zoomButton", function (_0x212a11) {
            if (
              !$(_0x212a11.target).hasClass("zoomButton") &&
              !$(_0x212a11.target).hasClass("zoom")
            ) {
              $(".zoomOptions").hide();
              $("#topo .zoomButton").css("z-index", 1);
              fontSizeOption = false;
              $("body").unbind("click.zoomButton");
            }
          });
        $('<div class="arrow"></div>').appendTo(_0x90834);
      } else {
        $(".zoomOptions").hide();
        $("#topo .zoomButton").css("z-index", 1);
        fontSizeOption = false;
        $("body").unbind("click.zoomButton");
      }
    });
}

function fontIC(_0x3a35ab) {
  var _0x3a35ab = typeof _0x3a35ab == "undefined" ? false : _0x3a35ab;
  if (_0x3a35ab) {
    $("*").removeData("fontChange");
    setCookie("fontSize", _0x3a35ab, 0, true);
    fontICIcon(_0x3a35ab);
  }
  var _0x1d6994 = getCookie("fontSize");
  if (!_0x1d6994) return false;
  if (!$("body").data("fontChange")) {
    var _0x1b8f1d = parseInt($("body").css("font-size").replace(/px$/, ""));
    $("body").css("font-size", _0x1d6994 + "px");
    $("body").data("fontChange", true);
  }
  $(".ui-widget").each(function () {
    if (!$(this).data("fontChange")) {
      $(this).css("font-size", _0x1d6994 - 1 + "px");
      $(this).data("fontChange", true);
    }
  });
  return true;
}

function fontICIcon(_0x37cec4) {
  $("#fontSizeIcon").html("");
  if (_0x37cec4 == 12)
    $("<img>")
      .attr({
        src: "/hardness3/static/img/icon-font-decrease.png",
        title: "Diminuir tamanho da fonte.",
      })
      .css({
        cursor: "pointer",
        width: "16px",
        height: "16px",
        position: "relative",
        top: "3px",
      })
      .click(function () {
        fontIC(11);
      })
      .appendTo($("#fontSizeIcon"));
  else {
    if (_0x37cec4 == 11) {
      $("<img>")
        .attr({
          src: "/hardness3/static/img/icon-font-increase.png",
          title: "Aumentar tamanho da fonte.",
        })
        .css({
          cursor: "pointer",
          width: "16px",
          height: "16px",
          position: "relative",
          top: "3px",
        })
        .click(function () {
          fontIC(12);
        })
        .appendTo($("#fontSizeIcon"));
      $("<img>")
        .attr({
          src: "/hardness3/static/img/icon-font-decrease.png",
          title: "Diminuir tamanho da fonte.",
        })
        .css({
          cursor: "pointer",
          width: "16px",
          height: "16px",
          position: "relative",
          top: "3px",
        })
        .click(function () {
          fontIC(10);
        })
        .appendTo($("#fontSizeIcon"));
    } else if (_0x37cec4 == 10) {
      $("<img>")
        .attr({
          src: "/hardness3/static/img/icon-font-increase.png",
          title: "Aumentar tamanho da fonte.",
        })
        .css({
          cursor: "pointer",
          width: "16px",
          height: "16px",
          position: "relative",
          top: "3px",
        })
        .click(function () {
          fontIC(11);
        })
        .appendTo($("#fontSizeIcon"));
    }
  }
}

// O menu de zoom chama com 12, 13 ou 14; o shell, com o mesmo passo em texto.
function alterarTamanhoFonte(tamanho: number | string) {
  $.getJSON(
    "/sistema/funcoes/util/alterarTamanhoFonte/?ajax=true&tamanhoFonte=" +
      encodeURIComponent(tamanho) +
      "&callback=?",
    function (_0x79b4d) {
      if (_0x79b4d.code) {
        $("body").showLoading();
        setTimeout(function () {
          location.reload();
        }, 500);
      } else {
        var _0x152fc4 = {
          Fechar: function () {
            $(this).dialog("destroy").remove();
          },
        };
        dialogConfirm("Erro", _0x79b4d.data, _0x152fc4);
      }
    },
  );
}

function alterarTema(_0x324d4d, _0x4f4266 = true) {
  $.getJSON(
    "/sistema/funcoes/util/alterarTema/?ajax=true&tema=" +
      encodeURIComponent(_0x324d4d) +
      "&callback=?",
    function (_0x5c68b4) {
      if (_0x4f4266) {
        if (_0x5c68b4.code) {
          $("body").showLoading();
          setTimeout(function () {
            location.reload();
          }, 500);
        } else {
          var _0x1a9b13 = {
            Fechar: function () {
              $(this).dialog("destroy").remove();
            },
          };
          dialogConfirm("Erro", _0x5c68b4.data, _0x1a9b13);
        }
      }
    },
  );
}

function alterarLayout(_0x44564b, _0x9399e6 = true) {
  $.getJSON(
    "/sistema/funcoes/util/alterarLayout/?ajax=true&layout=" +
      encodeURIComponent(_0x44564b) +
      "&callback=?",
    function (_0x23b1e3) {
      if (_0x9399e6) {
        if (_0x23b1e3.code) {
          $("body").showLoading();
          setTimeout(function () {
            location.reload();
          }, 500);
        } else {
          var _0x4a6144 = {
            Fechar: function () {
              $(this).dialog("destroy").remove();
            },
          };
          dialogConfirm("Erro", _0x23b1e3.data, _0x4a6144);
        }
      }
    },
  );
}
