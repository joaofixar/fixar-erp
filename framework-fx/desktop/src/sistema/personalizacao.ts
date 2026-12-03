// @ts-nocheck
// Personalização de tela: abas, conteúdos, botões, formulário e grade, e o editor de formulário.

function showHideTabs(_0x495cd1, _0x214651) {
  var _0x495cd1 = typeof _0x495cd1 == "undefined" ? false : _0x495cd1,
    _0x214651 = typeof _0x214651 == "undefined" ? -2 : _0x214651;
  if (!_0x495cd1) {
    if ($(".noBorder").size() > 0) {
      $(".noBorder").showLoading();
    }
    var _0x8430ea = "",
      _0x14cd15 = 0;
    $(".tabs").each(function () {
      _0x14cd15++;
      var _0x12432a = $(this),
        _0x1da275 = _0x12432a.closest(".content").data("href");
      _0x1da275 = _0x1da275.split("/");
      _0x1da275 = _0x1da275[_0x1da275.length - 2];
      var _0x13c437 = [];
      $.getJSON(
        "/sistema/personalizacaoTab/form_func-ajax/mostrarTabsOcultas/?ajax=true&alterandoPara=" +
          _0x214651 +
          "&tabId=" +
          encodeURIComponent(_0x1da275) +
          "&callback=?",
        function (_0x24f34d) {
          if (_0x24f34d.data.length > 0) {
            _0x13c437 = _0x24f34d.data;
          }
          $.getJSON(
            "/sistema/personalizacaoTab/form_func-ajax/perfisTabs/?ajax=true&alterandoPara=" +
              _0x214651 +
              "&tabId=" +
              encodeURIComponent(_0x1da275) +
              "&callback=?",
            function (_0x166fff) {
              _0x8430ea += '<span style="font-size: 1.2em;">' + _0x1da275 + "</span><br/>";
              _0x8430ea += _0x166fff.data;
              _0x12432a.find("> .ui-tabs-panel").each(function () {
                var _0x153703 = _0x12432a
                    .find("> .ui-tabs-nav > li:nth-child(" + $(this).index() + ")")
                    .text(),
                  _0x5099a3 = "";
                $.each(_0x13c437, function (_0x36ed34, _0x4e6fb3) {
                  if (_0x4e6fb3 == _0x153703) {
                    _0x5099a3 = 'checked="checked"';
                  }
                });
                _0x8430ea +=
                  "&nbsp;&nbsp;&nbsp;&nbsp;" +
                  '<input type="checkbox" tabId="' +
                  _0x1da275 +
                  '" tabtext="' +
                  _0x153703 +
                  '" onclick="showHideTabs(this, ' +
                  _0x214651 +
                  ');" ' +
                  _0x5099a3 +
                  '<span style="font-weight: bold;">' +
                  _0x153703 +
                  "</span>&nbsp;(" +
                  $(this).data("href") +
                  ")<br/>";
              });
              _0x8430ea += "<br />";
              _0x14cd15--;
            },
          );
        },
      );
    });
    var _0x29e0c = setInterval(function () {
      if (_0x14cd15 > 0) return false;
      clearInterval(_0x29e0c);
      if ($(".noBorder").size() > 0) {
        $(".noBorder").hideLoading();
      }
      var _0x53cb7f = {
        Fechar: function () {
          $(this).dialog("destroy").remove();
        },
      };
      dialogConfirm("Ocultar/Mostrar Abas", _0x8430ea, _0x53cb7f);
    }, 100);
  } else {
    _0x495cd1 = $(_0x495cd1);
    $.getJSON(
      "/sistema/personalizacaoTab/form_func-ajax/showHideTabs/?ajax=true&checked=" +
        _0x495cd1.is(":checked") +
        "&alterandoPara=" +
        _0x214651 +
        "&tabId=" +
        encodeURIComponent(_0x495cd1.attr("tabId")) +
        "&tabtext=" +
        encodeURIComponent(_0x495cd1.attr("tabtext")) +
        "&callback=?",
      function (_0x19cc88) {},
    );
    _0x495cd1.prop("checked");
    return false;
  }
}

function personalizacaoTabs() {
  var _0x9889c1 = [];
  $(".ui-dialog:visible:last .tabs:visible").each(function () {
    var _0x32a64b = $(this),
      _0x2f6175 = _0x32a64b.closest(".content").data("href");
    _0x9889c1.push(_0x2f6175);
  });
  if (_0x9889c1.length == 0) {
    alert("Nenhuma tab encontrada.");
  } else {
    abrirJanela(
      false,
      divIdRootAberto(),
      "",
      menuId("personalizacaoTabs"),
      "",
      "Personalização das Tabs",
      "/sistema/personalizacaoTab/content/personalizacao/",
      "&tabs=" + encodeURIComponent(JSON.stringify(_0x9889c1)),
      [900, 500],
    );
  }
}

function personalizacaoContents() {
  var _0x18dea2 = [];
  $(".ui-dialog:visible:last .ui-dialog-content, .ui-dialog:visible:last .content").each(
    function () {
      var _0x16544c = $(this),
        _0x2a3a35 = _0x16544c.data("href") ? _0x16544c.data("href") : _0x16544c.data("janelaHref");
      if (_0x2a3a35) {
        _0x2a3a35 = $.trim(_0x2a3a35);
        var _0x1ddb68 = _0x2a3a35.split("/");
        if (_0x1ddb68[3] == "content") {
          _0x18dea2.push(_0x2a3a35);
        }
      }
    },
  );
  if (_0x18dea2.length == 0) {
    alert("Nenhum content encontrado.");
  } else {
    abrirJanela(
      false,
      divIdRootAberto(),
      "",
      menuId("personalizacaoContents"),
      "",
      "Personalização dos Contents",
      "/sistema/personalizacaoContent/content/personalizacao/",
      "&contents=" + encodeURIComponent(JSON.stringify(_0x18dea2)),
      [900, 500],
    );
  }
}

