// @ts-nocheck
// Notificações, alertas e mensagens.

function acoesNotificacoes() {
  $("#messageAlert .click")
    .unbind()
    .click(function (_0x4116b9) {
      $("#messageAlert").css("z-index", 99999);
      $("#messageAlert .messages span:first").html("Notificações");
      $("#messageAlert .mensagemenviada").hide();
      $("#messageAlert .body").show();
      $("#messageAlert .body .itemAgendado").remove();
      $("#messageAlert .alerts").data("piscando", 0);
      $("#messageAlert .alerts").css({
        "font-size": "14px",
        background: "none",
      });
      if (!messageAlertHover) {
        $("#messageAlert .boxenviarmensagem").hide();
        $("#messageAlert .messages").show();
        messageAlertHover = true;
        $("body")
          .unbind("click.message")
          .bind("click.message", function (_0x54855a) {
            $("#messageAlert .alerts").data("piscando", 0);
            $("#messageAlert .alerts").css("font-size", "14px");
            if (
              !$(_0x54855a.target).hasClass("icone") &&
              !$(_0x54855a.target).hasClass("alerts") &&
              !$(_0x54855a.target).hasClass("exibirOcultarNotificacoes") &&
              !$(_0x54855a.target).hasClass("refreshNotifications") &&
              $(_0x54855a.target).closest(".ui-datepicker-calendar").size() == 0
            ) {
              $("#messageAlert").css("z-index", 1);
              $("#messageAlert .messages").hide();
              $("#messageAlert .exibirOcultarNotificacoes")
                .attr({
                  src: "/hardness3/static/img/check.png",
                  title: "Exibir notificações ocultas",
                })
                .css({
                  "-webkit-filter": "opacity(70%)",
                  filter: "opacity(70%)",
                })
                .removeClass("exibindo");
              var _0x569740 = $("#messageAlert .messages li.msgalert").each(function () {
                var _0x45b8a3 = $(this).attr("style");
                if (!_0x45b8a3.match(/lightgreen/)) {
                  $(this).attr("style", "");
                }
              });
              messageAlertHover = false;
              $("body").unbind("click.message");
            }
          });
        $("#messageAlert .messages .body").css("height", "auto");
        if ($("#messageAlert .messages .body").height() > $("#desktop").height() - 50) {
          $("#messageAlert .messages .body").height($("#desktop").height() - 50);
        }
      } else {
        $("#messageAlert").css("z-index", 1);
        $("#messageAlert .messages").hide();
        var _0x194433 = $("#messageAlert .messages li.msgalert").each(function () {
          var _0x5d1556 = $(this).attr("style");
          if (!_0x5d1556.match(/lightgreen/)) {
            $(this).attr("style", "");
          }
        });
        messageAlertHover = false;
        $("body").unbind("click.message");
      }
    });
  $("#messageAlert .enviarMensagem")
    .unbind()
    .click(function (_0x490073) {
      acaoListarAgendadas();
      $("#messageAlert .messages span:first").html("Enviar uma Mensagem");
      $("#messageAlert .body").show();
      var _0x223e2a = $("#messageAlert .boxenviarmensagem");
      if (_0x223e2a.is(":visible")) {
        setTimeout(function () {
          $("#messageAlert .body .itemAgendado").slideUp("fast");
        }, 100);
        $("#messageAlert .messages span:first").html("Notificações");
        $("#messageAlert .boxenviarmensagem").slideUp("normal");
      } else {
        $("#messageAlert .messages span:first").html("Enviar uma Mensagem");
        var _0xd2842b = $("#messageAlert .body .campoData");
        _0xd2842b.datepicker({
          dateFormat: "dd/mm/yy",
        });
        _0xd2842b.datepicker("option", "dayNamesMin", [
          "Dom",
          "Seg",
          "Ter",
          "Qua",
          "Qui",
          "Sex",
          "Sab",
        ]);
        _0xd2842b.datepicker("option", "monthNames", [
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
        $(".ui-datepicker-div")
          .unbind("click")
          .bind("click", function (_0x45ae6c) {
            return false;
          });
        $("#messageAlert .body").slideDown("normal", function () {
          _0x223e2a.find(".campoData").val("");
          _0x223e2a.find(".campoTempo").val("00:00");
          _0x223e2a.find("select").val(g.usuarioAtual);
          _0x223e2a.find("textarea").val("");
        });
        _0x223e2a.find("select").val(0);
        _0x223e2a.find("textarea").val("");
        $("#messageAlert .boxenviarmensagem").slideDown("normal", function () {
          $("#messageAlert .boxenviarmensagem select").focus();
        });
      }
      return false;
    });
  $("#messageAlert .boxenviarmensagem")
    .unbind()
    .click(function (_0x34baad) {
      if (_0x34baad.target.nodeName != "INPUT") return false;
      else _0x34baad.stopPropagation();
    });
  $("#messageAlert .enviarSuporte")
    .unbind()
    .click(function (_0x26b26e) {
      abrirEmailSuporte();
    });
  $("#topo .notificacoesSuporte")
    .unbind()
    .click(function (_0x479fa3) {
      abrirEmailSuporte();
    });
  $("#messageAlert .refreshNotifications")
    .unbind()
    .click(function (_0xc5f77a) {
      atualizarNotificacoes();
    });
  $("#messageAlert .exibirOcultarNotificacoes")
    .unbind()
    .click(function (_0x4c7e63) {
      if ($(this).hasClass("exibindo")) {
        $(this)
          .attr({
            src: "/hardness3/static/img/check.png",
            title: "Exibir notificações desabilitadas",
          })
          .css({
            "-webkit-filter": "opacity(70%)",
            filter: "opacity(70%)",
          })
          .removeClass("exibindo");
        $("#messageAlert .messages li[class*='alertidrootcache'].notifOculta").each(
          function (_0x4f7ed1, _0x574a48) {
            $(_0x574a48).css("display", "none");
          },
        );
      } else {
        $(this)
          .attr({
            src: "/hardness3/static/img/remove.png",
            title: "Remover notificações desabilitadas",
          })
          .css({
            "-webkit-filter": "opacity(70%)",
            filter: "opacity(70%)",
          })
          .addClass("exibindo");
        $("#messageAlert .messages li[class*='alertidrootcache']").each(
          function (_0x3b0cbb, _0x22b46d) {
            $(_0x22b46d).css("display", "flex");
          },
        );
      }
      $("#messageAlert .messages .body").css("height", "auto");
      if ($("#messageAlert .messages .body").height() > $("#desktop").height() - 50) {
        $("#messageAlert .messages .body").height($("#desktop").height() - 50);
      }
    });
  $("#messageAlert .boxenviarmensagem button")
    .unbind()
    .click(function (_0x1cab17) {
      var _0x542a33 = $("#messageAlert .boxenviarmensagem"),
        _0x3e2919 = _0x542a33.find("select").val(),
        _0x344940 = _0x542a33.find("textarea").val(),
        _0x78f46a = _0x542a33.find("input").prop("checked") ? "S" : "N",
        _0x2ff4ef = _0x542a33.find(".campoTempo").val(),
        _0x166a36 = _0x542a33.find(".campoData").val();
      if (isempty(_0x3e2919) || isempty(_0x344940) || _0x3e2919 <= 0) {
        $("#messageAlert .boxenviarmensagem span").show();
        setTimeout(function () {
          $("#messageAlert .boxenviarmensagem span").hide();
        }, 2000);
      } else {
        $.ajax({
          url: "/sistema/funcoes/chat/enviarMensagem/",
          dataType: "html",
          data:
            "ajax=true&C007_Id=" +
            encodeURIComponent(_0x3e2919) +
            "&Mensagem=" +
            encodeURIComponent(_0x344940) +
            "&travar=" +
            encodeURIComponent(_0x78f46a) +
            "&Tempo=" +
            encodeURIComponent(_0x2ff4ef) +
            "&Data=" +
            encodeURIComponent(_0x166a36),
          type: "post",
          success: function (_0x2a75a5) {
            $("#messageAlert .boxenviarmensagem").slideUp("fast", function () {
              $("#messageAlert .messages span:first").html("Notificações");
              $("#messageAlert .mensagemenviada").slideDown("fast");
              if (isempty(_0x166a36)) {
                setTimeout(function () {
                  $("#messageAlert .body .itemAgendado").slideUp("fast");
                }, 100);
              }
              setTimeout(function () {
                $("#messageAlert .mensagemenviada").slideUp("fast");
              }, 2000);
              acaoListarAgendadas();
              var _0x5ccafe = $("#messageAlert .boxenviarmensagem");
              _0x5ccafe.find(".campoData").val("");
              _0x5ccafe.find(".campoTempo").val("00:00");
              _0x5ccafe.find("select").val(g.usuarioAtual);
              _0x5ccafe.find("textarea").val("");
            });
            return false;
          },
        });
      }
      return false;
    });
}

function alertAdicionar(
  _0x18c2ce,
  _0x3d803e,
  _0x33fc36,
  _0x6c4a7,
  _0x5caaf0,
  _0x312f62,
  _0x28a23c,
  _0x3c908a,
  _0x2896f8,
  _0x3f5eaa,
) {
  var _0x312f62 = typeof _0x312f62 == "undefined" ? "" : _0x312f62,
    _0x28a23c = typeof _0x28a23c == "undefined" ? true : _0x28a23c,
    _0x3c908a = typeof _0x3c908a == "undefined" ? "" : _0x3c908a,
    _0x6c4a7 = typeof _0x6c4a7 == "undefined" ? "" : _0x6c4a7,
    _0x2896f8 = typeof _0x2896f8 == "undefined" ? false : _0x2896f8,
    _0x27ef7d = $("#messageAlert .messages"),
    _0x1dad2c = $("#messageAlert .alerts"),
    _0x199cd4 = $(".alertsSuporte"),
    _0x3a21ab = _0x33fc36,
    _0xd60298 = _0x33fc36;
  if (_0x6c4a7) {
    _0x3a21ab = _0x3a21ab + "-" + _0x6c4a7;
  }
  if (_0x18c2ce) {
    _0x3a21ab = _0x3a21ab + "-" + _0x18c2ce;
    _0xd60298 = _0xd60298 + "-" + _0x18c2ce;
  }
  var _0x5211ec = new Date().getTime() / 100;
  if (!isset(alertasRemovidos[_0x3a21ab]) || _0x5211ec > alertasRemovidos[_0x3a21ab][0] + 120) {
    var _0x4b7213 = $("#messageAlert .alerts").data("piscando");
    if (typeof _0x4b7213 == "undefined" || _0x4b7213 == 0) {
      $("#messageAlert .alerts").css("font-size", "14px");
      $("#messageAlert .alerts").data("piscando", 1);
      pulsate();
    }
  } else if (isset(alertasRemovidos[_0x3a21ab])) {
    _0x3c908a = alertasRemovidos[_0x3a21ab][1];
  }
  _0x27ef7d.find("li.alertid" + _0x3a21ab).remove();
  var _0x210b0c = "";
  if (_0x3a21ab.match(/^chat-/)) {
    _0x210b0c = " alertaidchat";
  }
  if (_0x6c4a7 != "") {
    if (_0x6c4a7.match(/^alerta-/)) {
      _0x210b0c = " alertaNotificacao";
    }
  }
  if (_0x3a21ab.match(/^suporte-/)) {
    _0x210b0c = " alertaSuporte";
    if ($.inArray(_0x3a21ab, notificacoesSuporte) == -1) {
      notificacoesSuporte.push(_0x3a21ab);
      _0x199cd4.html(parseInt(_0x199cd4.html()) + 1).fadeIn();
    }
    return true;
  }
  var _0x53a8c9,
    _0x14e74b,
    _0x553ba8,
    _0x32269b = "",
    _0x213a12;
  if (!_0x2896f8) {
    _0x2896f8 = "0";
    _0x53a8c9 = "flex";
    _0x14e74b = "/hardness3/static/img/remove.png";
    _0x213a12 = "Desabilitar notificação";
    _0x553ba8 = "none";
  } else {
    _0x2896f8 = "1";
    _0x53a8c9 = "none";
    _0x14e74b = "/hardness3/static/img/check.png";
    _0x32269b = " notifOculta";
    _0x553ba8 = "inline";
    _0x213a12 = "Habilitar notificação";
  }
  var _0x516788 = $(
    '<li style="display: ' +
      _0x53a8c9 +
      ";" +
      _0x3c908a +
      '" horainclusao="' +
      _0x5211ec +
      '"></li>',
  )
    .addClass("msgalert alertidroot" + _0xd60298 + " alertid" + _0x3a21ab + _0x210b0c + _0x32269b)
    .data("idRemover", _0x3a21ab);
  if (_0x3f5eaa == "false")
    var _0x2ec660 = $('<div style="width: 100%;"></div>')
      .html(_0x5caaf0)
      .data("mensagem", _0x5caaf0)
      .appendTo(_0x516788);
  else
    var _0x2ec660 = $('<div style="width: 100%;"></div>')
      .html(_0x5caaf0)
      .data("mensagem", _0x5caaf0)
      .append(
        '<img class="iconeExibirOcultarNotificacao" src="' +
          _0x14e74b +
          '" onclick="exibirOcultarNotificacao($(this), \'' +
          _0x3a21ab +
          "', '" +
          _0x2896f8 +
          '\'); event.stopPropagation();" style="-webkit-filter: opacity(70%); filter: opacity(70%); width: 15px; float: right; display: ' +
          _0x553ba8 +
          ';" title="' +
          _0x213a12 +
          '">',
      )
      .appendTo(_0x516788);
  $("#messageAlert .messages .body").css("height", "auto");
  if ($("#messageAlert .messages .body").height() > $("#desktop").height() - 50) {
    $("#messageAlert .messages .body").height($("#desktop").height() - 50);
  }
  _0x516788.bind("mouseover", function (_0x5675e3) {
    if (_0x18c2ce && _0x18c2ce != g.empresaAtual) {
      if (_0x5675e3.target.nodeName != "IMG") {
        _0x516788.css("cursor", "url(/hardness3/static/img/block_cursor.png), auto");
      } else {
        _0x516788.css("cursor", "pointer");
      }
    } else {
      _0x516788.css("cursor", "pointer");
    }
  });
  _0x516788.bind("click", function () {
    if (_0x18c2ce && _0x18c2ce != g.empresaAtual) return false;
    if (_0x28a23c) {
      alertasRemovidos[_0x3a21ab] = [];
      alertasRemovidos[_0x3a21ab][0] = _0x5211ec;
      alertasRemovidos[_0x3a21ab][1] = $(this).attr("style");
      $("#messageAlert .messages").slideUp();
      if (parseInt(_0x1dad2c.html()) == 1) {
        _0x1dad2c.html("0").fadeOut();
        _0x27ef7d.find(".body li.vazio").show();
        $("#messageAlert .icone").css("opacity", "0.5");
      } else {
        _0x1dad2c.html(parseInt(_0x1dad2c.html()) - 1).fadeIn();
      }
      $(this).remove();
    }
    if (!isempty(_0x312f62)) {
      _0x312f62();
    }
    if (!_0x28a23c) return false;
  });
  if (_0x3a21ab.match(/^suporte-/)) {
    _0x516788.css("background-color", "#98FF8B");
  }
  if (_0x18c2ce) {
    var _0x3e9222 = $("#messageAlert .messages #empresa-" + _0x18c2ce);
    if (_0x3e9222.size() == 0) {
      var _0x3e9222 = $(
        '<li style="text-align: center; padding: 2px;" class="notificacaoHeader">' +
          _0x3d803e +
          "</li>",
      );
      _0x3e9222.attr("id", "empresa-" + _0x18c2ce).appendTo(_0x27ef7d.find(".body ul"));
    }
    _0x516788.insertAfter(_0x3e9222);
  } else _0x516788.prependTo(_0x27ef7d.find(".body ul"));
  _0x27ef7d.find(".body li.vazio").hide();
  $("#messageAlert .icone").css("opacity", "1");
}

function alertRemover(_0x55d9eb, _0x17ac6d) {
  if (_0x17ac6d) {
    _0x55d9eb = _0x55d9eb + "-" + _0x17ac6d;
  }
  if (_0x55d9eb.match(/^suporte-/)) {
    classe = " alertaSuporte";
    var _0x16b391 = $(".alertsSuporte");
    notificacoesSuporte.splice(notificacoesSuporte.indexOf(_0x55d9eb));
    _0x16b391.html(parseInt(_0x16b391.html()) - 1).fadeIn();
    return true;
  }
  var _0x516a76 = $("#messageAlert .messages"),
    _0x3c139b = $("#messageAlert .alerts");
  _0x516a76.find("li.alertidroot" + _0x55d9eb).each(function () {
    idRemover = $(this).data("idRemover");
    alertasRemovidos[idRemover] = [];
    alertasRemovidos[idRemover][0] = new Date().getTime() / 100;
    alertasRemovidos[idRemover][1] = $(this).attr("style");
    if (parseInt(_0x3c139b.html()) == 1) {
      _0x3c139b.html("0").fadeOut();
      _0x516a76.find(".body li.vazio").show();
      $("#messageAlert .icone").css("opacity", "0.5");
    } else {
      _0x3c139b.html(parseInt(_0x3c139b.html()) - 1).fadeIn();
    }
    $(this).remove();
  });
}

function removerNotificacao(_0x5a84b0, _0x2de2e4, _0x3c1e7a) {
  console.log("UniqueId " + _0x3c1e7a);
  $.getJSON(
    "/sistema/funcoes/removerNotificacao/" +
      _0x5a84b0 +
      "/?ajax=true&acaoId=" +
      encodeURIComponent(_0x2de2e4) +
      "&Uniqid_Mensagem=" +
      encodeURIComponent(_0x3c1e7a) +
      "&callback=?",
    function (_0x58ebaa) {},
  );
}

function acaoClickMensagemChat(_0x2eeb5a, _0x3cd9c4, _0x20a082) {
  var _0x20a082 = typeof _0x20a082 == "undefined" ? false : _0x20a082,
    _0x3099dd = $("#messageAlert .messages").find("li.alertid" + _0x2eeb5a);
  if (_0x3099dd.find(".overlay").size() > 0) return false;
  _0x3099dd.css("position", "relative");
  $("<div></div>")
    .addClass("idTabelaOverlay")
    .css({
      position: "absolute",
      top: 0,
      left: 0,
      width: _0x3099dd.outerWidth(),
      height: _0x3099dd.outerHeight() - 1,
      "background-color": "black",
      opacity: "0.45",
    })
    .appendTo(_0x3099dd);
  var _0x58071b = $("<div></div>")
    .addClass("overlay")
    .css({
      position: "absolute",
      top: "0",
      left: "0",
      padding: "16px 0 0 121px",
    })
    .appendTo(_0x3099dd);
  if (_0x3cd9c4) {
    $("<button>Responder</button>")
      .click(function () {
        acaoClickLidoChat($(this).closest("li"), true);
      })
      .appendTo(_0x58071b);
  }
  if (_0x20a082) {
    $("<button>Remover</button>")
      .css({
        "margin-left": _0x3cd9c4 ? "5px" : "50px",
      })
      .click(function () {
        acaoClickRemoverAgenda($(this).closest("li"));
      })
      .appendTo(_0x58071b);
  } else {
    $("<button>Fechar</button>")
      .css({
        "margin-left": _0x3cd9c4 ? "5px" : "50px",
      })
      .click(function () {
        acaoClickLidoChat($(this).closest("li"), false);
      })
      .appendTo(_0x58071b);
  }
}

function acaoClickLidoChat(_0x5862a9, _0x281638) {
  id = _0x5862a9.attr("class").split("-");
  $.ajax({
    url: "/sistema/funcoes/chat/marcarLido/",
    dataType: "html",
    data: "ajax=true&T237_Id=" + encodeURIComponent(id[2]),
    type: "post",
    success: function (_0x32d968) {
      _0x5862a9.slideUp("fast", function () {
        alertRemover("chat-" + id[1] + "-" + id[2]);
        if (_0x281638) {
          var _0x106558 = $("#messageAlert .boxenviarmensagem");
          _0x106558.find("select").val(id[1]);
          _0x106558.find("textarea").val("");
          if (!_0x106558.is(":visible")) {
            $("#messageAlert .boxenviarmensagem").slideDown("normal", function () {
              _0x106558.find("textarea").focus();
            });
          } else {
            _0x106558.find("textarea").focus();
          }
        }
      });
    },
  });
}

function acaoListarAgendadas() {
  $.ajax({
    url: "/sistema/funcoes/chat/verificarAgenda/",
    dataType: "html",
    data: "ajax=true",
    type: "post",
    success: function (_0xc2fed1) {
      $("#messageAlert .body .itemAgendado").remove();
      $("#messageAlert .body ul li:eq(1)").after(_0xc2fed1);
      return false;
    },
  });
}

function acaoClickRemoverAgenda(_0x35f7cc) {
  id = _0x35f7cc.attr("class").split("-");
  $.ajax({
    url: "/sistema/funcoes/chat/removerMensagem/",
    dataType: "html",
    data: "ajax=true&T237_Id=" + encodeURIComponent(id[2]),
    type: "post",
    success: function (_0x4b3aa0) {
      _0x35f7cc.slideUp("fast", function () {
        $("#messageAlert .messages li.alertidagenda" + id[1] + "-" + id[2]).remove();
        acaoListarAgendadas();
      });
    },
  });
}

function pulsate() {}

function mostrarMais(_0x21d647) {
  var _0x21d647 = $(_0x21d647);
  if (!_0x21d647.data("titleDefinido")) {
    _0x21d647.attr("title", _0x21d647.text());
  }
  _0x21d647.data("titleDefinido", 1);
}

function mostrarMenos(_0x3b032b) {}

function abrirEmailSuporte() {
  $(".click").trigger("click");
  $(".dialogConfirm").parent().css("z-index", "999999999999");
  setTimeout(function () {
    html2canvas(document.body, {
      onrendered: function (_0x25855e) {
        canvasImg = _0x25855e.toDataURL("image/png");
        $.getJSON(
          "/outros/registroSuporteCliente/registroSuporteCliente/abrirSuporteProprio/?ajax=true&callback=?",
          function (_0x587b53) {
            if (_0x587b53.suporteProprio) {
              window.open(_0x587b53.url, "_blank");
            } else {
              abrirJanela(
                false,
                divIdRootAberto(),
                "",
                menuId("RegSupCliente"),
                "",
                "Registro de Suporte",
                "/outros/registroSuporteCliente/registroSuporteCliente/content/",
                "&D024_Id=" + encodeURIComponent(g.D024_Id_Hardness),
                [990, 600],
              );
            }
          },
        );
      },
    });
  }, 50);
}

function atualizarNotificacoes() {
  $.getJSON(
    "/sistema/funcoes/mensagens/atualizarNotificacoes/?ajax=true&callback=?",
    function (_0x102771) {
      if (_0x102771.code) {
        $("[class*='alertidroot']")
          .not(".notifOculta")
          .each(function (_0x53bf4c, _0x5d6980) {
            $("#messageAlert .alerts").html(parseInt($("#messageAlert .alerts").html()) - 1);
            $(this).remove();
          });
        setTimeout(function () {
          $.getJSON(
            "/sistema/funcoes/mensagens/montarNotificacoes/?ajax=true&callback=?",
            function (_0xdea579) {
              contadorAnterior = $("#messageAlert .alerts").text();
              contador = 0;
              $("#messageAlert .alerts").html(parseInt(0));
              if (_0xdea579.code) {
                eval(_0xdea579.data);
              } else {
                console.log("Retorno ajax:" + _0xdea579.data);
              }
              if (contadorAnterior != "") {
                if (contadorAnterior < contador) {
                  $("#messageAlert .alerts").css({
                    "background-color": "red",
                    background:
                      "linear-gradient(center top , #FA3C45, #DC0D17) repeat scroll 0 0 transparent;",
                    "font-size": "14px",
                  });
                  $("#messageAlert .alerts").html(parseInt(contador)).fadeIn();
                } else {
                  $("#messageAlert .alerts").css({
                    "background-color": "none",
                    "font-size": "14px",
                  });
                  $("#messageAlert .alerts").html(parseInt(contador)).fadeIn();
                }
              } else {
                $("#messageAlert .alerts").css({
                  "background-color": "red",
                  background:
                    "linear-gradient(center top , #FA3C45, #DC0D17) repeat scroll 0 0 transparent;",
                  "font-size": "14px",
                });
                $("#messageAlert .alerts").html(parseInt(contador)).fadeIn();
              }
            },
          );
        }, 2000);
      }
    },
  );
}

function exibirOcultarNotificacao(_0x14ebcb, _0x1d334f, _0xf3bca4) {
  var _0x1df4c2 = "",
    _0xe4f2ef = "";
  if (_0xf3bca4 == 0) {
    _0x1df4c2 = "Desabilitar notificação";
    _0xe4f2ef =
      "<b>ATENÇÃO</b><br><br> Você está desabilitando e não receberá mais essa notificação.";
  } else {
    _0x1df4c2 = "Habilitar notificação";
    _0xe4f2ef =
      "<b>ATENÇÃO</b><br><br> Você está habilitando e voltará a receber essa notificação.";
  }
  _0xe4f2ef += "<br><br> Confirma?";
  var _0x37dbbf = {
    Sim: function () {
      $.getJSON(
        "/sistema/funcoes/mensagens/exibirOcultarNotificacao/?ajax=true&notificacao=" +
          encodeURIComponent(_0x1d334f) +
          "&ocultar=" +
          encodeURIComponent(_0xf3bca4) +
          "&callback=?",
        function (_0x3bfbad) {
          if (_0x3bfbad.code) {
            if (_0xf3bca4 == "0") {
              if (!$("#messageAlert .exibirOcultarNotificacoes").hasClass("exibindo")) {
                $(_0x14ebcb).closest("li").css("display", "none");
              }
              $(_0x14ebcb).closest("li").addClass("notifOculta");
              $(_0x14ebcb)
                .attr({
                  src: "/hardness3/static/img/check.png",
                  title: "Exibir notificação",
                })
                .attr(
                  "onclick",
                  "exibirOcultarNotificacao($(this), '" +
                    _0x1d334f +
                    "', '1'); event.stopPropagation();",
                )
                .css({
                  "-webkit-filter": "opacity(70%)",
                  filter: "opacity(70%)",
                });
              $("#messageAlert .alerts")
                .html(parseInt($("#messageAlert .alerts").html()) - 1)
                .fadeIn();
            } else {
              $(_0x14ebcb)
                .attr({
                  src: "/hardness3/static/img/remove.png",
                  title: "Ocultar notificação",
                })
                .attr(
                  "onclick",
                  "exibirOcultarNotificacao($(this), '" +
                    _0x1d334f +
                    "', '0'); event.stopPropagation();",
                )
                .css({
                  "-webkit-filter": "opacity(70%)",
                  filter: "opacity(70%)",
                });
              $(_0x14ebcb).closest("li").removeClass("notifOculta");
              $("#messageAlert .alerts")
                .html(parseInt($("#messageAlert .alerts").html()) + 1)
                .fadeIn();
            }
          }
        },
      );
      $(this).dialog("destroy").remove();
    },
    Não: function () {
      $(this).dialog("destroy").remove();
    },
  };
  dialogConfirm(_0x1df4c2, _0xe4f2ef, _0x37dbbf);
}
