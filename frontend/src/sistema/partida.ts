// @ts-nocheck
// O que roda quando a página fica pronta.

$(document).ready(function () {
  if (device == "mobile") {
    carregaMenuMobile();
  } else {
    carregaMenu();
  }
  setTimeout(function () {
    fixDesktopSize();
  }, 300);
  $(window).bind("resize", function (_0x957353) {
    if (_0x957353.target !== window) return;
    fixDesktopSize();
    $(".ui-dialog").each(function () {
      const _0x38088c = $(this),
        _0x4253c6 = _0x38088c.position(),
        _0xc27cd8 = _0x38088c.find(".ui-dialog-content:first"),
        _0x2fad6b = $("#w-overlay-" + _0xc27cd8.data("janelaId"));
      if (_0x38088c.hasClass("noBorder")) {
        _0x38088c.css({
          display: "flex",
          "flex-direction": "column",
          height: "calc(100% - " + desktopUp + "px - " + getExtraVerticalSpace(_0x38088c) + "px)",
          width:
            "calc(100% - " + desktopLeft + "px - " + getExtraHorizontalSpace(_0x38088c) + "px)",
          top: desktopUp,
          left: desktopLeft,
        });
        _0xc27cd8.css({
          flex: "1",
        });
        _0x2fad6b.css({
          height: "calc(100% - " + desktopUp + "px - " + getExtraVerticalSpace(_0x38088c) + "px)",
          width:
            "calc(100% - " + desktopLeft + "px - " + getExtraHorizontalSpace(_0x38088c) + "px)",
          top: _0x4253c6.top,
          left: _0x4253c6.left,
        });
        return;
      }
      const _0x4fa536 = _0x38088c.hasClass("is-maximized");
      if (_0x4fa536) {
        _0x2fad6b.css({
          width: _0x38088c.outerWidth() + "px",
          height: _0x38088c.outerHeight() + "px",
          top: _0x4253c6.top,
          left: _0x4253c6.left,
        });
        return;
      }
      if (_0xc27cd8.data("originalHeight") == null) {
        const _0x479a34 = parseFloat(
          getComputedStyle(_0xc27cd8[0]).getPropertyValue("height").replace("px", ""),
        );
        _0xc27cd8.data("originalHeight", _0x479a34);
      }
      if (_0xc27cd8.data("originalWidth") == null) {
        const _0x4dabf8 = parseFloat(
          getComputedStyle(_0xc27cd8[0]).getPropertyValue("width").replace("px", ""),
        );
        _0xc27cd8.data("originalWidth", _0x4dabf8);
      }
      const _0x1e566d = _0xc27cd8.data("originalHeight"),
        _0xf8a669 = _0xc27cd8.data("originalWidth"),
        _0x1f81df = window.innerHeight - this.getBoundingClientRect().top,
        _0x130791 = window.innerWidth - this.getBoundingClientRect().left,
        _0x57d45c = getFullHeight(_0x38088c) - getFullHeight(_0xc27cd8);
      let _0x44db0 = Math.min(
          _0x1e566d,
          Math.max(0, _0x1f81df - _0x57d45c - getExtraVerticalSpace(_0xc27cd8)),
        ),
        _0x328189 = Math.min(
          _0xf8a669,
          Math.max(0, _0x130791 - getExtraHorizontalSpace(_0xc27cd8)),
        );
      _0x38088c.css("height", "auto");
      _0x38088c.width(_0x328189);
      _0xc27cd8.width(_0x328189);
      _0xc27cd8.height(_0x44db0);
      _0x2fad6b.css({
        width: _0x38088c.outerWidth() + "px",
        height: _0x38088c.outerHeight() + "px",
        top: _0x38088c.position().top,
        left: _0x38088c.position().left,
      });
    });
    $(".content:visible").each(function () {
      corrigeConteudo($(this).attr("id"));
      corrigeGrid($(this).attr("id"));
    });
  });
  var _0x27b7d3 = $("#toolbar");
  _0x27b7d3.outerWidth(desktopWidth - (toolbarLeft + toolbarRight));
  if (!g.oneWindow) {
    shortcut.add("Ctrl+Alt+Shift", function () {
      if (!ctrlAltPressed) {
        $("<div>")
          .attr("id", "ctrlAltPressed")
          .css({
            width: "100%",
            position: "fixed",
            top: "200px",
            "text-align": "center",
            color: "white",
            "font-weight": "normal",
            "font-size": "20px",
            "z-index": "999999999",
            "background-color": "black",
            padding: "15px 0",
          })
          .html(
            '\n<span style="font-size: 1.3em; font-weight: bold;">I</span> (Informações da Janela) <span style="font-size: 1.3em; font-weight: bold;">E</span> (Ativar/Desativar ESC)<br />\n<span style="font-size: 1.3em; font-weight: bold;">C</span> (Contents) <span style="font-size: 1.3em; font-weight: bold;">T</span> (Tabs) <span style="font-size: 1.3em; font-weight: bold;">P</span> (Grid)<br />\n<span style="font-size: 1.3em; font-weight: bold;">F</span> (Form) <span style="font-size: 1.3em; font-weight: bold;">J</span> (Form Editor) <span style="font-size: 1.3em; font-weight: bold;">B</span> (Botões)<br/>\n<span style="font-size: 1.3em; font-weight: bold;">A</span> (Selecionar Tudo) <span style="font-size: 1.3em; font-weight: bold;">N</span> (Novo Campo)<br />\n<span style="font-size: 1.3em; font-weight: bold;">S</span> (SQL Grid) <span style="font-size: 1.3em; font-weight: bold;">L</span> (Limpar Filtros Grid)<br />\n<span style="font-size: 1.3em; font-weight: bold;">M</span> (Menu)<br />\n<span style="font-size: 1.3em; font-weight: bold;">G</span> (Conf. Global)<br />\n<span style="font-size: 1.3em; font-weight: bold;">R</span> (Restrições Tabelas)<br />\n<span style="font-size: 1.3em; font-weight: bold;">D</span> (Debug) <span style="font-size: 1.3em; font-weight: bold;">O</span> (Log) <span style="font-size: 1.3em; font-weight: bold;">U</span> (Lista Personalizações)<br />\n<span style="font-size: 1.3em; font-weight: bold;">V</span> (Modo Desenvolvedor)<br />\n<a href="#" style="color: white; font-weight: bold;" onclick="ctrlAltPressed = false; $(\'#ctrlAltPressed\').remove();">Fechar</a>\n',
          )
          .appendTo("body");
      }
      ctrlAltPressed = true;
    });
    shortcut.add("Ctrl+Alt+Shift+I", function () {
      $.getJSON("/sistema/ajax/verificaRoot/?ajax=true&callback=?", function (_0x1a44be) {
        if (_0x1a44be.code) {
          ctrlAltPressed = false;
          $("#ctrlAltPressed").remove();
          diagramaPrimeraJanela($(".ui-dialog-content:visible:last"));
        } else {
          alert("Acesso negado! Somente o administrador tem acesso a esta opção.");
        }
      });
    });
    shortcut.add("Ctrl+Alt+Shift+S", function () {
      $.getJSON("/sistema/ajax/verificaRoot/?ajax=true&callback=?", function (_0x3f79a7) {
        if (_0x3f79a7.code) {
          ctrlAltPressed = false;
          $("#ctrlAltPressed").remove();
          dialogConfirm("Debug SQL", $(".divToScroll:visible:last").attr("gridSqlComAlias"));
        } else {
          alert("Acesso negado! Somente o administrador tem acesso a esta opção.");
        }
      });
    });
    shortcut.add("Ctrl+Alt+Shift+P", function () {
      $.getJSON("/sistema/ajax/verificaRoot/?ajax=true&callback=?", function (_0x38f943) {
        if (_0x38f943.code) {
          ctrlAltPressed = false;
          $("#ctrlAltPressed").remove();
          var _0x33aea2 = $(".content:visible:last");
          if (_0x33aea2.find(".ui-tabs-panel:visible:last").size() > 0) {
            _0x33aea2 = _0x33aea2.find(".ui-tabs-panel:visible:last");
          }
          var _0x1986da = {
            0: _0x33aea2.data("href"),
            1: _0x33aea2.data("divIdRoot"),
            2: _0x33aea2.data("divId"),
            3: _0x33aea2.data("pesquisaGridId"),
            4: _0x33aea2.data("vars"),
          };
          gridPersonalizacao(_0x1986da, true);
        } else alert("Acesso negado! Somente o administrador tem acesso a esta opção.");
      });
      return false;
    });
    shortcut.add("Ctrl+Alt+Shift+L", function () {
      ctrlAltPressed = false;
      $("#ctrlAltPressed").remove();
      var _0x31ec57 = $(".content:visible:last");
      if (_0x31ec57.find(".ui-tabs-panel:visible:last").size() > 0) {
        _0x31ec57 = _0x31ec57.find(".ui-tabs-panel:visible:last");
      }
      acoesGrid(_0x31ec57, true);
      return false;
    });
    shortcut.add("Ctrl+Alt+Shift+C", function () {
      $.getJSON("/sistema/ajax/verificaRoot/?ajax=true&callback=?", function (_0x3fceb9) {
        if (_0x3fceb9.code) {
          ctrlAltPressed = false;
          $("#ctrlAltPressed").remove();
          personalizacaoContents();
        } else {
          alert("Acesso negado! Somente o administrador tem acesso a esta opção.");
        }
      });
    });
    shortcut.add("Ctrl+Alt+Shift+T", function () {
      $.getJSON("/sistema/ajax/verificaRoot/?ajax=true&callback=?", function (_0x57bf58) {
        if (_0x57bf58.code) {
          ctrlAltPressed = false;
          $("#ctrlAltPressed").remove();
          personalizacaoTabs();
        } else {
          alert("Acesso negado! Somente o administrador tem acesso a esta opção.");
        }
      });
    });
    shortcut.add("Ctrl+Alt+Shift+B", function () {
      $.getJSON("/sistema/ajax/verificaRoot/?ajax=true&callback=?", function (_0x4b70c5) {
        if (_0x4b70c5.code) {
          ctrlAltPressed = false;
          $("#ctrlAltPressed").remove();
          personalizacaoBotoes();
        } else {
          alert("Acesso negado! Somente o administrador tem acesso a esta opção.");
        }
      });
    });
    shortcut.add("Ctrl+Alt+Shift+F", function () {
      $.getJSON("/sistema/ajax/verificaRoot/?ajax=true&callback=?", function (_0x46ce09) {
        if (_0x46ce09.code) {
          ctrlAltPressed = false;
          $("#ctrlAltPressed").remove();
          personalizacaoForms();
        } else {
          alert("Acesso negado! Somente o administrador tem acesso a esta opção.");
        }
      });
    });
    shortcut.add("Ctrl+Alt+Shift+J", function () {
      $.getJSON("/sistema/ajax/verificaRoot/?ajax=true&callback=?", function (_0x41dbac) {
        if (_0x41dbac.code) {
          $("#ctrlAltPressed").remove();
          ctrlAltPressed = false;
          showHideFormEditor();
        } else {
          alert("Acesso negado! Somente o administrador tem acesso a esta opção.");
        }
      });
    });
    shortcut.add("Ctrl+Alt+Shift+N", function () {
      $.getJSON("/sistema/ajax/verificaRoot/?ajax=true&callback=?", function (_0x54e8be) {
        if (_0x54e8be.code) {
          $("#ctrlAltPressed").remove();
          ctrlAltPressed = false;
          novoCampoFormEditor();
        } else {
          alert("Acesso negado! Somente o administrador tem acesso a esta opção.");
        }
      });
    });
    shortcut.add("Ctrl+Alt+Shift+A", function () {
      $.getJSON("/sistema/ajax/verificaRoot/?ajax=true&callback=?", function (_0x1a1b11) {
        if (_0x1a1b11.code) {
          $("#ctrlAltPressed").remove();
          ctrlAltPressed = false;
          showHideFormEditor(true);
        } else {
          alert("Acesso negado! Somente o administrador tem acesso a esta opção.");
        }
      });
      return false;
    });
    var _0x4852a0 = getCookie("editarMenu");
    shortcut.add("Ctrl+Alt+Shift+M", function () {
      $.getJSON("/sistema/ajax/verificaRoot/?ajax=true&callback=?", function (_0x120962) {
        if (_0x120962.code) {
          $("#ctrlAltPressed").remove();
          ctrlAltPressed = false;
          if (isempty(_0x4852a0)) {
            var _0x20752b = "hardness";
            setCookie("editarMenu", _0x20752b, 0, true);
            window.location = "/erp";
          } else {
            setCookie("editarMenu", "", 0, true);
            window.location = "/erp";
          }
        } else alert("Acesso negado! Somente o administrador tem acesso a esta opção.");
      });
      return false;
    });
    shortcut.add("Ctrl+Alt+Shift+D", function () {
      $.getJSON("/sistema/ajax/verificaRoot/?ajax=true&callback=?", function (_0x3d9c94) {
        if (_0x3d9c94.code) {
          var _0x551723 = getCookie("debug");
          $("#ctrlAltPressed").remove();
          ctrlAltPressed = false;
          if (isempty(_0x551723)) {
            setCookie("debug", unique(), 0, true);
            dialogConfirm(
              "Modo Debug!",
              "O modo debug está ativo!<br />Utilize o sistema (faça alguma ação) e ao final precione <strong>CTRL + ALT + Shift + D</strong> para ver o resultado.",
            );
          } else {
            setCookie("debug", "", 0, true);
            $.getJSON(
              "/sistema/funcoes/informacoes/debug/?ajax=true&debug=" +
                encodeURIComponent(_0x551723) +
                "&callback=?",
              function (_0x13795e) {
                dialogConfirm(
                  "Relatório do Debug:",
                  '<div id="textareaDebug" style="overflow: auto; height: 500px; width: 800px;"></div>',
                );
                setTimeout(function () {
                  $("#textareaDebug").html(_0x13795e.data);
                }, 200);
              },
            );
          }
        } else alert("Acesso negado! Somente o administrador tem acesso a esta opção.");
      });
      return false;
    });
    shortcut.add("Ctrl+Alt+Shift+O", function () {
      $.getJSON("/sistema/ajax/verificaRoot/?ajax=true&callback=?", function (_0x598e9c) {
        if (_0x598e9c.code) {
          var _0x5c17ba = getCookie("debuglog");
          $("#ctrlAltPressed").remove();
          ctrlAltPressed = false;
          if (isempty(_0x5c17ba)) {
            setCookie("debuglog", unique(), 0, true);
            dialogConfirm(
              "Modo log!",
              "O modo log está ativo!<br />Utilize o sistema (faça alguma ação) e ao final precione <strong>CTRL + ALT + Shift + O</strong> para ver o resultado.",
            );
          } else {
            setCookie("debuglog", "", 0, true);
            $.getJSON(
              "/sistema/funcoes/informacoes/debuglog/?ajax=true&debuglog=" +
                encodeURIComponent(_0x5c17ba) +
                "&callback=?",
              function (_0x3cfdfa) {
                dialogConfirm(
                  "Relatório do Log:",
                  '<div id="textareaDebugLog" style="overflow: auto; height: 500px; width: 800px; padding: 5px;"></div>',
                );
                setTimeout(function () {
                  $("#textareaDebugLog").html(_0x3cfdfa.data);
                }, 200);
              },
            );
          }
        } else alert("Acesso negado! Somente o administrador tem acesso a esta opção.");
      });
      return false;
    });
    shortcut.add("Ctrl+Alt+Shift+G", function () {
      $.getJSON("/sistema/ajax/verificaRoot/?ajax=true&callback=?", function (_0x1db70b) {
        if (_0x1db70b.code) {
          $("#ctrlAltPressed").remove();
          ctrlAltPressed = false;
          abrirConfiguracoes("GLOBAL");
        } else {
          alert("Acesso negado! Somente o administrador tem acesso a esta opção.");
        }
      });
      return false;
    });
    shortcut.add("Ctrl+Alt+Shift+R", function () {
      $.getJSON("/sistema/ajax/verificaRoot/?ajax=true&callback=?", function (_0x4faa58) {
        if (_0x4faa58.code) {
          $("#ctrlAltPressed").remove();
          ctrlAltPressed = false;
          $(".idTabela:visible").each(function () {
            if (isempty($(this).attr("tabela"))) return false;
            var _0x5702f1 = $(this).attr("tabela"),
              _0x1ec3cd = $(this).parent();
            if (_0x1ec3cd.find("> .idTabelaOverlay").size() == 0) {
              var _0x580974 = {
                color: "gray",
              };
              $.each(g.personalizacaoConf, function (_0x2becec, _0x4860e7) {
                _0x4860e7 = "-" + _0x4860e7;
                if (
                  strpos(_0x4860e7, _0x5702f1, 0) ||
                  strpos(_0x4860e7, g.empresaAtual + _0x5702f1, 0)
                ) {
                  _0x580974 = {
                    "font-weight": "bold",
                  };
                }
              });
              _0x1ec3cd.css("position", "relative");
              $("<div></div>")
                .addClass("idTabelaOverlay")
                .css({
                  position: "absolute",
                  top: 0,
                  left: 0,
                  width: _0x1ec3cd.outerWidth(),
                  height: _0x1ec3cd.outerHeight(),
                  "background-color": "black",
                  opacity: "0.45",
                })
                .appendTo(_0x1ec3cd);
              $("<button></button>")
                .addClass("idTabelaBtn")
                .attr({
                  type: "button",
                })
                .css({
                  position: "absolute",
                  top: _0x1ec3cd.outerHeight() / 2 - 25 + "px",
                  left: _0x1ec3cd.outerWidth() / 2 - 25 + "px",
                  "font-size": "20px",
                  cursor: "pointer",
                  "box-shadow": "0px 0px 3px 1px #A6A6A6",
                })
                .css(_0x580974)
                .html($(this).attr("tabela"))
                .click(function () {
                  $(".idTabela:visible").each(function () {
                    var _0x2cca70 = $(this).parent();
                    _0x2cca70.css("position", "static");
                    _0x2cca70.find("> .idTabelaOverlay").remove();
                    _0x2cca70.find("> .idTabelaBtn").remove();
                  });
                  abrirConfiguracoes($(this).html());
                })
                .appendTo(_0x1ec3cd);
            } else {
              _0x1ec3cd.css("position", "static");
              _0x1ec3cd.find("> .idTabelaOverlay").remove();
              _0x1ec3cd.find("> .idTabelaBtn").remove();
            }
          });
        } else {
          alert("Acesso negado! Somente o administrador tem acesso a esta opção.");
        }
      });
      return false;
    });
    shortcut.add("Ctrl+S", function () {
      $(".ctrlsbtn:visible:last").trigger("click.enviaForm");
    });
    shortcut.add("Ctrl+Alt+Shift+E", function () {
      $.getJSON("/sistema/ajax/verificaRoot/?ajax=true&callback=?", function (_0x47a21f) {
        if (_0x47a21f.code) {
          ctrlAltPressed = false;
          $("#ctrlAltPressed").remove();
          var _0x14cab7 = $(".ui-dialog-content:visible:last").data("janelaHref");
          if (isset(g.janelasIgnorarESC[_0x14cab7]) && g.janelasIgnorarESC[_0x14cab7] == 1) {
            g.janelasIgnorarESC[_0x14cab7] = 0;
            var _0x1c6da5 = "Tecla ESC: AUTOMÁTICO";
          } else {
            g.janelasIgnorarESC[_0x14cab7] = 1;
            var _0x1c6da5 = "Tecla ESC: CONFIRMAÇÃO";
          }
          var _0x250721 = $(
            '<span class="idTabelaBtn" type="button" style="position: absolute; top: 0px; left: 0px; padding: 10px 20px; font-size: 30px; font-weight: bold; background-color: #393939; color: white; width: 100%; height: 100%; opacity: 0.9;">' +
              _0x1c6da5 +
              "</span>",
          );
          _0x250721.appendTo($(".ui-dialog-content:visible:last"));
          setTimeout(function () {
            _0x250721.remove();
          }, 2000);
          $.ajax({
            url: "/sistema/funcoes/janelasIgnorarESC/salvar/",
            dataType: "html",
            data: "ajax=true&json=" + encodeURIComponent(JSON.stringify(g.janelasIgnorarESC)),
            type: "post",
            success: function (_0x50cb7e) {},
          });
        } else alert("Acesso negado! Somente o administrador tem acesso a esta opção.");
      });
    });
    shortcut.add("Ctrl+Alt+Shift+U", function () {
      $.getJSON("/sistema/ajax/verificaRoot/?ajax=true&callback=?", function (_0x22d5a9) {
        if (_0x22d5a9.code) {
          $("#ctrlAltPressed").remove();
          ctrlAltPressed = false;
          $.getJSON(
            "/sistema/funcoes/informacoes/listaPersonalizacoes/?ajax=true&callback=?",
            function (_0x20dea9) {
              var _0x5afbee = unique();
              dialogConfirm(
                "Personalizações",
                '<textarea id="textareaGrid-' +
                  _0x5afbee +
                  '" style="overflow: auto; height: 600px; width: 1000px;"></textarea>',
              );
              setTimeout(function () {
                $("#textareaGrid-" + _0x5afbee).html(_0x20dea9.data);
              }, 200);
            },
          );
        } else {
          alert("Acesso negado! Somente o administrador tem acesso a esta opção.");
        }
      });
      return false;
    });
    shortcut.add("Ctrl+Alt+T", function () {
      abrirJanela(
        false,
        divIdRootAberto(),
        "",
        menuId("tarefas"),
        "",
        "Tarefas",
        "/etc/etc017/content/etc017ContentTarefas/",
        "",
        [990, 700],
      );
    });
    shortcut.add("Ctrl+Alt+Shift+V", function () {
      $.getJSON("/sistema/ajax/verificaRoot/?ajax=true&callback=?", function (_0x1b6539) {
        if (_0x1b6539.code) {
          ctrlAltPressed = false;
          $("#ctrlAltPressed").remove();
          $.getJSON("/sistema/ajax/modoDesenvolvedor/?ajax=true&callback=?", function (_0x4d07a3) {
            if (_0x4d07a3.code) {
              location.reload();
            } else {
              alert(_0x4d07a3.data);
            }
          });
        } else {
          alert("Acesso negado! Somente o administrador tem acesso a esta opção.");
        }
      });
    });
    shortcut.add(
      "Ctrl+C",
      function () {
        if ($(".telaEditorHtml:visible:last").find(".telaItem.ui-multidraggable").size() > 0) {
          let _0x783dec = "";
          $(".telaEditorHtml:visible:last")
            .find(".telaItem.ui-multidraggable")
            .each(function () {
              _0x783dec += $(this).get(0).outerHTML;
            });
          if (navigator.clipboard === undefined) {
            if ($("#editorTelaCopiaCola").size() > 0) return true;
            dialogConfirm(
              "Copiar",
              '<textarea id="editorTelaCopiaCola" style="width: 500px; height: 200px;"></textarea>',
              {
                Fechar: function () {
                  $(this).dialog("destroy").remove();
                },
              },
            );
            setTimeout(function () {
              $("#editorTelaCopiaCola").val(_0x783dec);
            }, 200);
          } else navigator.clipboard.writeText(_0x783dec);
          return false;
        } else return true;
      },
      {
        propagate: true,
      },
    );
    shortcut.add(
      "Ctrl+V",
      async function () {
        const _0x501567 = $(".telaEditorHtml:visible:last");
        if (_0x501567.size() > 0) {
          const _0x494db9 = function (_0x1eb473) {
            const _0x1dfff6 = $(_0x1eb473);
            _0x1dfff6.removeClass("ui-multidraggable");
            _0x1dfff6.find(".ui-draggable").removeClass("ui-multidraggable");
            _0x1dfff6.appendTo($(".telaEditorHtml:visible:last"));
            window[_0x501567.data("tipo") + "editorTela"](_0x501567.data("areaid"));
          };
          if (navigator.clipboard === undefined) {
            if ($("#editorTelaCopiaCola").size() > 0) return true;
            dialogConfirm(
              "Copiar",
              '<textarea id="editorTelaCopiaCola" style="width: 500px; height: 200px;"></textarea>',
              {
                Colar: function () {
                  _0x494db9($("#editorTelaCopiaCola").val());
                  $(this).dialog("destroy").remove();
                },
                Fechar: function () {
                  $(this).dialog("destroy").remove();
                },
              },
            );
          } else {
            const _0x81621d = await navigator.clipboard.readText();
            _0x494db9(_0x81621d);
          }
          return false;
        } else return true;
      },
      {
        propagate: true,
      },
    );
    if (!isempty(_0x4852a0)) {
      $("<div>")
        .css({
          width: "100%",
          position: "fixed",
          top: "250px",
          "text-align": "center",
          color: "white",
          "font-weight": "normal",
          "font-size": "20px",
          "background-color": "gray",
          padding: "15px 0",
        })
        .html(
          "Edição do menu está ativo!<br />Para desativar, pressione:<br />CTRL + ALT + SHIFT + M",
        )
        .appendTo("body");
    }
  }
  shortcut.add(
    "Ctrl+Delete",
    function (_0x5a5985) {
      $('input[value="Limpar"]:visible:last').trigger("click");
    },
    {
      propagate: false,
    },
  );
  shortcut.add(
    "Ctrl+Left",
    function (_0x68f8f0) {
      var _0x5ab6f3 = $(".tabs:visible:last").find(".ui-tabs-nav > li.ui-tabs-selected");
      do {
        _0x5ab6f3 = _0x5ab6f3.prev();
      } while (_0x5ab6f3.size() > 0 && !_0x5ab6f3.is(":visible"));
      var _0x5bdcf7 =
        typeof _0x5ab6f3.attr("index") == "undefined"
          ? _0x5ab6f3.index()
          : parseInt(_0x5ab6f3.attr("index"));
      $(".tabs:visible:last").tabs("select", _0x5bdcf7);
    },
    {
      propagate: false,
    },
  );
  shortcut.add(
    "Ctrl+Right",
    function (_0x5929c0) {
      var _0xcecadc = $(".tabs:visible:last").find(".ui-tabs-nav > li.ui-tabs-selected");
      do {
        _0xcecadc = _0xcecadc.next();
      } while (_0xcecadc.size() > 0 && !_0xcecadc.is(":visible"));
      var _0x23cf9b =
        typeof _0xcecadc.attr("index") == "undefined"
          ? _0xcecadc.index()
          : parseInt(_0xcecadc.attr("index"));
      $(".tabs:visible:last").tabs("select", _0x23cf9b);
    },
    {
      propagate: false,
    },
  );
  shortcut.add(
    "Up",
    function (_0x4ddb8d) {
      eventosTeclado("Up", _0x4ddb8d);
    },
    {
      propagate: true,
    },
  );
  shortcut.add(
    "Down",
    function (_0x5b4a8d) {
      eventosTeclado("Down", _0x5b4a8d);
    },
    {
      propagate: true,
    },
  );
  shortcut.add(
    "Right",
    function (_0x1aa6bb) {
      eventosTeclado("Right", _0x1aa6bb);
    },
    {
      propagate: true,
    },
  );
  shortcut.add(
    "Left",
    function (_0x15465c) {
      eventosTeclado("Left", _0x15465c);
    },
    {
      propagate: true,
    },
  );
  shortcut.add(
    "Page_up",
    function (_0x6872b8) {
      eventosTeclado("Page_up", _0x6872b8);
    },
    {
      propagate: true,
    },
  );
  shortcut.add(
    "Page_down",
    function (_0x2bb355) {
      eventosTeclado("Page_down", _0x2bb355);
    },
    {
      propagate: true,
    },
  );
  shortcut.add(
    "Enter",
    function (_0x47299c) {
      return eventosTeclado("Enter", _0x47299c);
    },
    {
      propagate: true,
    },
  );
  shortcut.add(
    "Home",
    function (_0x276f4e) {
      eventosTeclado("Home", _0x276f4e);
    },
    {
      propagate: true,
    },
  );
  shortcut.add(
    "End",
    function (_0x471a32) {
      eventosTeclado("End", _0x471a32);
    },
    {
      propagate: true,
    },
  );
  shortcut.add(
    "Esc",
    function (_0x5bfdce) {
      eventosTeclado("Esc", _0x5bfdce);
    },
    {
      propagate: true,
    },
  );
  shortcut.add(
    "Alt+A",
    function (_0x1335f9) {
      eventosTeclado("Alt_E", _0x1335f9);
    },
    {
      propagate: true,
    },
  );
  shortcut.add(
    "Alt+D",
    function (_0x3c0fee) {
      eventosTeclado("Alt_D", _0x3c0fee);
    },
    {
      propagate: true,
    },
  );
  shortcut.add(
    "Tab",
    function (_0x5a8b3f) {
      eventosTeclado("Tab", _0x5a8b3f);
    },
    {
      propagate: true,
    },
  );
  shortcut.add(
    "Shift+Tab",
    function (_0x24e95f) {
      eventosTeclado("Shift_Tab", _0x24e95f);
    },
    {
      propagate: true,
    },
  );
  shortcut.add(
    "Alt+M",
    function (_0x14d283) {
      if (_0x14d283.code == "NumpadSubtract") return;
      var _0x23c3c4 = $("#topoMenu #barra li a.hover");
      if (_0x23c3c4.size() == 0) {
        $("#topoMenu #barra .menuvertical:eq(0) a:first").trigger("mouseover");
      } else {
        _0x23c3c4.trigger("mouseout");
      }
    },
    {
      propagate: false,
    },
  );
  shortcut.add("Alt+C", abrirMenuPorNome("Cadastros"), {
    propagate: false,
  });
  shortcut.add("Alt+V", abrirMenuPorNome("Vendas"), {
    propagate: false,
  });
  shortcut.add("Alt+E", abrirMenuPorNome("Estoque"), {
    propagate: false,
  });
  shortcut.add("Alt+F", abrirMenuPorNome("Financeiro"), {
    propagate: false,
  });
  shortcut.add("Alt+L", abrirMenuPorNome("Fiscal"), {
    propagate: false,
  });
  shortcut.add("Alt+X", abrirMenuPorNome("Comex"), {
    propagate: false,
  });
  shortcut.add("Alt+G", abrirMenuPorNome("Gerencial"), {
    propagate: false,
  });
  shortcut.add("Alt+T", abrirMenuPorNome("Outros"), {
    propagate: false,
  });
  shortcut.add("Alt+O", abrirMenuPorNome("Configuração"), {
    propagate: false,
  });
  shortcut.add("Alt+S", abrirMenuPorNome("Sair"), {
    propagate: false,
  });
  shortcut.add(
    "Alt+F5",
    function (_0x35290f) {
      $grid = $(".grid:visible:last");
      if ($grid.size() > 0) {
        gridRefresh($grid);
      }
    },
    {
      propagate: false,
    },
  );
  shortcut.add(
    "Alt+Right",
    function (_0x21c08b) {
      $gridFiltro = $(":focus").closest(".gridFiltro");
      if ($gridFiltro.size() > 0) {
        $gridFiltro.find(".gridFiltroBotoes button:first").focus();
      }
    },
    {
      propagate: false,
    },
  );
  shortcut.add(
    "Alt+Left",
    function (_0x2b896f) {
      $gridFiltro = $(":focus").closest(".gridFiltro");
      if ($gridFiltro.size() > 0) {
        $gridFiltro.find("input:visible:not([disabled]):first").focus();
      }
    },
    {
      propagate: false,
    },
  );
  shortcut.add(
    "Alt+Plus",
    function (_0x5c3c7a) {
      $(":focus").blur();
      $gridMaxBtn = $(".gridTheadMaximizar:visible:last");
      if ($gridMaxBtn.find("span").hasClass("ui-icon-triangle-1-n")) {
        $gridMaxBtn.trigger("click");
      }
    },
    {
      propagate: false,
    },
  );
  shortcut.add(
    "Alt+Minus",
    function (_0x147f9f) {
      $(":focus").blur();
      $gridMaxBtn = $(".gridTheadMaximizar:visible:last");
      if ($gridMaxBtn.find("span").hasClass("ui-icon-triangle-1-s")) {
        $gridMaxBtn.trigger("click");
      }
    },
    {
      propagate: false,
    },
  );
  shortcut.add(
    "Alt+PlusNum",
    function (_0x57d178) {
      $(":focus").blur();
      $gridMaxBtn = $(".gridTheadMaximizar:visible:last");
      if ($gridMaxBtn.find("span").hasClass("ui-icon-triangle-1-n")) {
        $gridMaxBtn.trigger("click");
      }
    },
    {
      propagate: false,
    },
  );
  shortcut.add(
    "Alt+MinusNum",
    function (_0xf48faf) {
      $(":focus").blur();
      $gridMaxBtn = $(".gridTheadMaximizar:visible:last");
      if ($gridMaxBtn.find("span").hasClass("ui-icon-triangle-1-s")) {
        $gridMaxBtn.trigger("click");
      }
    },
    {
      propagate: false,
    },
  );
  $("#messageAlert .messages li[class*='alertidrootcache']").live({
    mouseover: function () {
      if (!$(this).hasClass("notifOculta")) {
        $(this).find("img").css("display", "inline");
      }
    },
    mouseout: function () {
      if (!$(this).hasClass("notifOculta")) {
        $(this).find("img").css("display", "none");
      }
    },
  });
  if (!g.oneWindow) {
    var _0x196f24 = (function () {
        var _0x24bfe9,
          _0x16b1f6,
          _0xae997a = {
            hidden: "visibilitychange",
            webkitHidden: "webkitvisibilitychange",
            mozHidden: "mozvisibilitychange",
            msHidden: "msvisibilitychange",
          };
        for (_0x24bfe9 in _0xae997a) {
          if (_0x24bfe9 in document) {
            _0x16b1f6 = _0xae997a[_0x24bfe9];
            break;
          }
        }
        return function (_0x39a07e) {
          if (_0x39a07e) document.addEventListener(_0x16b1f6, _0x39a07e);
          return !document[_0x24bfe9];
        };
      })(),
      _0x332911 = function () {
        $.getJSON(
          "/sistema/funcoes/util/verificaEmpresaAtual/?ajax=true" + "&callback=?",
          function (_0x3b5581) {
            if (_0x3b5581 != g.empresaAtual) {
              g.empresaAtual = _0x3b5581;
              $.ajax({
                url: "/empresa/" + _0x3b5581 + "/",
                dataType: "html",
                success: function (_0x2bc873) {
                  window.location = "/erp";
                },
              });
            }
            setTimeout(_0x332911, 10000);
          },
        );
      };
    // A sonda da empresa (a cada 10 s) e a dos alertas (a cada 20 s) pararam: o sino do shell
    // (shell/notificacoes.ts, ADR 0060) faz uma consulta só, a cada 30 s, e recarrega a página
    // quando a empresa da sessão mudou em outra aba.
    var _0x5edada, _0x3e2788, _0x58d643, _0x153a7a, _0x242e95;
    funcoesMensagens.notificacao = function () {
      $.getJSON(
        "/sistema/funcoes/mensagens/montarNotificacoes/?ajax=true&suporte=true&callback=?",
        function (_0x2694c3) {
          if (_0x2694c3 === undefined) {
            console.log("Erro no retorno ajax montarNotificacoes suporte");
            return false;
          }
          if (_0x2694c3.code) {
            eval(_0x2694c3.data);
          } else {
            console.log("Retorno ajax: " + _0x2694c3.data);
          }
        },
      ).always(function () {
        $.getJSON(
          "/sistema/funcoes/mensagens/montarNotificacoes/?ajax=true&callback=?",
          function (_0x4dfa4d) {
            contadorAnterior = $("#messageAlert .alerts").text();
            contador = 0;
            if (_0x4dfa4d === undefined) {
              console.log("erro no retorno ajax montarNotificacoes");
              return false;
            }
            if (_0x4dfa4d.code) {
              eval(_0x4dfa4d.data);
            } else {
              console.log("Retorno ajax:" + _0x4dfa4d.data);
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
      });
      if (_0x196f24()) {
        _0x3e2788 = setTimeout(funcoesMensagens.notificacao, 20000);
      } else {
        clearInterval(_0x3e2788);
      }
    };
    // funcoesMensagens.notificacao fica definida (atualizarNotificacoes a chama), mas não roda sozinha.
    funcoesMensagens.chat = function () {
      $.getJSON(
        "/sistema/funcoes/chat/verificarMensagem/?ajax=true" + "&callback=?",
        function (_0x73ae54) {
          if (_0x73ae54.code) {
            eval(_0x73ae54.data);
          } else {
            console.log(_0x73ae54.data);
          }
          if (_0x196f24()) {
            _0x153a7a = setTimeout(funcoesMensagens.chat, 60000);
          } else {
            clearInterval(_0x153a7a);
          }
        },
      );
    };
    // O chat do Hardness não é usado (Jhon, 16/12): funcoesMensagens.chat fica definida, mas não
    // sonda mais a cada 60 s (ADR 0060).
    setInterval(function () {
      var _0x929a7a = new Date().getTime();
      $(".grid:visible").each(function () {
        var _0x342fe0 = $(this),
          _0x1c0e0a = _0x342fe0.data("lastTimeUpdate");
        if (typeof _0x1c0e0a == "undefined") _0x342fe0.data("lastTimeUpdate", _0x929a7a);
        else {
          if (_0x1c0e0a == "never") {
          } else if (_0x929a7a - 3600000 > _0x1c0e0a) {
            _0x342fe0.data("lastTimeUpdate", _0x929a7a);
            gridRefresh(_0x342fe0);
          }
        }
      });
    }, 2000);
    acoesNotificacoes();
    opcoesZoom();
  }
  $.ui.dialog.prototype.destroy_ = $.ui.dialog.prototype.destroy;
  $.ui.dialog.prototype.destroy = function () {
    this.element.dialog("destroy_");
    $(".ui-dialog-content:visible:last").dialog("moveToTop");
  };
  $("body")
    .unbind("click.menuOut")
    .bind("click.menuOut", function (_0x27465b) {
      var _0x332269 = $(_0x27465b.target),
        _0x46eed3 = $("#topoMenu #barra li a.hover");
      if (_0x46eed3.size() != 0) {
        if (!_0x332269.closest("li").hasClass("menuvertical")) {
          _0x46eed3.trigger("mouseout");
        }
        return true;
      }
      var _0xdef157 = _0x332269.hasClass("td") ? _0x332269 : _0x332269.closest("td");
      selecionarCelula(_0xdef157);
    });
  $("body")
    .unbind("click.colunaAcoes")
    .bind("click.colunaAcoes", function (_0x228acb) {
      $(".colunaAcoes").remove();
    });
  document.addEventListener(
    "contextmenu",
    function (_0x286ee2) {
      $(".colunaAcoes").remove();
      if (_0x286ee2 && _0x286ee2.target) {
        $target = $(_0x286ee2.target);
        if (
          $target.hasClass("ui-button") ||
          $target.hasClass("ui-button-text") ||
          $target.parent().hasClass("ui-button-text")
        ) {
          $elem = $target.hasClass("ui-button") ? $target : $target.closest(".ui-button");
          const _0x2a61a3 = gridPegarDivId($target),
            _0x2337cc = $("#" + _0x2a61a3);
          if (_0x2337cc.data("href").match(/\/grid\//)) {
            var _0x3ce100 = $("<ul></ul>")
              .addClass("dropdown-menu colunaAcoes")
              .attr("role", "menu")
              .css({
                display: "block",
                top: top,
                left: 0,
                position: "absolute",
              });
            $(
              '<li role="presentation" style="text-align: left;"><a role="menuitem" tabindex="-1" href="#" onclick="wikiAjuda(\'' +
                _0x2a61a3 +
                "', 'GRID', 'BOTAO', '" +
                btoa($elem.attr("id")) +
                "', '" +
                $elem.text() +
                "'); $('.colunaAcoes').remove(); event.stopPropagation(); event.preventDefault(); return false;\">Ajuda</a></li>",
            ).appendTo(_0x3ce100);
            $(
              '<li role="presentation" style="text-align: left;"><a role="menuitem" tabindex="-1" href="#" onclick="event.stopPropagation(); $(\'.colunaAcoes\').remove(); return false;">Fechar</a></li>',
            ).appendTo(_0x3ce100);
            _0x3ce100.appendTo($elem);
            _0x286ee2.preventDefault();
          }
        }
      }
    },
    false,
  );
  abrirJanela(
    event,
    "Cockpit",
    "cockpit",
    menuId("Cockpit"),
    "",
    "",
    "/etc/etc011/content/etc011ContentCockpit/",
    "",
    "full",
    false,
    "topleft",
    false,
  );
});