function personalizacaoBotoes() {
  $(".frameworkBotoes:visible").each(function () {
    var _0x57ec4b = $(this),
      _0x4374f4 = gridPegarDivId(_0x57ec4b);
    if (!_0x57ec4b.hasClass("botaoEditar")) {
      _0x57ec4b.addClass("botaoEditar");
      _0x57ec4b.find(".botaoAdd").css({
        display: "block",
      });
      _0x57ec4b.find("button").each(function () {
        var _0x18b6c8 = $(this);
        _0x18b6c8.unbind("click");
        _0x18b6c8.attr(
          "onclick",
          "editarBotao(event, '" + _0x18b6c8.attr("botaoId") + "'); return false;",
        );
        if (_0x18b6c8.hasClass("botaoOculto") || _0x18b6c8.hasClass("botaoDesabilitado")) {
          _0x18b6c8.css({
            display: "inline",
            opacity: "0.5",
          });
          if (_0x18b6c8.hasClass("botaoDesabilitado")) {
            _0x18b6c8.removeAttr("disabled");
          }
        }
      });
    } else {
      divRefresh(_0x4374f4, true);
    }
  });
}

function personalizacaoForms() {
  var _0x520778 = [];
  $(".ui-dialog:visible:last .formFormulario").each(function () {
    var _0x4abb08 = $(this).closest(".content").data("href"),
      _0x51373d = $(this).closest(".content").data("divId"),
      _0x31ae08 = _0x4abb08.split("/");
    if (_0x31ae08[3] != "form") {
      _0x4abb08 = $("#" + gridPegarDivId(this)).data("href");
      _0x51373d = $("#" + gridPegarDivId(this)).data("divId");
      _0x31ae08 = _0x4abb08.split("/");
      if (_0x31ae08[3] != "form") {
        _0x4abb08 = $(this).find(".ui-tabs-panel:visible:first").data("href");
        _0x51373d = $(this).find(".ui-tabs-panel:visible:first").data("divId");
      }
    }
    _0x520778.push([_0x4abb08, _0x51373d]);
    divSetarAcaoId(_0x51373d, "true", "pegarForm");
    divRefresh(
      _0x51373d,
      true,
      function () {
        divSetarAcaoId(_0x51373d, "", "pegarForm");
      },
      false,
    );
  });
  if (_0x520778.length == 0) {
    alert("Nenhuma tab encontrada.");
  } else {
    abrirJanela(
      false,
      divIdRootAberto(),
      "",
      menuId("personalizacaoForms"),
      "",
      "Personalização dos Forms",
      "/sistema/personalizacaoForm/content/personalizacao/",
      "&forms=" + encodeURIComponent(JSON.stringify(_0x520778)),
      [900, 500],
    );
  }
}

function showHideFormEditor(_0x256833) {
  var _0x256833 = typeof _0x256833 == "undefined" ? false : true;
  if (_0x256833) {
    $(".ui-dialog.ui-multidraggable").removeClass("ui-multidraggable");
    if ($(".ui-multidraggable:visible").size() > 0) {
      $(".ui-draggable:visible").removeClass("ui-multidraggable");
    } else {
      $(".ui-draggable:visible").addClass("ui-multidraggable");
    }
    return false;
  }
  if ($("form .formEmEdicao").size() > 0) {
    var _0x25b27f = $("form .formEmEdicao").parent();
    if (_0x25b27f.is("form")) {
      _0x25b27f = _0x25b27f.parent();
    }
    _0x25b27f.css({
      background: "",
      position: "",
      "z-index": "",
    });
    $(".formEditorMaisOpcoes").remove();
    if (_0x25b27f.is(":visible")) {
      divSetarAcaoId(_0x25b27f.attr("id"), gerarCodeFormEditor(), "formEditorData");
    }
    var _0x21769a = {};
    $("form .formEmEdicao")
      .removeClass("formEmEdicao")
      .find(".formEditor")
      .each(function () {
        $(this)
          .css({
            opacity: "1",
            cursor: "auto",
          })
          .find(".moveHandle")
          .remove();
        $(this).draggable("destroy");
        $(this).find(".inputEditorWidth").remove();
        $(this).find(".inputEditorHeigth").remove();
      });
    divRefresh(_0x25b27f.attr("id"), true);
  } else {
    if ($(".formFormulario:visible:last").find(".formFormatoEditor").size() == 0) {
      var _0x21769a = {};
      $(".formFormulario:last table:visible .formInput").each(function () {
        if ($(this).attr("type") == "hidden") return true;
        var _0x103505 = $(this).closest(".idForm").attr("idform"),
          _0x5bbb79 = $(this).position(),
          _0x469929 = $("form:last table:visible .idLabel-" + _0x103505).position();
        _0x5bbb79.top = Math.floor(_0x5bbb79.top);
        _0x5bbb79.left = Math.floor(_0x5bbb79.left);
        _0x469929.top = Math.floor(_0x469929.top);
        _0x469929.left = Math.floor(_0x469929.left);
        _0x21769a[$(this).attr("id")] = {
          top: _0x469929.top,
          left: _0x469929.left,
        };
        _0x21769a[$(this).attr("id")].width = $(this).width();
      });
      $(".formFormulario .formFormatoEditor:visible:last .formEditor").css("color", "inherit");
      var _0x4f4c84 = JSON.stringify(_0x21769a);
      alert(_0x4f4c84);
      console.log(_0x4f4c84);
      return false;
    }
    if (
      $(".formFormulario .formFormatoEditor:visible:last .itemForm-Tab_Icms_Produto").size() != 0
    ) {
      alert("Editor de formulário desabilitado.");
      return false;
    }
    var _0x2ed017 = $(".formFormulario .formFormatoEditor:visible:last"),
      _0x537c42 = _0x2ed017.addClass("formEmEdicao").parent(),
      _0x525c15 = gridPegarDivId(_0x537c42);
    divSetarAcaoId(_0x525c15, "true", "pegarForm");
    divRefresh(
      _0x525c15,
      true,
      function () {
        divSetarAcaoId(_0x525c15, "", "pegarForm");
      },
      false,
    );
    if (_0x537c42.is("form")) {
      _0x537c42 = _0x537c42.parent();
    }
    if (_0x537c42.data("divIdRoot") == "B.I.") {
      _0x537c42.css({
        background:
          'url("/hardness3/static/img/editorFormGridBackground2.gif") repeat scroll 0 1px transparent',
      });
      var _0x1214e4 = 13,
        _0x3658dc = 13;
    } else {
      _0x537c42.height(_0x537c42.height());
      _0x537c42.css({
        position: "absolute",
        width: "calc(100% - 5px)",
        background:
          'url("/hardness3/static/img/editorFormGridBackground.gif") repeat scroll 0 7px #EDE7DE',
        "z-index": "9999999",
        overflow: "visible",
      });
      var _0x1214e4 = 16,
        _0x3658dc = 23;
    }
    var _0x4afe43 = $("<div></div>")
      .addClass("formEditorMaisOpcoes")
      .css({
        position: "absolute",
        top: "7px",
        right: "7px",
      })
      .appendTo(_0x537c42);
    $('<button><i class="fas fa-bars" title="Mais opções"></i></button>')
      .css({
        color: "rgb(0 0 0 / 70%)",
        cursor: "pointer",
        width: "30px",
        height: "20px",
      })
      .bind("click", function (_0x52b175) {
        _0x52b175.preventDefault();
        _0x52b175.stopPropagation();
        var _0xfacef5 = $(this).closest(".formEditorMaisOpcoes"),
          _0x243fb2 = $("#list-options-form");
        $("#formEmEdicaoCamposOcultosCombo").hide();
        $("#formEmEdicaoCamposHiddenCombo").hide();
        if (_0x243fb2.length > 0) _0x243fb2.remove();
        else {
          var _0x243fb2 = $("<ul></ul>")
            .addClass("dropdown-menu list-options-form")
            .attr("id", "list-options-form")
            .attr("role", "menu")
            .css({
              display: "block",
              position: "absolute",
            });
          $(
            '<li role="presentation" style="text-align: left;"><a class="acaoCamposOcultos" role="menuitem" tabindex="-1" href="#">Campos Ocultos</a></li>',
          ).appendTo(_0x243fb2);
          $(
            '<li role="presentation" style="text-align: left;"><a class="acaoCamposHidden" role="menuitem" tabindex="-1" href="#">Campos Hidden</a></li>',
          ).appendTo(_0x243fb2);
          $(
            '<li role="presentation" style="text-align: left;"><a class="acaoSelecionarTodos" role="menuitem" tabindex="-1" href="#">Selecionar Todos</a></li>',
          ).appendTo(_0x243fb2);
          $(
            '<li role="presentation" style="text-align: left;"><a class="acaoReposicionarSelecionados" role="menuitem" tabindex="-1" href="#">Reposicionar Selecionados</a></li>',
          ).appendTo(_0x243fb2);
          $('<li role="presentation" style="text-align: left;" class="divider"></li>').appendTo(
            _0x243fb2,
          );
          $(
            '<li role="presentation" style="text-align: left;"><a class="acaoCopiarFormEditor" role="menuitem" tabindex="-1" href="#">Copiar form_editor</a></li>',
          ).appendTo(_0x243fb2);
          $('<li role="presentation" style="text-align: left;" class="divider"></li>').appendTo(
            _0x243fb2,
          );
          $(
            '<li role="presentation" style="text-align: left;"><a class="acaoSalvarFecharEditor" role="menuitem" tabindex="-1" href="#">Salvar e Fechar Editor</a></li>',
          ).appendTo(_0x243fb2);
          $("body").append(_0x243fb2);
          var _0x5e4061 = _0xfacef5.offset().top + _0xfacef5.height(),
            _0x3bf0d3 = _0xfacef5.offset().left + _0xfacef5.width() - _0x243fb2.width();
          _0x243fb2.css({
            top: _0x5e4061,
            left: _0x3bf0d3,
          });
          _0x243fb2.find(".acaoCamposOcultos").bind("click", function () {
            $("#formEmEdicaoCamposOcultosCombo").toggle();
            $(".list-options-form").remove();
            return false;
          });
          _0x243fb2.find(".acaoCamposHidden").bind("click", function () {
            $("#formEmEdicaoCamposHiddenCombo").toggle();
            $(".list-options-form").remove();
            return false;
          });
          _0x243fb2.find(".acaoSelecionarTodos").bind("click", function () {
            showHideFormEditor(true);
            $(".list-options-form").remove();
            return false;
          });
          _0x243fb2.find(".acaoReposicionarSelecionados").bind("click", function () {
            $(".formFormulario .formEditor.ui-draggable.ui-multidraggable").each(function () {
              $(this).css("left", 96 - $(this).find(".itemForm").position().left);
            });
            $(".list-options-form").remove();
            return false;
          });
          _0x243fb2.find(".acaoCopiarFormEditor").bind("click", async function () {
            const _0x1cbda2 = await copyToClipboard(gerarCodeFormEditor());
            if (_0x1cbda2) {
              dialogConfirm("Sucesso", "Código do form_editor copiado com sucesso!");
            } else {
              dialogConfirm(
                "Erro",
                "Não foi possivel copiar o código do form_editor. Por favor, contate o suporte técnico.",
              );
            }
            $(".list-options-form").remove();
            return false;
          });
          _0x243fb2.find(".acaoSalvarFecharEditor").bind("click", function () {
            showHideFormEditor();
            $("#formEmEdicaoCamposOcultosCombo").remove();
            $("#formEmEdicaoCamposHiddenCombo").remove();
            $(".formEditorMaisOpcoes").remove();
            return false;
          });
        }
      })
      .appendTo(_0x4afe43);
    const _0x572529 = 27,
      _0x46615d = 27;
    var _0x2488d2 = $("<ul>")
        .attr("id", "formEmEdicaoCamposOcultosCombo")
        .addClass("dropdown-menu")
        .css({
          display: "none",
          position: "absolute",
          top: _0x572529 + "px",
          left: "unset",
          right: "6px",
          "min-width": "150px",
          "overflow-y": "auto",
        }),
      _0x4a7c67 = 300,
      _0x532fcf = _0x537c42.height() - 20 - _0x572529;
    if (_0x532fcf > _0x4a7c67)
      _0x2488d2.css({
        "min-height": _0x4a7c67 + "px",
        "max-height": _0x532fcf + "px",
      });
    else if (_0x532fcf <= _0x4a7c67) {
      _0x2488d2.css({
        "min-height": _0x532fcf + "px",
        "max-height": _0x532fcf + "px",
      });
    }
    _0x4afe43.after(_0x2488d2);
    var _0x27b8b2 = $("<ul>")
        .attr("id", "formEmEdicaoCamposHiddenCombo")
        .addClass("dropdown-menu")
        .css({
          display: "none",
          position: "absolute",
          top: _0x46615d + "px",
          left: "unset",
          right: "6px",
          "min-width": "150px",
          "overflow-y": "auto",
        }),
      _0x41ea6d = 300,
      _0x532fcf = _0x537c42.height() - 20 - _0x46615d;
    if (_0x532fcf > _0x41ea6d)
      _0x27b8b2.css({
        "min-height": _0x41ea6d + "px",
        "max-height": _0x532fcf + "px",
      });
    else if (_0x532fcf <= _0x41ea6d) {
      _0x27b8b2.css({
        "min-height": _0x532fcf + "px",
        "max-height": _0x532fcf + "px",
      });
    }
    _0x4afe43.after(_0x27b8b2);
    $(".formFormulario .formFormatoEditor:visible:last .formEditor").each(function () {
      if ($(this).is(":hidden")) {
        var _0x4864bf = $(this).attr("formeditorid"),
          _0x4561f4 = $(this).find(".itemForm:first").attr("display-type") ?? "normal";
        if (_0x4561f4 == "normal") {
          var _0x4a2004 = $("<li>")
              .attr("class", "liHiddenFormItem")
              .css({
                cursor: "pointer",
              })
              .data("originalFormField", $(this)),
            _0x5f20b1 = $("<a>").html(_0x4864bf);
          _0x4a2004.append(_0x5f20b1);
          _0x4a2004.appendTo("#formEmEdicaoCamposOcultosCombo");
        } else {
          if (_0x4561f4 == "hidden") {
            var _0x4a2004 = $("<li>")
                .attr("class", "liHiddenFormItem")
                .css({
                  cursor: "pointer",
                })
                .data("originalFormField", $(this)),
              _0x5f20b1 = $("<a>").html(_0x4864bf);
            _0x4a2004.append(_0x5f20b1);
            _0x4a2004.bind("click", function (_0xef4a8b) {
              var _0x1bc3ea = $(this).data("originalFormField"),
                _0x321a88 = _0x1bc3ea.find(".itemForm"),
                _0x244405 = _0x321a88.hasClass("campo_input_pesquisa_grid")
                  ? "pesquisaGrid"
                  : "normal",
                _0xca8996 = _0x321a88.attr("id"),
                _0x17ab13 = _0x321a88.prop("tagName");
              _0xca8996 = _0xca8996.replace(/\_Pesquisa$/, "");
              _0xca8996 = _0xca8996.replace(/\_disabled$/, "");
              if (_0x17ab13 == "INPUT" && _0x321a88.prop("type") == "button") {
                _0x17ab13 = "button";
              }
              abrirJanela(
                _0xef4a8b,
                _0x537c42.data("divIdRoot"),
                _0x537c42.data("divId"),
                unique(),
                "",
                "Personalização do Form: " + _0xca8996,
                "/sistema/personalizacaoForm/content/sistemaPFormPrincipal/",
                "&campo=" +
                  encodeURIComponent(_0xca8996) +
                  "&href=" +
                  encodeURIComponent(_0x537c42.data("href")) +
                  "&tagName=" +
                  encodeURIComponent(_0x17ab13) +
                  "&type=" +
                  encodeURIComponent(_0x244405),
                [700, 480],
              );
            });
            _0x4a2004.appendTo("#formEmEdicaoCamposHiddenCombo");
          }
        }
      }
      $("<div>")
        .addClass("moveHandle")
        .css({
          width: "100%",
          height: "100%",
          position: "absolute",
          top: "0",
        })
        .bind("mouseup", function (_0x1b5cd2) {
          var _0x250feb = $(this).closest(".formEditor");
          if (!_0x250feb.hasClass("movingItem") && !_0x1b5cd2.ctrlKey) {
            var _0x1debae = _0x250feb.find(".itemForm"),
              _0x524beb = _0x1debae.hasClass("campo_input_pesquisa_grid")
                ? "pesquisaGrid"
                : "normal",
              _0x4b8bf9 = _0x1debae.attr("id"),
              _0x4b6644 = _0x1debae.prop("tagName");
            _0x4b8bf9 = _0x4b8bf9.replace(/\_Pesquisa$/, "");
            _0x4b8bf9 = _0x4b8bf9.replace(/\_disabled$/, "");
            if (_0x4b6644 == "INPUT" && _0x1debae.prop("type") == "button") {
              _0x4b6644 = "button";
            }
            abrirJanela(
              _0x1b5cd2,
              _0x537c42.data("divIdRoot"),
              _0x537c42.data("divId"),
              unique(),
              "",
              "Personalização do Form: " + _0x4b8bf9,
              "/sistema/personalizacaoForm/content/sistemaPFormPrincipal/",
              "&campo=" +
                encodeURIComponent(_0x4b8bf9) +
                "&href=" +
                encodeURIComponent(_0x537c42.data("href")) +
                "&tagName=" +
                encodeURIComponent(_0x4b6644) +
                "&type=" +
                encodeURIComponent(_0x524beb),
              [700, 480],
            );
          }
          $(".movingItem").removeClass("movingItem");
        })
        .appendTo($(this));
      $(this).css({
        cursor: "pointer",
      });
      if ($(this).find(".itemForm").attr("alterado") == "true") {
        $(this).css("color", "blue");
      }
      $(this).multidraggable({
        handle: ".moveHandle",
        cursor: "move",
        start: function (_0x229fa6, _0x3c43ee) {
          $(this).addClass("movingItem");
          $(this).find(".moveHandle").css({
            cursor: "move",
          });
        },
        stop: function (_0x2a9e78, _0x26c8d8) {
          $(this).removeClass("movingItem");
          $(this).find(".moveHandle").css({
            cursor: "pointer",
          });
          var _0x5a9a0f = $(".formEditorMaisOpcoes"),
            _0x5926f6 = _0x5a9a0f.offset(),
            _0x2ddc5e = _0x5a9a0f.width(),
            _0x202d1e = _0x5a9a0f.height(),
            _0x56a116 = _0x2a9e78.clientX,
            _0x20ca03 = _0x2a9e78.clientY;
          if (
            _0x56a116 >= _0x5926f6.left &&
            _0x56a116 <= _0x5926f6.left + _0x2ddc5e &&
            _0x20ca03 >= _0x5926f6.top &&
            _0x20ca03 <= _0x5926f6.top + _0x202d1e
          ) {
            var _0x5935af = $(this).attr("formeditorid"),
              _0x48d77d = $("<li>")
                .attr("class", "liHiddenFormItem")
                .css({
                  cursor: "pointer",
                })
                .data("originalFormField", $(this)),
              _0x1c1685 = $("<a>").html(_0x5935af);
            _0x48d77d.append(_0x1c1685);
            _0x48d77d.appendTo("#formEmEdicaoCamposOcultosCombo");
            _0x4a5810(_0x48d77d);
            $(this).attr("formeditorhidden", 1).hide();
          } else {
            var _0x5e3b08 = $(this).find("input:not(:hidden)");
            if (_0x5e3b08.size() == 0) {
              _0x5e3b08 = $(this).find("textarea");
            }
            if (_0x5e3b08.size() == 0) {
              _0x5e3b08 = $(this).find("select");
            }
            if (_0x5e3b08.size() == 0) {
              _0x5e3b08 = $(this);
            }
            var _0x3aece1 = $(this).position(),
              _0x91335 = _0x5e3b08.position();
            if (_0x5e3b08.attr("id") && _0x5e3b08.attr("id").match("etc011FormDash")) {
              var _0x5c9ce6 = _0x3aece1.top - (_0x3aece1.top % _0x3658dc),
                _0x446b91 = _0x3aece1.left - (_0x3aece1.left % _0x3658dc);
              $(this).css({
                top: _0x5c9ce6 + "px",
                left: _0x446b91 + "px",
              });
            } else {
              var _0x42f165 = _0x3aece1.top % _0x3658dc;
              if (_0x42f165 <= 11) {
                _0x42f165 = _0x3aece1.top - _0x42f165;
              } else {
                _0x42f165 = _0x3aece1.top - _0x42f165 + _0x3658dc;
              }
              _0x91335.left = _0x3aece1.left + _0x91335.left;
              var _0x508988 = _0x91335.left % _0x1214e4;
              if (_0x508988 <= 8) {
                _0x508988 = _0x3aece1.left - _0x508988;
              } else {
                _0x508988 = _0x3aece1.left - _0x508988 + _0x1214e4;
              }
              if ($(this).find(".campo_input_pesquisa").size() > 0) {
                _0x508988 += 1;
              }
              if (
                $(this).find("input[type=submit]").size() > 0 ||
                $(this).find("input[type=button]").size() > 0
              ) {
                _0x42f165 -= 2;
              }
              if ($(this).find("table").size() > 0) {
                _0x42f165 -= 3;
              }
              $(this).css({
                top: _0x42f165 + 7 + "px",
                left: _0x508988 + "px",
              });
            }
          }
        },
      });
      if ($(this).attr("formEditorDIV") == "1")
        var _0x47b6c9 = $("<div>")
            .addClass("inputEditorWidth ui-icon ui-icon-close")
            .css({
              width: "16px",
              height: "16px",
              position: "absolute",
              top: "0",
              right: "38px",
              cursor: "pointer",
              overflow: "visible",
            })
            .data("originalWidth", $(this).width())
            .appendTo($(this))
            .click(function () {
              $(this).parent().remove();
            }),
          _0x47b6c9 = $("<div>")
            .addClass("inputEditorWidth ui-icon ui-icon-arrow-2-e-w")
            .css({
              width: "16px",
              height: "16px",
              position: "absolute",
              top: "0",
              right: "54px",
              cursor: "e-resize",
              overflow: "visible",
            })
            .data("originalWidth", $(this).width())
            .appendTo($(this))
            .draggable({
              axis: "x",
              drag: function (_0x3c8c6c, _0x28ee5d) {
                var _0x101526 = _0x28ee5d.position.left - _0x28ee5d.originalPosition.left;
                $(this)
                  .parent()
                  .width($(this).data("originalWidth") + _0x101526);
              },
              stop: function (_0x361947, _0x1dfc23) {
                var _0x160e8d = $(this).parent().width(),
                  _0x35002f = $(this).closest(".formEditor").width(),
                  _0x3b6084 = $(this).closest(".formEditor").position(),
                  _0x5f53df = _0x35002f - _0x160e8d + _0x3b6084.left,
                  _0x45c8fb = _0x5f53df + _0x160e8d,
                  _0x45c8fb = _0x45c8fb % _0x1214e4;
                if (_0x45c8fb > 0) {
                  _0x160e8d -= _0x45c8fb;
                }
                $(this).parent().width(_0x160e8d);
                $(this).data("originalWidth", _0x160e8d);
              },
            }),
          _0x47b6c9 = $("<div>")
            .addClass("inputEditorheight ui-icon ui-icon-arrow-2-n-s")
            .css({
              height: "16px",
              height: "16px",
              position: "absolute",
              top: "0",
              right: "70px",
              cursor: "n-resize",
              overflow: "visible",
            })
            .data("originalHeight", $(this).height())
            .appendTo($(this))
            .draggable({
              axis: "y",
              drag: function (_0xbb9763, _0x801bee) {
                var _0x1460f4 = _0x801bee.position.top - _0x801bee.originalPosition.top;
                $(this)
                  .parent()
                  .height($(this).data("originalHeight") + _0x1460f4);
              },
              stop: function (_0xcf79a6, _0x3c69fc) {
                var _0x160e44 = $(this).parent().height(),
                  _0x468ccd = $(this).closest(".formEditor").height(),
                  _0x560d75 = $(this).closest(".formEditor").position(),
                  _0x4d1829 = _0x468ccd - _0x160e44 + _0x560d75.top,
                  _0x26b2ba = _0x4d1829 + _0x160e44,
                  _0x26b2ba = _0x26b2ba % _0x3658dc;
                if (_0x26b2ba > 0) {
                  _0x160e44 -= _0x26b2ba;
                }
                $(this).parent().height(_0x160e44);
                $(this).data("originalHeight", _0x160e44);
              },
            });
      else {
        var _0x187c66 = "0px";
        if ($(this).find(".itemForm").is("select")) {
          _0x187c66 = "18px";
        }
        var _0x47b6c9 = $("<div>")
          .addClass("editorFormHelper inputEditorWidth")
          .css({
            width: "5px",
            height: $(this).height() + "px",
            position: "absolute",
            top: "0",
            right: _0x187c66,
            cursor: "e-resize",
            "z-index": "3",
            display: "block",
          })
          .data("originalWidth", $(this).find(".formInput").width())
          .appendTo($(this).find(".formInput:first").parent())
          .draggable({
            axis: "x",
            drag: function (_0x40303a, _0x5ad501) {
              var _0xb4a336 = _0x5ad501.position.left - _0x5ad501.originalPosition.left;
              $(this)
                .parent()
                .find(".formInput")
                .width($(this).data("originalWidth") + _0xb4a336);
            },
            stop: function (_0x2bdcc6, _0x578490) {
              var _0x35a92e = $(this).parent().find(".formInput").width();
              if ($(this).parent().find(".formInput").is("select"))
                var _0x35a92e = $(this).parent().find(".formInput").outerWidth();
              var _0x5834c6 = $(this).closest(".formEditor").width(),
                _0x6365bc = $(this).closest(".formEditor").position(),
                _0x2cd574 = _0x5834c6 - _0x35a92e + _0x6365bc.left,
                _0x2f01a4 = _0x2cd574 + _0x35a92e,
                _0x2f01a4 = _0x2f01a4 % _0x1214e4;
              if (_0x2f01a4 > 0) {
                _0x35a92e -= _0x2f01a4;
              }
              $(this).parent().find(".formInput").width(_0x35a92e);
              $(this).data("originalWidth", _0x35a92e);
              $(this).css("left", "");
              $(this)
                .next(".inputEditorHeight")
                .css("width", _0x35a92e + 3);
            },
          });
        if ($(this).find("textarea.formInput").size() != 0) {
          var _0x3f4bf9 = $(this).find("textarea.formInput:first");
          if (_0x3f4bf9.size() > 0) {
            _0x3f4bf9.css("display", "block");
            $("#" + _0x3f4bf9.attr("id") + "Code").remove();
          }
          var _0x47b6c9 = $("<div>")
            .addClass("editorFormHelper inputEditorHeight")
            .css({
              width: $(this).find("textarea.formInput").outerWidth() + "px",
              height: "5px",
              position: "absolute",
              bottom: "0",
              rigth: "0",
              cursor: "n-resize",
              "z-index": "3",
              display: "block",
            })
            .data("originalHeight", $(this).find(".formInput").height())
            .appendTo($(this).find(".formInput:first").parent())
            .draggable({
              axis: "y",
              drag: function (_0x51281a, _0x2e0e5d) {
                var _0xefb041 = _0x2e0e5d.position.top - _0x2e0e5d.originalPosition.top;
                $(this)
                  .parent()
                  .find(".formInput")
                  .height($(this).data("originalHeight") + _0xefb041);
              },
              stop: function (_0x5447bb, _0x385371) {
                var _0x28fb3b = $(this).parent().find(".formInput").height(),
                  _0x130dab = $(this).closest(".formEditor").height(),
                  _0x51e04d = $(this).closest(".formEditor").position(),
                  _0x61a4bb = _0x130dab - _0x28fb3b + _0x51e04d.top,
                  _0x470a54 = _0x61a4bb + _0x28fb3b,
                  _0x470a54 = _0x470a54 % _0x3658dc;
                if (_0x470a54 > 0) {
                  _0x28fb3b -= _0x470a54 - 4;
                }
                $(this).parent().find(".formInput").height(_0x28fb3b);
                $(this).data("originalHeight", _0x28fb3b);
                $(this).css("top", "");
                $(this)
                  .prev(".inputEditorWidth")
                  .css("height", _0x28fb3b + 3);
              },
            });
        }
      }
    });
    $("#formEmEdicaoCamposOcultosCombo li").each(function () {
      _0x4a5810($(this));
    });
    function _0x4a5810(_0x9e2c8e) {
      _0x9e2c8e.multidraggable({
        handle: ".moveHandle",
        helper: "clone",
        appendTo: _0x2ed017,
        zIndex: 9999999,
        start: function (_0x4ff6c2, _0x5da819) {
          _0x5da819.helper.css({
            "min-width": $(this).width(),
            border: "1px solid #cacaca",
            padding: "6px 3px",
            "border-radius": "4px",
            "background-color": "#ffffffff",
            color: "#413a3a",
            "box-shadow": "0 4px 12px rgba(0, 0, 0, 0.1)",
          });
          $(this).hide();
        },
        stop: function (_0x305b14, _0x28e089) {
          var _0x240b25 = _0x28e089.position,
            _0x584ec9 = $(this),
            _0x19e91c = _0x584ec9.data("originalFormField");
          _0x19e91c
            .css({
              top: _0x240b25.top + "px",
              left: _0x240b25.left + "px",
            })
            .attr("formeditorhidden", 0)
            .show();
          _0x584ec9.remove();
        },
      });
    }
  }
}

function novoCampoFormEditor() {
  var _0x47e32e = $(".formFormulario .formFormatoEditor:visible:last");
  if (_0x47e32e.parent().is("form")) {
    _0x47e32e = _0x47e32e.parent();
  }
  var _0x1e102d = _0x47e32e.parent();
  abrirJanela(
    false,
    _0x1e102d.data("divIdRoot"),
    _0x1e102d.data("divId"),
    unique(),
    "",
    "Adicionando novos campos: " + _0x1e102d.data("href"),
    "/sistema/personalizacaoForm/content/sistemaPFormNovo/",
    "&campo=" + "&href=" + encodeURIComponent(_0x1e102d.data("href")),
    [850, 580],
  );
}

function gerarCodeFormEditor() {
  if ($("form .formEmEdicao").size() > 0) {
    var _0xff7ca8 = {};
    $("form .formEmEdicao")
      .find(".formEditor")
      .each(function () {
        if ($(this).find('.itemForm[display-type="hidden"]').length > 0) return true;
        _0xff7ca8[$(this).attr("formEditorID")] = $(this).position();
        if ($(this).attr("formEditorDIV") == "1") {
          _0xff7ca8[$(this).attr("formEditorID")].width = $(this).width();
          _0xff7ca8[$(this).attr("formEditorID")].height = $(this).height();
          _0xff7ca8[$(this).attr("formEditorID")].tipo = "div";
        } else {
          if ($(this).find(".formInput").is("select"))
            var _0x3d8b38 = $(this).find(".formInput").outerWidth();
          else var _0x3d8b38 = $(this).find(".formInput").width();
          if ($(this).find("textarea.formInput").size() != 0) {
            _0xff7ca8[$(this).attr("formEditorID")].height = $(this).find(".formInput").height();
          }
          _0xff7ca8[$(this).attr("formEditorID")].width = _0x3d8b38;
          _0xff7ca8[$(this).attr("formEditorID")].hidden =
            $(this).attr("formEditorHidden") == "1" ? 1 : 0;
        }
      });
    return JSON.stringify(_0xff7ca8);
  }
}

function gridPersonalizacao(_0x317a68, _0x315bbb) {
  _0x317a68[3] = typeof _0x317a68[3] == "undefined" ? "" : _0x317a68[3];
  _0x315bbb = typeof _0x315bbb == "undefined" ? "" : 1;
  abrirJanela(
    false,
    _0x317a68[1],
    _0x317a68[2],
    unique(),
    "",
    "Personalização do Grid",
    "/sistema/personalizacaoGrid/content/sistemaPGridPrincipal/",
    "&recover=" +
      _0x315bbb +
      "&pesquisaGridId=" +
      encodeURIComponent(_0x317a68[3]) +
      "&grid=" +
      encodeURIComponent(_0x317a68[0]) +
      _0x317a68[4],
    [1000, 550],
  );
}

function personalizarAddDelFiltro(
  _0x34bc09,
  _0x21e685,
  _0x17931e,
  _0x3c8946,
  _0x178d95,
  _0x431c09,
  _0x5aa2a0,
) {
  _0x34bc09.stopPropagation();
  $("#" + _0x21e685).showLoading();
  $.getJSON(
    "/sistema/personalizacaoGrid/form_func-ajax/adicionarRemoverFiltro/?ajax=true&colunaValor=" +
      encodeURIComponent(_0x178d95) +
      "&titulo=" +
      encodeURIComponent(_0x17931e) +
      "&grid=" +
      encodeURIComponent(_0x3c8946) +
      "&acao=" +
      encodeURIComponent(_0x431c09) +
      "&having=" +
      (_0x5aa2a0 ? "S" : "") +
      "&callback=?",
    function (_0x29c0ab) {
      $("#" + _0x21e685).hideLoading();
      if (_0x29c0ab.code) divRefresh(_0x21e685, true);
      else {
        var _0x3de84f = {
          Fechar: function () {
            $(this).dialog("destroy").remove();
          },
        };
        dialogConfirm("Erro", _0x29c0ab.data, _0x3de84f);
      }
    },
  );
  return false;
}

function personalizarAddDelTotais(
  _0x9f91dd,
  _0x2be316,
  _0x52f829,
  _0x205c94,
  _0x5af05c,
  _0x7ff201,
  _0x329142,
) {
  _0x9f91dd.stopPropagation();
  $("#" + _0x2be316).showLoading();
  $.getJSON(
    "/sistema/personalizacaoGrid/form_func-ajax/adicionarRemoverTotais/?ajax=true&colunaValor=" +
      encodeURIComponent(_0x5af05c) +
      "&titulo=" +
      encodeURIComponent(_0x52f829) +
      "&grid=" +
      encodeURIComponent(_0x205c94) +
      "&acao=" +
      encodeURIComponent(_0x7ff201) +
      "&totalizador=" +
      encodeURIComponent(_0x329142) +
      "&callback=?",
    function (_0x1a05c2) {
      $("#" + _0x2be316).hideLoading();
      if (_0x1a05c2.code) divRefresh(_0x2be316, true);
      else {
        var _0x49f8c0 = {
          Fechar: function () {
            $(this).dialog("destroy").remove();
          },
        };
        dialogConfirm("Erro", _0x1a05c2.data, _0x49f8c0);
      }
    },
  );
  return false;
}

function personalizarGrid(
  _0x2b3a97,
  _0x31de77,
  _0x3b32a5,
  _0x57d91d,
  _0x2df982,
  _0x202187,
  _0x257fc8,
  _0x32db77,
) {
  _0x2b3a97.stopPropagation();
  if (_0x257fc8 != "colunaCorDeFundo" || _0x32db77 == "remover") {
    $("#" + _0x3b32a5).showLoading();
  }
  let _0x54b06a = "";
  if (_0x257fc8 == "colunaExibir") _0x54b06a = "";
  else {
    if (_0x257fc8 == "colunaTitulo") {
      _0x54b06a = prompt("Alterar título da coluna", _0x57d91d);
      if (!_0x54b06a) {
        $(".colunaAcoes").remove();
        $("#" + _0x3b32a5).hideLoading();
        return false;
      }
    } else {
      if (_0x257fc8 == "colunaCorDeFundo" && _0x32db77 != "remover") {
        var _0x427cc2 = $(".colunaAcoes:first"),
          _0x34ad0f = $(_0x427cc2.data("th")),
          _0x2c2364 = false,
          _0x358fa3 = +25;
        if (_0x427cc2.hasClass("dropup")) {
          _0x2c2364 = true;
          _0x358fa3 = -5;
        }
        var _0x568276 = _0x34ad0f.offset().left + _0x34ad0f.width() + _0x358fa3,
          _0x2899f1 = false;
        if (250 + _0x568276 > $("body").width() - 10) {
          _0x2899f1 = true;
          _0x568276 = _0x34ad0f.offset().left;
        }
        $('<span id="picker"></span>')
          .css({
            display: "block",
            position: "absolute",
            float: "left",
            top: _0x34ad0f.offset().top + _0x34ad0f.height() - 14,
            left: _0x568276,
            "z-index": 10000,
          })
          .appendTo("body");
        var _0x57305b = new Picker({
          parent: document.querySelector("#picker"),
          color: "gray",
          popup: _0x2c2364 ? "top" : _0x2899f1 ? "left" : "right",
          onDone: function (_0x2489b4) {
            _0x54b06a = _0x2489b4.hex + "," + shadeColor(_0x2489b4.hex, -20);
            $("#picker").remove();
            $.getJSON(
              "/sistema/personalizacaoGrid/form_func-ajax/personalizarGrid/?ajax=true&colunaValor=" +
                encodeURIComponent(_0x202187) +
                "&colunaTitulo=" +
                encodeURIComponent(_0x57d91d) +
                "&grid=" +
                encodeURIComponent(_0x2df982) +
                "&opcao=" +
                encodeURIComponent(_0x257fc8) +
                "&opcaoValor=" +
                encodeURIComponent(_0x54b06a) +
                "&callback=?",
              function (_0x5e22e3) {
                $("#" + _0x3b32a5).hideLoading();
                if (_0x5e22e3.code) divRefresh(_0x3b32a5, true);
                else {
                  var _0x507a84 = {
                    Fechar: function () {
                      $(this).dialog("destroy").remove();
                    },
                  };
                  dialogConfirm("Erro", _0x5e22e3.data, _0x507a84);
                }
              },
            );
          },
          onClose: function () {
            _0x57305b.destroy();
            $("#picker").remove();
          },
        });
        _0x57305b.show();
        $(".colunaAcoes").remove();
        return false;
      } else {
        if (_0x257fc8 == "colunaCorDeFundo" && _0x32db77 == "remover") _0x54b06a = "";
        else {
          if (_0x257fc8 == "callback") {
            _0x54b06a = prompt("Alterar nome do callback", _0x32db77);
            if (_0x54b06a == null) {
              $(".colunaAcoes").remove();
              $("#" + _0x3b32a5).hideLoading();
              return false;
            }
          } else {
            if (_0x257fc8 == "colunaCasasDecimais") {
              _0x54b06a = prompt("Número de casas decimais", _0x32db77);
              if (_0x54b06a == null) {
                $(".colunaAcoes").remove();
                $("#" + _0x3b32a5).hideLoading();
                return false;
              }
            } else _0x54b06a = _0x32db77;
          }
        }
      }
    }
  }
  extra = _0x257fc8 == "callback" ? "&alterandoPara=" : "";
  $.getJSON(
    "/sistema/personalizacaoGrid/form_func-ajax/personalizarGrid/?ajax=true" +
      "&colunaValor=" +
      encodeURIComponent(_0x202187) +
      "&colunaTitulo=" +
      encodeURIComponent(_0x57d91d) +
      "&grid=" +
      encodeURIComponent(_0x2df982) +
      "&opcao=" +
      encodeURIComponent(_0x257fc8) +
      "&opcaoValor=" +
      encodeURIComponent(_0x54b06a) +
      extra +
      "&callback=?",
    function (_0x3399af) {
      $("#" + _0x3b32a5).hideLoading();
      if (_0x3399af.code) divRefresh(_0x3b32a5, true);
      else {
        var _0x4b2bab = {
          Fechar: function () {
            $(this).dialog("destroy").remove();
          },
        };
        dialogConfirm("Erro", _0x3399af.data, _0x4b2bab);
      }
    },
  );
  return false;
}

function temPersonalizacao(_0x2a9ef8) {
  var _0x852930 = _0x2a9ef8.replace(/^\//, "");
  _0x852930 = _0x852930.replace(/\/$/, "");
  _0x852930 = _0x852930 + "-alterarPrograma.php";
  _0x852930 = _0x852930.replace(/\//g, "-");
  var _0x16367 = "";
  $.each(g.personalizacaoConf, function (_0x55cacc, _0x42b6b7) {
    if (_0x42b6b7 == _0x852930 || _0x42b6b7 == g.empresaAtual + _0x852930) {
      _0x16367 = "(P)";
    }
  });
  return _0x16367;
}

function temPersonalizacaoCallback(_0x490c2e) {
  var _0x247a37 = trim(_0x490c2e, "()") + "-alterarCallback.php";
  _0x247a37 = _0x247a37.replace(/\//g, "-");
  var _0x87ca8a = "(P)";
  $.each(g.personalizacaoConf, function (_0x3d7a28, _0x49f54f) {
    if (_0x49f54f == _0x247a37 || _0x49f54f == g.empresaAtual + _0x247a37) {
      _0x87ca8a = "(P)";
    }
  });
  return _0x87ca8a;
}

function corrigirDirectWrite() {
  $(".formFormatoEditor:visible .formInput:visible").each(function () {
    var _0x1ba844 = $(this).closest(".formEditor"),
      _0x5db9b2 = $(this).position(),
      _0x35394e = _0x1ba844.position();
    if (_0x5db9b2.left > 0) {
      var _0xc47b7a = 16,
        _0x4e9443 = (_0x5db9b2.left + _0x35394e.left) % _0xc47b7a;
      if (_0x4e9443 <= 8) {
        if (_0x4e9443 > 0) {
          _0x1ba844.css({
            left: _0x35394e.left - _0x4e9443 + "px",
          });
        }
      } else {
        _0x1ba844.css({
          left: _0x35394e.left - _0x4e9443 + _0xc47b7a + "px",
        });
      }
    }
  });
}

function editarBotao(_0x52ff49, _0x2edd97) {
  var _0x1a60be = gridPegarDivId($(_0x52ff49.target).closest(".frameworkBotoes")),
    _0x57d176 = $("#" + _0x1a60be),
    _0x5b77f3 = _0x57d176.data("href");
  if (typeof _0x5b77f3 == "undefined") {
    _0x5b77f3 = _0x57d176.data("janelaHref");
  }
  abrirJanela(
    _0x52ff49,
    divIdRootAberto(),
    _0x1a60be,
    unique(),
    "",
    "Botões",
    "/sistema/personalizacaoLowCode/content/editarBotao/",
    "&acaoId=" +
      (_0x2edd97 ? encodeURIComponent(_0x2edd97) : "") +
      "&path=" +
      encodeURIComponent(_0x5b77f3),
    [800, 600],
    false,
    false,
    "center",
  );
}

function editarBotaoExibirCallback(_0x314687) {
  var _0x531c4d = gridPegarDivId(_0x314687.target),
    _0x3eac0a = $("#" + _0x531c4d);
  abrirJanela(
    _0x314687,
    divIdRootAberto(),
    _0x531c4d,
    unique(),
    "",
    "Exibir via Regra",
    "/sistema/personalizacaoLowCode/content/editarBotaoExibirCallback/",
    "",
    [780, 300],
    false,
    false,
    "center",
  );
}

function removerElementosEditorTela(_0xaa178c) {
  _0xaa178c.find(".moveHandle").remove();
  _0xaa178c.find(".telaItemWidth").remove();
  _0xaa178c.find(".telaItemHeight").remove();
  _0xaa178c.find(".ui-draggable").each(function () {
    $(this).removeClass("ui-draggable");
  });
  _0xaa178c.find(".telaItem").each(function () {
    $(this).css({
      cursor: "",
    });
  });
  _0xaa178c.find(".editorTelaReguaVertical").parent().remove();
  $("p").each(function () {
    if (
      $(this)
        .html()
        .replace(/\s|&nbsp;/g, "").length == 0
    ) {
      $(this).remove();
    }
  });
  return _0xaa178c;
}

function modoDesenvolvedorApp(_0xbfc986) {
  $.getJSON("/sistema/ajax/verificaRoot/?ajax=true&callback=?", function (_0x3e5976) {
    if (_0x3e5976.code) {
      $.getJSON(
        "/sistema/ajax/modoDesenvolvedorApp/?ajax=true&appId=" +
          encodeURIComponent(_0xbfc986) +
          "&callback=?",
        function (_0x3fb836) {
          if (_0x3fb836.code) {
            location.reload();
          } else {
            alert(_0x3fb836.data);
          }
        },
      );
    } else {
      alert("Acesso negado! Somente o administrador tem acesso a esta opção.");
    }
  });
}
