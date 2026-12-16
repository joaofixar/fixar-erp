/**
 * Gerado de frontend/src/sistema por construir.mjs. Não editar aqui:
 * mudar a fonte e rodar npm run build em frontend.
 *
 * Nasceu do sistema.js que o Hardness publica ofuscado, reescrito por ferramentas/deofuscar-js.
 * Os nomes _0x… são os que o ofuscador deixou; cada um ganha nome quando a parte dele for reescrita.
 *
 * Origem: sha256 fa5a915b00e18643cddeb5cb5c9fcc1771ab4118999ce7b3c1a1ba347412c999
 */

// --- src/sistema/partida.ts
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

// --- src/sistema/estado.ts
// O estado do desktop, em variáveis globais que as telas também leem e escrevem.
// O tipo de cada uma vem do uso nas partes de src/sistema. A que nenhuma parte usa fica
// com o tipo do valor inicial. As partes ainda sem checagem não são conferidas contra
// estes tipos; o shell é.

/** Uma janela em windows[raiz][id]. O abrirJanela cria; o close do diálogo marca remove. */
                        
                
                  
                    
                   
 

var desktopHeight        , // sem valor até o primeiro fixDesktopSize
  desktopWidth        , // idem
  desktopUp = 51,
  desktopUpFull = 51,
  desktopDown = 0,
  desktopLeft = 0,
  desktopRight = 0,
  toolbarLeft = 40,
  toolbarRight = 40,
  dialogBorder = 2,
  zIndex = 1001,
  closeLastBtn = true,
  spaceBtw = 0,
  ctrlAltPressed = false,
  windows                                               = {},
  /** Ids de janela, na ordem em que o janelasHistorico anotou. */
  windowsHistory           = [],
  /** Id de janela que o menuId sorteou para cada código de tela. */
  menuUniques                         = {},
  oneWindow = true,
  /** O campo do ui.form que está com o foco. */
  currentFocus                     = null,
  prevenirColunaEditarDuplo = false,
  diagramaNodeDataArray                                 = [],
  diagramaLinkDataArray                                 = [],
  diagramaProgs           = [],
  myDiagram                          = {},
  diagramaId = "",
  messageAlertHover = false,
  fontSizeOption = false,
  codBarraLastTime = 0,
  codBarraScan = "",
  codBarraLendo = false,
  /** Por id de alerta: [0] o momento em que saiu (getTime() / 100), [1] o style que tinha. */
  alertasRemovidos              = [],
  abrirJanelaPermissao = "",
  funcoesMensagens                             = {},
  canvasImg        , // sem valor até o abrirEmailSuporte
  notificacoesSuporte            = [],
  /** Vazio, ou o id da linha e o índice da célula em que o Tab clicou por último. */
  ultimoCampoTab                                                   = [],
  menuOut = true,
  /** false, ou o id do setTimeout em curso. */
  menuKeyboardTimeout                 = false,
  linhaSelecionadaModoCelula = true,
  colunaSelecionadaBackgroud = "",
  cabecalhoeditorTelaItemSelecionado = false,
  corpoeditorTelaItemSelecionado = false,
  rodapeeditorTelaItemSelecionado = false,
  contadorAnterior        , // sem valor até a primeira contagem de alertas
  contador = 0,
  /** Por id de div, os pedidos que o abortarRequisicoesAjax aborta. */
  requisicoesAjax                                 = {};

// --- src/sistema/senha.ts
// O aviso de segurança da senha, pedido ao servidor quando a página fica pronta.

$(function () {
  $.getJSON("/sistema/funcoes/senha/status/?ajax=true").done(function (_0x175cff) {
    if (!_0x175cff || !_0x175cff.code || typeof dialogConfirm === "undefined") return;
    if (!$("#segurancaSenhaEstilo").length)
      $(
        '<style id="segurancaSenhaEstilo">.senha-dialogo{max-width:530px;color:#243047;line-height:1.5;font-family:Arial,sans-serif}.senha-dialogo-modal{border:0!important;border-radius:18px!important;overflow:hidden;box-shadow:0 24px 70px rgba(15,23,42,.38)!important}.senha-dialogo-modal .ui-dialog-titlebar{background:linear-gradient(125deg,#0f3d75,#1769aa)!important;border:0!important;border-radius:0!important;padding:17px 22px!important;color:#fff!important;font-size:19px!important}.senha-dialogo-modal .ui-dialog-content{padding:22px 24px 14px!important;background:#f8fafc!important}.senha-dialogo-modal .ui-dialog-buttonpane{margin:0!important;padding:14px 20px 18px!important;background:#f8fafc!important;border:0!important}.senha-dialogo-modal .ui-dialog-buttonpane button{border-radius:7px!important;padding:8px 14px!important;border:1px solid #cbd5e1!important;background:#fff!important;color:#334155!important;font-weight:bold!important}.senha-dialogo-modal .ui-dialog-buttonpane button:first-child{background:#1463a5!important;border-color:#1463a5!important;color:#fff!important;box-shadow:0 4px 10px rgba(20,99,165,.25)!important}.senha-dialogo__icone{float:right;width:44px;height:44px;line-height:44px;text-align:center;border-radius:50%;background:#e0f2fe;color:#075985;font-size:23px;margin:0 0 8px 14px}.senha-dialogo__destaque{clear:both;background:#fff7ed;border-left:5px solid #f97316;border-radius:8px;padding:15px 17px;margin:12px 0 16px;font-size:19px;font-weight:bold}.senha-dialogo__destaque--urgente{background:#fff1f2;border-left-color:#e11d48;color:#881337}.senha-dialogo__titulo{font-size:19px;font-weight:bold;margin:2px 0 6px;color:#102a43}.senha-dialogo__regras{margin:12px 0 8px;padding:10px 12px;background:#eef6ff;border-radius:8px;font-size:13px}.senha-dialogo label{display:block;font-weight:bold;margin:12px 0 4px}.senha-dialogo input{box-sizing:border-box;width:100%;padding:10px;border:1px solid #b9c6d5;border-radius:6px;font-size:14px}.senha-dialogo input[readonly]{background:#eef2f7;color:#526173;cursor:not-allowed}.senha-dialogo__campo-senha{position:relative}.senha-dialogo__campo-senha input{padding-right:48px}.senha-dialogo__ver-senha{position:absolute;right:5px;top:5px;border:0!important;background:transparent!important;color:#1769aa!important;padding:4px 7px!important;box-shadow:none!important;font-size:17px!important;cursor:pointer}.senha-dialogo__erro{display:none;background:#fff1f2;color:#b42318;border:1px solid #fecdd3;border-radius:6px;padding:10px;margin-top:12px}.senha-dialogo__sucesso{background:#ecfdf3;color:#067647;border-left:5px solid #12b76a;border-radius:7px;padding:14px}.senha-dialogo__email{margin:16px 0 0;border-top:1px solid #dbe4ee;padding-top:12px}.senha-dialogo__email-edicao{display:none}.senha-dialogo__link{color:#1463a5;text-decoration:underline;cursor:pointer;font-weight:bold}</style>',
      ).appendTo("head");
    if (!$("#segurancaSenhaEstiloAjuste").length)
      $(
        '<style id="segurancaSenhaEstiloAjuste">.senha-dialogo-modal{padding:0!important;background:#1769aa!important}.senha-dialogo-modal .ui-dialog-titlebar{margin:0!important;border-radius:18px 18px 0 0!important}.senha-dialogo-modal .ui-dialog-content{position:relative!important}.senha-dialogo__icone{position:absolute!important;right:24px!important;top:22px!important;float:none!important;margin:0!important}.senha-dialogo__titulo{padding-right:64px!important}</style>',
      ).appendTo("head");
    if (!$("#segurancaSenhaEstiloLoading").length)
      $(
        '<style id="segurancaSenhaEstiloLoading">.senha-dialogo__processando{background:#eef6ff;color:#075985;border:1px solid #bfdbfe;border-radius:6px;padding:10px;margin-top:12px;font-weight:bold}.senha-dialogo-modal--obrigatoria .ui-dialog-buttonpane button:first-child{background:#16803a!important;border-color:#16803a!important;box-shadow:0 4px 10px rgba(22,128,58,.28)!important}</style>',
      ).appendTo("head");
    var _0x18ca60 =
        _0x175cff.diasRestantes < 0
          ? "Sua senha expirou há " + Math.abs(_0x175cff.diasRestantes) + " dia(s)."
          : _0x175cff.diasRestantes === 0
            ? "Sua senha expirou hoje."
            : _0x175cff.diasRestantes === 1
              ? "Sua senha expira em 1 dia."
              : "Sua senha expira em " + _0x175cff.diasRestantes + " dias.",
      _0x312cc = $("<div>")
        .text(_0x175cff.email || "Não informado")
        .html();
    function _0x581e30(_0x5d37a3) {
      var _0x49aefc = String(_0x5d37a3 || "").split("@"),
        _0x24112d,
        _0xdd50c7,
        _0x33e72f,
        _0x16bedc;
      if (_0x49aefc.length !== 2) return "***";
      _0xdd50c7 = _0x49aefc[0].substr(0, Math.min(2, _0x49aefc[0].length)) || "*";
      _0x24112d = _0x49aefc[1].split(".");
      _0x33e72f = _0x24112d[0].substr(0, 1) || "*";
      _0x16bedc = _0x24112d.length > 1 ? "." + _0x24112d.slice(1).join(".") : "";
      return $("<div>")
        .text(_0xdd50c7 + "****@" + _0x33e72f + "****" + _0x16bedc)
        .html();
    }
    var _0x2103af = $("<div>")
        .text(_0x175cff.nome || "usuário")
        .html(),
      _0x44ac6e = parseInt(_0x175cff.prazoVencimentoDias, 10) || 120,
      _0x19beb2 = _0x175cff.diasRestantes <= 3,
      _0x22d480 = _0x175cff.obrigatoria
        ? "Para continuar acessando o sistema, altere sua senha."
        : _0x19beb2
          ? "Por medida de segurança, a senha deve ser renovada a cada " +
            _0x44ac6e +
            " dias. Após esta data, será necessário alterá-la para continuar acessando o sistema."
          : "Por medida de segurança, a senha deve ser renovada a cada " +
            _0x44ac6e +
            " dias. Recomendamos alterar agora para evitar a interrupção do acesso após a data de vencimento.",
      _0x1b392e =
        '<div class="senha-dialogo"><div class="senha-dialogo__icone">🔒</div><p>Olá, <strong>' +
        _0x2103af +
        '</strong>.</p><div class="senha-dialogo__destaque' +
        (_0x19beb2 ? " senha-dialogo__destaque--urgente" : "") +
        '">' +
        _0x18ca60 +
        "</div><p>" +
        _0x22d480 +
        "</p></div>";
    function _0x41384c(_0x40cd43, _0x405089) {
      _0x40cd43.find(".senha-dialogo__erro").text(_0x405089).show();
      var _0xc1aa33 = _0x40cd43.closest(".ui-dialog-content");
      setTimeout(function () {
        _0xc1aa33.dialog("option", "height", "auto");
        _0xc1aa33.dialog("option", "position", "center");
      }, 0);
    }
    function _0x12c268(_0x37ea5a, _0x8829ef) {
      _0x8829ef = _0x8829ef || {};
      var _0x4a7e81 = _0x8829ef.email !== undefined ? _0x8829ef.email : _0x312cc,
        _0x47cd25 = _0x8829ef.urlAlteracao || "/sistema/funcoes/senha/alterar/?ajax=true",
        _0x55c4b4 = _0x37ea5a.find("p"),
        _0x26d294 =
          '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12z" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="12" r="2.7" fill="currentColor"/></svg>',
        _0x180565 =
          '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12z" fill="none" stroke="currentColor" stroke-width="2"/><path d="M4 4l16 16" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg>';
      _0x55c4b4.html(
        '<div class="senha-dialogo"><p class="senha-dialogo__titulo">Defina uma nova senha</p><p>Escolha uma nova senha para continuar.</p><p class="senha-dialogo__regras">Use de 8 a 20 caracteres, incluindo ao menos uma letra maiúscula, uma minúscula e um número. Não use a senha atual nem as três anteriores.</p><label for="novaSenhaAviso">Nova senha</label><div class="senha-dialogo__campo-senha"><input id="novaSenhaAviso" type="password" autocomplete="new-password"><button class="senha-dialogo__ver-senha" type="button" aria-label="Mostrar senha">' +
          _0x26d294 +
          '</button></div><label for="confirmacaoSenhaAviso">Confirme a nova senha</label><div class="senha-dialogo__campo-senha"><input id="confirmacaoSenhaAviso" type="password" autocomplete="new-password"><button class="senha-dialogo__ver-senha" type="button" aria-label="Mostrar senha">' +
          _0x26d294 +
          '</button></div><div class="senha-dialogo__erro"></div><p class="senha-dialogo__email"><label for="novoEmailAviso">E-mail para receber a confirmação</label><input id="novoEmailAviso" type="email" value="' +
          _0x4a7e81 +
          '" autocomplete="email" readonly></p></div>',
      );
      _0x55c4b4.find(".senha-dialogo__ver-senha").click(function () {
        var _0xce6dfb = $(this),
          _0x4cf10a = _0xce6dfb.siblings("input"),
          _0xaa893e = _0x4cf10a[0].type === "password";
        _0x4cf10a[0].type = _0xaa893e ? "text" : "password";
        _0xce6dfb
          .html(_0xaa893e ? _0x180565 : _0x26d294)
          .attr("aria-label", _0xaa893e ? "Ocultar senha" : "Mostrar senha");
      });
      setTimeout(function () {
        _0x37ea5a.dialog("option", "height", "auto");
        _0x37ea5a.dialog("option", "position", "center");
      }, 0);
      $.getJSON("/sistema/funcoes/senha/token/?ajax=true")
        .done(function (_0x1bd036) {
          if (!_0x1bd036 || !_0x1bd036.code || !_0x1bd036.csrf) {
            _0x41384c(
              _0x55c4b4,
              "Não foi possível preparar a alteração da senha. Atualize a página e tente novamente.",
            );
            return;
          }
          var _0x483ffb = {
            "Salvar nova senha": function () {
              var _0xca4dcc = $(this),
                _0x44abb9 = _0xca4dcc.find("p");
              _0x44abb9.find(".senha-dialogo__erro").hide();
              _0xca4dcc.parent().find(".ui-dialog-buttonpane button").prop("disabled", true);
              var _0x254f23 = dialogAlert(
                  "Aguarde",
                  '<div class="senha-dialogo"><div class="senha-dialogo__processando"><strong>Salvando sua senha...</strong><br>Enviando a confirmação por e-mail.</div></div>',
                ),
                _0xe53e89 = $("#dc-" + _0x254f23);
              _0xe53e89.parent().addClass("senha-dialogo-modal");
              var _0x293f25 = {
                csrf: _0x1bd036.csrf,
                novaSenha: _0x44abb9.find("#novaSenhaAviso").val(),
                confirmacaoNovaSenha: _0x44abb9.find("#confirmacaoSenhaAviso").val(),
                novoEmail: _0x44abb9.find("#novoEmailAviso").val(),
              };
              if (_0x8829ef.administrativo) {
                _0x293f25.C007_Id = _0x8829ef.C007_Id;
                _0x293f25.tokenAdministrativo = _0x8829ef.tokenAdministrativo;
              }
              $.ajax({
                url: _0x47cd25,
                type: "POST",
                dataType: "json",
                data: _0x293f25,
              })
                .done(function (_0x4b5271) {
                  if (!_0x4b5271 || !_0x4b5271.code) {
                    var _0x6d3647 =
                      _0x4b5271 && _0x4b5271.data
                        ? _0x4b5271.data
                        : "Não foi possível alterar a senha.";
                    _0x41384c(_0x44abb9, $.isArray(_0x6d3647) ? _0x6d3647.join(" ") : _0x6d3647);
                    return;
                  }
                  var _0x1f4232 = _0x4b5271.emailEnviado
                    ? "<br>Enviamos a confirmação para " + _0x581e30(_0x4b5271.email) + "."
                    : "<br><strong>A senha foi alterada, mas não foi possível enviar o e-mail de confirmação.</strong>";
                  _0x44abb9.html(
                    '<div class="senha-dialogo"><div class="senha-dialogo__sucesso"><strong>Senha alterada com sucesso.</strong><br>A próxima alteração será solicitada em ' +
                      _0x4b5271.dataVencimento +
                      "." +
                      _0x1f4232 +
                      "</div></div>",
                  );
                  _0xca4dcc.dialog("option", "buttons", {
                    Continuar: function () {
                      window.location.reload();
                    },
                  });
                  setTimeout(function () {
                    _0xca4dcc.dialog("option", "position", "center");
                  }, 0);
                })
                .fail(function () {
                  _0x41384c(
                    _0x44abb9,
                    "Não foi possível comunicar com o servidor. Tente novamente.",
                  );
                })
                .always(function () {
                  _0xe53e89.dialog("destroy").remove();
                  _0xca4dcc.parent().find(".ui-dialog-buttonpane button").prop("disabled", false);
                });
            },
          };
          if (_0x8829ef.administrativo || _0x8829ef.podeFechar)
            _0x483ffb.Fechar = function () {
              $(this).dialog("destroy").remove();
            };
          _0x37ea5a.dialog("option", "buttons", _0x483ffb);
        })
        .fail(function () {
          _0x41384c(
            _0x55c4b4,
            "Não foi possível preparar a alteração da senha. Atualize a página e tente novamente.",
          );
        });
    }
    function _0x1ec790(_0x1a766e) {
      var _0x356860 = _0x1a766e.find("p");
      _0x356860.html(
        '<div class="senha-dialogo"><p class="senha-dialogo__titulo">Alterar e-mail cadastrado</p><p>Informe o novo e-mail e confirme sua senha atual para salvar.</p><label for="senhaAtualEmail">Senha atual</label><input id="senhaAtualEmail" type="password" autocomplete="current-password"><label for="novoEmailAviso">Novo e-mail</label><input id="novoEmailAviso" type="email" autocomplete="email"><label for="confirmacaoEmailAviso">Confirme o novo e-mail</label><input id="confirmacaoEmailAviso" type="email" autocomplete="email"><div class="senha-dialogo__erro"></div></div>',
      );
      setTimeout(function () {
        _0x1a766e.dialog("option", "position", "center");
      }, 0);
      $.getJSON("/sistema/funcoes/senha/token/?ajax=true")
        .done(function (_0x404647) {
          if (!_0x404647 || !_0x404647.code || !_0x404647.csrf) {
            _0x41384c(
              _0x356860,
              "Não foi possível preparar a alteração do e-mail. Atualize a página e tente novamente.",
            );
            return;
          }
          _0x1a766e.dialog("option", "buttons", {
            "Salvar e-mail": function () {
              var _0x1bea75 = $(this),
                _0x3ba6f1 = _0x1bea75.find("p");
              _0x3ba6f1.find(".senha-dialogo__erro").hide();
              $.ajax({
                url: "/sistema/funcoes/senha/alterarEmail/?ajax=true",
                type: "POST",
                dataType: "json",
                data: {
                  csrf: _0x404647.csrf,
                  senhaAtual: _0x3ba6f1.find("#senhaAtualEmail").val(),
                  novoEmail: _0x3ba6f1.find("#novoEmailAviso").val(),
                  confirmacaoEmail: _0x3ba6f1.find("#confirmacaoEmailAviso").val(),
                },
              })
                .done(function (_0x537a09) {
                  if (!_0x537a09 || !_0x537a09.code) {
                    var _0x1b0a33 =
                      _0x537a09 && _0x537a09.data
                        ? _0x537a09.data
                        : "Não foi possível alterar o e-mail.";
                    _0x41384c(_0x3ba6f1, $.isArray(_0x1b0a33) ? _0x1b0a33.join(" ") : _0x1b0a33);
                    return;
                  }
                  _0x3ba6f1.html(
                    '<div class="senha-dialogo"><div class="senha-dialogo__sucesso"><strong>E-mail atualizado com sucesso.</strong><br>O endereço cadastrado agora é ' +
                      $("<div>").text(_0x537a09.email).html() +
                      ".</div></div>",
                  );
                  _0x1bea75.dialog("option", "buttons", {
                    Continuar: function () {
                      window.location.reload();
                    },
                  });
                  setTimeout(function () {
                    _0x1bea75.dialog("option", "position", "center");
                  }, 0);
                })
                .fail(function () {
                  _0x41384c(
                    _0x3ba6f1,
                    "Não foi possível comunicar com o servidor. Tente novamente.",
                  );
                });
            },
            Voltar: function () {
              window.location.reload();
            },
          });
        })
        .fail(function () {
          _0x41384c(
            _0x356860,
            "Não foi possível preparar a alteração do e-mail. Atualize a página e tente novamente.",
          );
        });
    }
    window.hardnessAbrirDialogoSenha = function () {
      var _0x566dd3 = dialogConfirm("Segurança da senha", "<p></p>", {}, false),
        _0x139a04 = $("#dc-" + _0x566dd3);
      _0x139a04.parent().addClass("senha-dialogo-modal");
      _0x12c268(_0x139a04, {
        podeFechar: true,
      });
    };
    window.hardnessAbrirDialogoSenhaAdministrativo = function (_0xa066ad, _0x3894c2) {
      if (!_0xa066ad || !_0x3894c2) {
        dialogConfirm("Erro", "Não foi possível identificar o usuário para alterar a senha.");
        return;
      }
      $.getJSON(
        "/sistema/funcoes/senha/statusAdmin/?ajax=true&C007_Id=" +
          encodeURIComponent(_0xa066ad) +
          "&token=" +
          encodeURIComponent(_0x3894c2),
      )
        .done(function (_0x619496) {
          if (!_0x619496 || !_0x619496.code) {
            dialogConfirm(
              "Erro",
              _0x619496 && _0x619496.data
                ? _0x619496.data
                : "Não foi possível preparar a alteração da senha.",
            );
            return;
          }
          var _0x5ca038 = dialogConfirm("Segurança da senha", "<p></p>", {}, false),
            _0x2338b8 = $("#dc-" + _0x5ca038);
          _0x2338b8.parent().addClass("senha-dialogo-modal");
          _0x12c268(_0x2338b8, {
            email: $("<div>")
              .text(_0x619496.email || "")
              .html(),
            administrativo: true,
            C007_Id: _0xa066ad,
            tokenAdministrativo: _0x3894c2,
            urlAlteracao: "/sistema/funcoes/senha/alterarAdmin/?ajax=true",
          });
        })
        .fail(function () {
          dialogConfirm("Erro", "Não foi possível comunicar com o servidor. Tente novamente.");
        });
    };
    if (!_0x175cff.mostrar) return;
    var _0x20ca3b = {
      "Alterar senha agora": function () {
        _0x12c268($(this));
      },
    };
    if (!_0x175cff.obrigatoria)
      _0x20ca3b["Lembrar depois"] = function () {
        $(this).dialog("destroy").remove();
      };
    var _0x1758ff = dialogConfirm("Sua senha precisa de atenção", _0x1b392e, _0x20ca3b, false),
      _0x563100 = $("#dc-" + _0x1758ff);
    _0x563100.parent().addClass("senha-dialogo-modal");
    if (_0x175cff.obrigatoria) _0x563100.parent().addClass("senha-dialogo-modal--obrigatoria");
    if (_0x175cff.obrigatoria) {
      _0x563100.dialog("option", "closeOnEscape", false);
      _0x563100.on("dialogbeforeclose", function (_0x319c7f) {
        _0x319c7f.preventDefault();
      });
    }
  });
});

// --- src/sistema/janelas.ts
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
                                                                                              

/** "auto", "forcarAuto", "full" ou [largura, altura]. */
                                                                  

// Os tipos dos parâmetros saíram do corpo da função e das chamadas nas telas. Aqui dentro
// nada é conferido contra eles; quem chama de uma parte com checagem, é.
// Sem variaveis, tamanho, tamanhoMinimo, posicao e comMoldura valem "", "auto", false,
// "center" e true. Com Ctrl no evento, a tela abre em outra janela do navegador.
function abrirJanela(
  evento               ,
  raiz        ,
  pai                            ,
  id        ,
  tituloDoBotao        ,
  tituloDaJanela        ,
  url        ,
  variaveis         ,
  tamanho                  ,
  tamanhoMinimo                                            ,
  posicao         ,
  comMoldura          ,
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
function daBarra(prefixo        , raiz        ) {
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

// --- src/sistema/formulario.ts
// Formulário: o widget ui.form, o limpaForm e o estado dos campos.

function formSalvarEstado(_0x4c2c06) {
  var _0x3bd7b4 = $("#" + _0x4c2c06);
  _0x3bd7b4.find(".itemForm").each(function () {
    $(this).data("itemFormVal", $(this).val());
  });
}

function formCarregarEstado(_0x3bd52d) {
  var _0x30e9ce = $("#" + _0x3bd52d);
  _0x30e9ce.find(".itemForm").each(function () {
    if ($(this).attr("type") != "button") {
      $(this).val($(this).data("itemFormVal"));
    }
  });
  _0x30e9ce.find(".itemForm:visible:first").focus();
}

function recarregarCampo(_0x54f074, _0x4d2255, _0x31f45b) {
  var _0x69dfed = $("#" + _0x54f074),
    _0x562a3f = $("#" + _0x54f074 + " .itemForm-" + _0x4d2255);
  _0x31f45b = typeof _0x31f45b == "undefined" ? "" : _0x31f45b;
  $.ajax({
    url: _0x69dfed.data("href"),
    dataType: "html",
    data:
      "&ajax=true" +
      _0x69dfed.data("vars") +
      "&divId=" +
      _0x54f074 +
      "&campoRefresh=" +
      encodeURIComponent(_0x4d2255) +
      _0x31f45b +
      "&campoRefreshVars=" +
      encodeURIComponent(_0x31f45b),
    success: function (_0x3ad431) {
      _0x562a3f.closest("div").html(_0x3ad431);
      _0x69dfed.form();
    },
  });
}

$.widget("ui.form", {
  _init: function () {
    var _0x34fe36 = this,
      _0x37ce72 = this.element,
      _0x1e4f34 = _0x37ce72.find("input, select, textarea");
    _0x1e4f34.each(function () {
      var _0x450c25 = $(this);
      if (_0x450c25.attr("type") != "button" && _0x450c25.attr("type") != "submit") {
        _0x450c25.addClass("formInput");
      }
    });
    _0x37ce72.find("fieldset").addClass("ui-widget-content");
    _0x37ce72.find("legend").addClass("ui-widget-header ui-corner-all");
    _0x37ce72.addClass("ui-widget");
    $.each(_0x1e4f34, function () {
      var _0x411ade = $(this);
      _0x411ade
        .focusin(function () {
          currentFocus = this;
        })
        .focusout(function () {
          currentFocus = null;
        });
      _0x411ade.addClass("ui-state-default ui-corner-all");
      _0x411ade.wrap("<label />");
      if (_0x411ade.is(":reset ,:submit")) _0x34fe36.buttons(this);
      else {
        if (_0x411ade.is(":checkbox")) _0x34fe36.checkboxes(this);
        else {
          if (
            _0x411ade.is("input[type='text']") ||
            _0x411ade.is("textarea") ||
            _0x411ade.is("input[type='password']") ||
            _0x411ade.is("input[type='file']")
          )
            _0x34fe36.textelements(this);
          else {
            if (_0x411ade.is(":radio")) _0x34fe36.radio(this);
            else {
              if (_0x411ade.is("select")) _0x34fe36.selector(this);
            }
          }
        }
      }
      if (_0x411ade.hasClass("date")) _0x411ade.datepicker();
    });
    var _0xdaf6cb = jQuery("<div />", {
        css: {
          width: 20,
          height: 20,
          margin: 10,
          textAlign: "center",
        },
      }).addClass("ui-state-default drag"),
      _0x1e4b23 = Math.ceil(Math.random() * 4),
      _0x22b402 = jQuery("<div />", {
        id: "droppable",
        text: "Drop the box with " + _0x1e4b23 + " here",
        css: {
          width: 100,
          height: 100,
          float: "right",
          fontWeight: "bold",
        },
      }).addClass("ui-state-default");
    $(_0x37ce72).find("fieldset").append(_0x22b402);
    for (var _0x237d41 = 1; _0x237d41 < 5; _0x237d41++) {
      $(_0x37ce72).find("fieldset").append(_0xdaf6cb.clone().html(_0x237d41).attr("id", _0x237d41));
    }
    $(".drag").draggable({
      containment: "parent",
    });
    $("#droppable").droppable({
      accept: "#" + _0x1e4b23,
      drop: function (_0x5c7dce, _0x22a3d8) {
        $(this).addClass("ui-state-highlight").html("Right One");
        _0x37ce72.find(":submit").removeClass("ui-state-disabled").unbind("click");
      },
    });
    $(".input-hover").hover(
      function () {
        $(this).addClass("ui-state-hover");
      },
      function () {
        $(this).removeClass("ui-state-hover");
      },
    );
  },
  textelements: function (_0x56099b) {
    var _0x420450 = $(_0x56099b),
      _0x127bdd = false;
    if (_0x420450.hasClass("form-input-error")) {
      _0x127bdd = true;
      _0x420450.removeClass("state-default").addClass("ui-state-error");
      _0x420450.parent().addClass("ui-state-error").css({
        background: "none",
        border: "none",
      });
    }
    if (_0x420450.hasClass("campo_input_pesquisa")) {
      var _0x180de7 = 2,
        _0x8510fd = 19;
      if (device == "mobile") {
        _0x180de7 = 9;
        _0x8510fd = 20;
      }
      $("<span>")
        .addClass("ui-icon ui-icon-search")
        .attr("title", "Digite no campo para pesquisar")
        .css({
          "margin-left": "-16px",
          position: "relative",
          float: "left",
          top: _0x180de7 + "px",
          left: _0x8510fd + "px",
        })
        .prependTo(_0x420450.parent());
      _0x420450.css("width", _0x420450.width() + "px");
      if (device == "mobile") {
        _0x420450[0].style.setProperty("padding-left", "18px", "important");
      } else {
        _0x420450.css("padding-left", "17px");
      }
      _0x420450.unbind("keypress");
      _0x420450.bind("keypress", function (_0x28b085) {
        if (_0x28b085.keyCode == 13) {
          if (!isempty(_0x420450.closest("form").data("func"))) {
            window[_0x420450.closest("form").data("func")]();
            return false;
          }
        }
      });
    } else {
      if (
        _0x420450.hasClass("campo_input_pesquisa_grid") &&
        !_0x420450.hasClass("campo_input_pesquisa_grid_ok")
      ) {
        var _0x180de7 = 2,
          _0x8510fd = 19;
        if (device == "mobile") {
          _0x180de7 = 9;
          _0x8510fd = 20;
        }
        $("<span>")
          .attr("title", "Aperte ENTER dentro do campo para pesquisar")
          .addClass("ui-icon ui-icon-calculator")
          .css({
            "margin-left": "-17px",
            position: "relative",
            float: "left",
            top: _0x180de7 + "px",
            left: _0x8510fd + "px",
          })
          .prependTo(_0x420450.parent());
        _0x420450.addClass("campo_input_pesquisa_grid_ok").css("width", _0x420450.width() + "px");
        if (device == "mobile") {
          _0x420450[0].style.setProperty("padding-left", "18px", "important");
        } else {
          _0x420450.css("padding-left", "17px");
        }
      } else if (!_0x420450.is("textarea")) {
        if (!_0x420450.hasClass("temAcaoEnter")) {
          _0x420450.unbind("keypress");
        } else {
          $("<span>")
            .addClass("ui-icon ui-icon-newwin")
            .css({
              "margin-left": "-17px",
              position: "relative",
              float: "left",
              top: "2px",
              left: "19px",
            })
            .prependTo(_0x420450.parent());
          _0x420450.css({
            "padding-left": "17px",
            width: _0x420450.width() + "px",
          });
        }
        _0x420450.bind("keypress", function (_0xd1ee8c) {
          if (_0xd1ee8c.keyCode == 13 && !_0x420450.hasClass("temAcaoEnter")) {
            if (_0x420450.hasClass("input-editar-campo")) {
              _0x420450.removeClass("campo_input_data");
              _0x420450.removeClass("campo_input_datahora");
              _0x420450.trigger("blur");
            } else {
              if (!isempty(_0x420450.closest("form").data("func"))) {
                window[_0x420450.closest("form").data("func")]();
                return false;
              }
            }
          } else {
            if (_0xd1ee8c.keyCode == 9) {
              if (_0x420450.hasClass("input-editar-campo")) {
                _0x420450.trigger("blur");
                _0x420450.removeClass("campo_input_data");
                _0x420450.removeClass("campo_input_datahora");
                var _0x6e0aa0 = _0x420450.closest("td"),
                  _0x588c99 = _0x6e0aa0.parent().children().index(_0x6e0aa0);
                if (_0xd1ee8c.shiftKey) {
                  setTimeout(function () {
                    _0x6e0aa0
                      .parent()
                      .prev()
                      .find("td:eq(" + _0x588c99 + ")")
                      .trigger("click");
                  }, 100);
                  setTimeout(function () {
                    _0x6e0aa0
                      .parent()
                      .prev()
                      .find("td:eq(" + _0x588c99 + ")")
                      .find("input")
                      .focus();
                  }, 200);
                } else {
                  setTimeout(function () {
                    _0x6e0aa0
                      .parent()
                      .next()
                      .find("td:eq(" + _0x588c99 + ")")
                      .trigger("click");
                  }, 100);
                  setTimeout(function () {
                    _0x6e0aa0
                      .parent()
                      .next()
                      .find("td:eq(" + _0x588c99 + ")")
                      .find("input")
                      .focus();
                  }, 200);
                }
                return false;
              }
            }
          }
        });
      }
    }
    $(_0x56099b).bind({
      focusin: function () {
        $(this).toggleClass("ui-state-focus");
      },
      focusout: function () {
        $(this).toggleClass("ui-state-focus");
      },
    });
  },
  buttons: function (_0x2a82df) {},
  checkboxes: function (_0x49e8a9) {},
  radio: function (_0x49431a) {
    return false;
    if (!$(_0x49431a).hasClass("noStyle")) {
      $(_0x49431a).parent("label").after("<span />");
      var _0x5b5e9a = $(_0x49431a).parent("label").next();
      $(_0x49431a).addClass("ui-helper-hidden");
      _0x5b5e9a.addClass("ui-icon ui-icon-radio-off");
      _0x5b5e9a.wrap(
        "<span class='ui-state-default ui-corner-all' style='display:inline-block;width:16px;height:16px;margin-right:5px;'/>",
      );
      _0x5b5e9a.parent().addClass("input-hover");
      _0x5b5e9a.parent("span").click(function (_0x1c8013) {
        $(this).toggleClass("ui-state-active");
        _0x5b5e9a.toggleClass("ui-icon-radio-off ui-icon-bullet");
        $(_0x49431a).click();
      });
    }
  },
  selector: function (_0x55fc82) {
    var _0x25426d = $(_0x55fc82);
    if (device == "mobile") {
      const _0x8be0ae = _0x25426d.parent();
      _0x8be0ae.css({
        position: "relative",
      });
      const _0x1d88fc = _0x8be0ae.siblings(".ui-icon-refresh");
      _0x8be0ae.prepend(_0x1d88fc);
    }
    var _0x36e387 = false;
    if (_0x25426d.hasClass("form-input-error")) {
      _0x36e387 = true;
      _0x25426d.removeClass("state-default").addClass("ui-state-error");
      _0x25426d.parent().addClass("ui-state-error").css({
        background: "none",
        border: "none",
      });
    }
    _0x25426d.unbind("keypress");
    _0x25426d.bind("keypress", function (_0x14aafb) {
      if (_0x14aafb.keyCode == 13) {
        if (!isempty(_0x25426d.closest("form").data("func"))) {
          window[_0x25426d.closest("form").data("func")]();
          return false;
        }
      }
    });
  },
});

$.fn.limpaForm = function () {
  return this.each(function () {
    var _0x8ecd57 = this.type,
      _0x5c5f3d = this.tagName.toLowerCase();
    if (_0x5c5f3d == "form") return $(":input", this).limpaForm();
    if (_0x8ecd57 == "text" || _0x8ecd57 == "password" || _0x5c5f3d == "textarea") this.value = "";
    else {
      if (_0x8ecd57 == "checkbox" || _0x8ecd57 == "radio") this.checked = false;
      else {
        if (_0x5c5f3d == "select") this.selectedIndex = 0;
      }
    }
  });
};

function mostrarOcultarCamposForm(_0x2df4f6, _0xd3f514, _0x136e5e, _0x53aff2) {
  $(_0xd3f514 + " " + _0x136e5e).change(function () {
    $.each(_0x2df4f6, function (_0x97895d, _0x49040b) {
      var _0x382e8c = parseInt($(_0x136e5e).val());
      if (jQuery.inArray(_0x382e8c, _0x49040b[_0x53aff2]) !== -1) {
        $(_0xd3f514 + " #" + _0x97895d)
          .closest(".formEditor")
          .show();
        $(_0xd3f514 + " #" + _0x97895d).removeAttr("disabled");
      } else {
        $(_0xd3f514 + " #" + _0x97895d).attr("disabled", "disabled");
        $(_0xd3f514 + " #" + _0x97895d)
          .closest(".formEditor")
          .hide();
      }
      $(_0xd3f514 + " #" + _0x97895d).trigger("change");
    });
  });
  $(_0xd3f514 + " " + _0x136e5e).trigger("change");
}

// --- src/sistema/conteudo.ts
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

// --- src/sistema/grade.ts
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

// --- src/sistema/grade-edicao.ts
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

// --- src/sistema/grade-acoes.ts
// Ações da grade: o menu da coluna, exportar e imprimir.

function colunaAcoes(
  _0x511d92,
  _0x395b8b,
  _0x561e56,
  _0x452040,
  _0x21a3ab,
  _0x489ab5,
  _0x30edfe,
  _0x43d41d,
  _0x24d850,
  _0x2e1fc6,
  _0x4bd7af,
  _0x18395f,
  _0x370e77,
  _0x227164,
  _0x1e4724,
  _0x58e4f5,
  _0x43ec75,
  _0x3ce97c,
  _0x44d0b3,
  _0x577d77,
  _0x31a022,
  _0x47137e,
  _0x5c0db8,
  _0x4e715e,
  _0x35bdf6,
  _0x453499,
  _0x5d1e6a,
  _0x2617d4,
  _0x58d386,
  _0x2fe242,
  _0x36b93b,
  _0x34e697,
  _0x41ad66,
  _0x5ac5e8,
  _0x14621d,
  _0x4e99bb,
  _0x311480,
) {
  var _0x3cf50a = _0x5ac5e8 ? _0x5ac5e8 : _0x452040,
    _0x155bfb = _0x14621d ? _0x14621d : _0x452040;
  if (!$(_0x511d92.target).hasClass("ui-widget-header")) return false;
  $(".colunaAcoes").remove();
  var _0x17b0ec = $(_0x395b8b),
    _0x5c2954 = _0x511d92.pageX,
    _0x1a5eb6 = _0x17b0ec.offset().top + _0x17b0ec.outerHeight() + 2,
    _0x2f5b28 = $("body").width() - 550,
    _0x3a20d3 = _0x5c2954 > _0x2f5b28;
  const _0x3aad0d = _0x36b93b ? window.atob(_0x36b93b) : "";
  var _0x3dc6ed = $("<ul></ul>").addClass("dropdown-menu colunaAcoes").attr("role", "menu").css({
    position: "absolute",
    display: "block",
    top: _0x1a5eb6,
    left: _0x5c2954,
  });
  if (_0x24d850) {
    $(
      '<li role="presentation" style="text-align: left;"><a role="menuitem" tabindex="-1" href="#" onclick="filtroOrdem(event, \'' +
        _0x18395f +
        "', '" +
        _0x561e56 +
        "', '" +
        _0x452040 +
        "', 'ASC'); return false;\"><div class=\"icone ui-icon ui-icon-circle-triangle-s\"></div>&nbsp;Ordenar crescente</a></li>",
    ).appendTo(_0x3dc6ed);
    $(
      '<li role="presentation" style="text-align: left;"><a role="menuitem" tabindex="-1" href="#" onclick="filtroOrdem(event, \'' +
        _0x18395f +
        "', '" +
        _0x561e56 +
        "', '" +
        _0x452040 +
        "', 'DESC'); return false;\"><div class=\"icone ui-icon ui-icon-circle-triangle-n\"></div>&nbsp;Ordenar decrescente</a></li>",
    ).appendTo(_0x3dc6ed);
  }
  if (_0x311480.toUpperCase() == "S") {
    $(
      '<li role="presentation" style="text-align: left;"><a role="menuitem" tabindex="-1" href="#" onclick="personalizarGrid(event, this, \'' +
        _0x18395f +
        "', '" +
        _0x58e4f5 +
        "', '" +
        _0x561e56 +
        "', '" +
        _0x3cf50a +
        "', 'colunaCongelar', '" +
        "" +
        '\'); return false;"><div class="icone ui-icon ui-icon-unlocked"></div>&nbsp;Descongelar coluna</a></li>',
    ).appendTo(_0x3dc6ed);
  } else {
    $(
      '<li role="presentation" style="text-align: left;"><a role="menuitem" tabindex="-1" href="#" onclick="personalizarGrid(event, this, \'' +
        _0x18395f +
        "', '" +
        _0x58e4f5 +
        "', '" +
        _0x561e56 +
        "', '" +
        _0x3cf50a +
        "', 'colunaCongelar', '" +
        "S" +
        '\'); return false;"><div class="icone ui-icon ui-icon-locked"></div>&nbsp;Congelar coluna</a></li>',
    ).appendTo(_0x3dc6ed);
  }
  if (!_0x41ad66 && _0x2e1fc6) {
    $(
      '<li role="presentation" style="text-align: left;"><a role="menuitem" tabindex="-1" href="#" onclick="filtroOcultar(event, \'' +
        _0x18395f +
        "', '" +
        _0x561e56 +
        "', '" +
        _0x452040 +
        "', '" +
        _0x58e4f5 +
        '\'); return false;"><div class="icone ui-icon ui-icon-minusthick"></div>&nbsp;Ocultar coluna</a></li>',
    ).appendTo(_0x3dc6ed);
  }
  if (_0x21a3ab || _0x5c0db8 != "0") {
    $('<li role="presentation" style="text-align: left;" class="divider"></li>').appendTo(
      _0x3dc6ed,
    );
  }
  if (_0x21a3ab)
    $(
      '<li role="presentation" style="text-align: left;"><a role="menuitem" tabindex="-1" href="#" onclick="$(\'.colunaAcoes\').remove(); gEditarColuna(this, \'' +
        _0x21a3ab +
        "', '" +
        _0x489ab5 +
        "', '" +
        _0x30edfe +
        "', '" +
        _0x43d41d +
        "', '" +
        _0x4bd7af +
        '\'); event.stopPropagation(); event.preventDefault(); return false;"><div class="icone ui-icon ui-icon-pencil"></div>&nbsp;Editar todos</a></li>',
    ).appendTo(_0x3dc6ed);
  else {
  }
  if (_0x5c0db8 != "0") {
    $(
      '<li role="presentation" style="text-align: left;"><a role="menuitem" tabindex="-1" href="#" onclick="$(\'.colunaAcoes\').remove(); divSetarAcaoId(\'' +
        _0x18395f +
        "', '1', 'colunasOcultas[" +
        _0x5c0db8 +
        "]'); divRefresh('" +
        _0x18395f +
        '\'); event.stopPropagation(); event.preventDefault(); return false;"><div class="icone ui-icon ui-icon-pencil"></div>&nbsp;Editar coluna</a></li>',
    ).appendTo(_0x3dc6ed);
  }
  if (_0x370e77 != "0") {
  }
  if (_0x24d850 || _0x2e1fc6) {
    $('<li role="presentation" style="text-align: left;" class="divider"></li>').appendTo(
      _0x3dc6ed,
    );
  }
  if (true || _0x227164 == "1") {
    var _0x488e44 =
      '\n\t\t\t<li class="dropdown-submenu ' +
      (_0x3a20d3 ? "pull-left" : "") +
      '" style="text-align: left;">\n\t\t\t\t<a tabindex="-1" href="#"><div class="icone"></div>&nbsp;Personalizar</a>\n\t\t\t\t<ul class="dropdown-menu dropup">\n\t\t';
    if (_0x1e4724 == "0") {
      _0x488e44 +=
        '<li role="presentation" style="text-align: left;"><a role="menuitem" tabindex="-1" href="#" onclick="personalizarAddDelFiltro(event, \'' +
        _0x18395f +
        "', '" +
        _0x58e4f5 +
        "', '" +
        _0x561e56 +
        "', '" +
        _0x155bfb +
        "', 'add', " +
        (!!_0x5ac5e8 || _0x4e99bb == "1") +
        '); return false;"><div></div>&nbsp;Adicionar ao filtro</a></li>';
    } else {
      _0x488e44 +=
        '<li role="presentation" style="text-align: left;"><a role="menuitem" tabindex="-1" href="#" onclick="personalizarAddDelFiltro(event, \'' +
        _0x18395f +
        "', '" +
        _0x58e4f5 +
        "', '" +
        _0x561e56 +
        "', '" +
        _0x155bfb +
        "', 'del', " +
        (!!_0x5ac5e8 || _0x4e99bb == "1") +
        '); return false;"><div></div>&nbsp;Remover do filtro</a></li>';
    }
    _0x2617d4 = _0x2617d4 ? JSON.parse(window.atob(_0x2617d4)) : {};
    _0x488e44 +=
      '\n\t\t\t<li class="dropdown-submenu ' +
      (_0x3a20d3 ? "pull-left" : "") +
      '" style="text-align: left;">\n\t\t\t\t<a tabindex="-1" href="#">&nbsp;Totais</a>\n\t\t\t\t<ul class="dropdown-menu dropup">\n\t\t';
    var _0x46b24e = function (_0x2e40f3, _0x485e40) {
      _0x2e40f3 = _0x2617d4[_0x485e40] ? "Remover " + _0x2e40f3 : "Adicionar " + _0x2e40f3;
      const _0x56644e = _0x2617d4[_0x485e40] ? "del" : "add";
      _0x488e44 +=
        '<li role="presentation" style="text-align: left;"><a role="menuitem" tabindex="-1" href="#" onclick="personalizarAddDelTotais(event, \'' +
        _0x18395f +
        "', '" +
        _0x58e4f5 +
        "', '" +
        _0x561e56 +
        "', '" +
        _0x452040 +
        "', '" +
        _0x56644e +
        "', '" +
        _0x485e40 +
        '\'); return false;"><div style="margin-left: -4px; margin-top: 3px;"></div>&nbsp;' +
        _0x2e40f3 +
        "</a></li>";
    };
    _0x46b24e("soma", "soma");
    _0x46b24e("média", "media");
    _0x46b24e("contador", "count");
    _0x46b24e("contador único", "distinct");
    _0x46b24e("menor valor", "min");
    _0x46b24e("maior valor", "max");
    _0x488e44 += "\n\t\t\t\t</ul>\n\t\t\t</li>\n\t\t";
    if (_0x2e1fc6) {
      _0x488e44 +=
        '\n\t\t\t\t<li class="dropdown-submenu ' +
        (_0x3a20d3 ? "pull-left" : "") +
        '" style="text-align: left;">\n\t\t\t\t\t<a tabindex="-1" href="#">&nbsp;Exibir</a>\n\t\t\t\t\t<ul class="dropdown-menu dropup">\n\t\t\t';
      _0x488e44 +=
        '<li role="presentation" style="text-align: left;"><a role="menuitem" tabindex="-1" href="#" onclick="personalizarGrid(event, this, \'' +
        _0x18395f +
        "', '" +
        _0x58e4f5 +
        "', '" +
        _0x561e56 +
        "', '" +
        _0x3cf50a +
        "', 'colunaExibir'); return false;\"><div></div>&nbsp;Não exibir</a></li>";
      _0x488e44 +=
        '\n\t\t\t\t<li class="dropdown-submenu ' +
        (_0x3a20d3 ? "pull-left" : "") +
        '" style="text-align: left;">\n\t\t\t\t\t<a tabindex="-1" href="#">&nbsp;Nível mínimo para exibir</a>\n\t\t\t\t\t<ul class="dropdown-menu dropup">\n\t\t\t';
      var _0x2f0a4f = function (_0x535bb0, _0x193d86) {
        bold = _0x47137e == _0x193d86 || (_0x193d86 == 1 && !_0x47137e) ? "font-weight: bold;" : "";
        _0x488e44 +=
          '<li role="presentation" style="text-align: left;"><a role="menuitem" tabindex="-1" href="#" onclick="personalizarGrid(event, this, \'' +
          _0x18395f +
          "', '" +
          _0x58e4f5 +
          "', '" +
          _0x561e56 +
          "', '" +
          _0x3cf50a +
          "', 'colunaExibirNivel', '" +
          _0x193d86 +
          '\'); return false;" style="' +
          bold +
          '"><div style="margin-left: -4px; margin-top: 3px;"></div>&nbsp;' +
          _0x535bb0 +
          "</a></li>";
      };
      _0x2f0a4f("1", "1");
      _0x2f0a4f("2", "2");
      _0x2f0a4f("3", "3");
      _0x2f0a4f("4", "4");
      _0x488e44 += "\n\t\t\t\t\t</ul>\n\t\t\t\t</li>\n\t\t\t";
      _0x488e44 += "\n\t\t\t\t\t</ul>\n\t\t\t\t</li>\n\t\t\t";
    }
    _0x488e44 +=
      '<li role="presentation" style="text-align: left;"><a role="menuitem" tabindex="-1" href="#" onclick="personalizarGrid(event, this, \'' +
      _0x18395f +
      "', '" +
      _0x58e4f5 +
      "', '" +
      _0x561e56 +
      "', '" +
      _0x452040 +
      "', 'colunaTitulo'); return false;\"><div></div>&nbsp;Título</a></li>";
    _0x488e44 +=
      '\n\t\t\t<li class="dropdown-submenu ' +
      (_0x3a20d3 ? "pull-left" : "") +
      '" style="text-align: left;">\n\t\t\t\t<a tabindex="-1" href="#">&nbsp;Alinhamento</a>\n\t\t\t\t<ul class="dropdown-menu dropup">\n\t\t';
    var _0x26bdd0 = function (_0x25fd1e, _0x391f3f) {
      bold = _0x577d77 == _0x391f3f ? "font-weight: bold;" : "";
      _0x488e44 +=
        '<li role="presentation" style="text-align: left;"><a role="menuitem" tabindex="-1" href="#" onclick="personalizarGrid(event, this, \'' +
        _0x18395f +
        "', '" +
        _0x58e4f5 +
        "', '" +
        _0x561e56 +
        "', '" +
        _0x3cf50a +
        "', 'colunaAlinhar', '" +
        _0x391f3f +
        '\'); return false;" style="' +
        bold +
        '"><div style="margin-left: -4px; margin-top: 3px;"></div>&nbsp;' +
        _0x25fd1e +
        "</a></li>";
    };
    _0x26bdd0("Esquerda", "left");
    _0x26bdd0("Centralizado", "center");
    _0x26bdd0("Direita", "right");
    _0x488e44 += "\n\t\t\t\t</ul>\n\t\t\t</li>\n\t\t";
    _0x488e44 +=
      '\n\t\t\t<li class="dropdown-submenu ' +
      (_0x3a20d3 ? "pull-left" : "") +
      '" style="text-align: left;">\n\t\t\t\t<a tabindex="-1" href="#">&nbsp;Visual</a>\n\t\t\t\t<ul class="dropdown-menu dropup">\n\t\t';
    if (_0x43ec75) {
      _0x488e44 +=
        '<li role="presentation" style="text-align: left;"><a role="menuitem" tabindex="-1" href="#" onclick="personalizarGrid(event, this, \'' +
        _0x18395f +
        "', '" +
        _0x58e4f5 +
        "', '" +
        _0x561e56 +
        "', '" +
        _0x3cf50a +
        "', 'colunaCorDeFundo', 'remover'); return false;\"><div></div>&nbsp;Remover cor de fundo</a></li>";
    } else {
      _0x488e44 +=
        '<li role="presentation" style="text-align: left;"><a role="menuitem" tabindex="-1" href="#" onclick="personalizarGrid(event, this, \'' +
        _0x18395f +
        "', '" +
        _0x58e4f5 +
        "', '" +
        _0x561e56 +
        "', '" +
        _0x3cf50a +
        "', 'colunaCorDeFundo'); return false;\"><div></div>&nbsp;Alterar cor de fundo</a></li>";
    }
    _0x488e44 +=
      "<li role=\"presentation\" style=\"text-align: left;\"><a role=\"menuitem\" tabindex=\"-1\" href=\"#\" onclick=\"abrirJanela(event, divIdRootAberto(), '', menuId('personalizacaoLowCode'), 'Personalização Grid', '.: Personalização :.', '/sistema/personalizacaoLowCode/content/editarCSS/', '&divIdRefresh=' + encodeURIComponent('" +
      _0x18395f +
      "') + '&gridId=' + encodeURIComponent('" +
      _0x561e56 +
      "') + '&acaoId=' + encodeURIComponent('" +
      _0x3cf50a +
      "') + '&path=' + encodeURIComponent($('#" +
      _0x18395f +
      "').data('href')), [700,250], false, false, 'center'); return false;\"><div></div>&nbsp;Editar CSS</a></li>";
    _0x488e44 += "\n\t\t\t\t</ul>\n\t\t\t</li>\n\t\t";
    _0x488e44 +=
      "<li role=\"presentation\" style=\"text-align: left;\"><a role=\"menuitem\" tabindex=\"-1\" href=\"#\" onclick=\"abrirJanela(event, divIdRootAberto(), '', menuId('personalizacaoLowCode'), 'Personalização Grid', '.: Personalização :.', '/sistema/personalizacaoLowCode/content/editarAdicionarCampo/', '&divIdRefresh=' + encodeURIComponent('" +
      _0x18395f +
      "') + '&gridId=' + encodeURIComponent('" +
      _0x561e56 +
      "') + '&acaoId=' + encodeURIComponent('" +
      _0x452040 +
      "') + '&titulo=' + encodeURIComponent('" +
      _0x58e4f5 +
      "'), [800,250], false, false, 'center'); return false;\"><div></div>&nbsp;Valor</a></li>";
    if (_0x227164 == "1") {
      _0x488e44 +=
        '\n\t\t\t<li class="dropdown-submenu ' +
        (_0x3a20d3 ? "pull-left" : "") +
        '" style="text-align: left;">\n\t\t\t\t<a tabindex="-1" href="#">&nbsp;Callback</a>\n\t\t\t\t<ul class="dropdown-menu dropup">\n\t\t';
      _0x488e44 +=
        '<li role="presentation" style="text-align: left;"><a role="menuitem" tabindex="-1" href="#" onclick="personalizarGrid(event, this, \'' +
        _0x18395f +
        "', '" +
        _0x58e4f5 +
        "', '" +
        _0x561e56 +
        "', '" +
        _0x3cf50a +
        "', 'callback', '" +
        _0x4e715e +
        "'); return false;\"><div></div>&nbsp;Nome callback</a></li>";
      _0x488e44 +=
        "<li role=\"presentation\" style=\"text-align: left;\"><a role=\"menuitem\" tabindex=\"-1\" href=\"#\" onclick=\"abrirJanela(event, divIdRootAberto(), '', menuId('personalizacaoLowCode'), 'Personalização Grid', '.: Personalização :.', '/sistema/personalizacaoLowCode/content/editarCallbackParameter/', '&divIdRefresh=' + encodeURIComponent('" +
        _0x18395f +
        "') + '&gridId=' + encodeURIComponent('" +
        _0x561e56 +
        "') + '&acaoId=' + encodeURIComponent('" +
        _0x3cf50a +
        "') + '&callback=' + encodeURIComponent('" +
        _0x4e715e +
        "') + '&callbackParameter=' + encodeURIComponent('" +
        _0x35bdf6 +
        "'), [800,200], false, false, 'center'); return false;\"><div></div>&nbsp;Parâmetros</a></li>";
      _0x488e44 +=
        "<li role=\"presentation\" style=\"text-align: left;\"><a role=\"menuitem\" tabindex=\"-1\" href=\"#\" onclick=\"abrirJanela(event, divIdRootAberto(), '', menuId('personalizacaoLowCode'), 'Personalização Grid', '.: Personalização :.', '/sistema/personalizacaoLowCode/content/editarCallback/', '&divIdRefresh=' + encodeURIComponent('" +
        _0x18395f +
        "') + '&gridId=' + encodeURIComponent('" +
        _0x561e56 +
        "') + '&acaoId=' + encodeURIComponent('" +
        _0x3cf50a +
        "') + '&callback=' + encodeURIComponent('" +
        _0x4e715e +
        "') + '&callbackParameter=' + encodeURIComponent('" +
        _0x35bdf6 +
        "') + '&path=' + encodeURIComponent($('#" +
        _0x18395f +
        "').data('href')), [900,500], false, false, 'center'); return false;\"><div></div>&nbsp;Editar código</a></li>";
      _0x488e44 += "\n\t\t\t\t</ul>\n\t\t\t</li>\n\t\t";
    } else {
      _0x488e44 +=
        '<li role="presentation" style="text-align: left;" class="disabled"><a role="menuitem" tabindex="-1" href="#"><div></div>&nbsp;Callback</a></li>';
    }
    _0x488e44 +=
      '\n\t\t\t<li class="' +
      (_0x3a20d3 ? "pull-left" : "") +
      " " +
      (_0x5d1e6a == "false" ? "disabled" : "dropdown-submenu") +
      '" style="text-align: left;">\n\t\t\t\t<a tabindex="-1" href="#">&nbsp;Edição</a>\n\t\t\t\t<ul class="dropdown-menu dropup">\n\t\t';
    if (_0x5d1e6a == "true") {
      if (_0x3ce97c == "0") {
        _0x488e44 +=
          '<li role="presentation" style="text-align: left;"><a role="menuitem" tabindex="-1" href="#" onclick="personalizarGrid(event, this, \'' +
          _0x18395f +
          "', '" +
          _0x58e4f5 +
          "', '" +
          _0x561e56 +
          "', '" +
          _0x3cf50a +
          "', 'colunaEditar', 'S'); return false;\"><div></div>&nbsp;Habilitar editar célula</a></li>";
      } else {
        _0x488e44 +=
          '<li role="presentation" style="text-align: left;"><a role="menuitem" tabindex="-1" href="#" onclick="personalizarGrid(event, this, \'' +
          _0x18395f +
          "', '" +
          _0x58e4f5 +
          "', '" +
          _0x561e56 +
          "', '" +
          _0x3cf50a +
          "', 'colunaEditar', ''); return false;\"><div></div>&nbsp;Desabilitar editar célula</a></li>";
      }
      if (!_0x5ac5e8) {
        if (_0x44d0b3 == "0") {
          _0x488e44 +=
            '<li role="presentation" style="text-align: left;"><a role="menuitem" tabindex="-1" href="#" onclick="personalizarGrid(event, this, \'' +
            _0x18395f +
            "', '" +
            _0x58e4f5 +
            "', '" +
            _0x561e56 +
            "', '" +
            _0x3cf50a +
            "', 'colunaEditarTodos', 'S'); return false;\"><div></div>&nbsp;Habilitar editar todos</a></li>";
        } else {
          _0x488e44 +=
            '<li role="presentation" style="text-align: left;"><a role="menuitem" tabindex="-1" href="#" onclick="personalizarGrid(event, this, \'' +
            _0x18395f +
            "', '" +
            _0x58e4f5 +
            "', '" +
            _0x561e56 +
            "', '" +
            _0x3cf50a +
            "', 'colunaEditarTodos', ''); return false;\"><div></div>&nbsp;Desabilitar editar todos</a></li>";
        }
      }
      if (_0x5c0db8 == "0") {
        _0x488e44 +=
          '<li role="presentation" style="text-align: left;"><a role="menuitem" tabindex="-1" href="#" onclick="personalizarGrid(event, this, \'' +
          _0x18395f +
          "', '" +
          _0x58e4f5 +
          "', '" +
          _0x561e56 +
          "', '" +
          _0x3cf50a +
          "', 'colunaEditarOculto', 'S'); return false;\"><div></div>&nbsp;Habilitar editar coluna</a></li>";
      } else {
        _0x488e44 +=
          '<li role="presentation" style="text-align: left;"><a role="menuitem" tabindex="-1" href="#" onclick="personalizarGrid(event, this, \'' +
          _0x18395f +
          "', '" +
          _0x58e4f5 +
          "', '" +
          _0x561e56 +
          "', '" +
          _0x3cf50a +
          "', 'colunaEditarOculto', ''); return false;\"><div></div>&nbsp;Desabilitar editar coluna</a></li>";
      }
      _0x488e44 +=
        '\n\t\t\t<li class="dropdown-submenu ' +
        (_0x3a20d3 ? "pull-left" : "") +
        '" style="text-align: left;">\n\t\t\t\t<a tabindex="-1" href="#">&nbsp;Nível mínimo para editar</a>\n\t\t\t\t<ul class="dropdown-menu dropup">\n\t\t\t';
      var _0xd1e197 = function (_0x43a1a6, _0x82ec9d) {
        bold = _0x31a022 == _0x82ec9d || (_0x82ec9d == 1 && !_0x31a022) ? "font-weight: bold;" : "";
        _0x488e44 +=
          '<li role="presentation" style="text-align: left;"><a role="menuitem" tabindex="-1" href="#" onclick="personalizarGrid(event, this, \'' +
          _0x18395f +
          "', '" +
          _0x58e4f5 +
          "', '" +
          _0x561e56 +
          "', '" +
          _0x3cf50a +
          "', 'colunaEditarNivel', '" +
          _0x82ec9d +
          '\'); return false;" style="' +
          bold +
          '"><div style="margin-left: -4px; margin-top: 3px;"></div>&nbsp;' +
          _0x43a1a6 +
          "</a></li>";
      };
      _0xd1e197("1", "1");
      _0xd1e197("2", "2");
      _0xd1e197("3", "3");
      _0xd1e197("4", "4");
      _0x488e44 += "\n\t\t\t\t</ul>\n\t\t\t</li>\n\t\t\t";
      _0x488e44 +=
        "<li role=\"presentation\" style=\"text-align: left;\"><a role=\"menuitem\" tabindex=\"-1\" href=\"#\" onclick=\"abrirJanela(event, divIdRootAberto(), '', menuId('personalizacaoLowCode'), 'Personalização Grid', '.: Personalização :.', '/sistema/personalizacaoLowCode/content/editarCallback/', '&divIdRefresh=' + encodeURIComponent('" +
        _0x18395f +
        "') + '&gridId=' + encodeURIComponent('" +
        _0x561e56 +
        "') + '&acaoId=' + encodeURIComponent('" +
        _0x3cf50a +
        "') + '&callback=' + encodeURIComponent('" +
        _0x34e697 +
        "') + '&callbackParameter=' + encodeURIComponent('" +
        _0x35bdf6 +
        "') + '&path=' + encodeURIComponent($('#" +
        _0x18395f +
        "').data('href')) + '&tipo=colunaEditarCallback', [900,500], false, false, 'center'); return false;\"><div></div>&nbsp;Callback</a></li>";
    }
    _0x488e44 += "\n\t\t\t\t</ul>\n\t\t\t</li>\n\t\t";
    _0x488e44 +=
      '<li role="presentation" style="text-align: left;"><a role="menuitem" tabindex="-1" href="#" onclick="personalizarGrid(event, this, \'' +
      _0x18395f +
      "', '" +
      _0x58e4f5 +
      "', '" +
      _0x561e56 +
      "', '" +
      _0x3cf50a +
      "', 'colunaCasasDecimais', '" +
      _0x453499 +
      "'); return false;\"><div></div>&nbsp;Casas decimais</a></li>";
    _0x488e44 +=
      '\n\t\t\t<li class="dropdown-submenu ' +
      (_0x3a20d3 ? "pull-left" : "") +
      '" style="text-align: left;">\n\t\t\t\t<a tabindex="-1" href="#">&nbsp;Agrupamento</a>\n\t\t\t\t<ul class="dropdown-menu dropup">\n\t\t';
    if (_0x58d386 == 1) {
      _0x488e44 +=
        '<li role="presentation" style="text-align: left;"><a role="menuitem" tabindex="-1" href="#" onclick="personalizarGrid(event, this, \'' +
        _0x18395f +
        "', '" +
        _0x58e4f5 +
        "', '" +
        _0x561e56 +
        "', '" +
        _0x452040 +
        "', 'colunaDimensao', ''); return false;\"><div></div>&nbsp;Remover dimensão</a></li>";
    } else if (_0x3aad0d.match(/group_concat/i)) {
      _0x488e44 +=
        '<li role="presentation" style="text-align: left;" class="disabled"><a role="menuitem" tabindex="-1" href="#"><div></div>&nbsp;Adicionar dimensão</a></li>';
    } else {
      _0x488e44 +=
        '<li role="presentation" style="text-align: left;"><a role="menuitem" tabindex="-1" href="#" onclick="personalizarGrid(event, this, \'' +
        _0x18395f +
        "', '" +
        _0x58e4f5 +
        "', '" +
        _0x561e56 +
        "', '" +
        _0x452040 +
        "', 'colunaDimensao', 'S'); return false;\"><div></div>&nbsp;Adicionar dimensão</a></li>";
    }
    if (_0x2fe242 == 1) {
      _0x488e44 +=
        '<li role="presentation" style="text-align: left;"><a role="menuitem" tabindex="-1" href="#" onclick="personalizarGrid(event, this, \'' +
        _0x18395f +
        "', '" +
        _0x58e4f5 +
        "', '" +
        _0x561e56 +
        "', '" +
        _0x452040 +
        "', 'colunaMetrica', ''); return false;\"><div></div>&nbsp;Remover métrica</a></li>";
    } else {
      _0x488e44 +=
        '<li role="presentation" style="text-align: left;"><a role="menuitem" tabindex="-1" href="#" onclick="personalizarGrid(event, this, \'' +
        _0x18395f +
        "', '" +
        _0x58e4f5 +
        "', '" +
        _0x561e56 +
        "', '" +
        _0x452040 +
        "', 'colunaMetrica', 'S'); return false;\"><div></div>&nbsp;Adicionar métrica</a></li>";
    }
    _0x488e44 += "\n\t\t\t\t</ul>\n\t\t\t</li>\n\t\t";
    _0x488e44 += "\n\t\t\t\t</ul>\n\t\t\t</li>\n\t\t";
    $(_0x488e44).appendTo(_0x3dc6ed);
    $('<li role="presentation" style="text-align: left;" class="divider"></li>').appendTo(
      _0x3dc6ed,
    );
  }
  $(
    '<li role="presentation" style="text-align: left;"><a role="menuitem" tabindex="-1" href="#" onclick="event.stopPropagation(); wikiAjuda(\'' +
      _0x18395f +
      "', 'GRID', 'COLUNA', '" +
      _0x452040 +
      "', '" +
      _0x58e4f5 +
      '\'); return false;"><div class="icone ui-icon ui-icon-help"></div>&nbsp;Ajuda</a></li>',
  ).appendTo(_0x3dc6ed);
  $(
    '<li role="presentation" style="text-align: left;"><a role="menuitem" tabindex="-1" href="#" onclick="event.stopPropagation(); $(\'.colunaAcoes\').remove(); return false;"><div class="icone ui-icon ui-icon-closethick"></div>&nbsp;Fechar</a></li>',
  ).appendTo(_0x3dc6ed);
  _0x3dc6ed.appendTo("body");
  var _0x1dbb54 = $("body").height() - 409;
  if (_0x1a5eb6 > _0x1dbb54) {
    _0x3dc6ed.addClass("dropup");
  }
  if (_0x3dc6ed.outerHeight() + _0x3dc6ed.offset().top > $("body").height() - 10) {
    _0x1a5eb6 -= _0x3dc6ed.outerHeight() + _0x17b0ec.outerHeight() + 5;
    _0x3dc6ed.css({
      top: _0x1a5eb6,
    });
    _0x3dc6ed.addClass("dropup");
  }
  if (_0x3dc6ed.hasClass("dropup") && _0x1a5eb6 - 331 < desktopUp) {
    var _0x45ccec = _0x3dc6ed.find(".dropdown-menu .dropdown-menu:first");
    _0x45ccec.css({
      top: "0",
      bottom: "unset",
    });
  }
  if (_0x3dc6ed.outerWidth() + _0x3dc6ed.offset().left > $("body").width() - 10) {
    _0x5c2954 -= _0x3dc6ed.outerWidth();
    _0x3dc6ed.css({
      left: _0x5c2954,
    });
  }
  _0x3dc6ed.data("th", _0x395b8b);
  _0x511d92.stopPropagation();
  _0x511d92.preventDefault();
}

function colunaAcoesCountLinha(_0x56096d, _0xd0f696, _0x148abd, _0xcb9f45, _0x4041c8) {
  $(".colunaAcoes").remove();
  var _0x232498 = $(_0xd0f696),
    _0x284e8e = _0x56096d.pageX,
    _0xcfee8 = _0x232498.offset().top + _0x232498.outerHeight() + 2,
    _0x5ee5c8 = $("<ul></ul>").addClass("dropdown-menu colunaAcoes").attr("role", "menu").css({
      display: "block",
      position: "absolute",
      top: _0xcfee8,
      left: _0x284e8e,
    });
  menuPersonalizar = "";
  menuPersonalizar +=
    "<li role=\"presentation\" style=\"text-align: left;\"><a role=\"menuitem\" tabindex=\"-1\" href=\"#\" onclick=\"abrirJanela(event, divIdRootAberto(), '', menuId('personalizacaoLowCode'), 'Personalização Grid', '.: Personalização :.', '/sistema/personalizacaoLowCode/content/editarGridLinha/', '&divIdRefresh=' + encodeURIComponent('" +
    _0x4041c8 +
    "') + '&gridId=' + encodeURIComponent('" +
    _0x148abd +
    "') + '&acaoId=' + encodeURIComponent('" +
    _0xcb9f45 +
    "') + '&path=' + encodeURIComponent($('#" +
    _0x4041c8 +
    "').data('href')), [900,500], false, false, 'center'); return false;\"><div></div>&nbsp;Editar Função Linha</a></li>";
  $(menuPersonalizar).appendTo(_0x5ee5c8);
  $('<li role="presentation" style="text-align: left;" class="divider"></li>').appendTo(_0x5ee5c8);
  $(
    '<li role="presentation" style="text-align: left;"><a role="menuitem" tabindex="-1" href="#" onclick="event.stopPropagation(); $(\'.colunaAcoes\').remove(); return false;"><div class="icone ui-icon ui-icon-closethick"></div>&nbsp;Fechar</a></li>',
  ).appendTo(_0x5ee5c8);
  _0x5ee5c8.appendTo("body");
  _0x56096d.stopPropagation();
  _0x56096d.preventDefault();
}

function acoesGrid(_0x213e4b, _0x1a3553, _0x67fd3e, _0x231767, _0xa43107, _0x44cf0, _0x49970b) {
  var _0x1a3553 = typeof _0x1a3553 == "undefined" ? false : _0x1a3553,
    _0x67fd3e = typeof _0x67fd3e == "undefined" ? false : _0x67fd3e,
    _0x231767 = typeof _0x231767 == "undefined" ? false : _0x231767,
    _0xa43107 = typeof _0xa43107 == "undefined" ? false : _0xa43107,
    _0x44cf0 = typeof _0x44cf0 == "undefined" ? true : _0x44cf0,
    _0x49970b = typeof _0x49970b == "undefined" ? false : _0x49970b,
    _0x210771 = $(_0x213e4b),
    _0x2ef8a4 = getDivIdTab(_0x210771);
  if (_0x1a3553) {
    var _0x4b030d = $("#" + _0x2ef8a4);
    _0x4b030d.showLoading();
    $.ajax({
      url: _0x4b030d.data("href"),
      dataType: "html",
      data:
        "ajax=true&clearFILTER=true&divIdRoot=" +
        _0x4b030d.data("divIdRoot") +
        "&divIdParent=" +
        _0x4b030d.data("divIdParent") +
        "&divIdParentChain=" +
        _0x4b030d.data("divIdParentChain") +
        "&divId=" +
        _0x4b030d.data("divId") +
        "&divIdChain=" +
        _0x4b030d.data("divIdChain") +
        _0x4b030d.data("vars"),
      success: function (_0x270fb) {
        _0x4b030d.hideLoading();
        divRefresh(_0x2ef8a4);
        return false;
      },
    });
  }
  if (_0x231767 || _0xa43107 || _0x49970b || _0x67fd3e) {
    var _0x4b030d = $("#" + _0x2ef8a4),
      _0x49eed2 = _0x4b030d.data("href").match(/\/(.*)/);
    _0x49eed2 = _0x49eed2[1];
    if (_0x49eed2.match(/etc011GridPivot/)) {
      acoesGridImpHtml(_0x2ef8a4, "", _0x231767, _0xa43107, false, _0x49970b);
      return false;
    } else {
      _0x4b030d.showLoading();
      $.ajax({
        url: _0x4b030d.data("href"),
        dataType: "html",
        data: "ajax=true&gridFiltrado=true&pegarHTMLColunas=true" + _0x4b030d.data("vars"),
        type: "post",
        success: function (_0x7f4c2f) {
          _0x4b030d.hideLoading();
          var _0x1c4c76 = _0x7f4c2f.match(/<pegarHTMLColunas>([\s\S]*)<\/pegarHTMLColunas>/m),
            _0x4d3e87 = _0x1c4c76[1];
          acoesGridImpHtml(
            _0x2ef8a4,
            _0x4d3e87,
            _0x231767,
            _0xa43107,
            _0x44cf0,
            _0x49970b,
            _0x67fd3e,
          );
          return false;
        },
      });
    }
    return false;
  }
  return false;
}

function acoesGridImpHtml(
  _0x33d4e1,
  _0xee598e,
  _0x11de9f,
  _0x425b02,
  _0x354648,
  _0x3f2257,
  _0x4da697,
) {
  var _0x409fb2 = $("#" + _0x33d4e1),
    _0x5e58cd = "<form><table>",
    _0x1e258c = _0xee598e.split("---"),
    _0x1a4fb0 = -1,
    _0x6b0960 = "";
  $.each(_0x1e258c, function (_0x4be913, _0x36ae66) {
    if (!isempty(_0x36ae66)) {
      var _0x208d35 = "",
        _0x2d5be5 = "",
        _0xef3bb0 = "",
        _0x545f20 = true,
        _0x49852e = true,
        _0x1a1563 = _0x36ae66.split(/\n|\r\n/);
      $.each(_0x1a1563, function (_0x26a29d, _0x19f2f9) {
        _0x19f2f9 = trim(_0x19f2f9);
        if (!isempty(_0x19f2f9)) {
          var _0x19f2f9 = _0x19f2f9.match(/(.*) ?\[([\s\S]*)\]/i);
          if (!_0x19f2f9) return true;
          if ($.trim(_0x19f2f9[1]) == "colunaExibir" && isempty($.trim(_0x19f2f9[2]))) {
            _0x545f20 = false;
          }
          if ($.trim(_0x19f2f9[1]) == "colunaValor") {
            _0x208d35 = $.trim(_0x19f2f9[2]);
          }
          if ($.trim(_0x19f2f9[1]) == "colunaValor64") {
            _0x2d5be5 = $.trim(_0x19f2f9[2]);
          }
          if ($.trim(_0x19f2f9[1]) == "colunaTitulo") {
            _0xef3bb0 = $.trim(_0x19f2f9[2]);
          }
          if ($.trim(_0x19f2f9[1]) == "colunaMarcado") {
            _0x49852e = $.trim(_0x19f2f9[2]);
          }
        }
      });
      if (!isempty(_0xef3bb0) && (_0x545f20 || _0x49852e)) {
        if (isempty(_0xef3bb0)) {
          _0xef3bb0 = _0x208d35;
        }
        if (_0x545f20) {
          _0x1a4fb0++;
          if (_0x1a4fb0 == 0 || _0x1a4fb0 % 4 == 0) {
            if (_0x1a4fb0 % 4 == 0) {
              _0x5e58cd += "</tr>";
            }
            _0x5e58cd += "<tr>";
          }
          if (_0x49852e) {
            _0x6b0960 += "&" + _0x2d5be5 + "=1";
            _0x5e58cd +=
              '<td><input type="checkbox" name="' +
              _0x2d5be5 +
              '" value="1" checked="checked" onclick="impSelecionar(\'' +
              _0x33d4e1 +
              "', this);\" /> " +
              _0xef3bb0 +
              "</td>";
          } else {
            _0x5e58cd +=
              '<td><input type="checkbox" name="' +
              _0x2d5be5 +
              '" value="1" onclick="impSelecionar(\'' +
              _0x33d4e1 +
              "', this);\" /> " +
              _0xef3bb0 +
              "</td>";
          }
        }
      }
    }
  });
  _0x5e58cd += "</table></form>";
  var _0x3c86e1,
    _0x474c2d = function (_0x9cc31) {
      $.ajax({
        url: "/sistema/personalizacaoGrid/form_func-ajax/listarSelecao/",
        dataType: "jsonp",
        data:
          "ajax=true&md5=" +
          encodeURIComponent(_0x409fb2.data("md5")) +
          "&nome=" +
          encodeURIComponent(_0x9cc31),
        type: "get",
        success: function (_0x1f6378) {
          var _0x4de0bb = $(".ui-dialog-content:last");
          _0x4de0bb.find("#selecaoSalvos").remove();
          if (isempty(_0x9cc31)) {
            $(".ui-dialog-buttonset:last").find("button:eq(3)").hide();
          } else {
            $(".ui-dialog-buttonset:last").find("button:eq(3)").show();
          }
          if (_0x1f6378.code) {
            _0x3c86e1 = _0x1f6378.data;
            $(
              '<tr id="selecaoSalvos"><td colspan="10" style="padding: 0 10px 9px 6px;">Relatórios: ' +
                _0x1f6378.html +
                "</td></tr>",
            ).prependTo(_0x4de0bb.find("table"));
            _0x4de0bb.find("#selecaoSalvos select").change(function () {
              if (!isempty($(this).val()))
                $(".ui-dialog-buttonset:last").find("button:eq(3)").show();
              else {
                _0x4de0bb.find("p:first").html(_0x5e58cd);
                _0x474c2d();
                return true;
              }
              _0x4de0bb.find('input[type="checkbox"]').prop("checked", false);
              $.each(_0x3c86e1[$(this).val()], function (_0x2d37b6, _0x1425e5) {
                _0x4de0bb
                  .find('input[type="checkbox"][name="' + _0x1425e5 + '"]')
                  .prop("checked", true);
              });
            });
          }
        },
      });
    };
  if (_0x425b02) {
    if (!_0x354648) {
      abrirJanela(
        false,
        _0x409fb2.data("divIdRoot"),
        _0x33d4e1,
        unique(),
        "",
        "Enviar um Email",
        "/etc/etc006/content/etc006ContentEmailEnviar/",
        "&sendGriHTML=" + encodeURIComponent(_0x6b0960),
        [900, 550],
      );
      return false;
    }
    var _0x49780f = {
      "Enviar via E-mail": function () {
        abrirJanela(
          false,
          _0x409fb2.data("divIdRoot"),
          _0x33d4e1,
          unique(),
          "",
          "Enviar um Email",
          "/etc/etc006/content/etc006ContentEmailEnviar/",
          "&sendGriHTML=" +
            encodeURIComponent($(this).closest(".ui-dialog").find("form").serialize()),
          [900, 550],
        );
        $(this).dialog("destroy").remove();
      },
      Fechar: function () {
        $(this).dialog("destroy").remove();
      },
    };
  } else {
    if (!_0x354648) {
      if (_0x3f2257) {
        _0x409fb2.showLoading();
        $.ajax({
          url: "/sistema/funcoes/gerar/pdf/",
          dataType: "html",
          data:
            "ajax=true&link=" +
            encodeURIComponent(
              _0x409fb2.data("href") +
                "?ajax=true&generateHTML=true&titleTab=" +
                _0x409fb2.data("titleTab") +
                _0x409fb2.data("vars") +
                "&" +
                _0x6b0960,
            ),
          success: function (_0x329728) {
            _0x409fb2.hideLoading();
            $("<div>")
              .addClass("dummyTmp")
              .css({
                display: "none",
                position: "fixed",
              })
              .html(_0x329728)
              .appendTo("body");
            return false;
          },
        });
        $(this).dialog("destroy").remove();
      } else if (_0x4da697) {
        _0x409fb2.showLoading();
        $.ajax({
          url: _0x409fb2.data("href"),
          dataType: "html",
          data:
            "ajax=true&gridFiltrado=true&generateCSV=true&divIdRoot=" +
            _0x409fb2.data("divIdRoot") +
            "&divIdParent=" +
            _0x409fb2.data("divIdParent") +
            "&divIdParentChain=" +
            _0x409fb2.data("divIdParentChain") +
            "&divId=" +
            _0x409fb2.data("divId") +
            "&divIdChain=" +
            _0x409fb2.data("divIdChain") +
            _0x409fb2.data("vars"),
          success: function (_0x298f87) {
            _0x409fb2.hideLoading();
            $("<div>")
              .addClass("dummyTmp")
              .css({
                display: "none",
                position: "fixed",
              })
              .html(_0x298f87)
              .appendTo("body");
            return false;
          },
          error: function () {
            _0x409fb2.hideLoading();
            alert(
              "Não foi possível gerar o CSV. Tente novamente em alguns instantes ou refine os filtros.",
            );
          },
        });
      } else {
        nova_janela(
          _0x409fb2.data("href") +
            "?ajax=true&generateHTML=true&titleTab=" +
            _0x409fb2.data("titleTab") +
            _0x409fb2.data("vars") +
            "&" +
            $("<div></div>").html(_0x5e58cd).find("form").serialize(),
          20,
          20,
          900,
          700,
          "no",
          "no",
          "no",
          "no",
          "yes",
          "yes",
          0,
        );
      }
      return false;
    }
    var _0x49780f = {
      Fechar: function () {
        $(this).dialog("destroy").remove();
      },
      Imprimir: function () {
        var _0x9463e2 = $("#selecaoSalvos select").val();
        if (typeof _0x9463e2 == "undefined") {
          _0x9463e2 = "";
        }
        if (_0x3f2257) {
          _0x409fb2.showLoading();
          $.ajax({
            url: "/sistema/funcoes/gerar/pdf/",
            dataType: "html",
            data:
              "ajax=true&titulo=" +
              encodeURIComponent(_0x9463e2) +
              "&link=" +
              encodeURIComponent(
                _0x409fb2.data("href") +
                  "?ajax=true&generateHTML=true&titleTab=" +
                  _0x409fb2.data("titleTab") +
                  _0x409fb2.data("vars") +
                  "&" +
                  $(this).closest(".ui-dialog").find("form").serialize(),
              ),
            type: "post",
            success: function (_0x5b9c39) {
              _0x409fb2.hideLoading();
              $("<div>")
                .addClass("dummyTmp")
                .css({
                  display: "none",
                  position: "fixed",
                })
                .html(_0x5b9c39)
                .appendTo("body");
              return false;
            },
          });
          $(this).dialog("destroy").remove();
        } else if (_0x4da697) {
          _0x409fb2.showLoading();
          $.ajax({
            url: _0x409fb2.data("href"),
            dataType: "html",
            data:
              "ajax=true&gridFiltrado=true&generateCSV=true&divIdRoot=" +
              _0x409fb2.data("divIdRoot") +
              "&divIdParent=" +
              _0x409fb2.data("divIdParent") +
              "&divIdParentChain=" +
              _0x409fb2.data("divIdParentChain") +
              "&divId=" +
              _0x409fb2.data("divId") +
              "&divIdChain=" +
              _0x409fb2.data("divIdChain") +
              _0x409fb2.data("vars") +
              "&" +
              $(this).closest(".ui-dialog").find("form").serialize(),
            type: "post",
            success: function (_0x33ccf7) {
              _0x409fb2.hideLoading();
              $("<div>")
                .addClass("dummyTmp")
                .css({
                  display: "none",
                  position: "fixed",
                })
                .html(_0x33ccf7)
                .appendTo("body");
              return false;
            },
            error: function () {
              _0x409fb2.hideLoading();
              alert(
                "Não foi possível gerar o CSV. Tente novamente em alguns instantes ou refine os filtros.",
              );
            },
          });
        } else {
          nova_janela(
            _0x409fb2.data("href") +
              "?ajax=true&titulo=" +
              encodeURIComponent(_0x9463e2) +
              "&generateHTML=true&titleTab=" +
              _0x409fb2.data("titleTab") +
              _0x409fb2.data("vars") +
              "&" +
              $(this).closest(".ui-dialog").find("form").serialize(),
            20,
            20,
            900,
            700,
            "no",
            "no",
            "no",
            "no",
            "yes",
            "yes",
            0,
          );
          $(this).dialog("destroy").remove();
        }
      },
      "Salvar relatório": function () {
        var _0x333a3e = [];
        $('.ui-dialog:last input[type="checkbox"]').each(function () {
          if ($(this).is(":checked")) {
            _0x333a3e.push($(this).attr("name"));
          }
        });
        var _0xbfacc8 = prompt("Nome do relatório");
        if (typeof _0xbfacc8 == "string") {
          if (isempty(_0xbfacc8)) {
            alert("É necessário informar um nome.");
          } else {
            $.ajax({
              url: "/sistema/personalizacaoGrid/form_func-ajax/salvarSelecao/",
              dataType: "jsonp",
              data:
                "ajax=true&md5=" +
                encodeURIComponent(_0x409fb2.data("md5")) +
                "&campos=" +
                encodeURIComponent(JSON.stringify(_0x333a3e)) +
                "&titulo=" +
                encodeURIComponent(_0xbfacc8),
              type: "post",
              success: function (_0x503e1a) {
                _0x474c2d(_0xbfacc8);
                alert("O relatório foi salvo!");
              },
            });
          }
        }
      },
      "Apagar relatório": function () {
        var _0x37ceaf = $("#selecaoSalvos select").val();
        if (!isempty(_0x37ceaf)) {
          $.ajax({
            url: "/sistema/personalizacaoGrid/form_func-ajax/apagarSelecao/",
            dataType: "jsonp",
            data:
              "ajax=true&md5=" +
              encodeURIComponent(_0x409fb2.data("md5")) +
              "&titulo=" +
              encodeURIComponent(_0x37ceaf),
            type: "post",
            success: function (_0x37e5ea) {
              _0x474c2d();
              alert("O relatório salvo foi apagado!");
            },
          });
        }
      },
    };
  }
  dialogConfirm("Relatório", _0x5e58cd, _0x49780f);
  $(".ui-dialog-buttonset:last").css("width", "100%").find("button").css("float", "right");
  $(".ui-dialog-buttonset:last").find("button:eq(2)").css({
    float: "left",
  });
  $(".ui-dialog-buttonset:last").find("button:eq(3)").css({
    float: "left",
    display: "none",
  });
  _0x474c2d();
}

function impSelecionar(_0x340817, _0x4f54f1) {
  var _0x1a83d7 = $("#" + _0x340817);
  $.ajax({
    url: "/sistema/personalizacaoGrid/form_func-ajax/impSelecionar/",
    dataType: "jsonp",
    type: "post",
    data:
      "ajax=true&coluna=" +
      encodeURIComponent($(_0x4f54f1).attr("name")) +
      "&valor=" +
      encodeURIComponent($(_0x4f54f1).is(":checked") ? "1" : "") +
      "&pesquisaGridId=" +
      "&grid=" +
      encodeURIComponent(_0x1a83d7.data("href")) +
      _0x1a83d7.data("vars"),
    success: function (_0x4f997f) {
      return false;
    },
  });
}

// --- src/sistema/personalizacao.ts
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

// --- src/sistema/diagrama.ts
// Diagrama dos programas.

function diagramaPrimeraJanela(_0x3c4548) {
  if (_0x3c4548.data("janelaId")) {
    $("#" + _0x3c4548.data("janelaId")).showLoading();
    diagramaLimparVars();
    diagramaAbrirProg(_0x3c4548.data("janelaHref"), _0x3c4548.data("janelaTituloBtn"), "", 0);
    docDiagramaDesenhar();
    $("#" + _0x3c4548.data("janelaId")).hideLoading();
  }
}

function diagramaLimparVars() {
  diagramaNodeDataArray = [];
  diagramaLinkDataArray = [];
  diagramaId = unique();
  diagramaProgs = [];
}

function diagramaAbrirProg(_0x5b205a, _0x528543, _0x3b5dfd, _0x30a6c8) {
  $.ajax({
    url: "/sistema/funcoes/informacoes/parser/",
    dataType: "jsonp",
    data: "ajax=true&acaoId=" + encodeURIComponent(_0x5b205a),
    async: false,
    success: function (_0x8e4b97) {
      href = _0x5b205a.split("/");
      if (!isset(href[1])) {
        href = ["", "vazio", "vazio", "vazio", "vazio", ""];
      }
      var _0x4f983f = hrefCor(_0x5b205a),
        _0x5ce4d2 = href[3].toUpperCase(),
        _0x2119ed = "";
      if (_0x5b205a.indexOf("BOTAO|||") > -1) {
        _0x4f983f = "lime";
        _0x5ce4d2 = "BOTÃO";
        _0x2119ed = "botao";
      }
      if (_0x5b205a.indexOf("JS|||") > -1) {
        _0x4f983f = "gainsboro";
        _0x5ce4d2 = "JAVASCRIPT";
      }
      if (jQuery.inArray(_0x5b205a, diagramaProgs) < 0) {
        diagramaProgs.push(_0x5b205a);
        diagramaNodeDataArray.push({
          key: _0x5b205a,
          text: _0x528543,
          tipo: _0x5ce4d2,
          personalizado: temPersonalizacao(_0x5b205a),
          color: _0x4f983f,
          fig: "Ellipse",
          personalizar: "abrirConfiguracoes('" + _0x5b205a + "')",
          expandir:
            "diagramaLimparVars(); diagramaAbrirProg('" +
            _0x5b205a +
            "', '" +
            _0x528543 +
            "', '', 0); docDiagramaDesenhar();",
          category: _0x2119ed,
        });
      }
      _0x3b5dfd = _0x5b205a;
      if (countObj(_0x8e4b97.data.callbacks) > 0) {
        if (jQuery.inArray("Callbacks", diagramaProgs) < 0) {
          diagramaProgs.push("Callbacks");
          diagramaNodeDataArray.push({
            key: "Callbacks",
            isGroup: true,
          });
          diagramaLinkDataArray.push({
            from: _0x3b5dfd,
            to: "Callbacks",
          });
        }
        $.each(_0x8e4b97.data.callbacks, function (_0x37aea8, _0xd1a115) {
          if (jQuery.inArray(_0xd1a115[1] + "()", diagramaProgs) < 0) {
            diagramaProgs.push(_0xd1a115[1] + "()");
            diagramaNodeDataArray.push({
              key: _0xd1a115[1] + "()",
              text: _0xd1a115[0],
              tipo: "CALLBACK",
              personalizado: temPersonalizacao(_0xd1a115[1]),
              color: "silver",
              personalizar: "abrirConfiguracoes('" + _0xd1a115[1] + "()" + "')",
              expandir:
                "diagramaLimparVars(); diagramaAbrirProg('" +
                _0xd1a115[1] +
                "', '" +
                _0xd1a115[1] +
                "', '', 0); docDiagramaDesenhar();",
              group: "Callbacks",
            });
          }
          if (!isempty(_0xd1a115[2]) && typeof _0xd1a115[2].classes != "undefined") {
            diagramaAbrirProgClasses(
              _0xd1a115[2].classes,
              _0xd1a115[1] + "()",
              "Callbacks",
              _0x30a6c8,
            );
          }
          if (!isempty(_0xd1a115[2]) && typeof _0xd1a115[2].progs != "undefined") {
            diagramaAbrirProgProgs(_0xd1a115[2].progs, _0xd1a115[1] + "()", "Callbacks", _0x30a6c8);
          }
          if (!isempty(_0xd1a115[2]) && typeof _0xd1a115[2].botoes != "undefined") {
            diagramaAbrirProgProgs(_0xd1a115[2].botoes, _0xd1a115[1] + "()", "Botões", _0x30a6c8);
          }
        });
      }
      if (countObj(_0x8e4b97.data.classes) > 0) {
        diagramaAbrirProgClasses(_0x8e4b97.data.classes, _0x3b5dfd, "", _0x30a6c8);
      }
      if (countObj(_0x8e4b97.data.progs) > 0) {
        diagramaAbrirProgProgs(_0x8e4b97.data.progs, _0x3b5dfd, "", _0x30a6c8);
      }
      if (countObj(_0x8e4b97.data.botoes) > 0) {
        if (jQuery.inArray("Botoes", diagramaProgs) < 0) {
          diagramaProgs.push("Botoes");
          diagramaNodeDataArray.push({
            key: "Botoes",
            isGroup: true,
          });
          diagramaLinkDataArray.push({
            from: _0x3b5dfd,
            to: "Botoes",
          });
        }
        diagramaAbrirProgBotoes(_0x8e4b97.data.botoes, _0x3b5dfd, "Botoes", _0x30a6c8);
      }
      if (countObj(_0x8e4b97.data.js) > 0) {
        if (jQuery.inArray("Javascript", diagramaProgs) < 0) {
          diagramaProgs.push("Javascript");
          diagramaNodeDataArray.push({
            key: "Javascript",
            isGroup: true,
          });
          diagramaLinkDataArray.push({
            from: _0x3b5dfd,
            to: "Javascript",
          });
        }
        diagramaAbrirProgJs(_0x8e4b97.data.js, _0x3b5dfd, "Javascript", _0x30a6c8);
      }
    },
  });
}

function diagramaAbrirProgClasses(_0x19f6ed, _0x3a8121, _0x530944, _0x276522) {
  $.each(_0x19f6ed, function (_0x4b1e99, _0x18b56e) {
    var _0x4f618a = "";
    $.each(g.personalizacaoConf, function (_0x54a4d1, _0x123d6e) {
      _0x123d6e = "-" + _0x123d6e;
      if (strpos(_0x123d6e, _0x4b1e99, 0) || strpos(_0x123d6e, g.empresaAtual + _0x4b1e99, 0)) {
        _0x4f618a = "(P)";
      }
    });
    if (jQuery.inArray(_0x4b1e99, diagramaProgs) < 0) {
      diagramaProgs.push(_0x4b1e99);
      diagramaNodeDataArray.push({
        key: _0x4b1e99,
        text: _0x4b1e99.replace(".PHP", ""),
        tipo: "CLASSE",
        personalizado: _0x4f618a,
        color: "pink",
        personalizar: "abrirConfiguracoes('" + _0x4b1e99 + "')",
        expandir: "",
        group: _0x530944,
        category: "classe",
      });
    }
    if (_0x3a8121) {
      if (jQuery.inArray(_0x3a8121 + "<->" + _0x4b1e99, diagramaProgs) < 0) {
        diagramaProgs.push(_0x3a8121 + "<->" + _0x4b1e99);
        diagramaLinkDataArray.push({
          from: _0x3a8121,
          to: _0x4b1e99,
        });
      }
    }
    $.each(_0x18b56e, function (_0x21f331, _0x5c219b) {
      var _0x46821f = _0x4b1e99 + "->" + _0x5c219b;
      if (jQuery.inArray(_0x46821f, diagramaProgs) < 0) {
        diagramaProgs.push(_0x46821f);
        diagramaNodeDataArray.push({
          key: _0x46821f,
          text: _0x5c219b + "()",
          tipo: "MÉTODO",
          personalizado: "",
          color: "lightpink",
          personalizar: "abrirConfiguracoes('" + _0x4b1e99 + ".PHP" + "')",
          expandir:
            "diagramaLimparVars(); diagramaAbrirProg('" +
            _0x46821f +
            "-Metodo" +
            "', '" +
            _0x46821f +
            "()" +
            "', '', 0); docDiagramaDesenhar();",
          group: _0x530944,
          category: "classe",
        });
      }
      if (jQuery.inArray(_0x4b1e99 + "<->" + _0x46821f, diagramaProgs) < 0) {
        diagramaProgs.push(_0x4b1e99 + "<->" + _0x46821f);
        diagramaLinkDataArray.push({
          from: _0x4b1e99,
          to: _0x46821f,
        });
      }
    });
  });
}

function diagramaAbrirProgProgs(_0x3f7539, _0x55751a, _0x86d60b, _0x6b7fe0) {
  var _0x56197d = _0x55751a;
  $.each(_0x3f7539, function (_0x448a95, _0x5e73d8) {
    href = _0x5e73d8[0].split("/");
    if (!isset(href[1])) {
      href = ["", "vazio", "vazio", "vazio", "vazio", ""];
    }
    text = _0x5e73d8[1] ? _0x5e73d8[1] : href[4];
    if (_0x5e73d8[2] == "botao") {
      keyBotao = _0x5e73d8[2] + "---" + _0x5e73d8[0];
      if (jQuery.inArray(keyBotao, diagramaProgs) < 0) {
        diagramaProgs.push(keyBotao);
        diagramaNodeDataArray.push({
          key: keyBotao,
          text: text,
          tipo: "BOTÃO",
          personalizado: "",
          color: "lime",
          personalizar: "",
          expandir:
            "diagramaLimparVars(); diagramaAbrirProg('" +
            _0x5e73d8[0] +
            "', '" +
            text +
            "', '', 0); docDiagramaDesenhar();",
          group: "Botoes",
          category: "botao",
        });
      }
      text = href[4];
      _0x55751a = keyBotao;
    } else {
      if (jQuery.inArray(_0x5e73d8[0], diagramaProgs) < 0) {
        diagramaProgs.push(_0x5e73d8[0]);
        diagramaNodeDataArray.push({
          key: _0x5e73d8[0],
          text: text,
          tipo: href[3].toUpperCase(),
          personalizado: temPersonalizacao(_0x5e73d8[0]),
          color: hrefCor(_0x5e73d8[0]),
          personalizar: "abrirConfiguracoes('" + _0x5e73d8[0] + "')",
          expandir:
            "diagramaLimparVars(); diagramaAbrirProg('" +
            _0x5e73d8[0] +
            "', '" +
            text +
            "', '', 0); docDiagramaDesenhar();",
          group: _0x86d60b,
          category: "",
        });
      }
      if (_0x55751a) {
        if (jQuery.inArray(_0x55751a + "<->" + _0x5e73d8[0], diagramaProgs) < 0) {
          diagramaProgs.push(_0x55751a + "<->" + _0x5e73d8[0]);
          diagramaLinkDataArray.push({
            from: _0x55751a,
            to: _0x5e73d8[0],
          });
        }
      }
    }
    _0x55751a = _0x56197d;
  });
}

function diagramaAbrirProgBotoes(_0x183ac7, _0x1eac87, _0x105639, _0x466800) {
  $.each(_0x183ac7, function (_0x4af077, _0xa6868d) {
    keyBotao = "BOTAO|||" + _0x1eac87 + "|||" + _0xa6868d[0];
    if (jQuery.inArray(keyBotao, diagramaProgs) < 0) {
      diagramaProgs.push(keyBotao);
      diagramaNodeDataArray.push({
        key: keyBotao,
        text: _0xa6868d[1],
        tipo: "BOTÃO",
        personalizado: "",
        color: "lime",
        personalizar: "",
        expandir:
          "diagramaLimparVars(); diagramaAbrirProg('" +
          keyBotao +
          "', '" +
          _0xa6868d[1] +
          "', '', 0); docDiagramaDesenhar();",
        group: _0x105639,
        category: "botao",
      });
    }
  });
}

function diagramaAbrirProgJs(_0x192fa8, _0x380e10, _0x2a9011, _0x263931) {
  $.each(_0x192fa8, function (_0x2a8f13, _0x8ab7dc) {
    keyJs = "JS|||" + _0x380e10 + "|||" + _0x8ab7dc[0];
    if (jQuery.inArray(keyJs, diagramaProgs) < 0) {
      diagramaProgs.push(keyJs);
      diagramaNodeDataArray.push({
        key: _0x8ab7dc[1],
        text: _0x8ab7dc[0],
        tipo: "JAVASCRIPT",
        personalizado: "",
        color: "gainsboro",
        personalizar: "",
        expandir:
          "diagramaLimparVars(); diagramaAbrirProg('" +
          keyJs +
          "', '" +
          _0x8ab7dc[0] +
          "', '', 0); docDiagramaDesenhar();",
        group: _0x2a9011,
        category: "",
      });
    }
  });
}

function hrefCor(_0x287dbf) {
  _0x287dbf = _0x287dbf.split("/");
  if (_0x287dbf[3] == "content") return "lightblue";
  else {
    if (_0x287dbf[3] == "tab") return "lightyellow";
    else {
      if (_0x287dbf[3] == "grid") return "lightgreen";
      else {
        if (_0x287dbf[3] == "form") return "orange";
        else
          return _0x287dbf[3] == "grid_func-ajax" || _0x287dbf[3] == "form_func-ajax"
            ? "white"
            : "lightgray";
      }
    }
  }
}

function docDiagramaDesenhar() {
  var _0x3047b6 = {
    Fechar: function () {
      $(this).dialog("destroy").remove();
    },
  };
  dialogConfirm(
    "Documentação online: Diagrama de Fluxo",
    '<div id="myDiagram' +
      diagramaId +
      '" style="background-color: Snow; border: solid 1px gray; width: ' +
      desktopWidth * 0.95 +
      "px; height: " +
      desktopHeight * 0.8 +
      'px"></div>',
    _0x3047b6,
  );
  setTimeout(function () {
    var _0xb4d2d7 = go.GraphObject.make;
    myDiagram[diagramaId] = _0xb4d2d7(go.Diagram, "myDiagram" + diagramaId);
    myDiagram[diagramaId].toolManager.mouseWheelBehavior = go.ToolManager.WheelZoom;
    myDiagram[diagramaId].nodeTemplate = _0xb4d2d7(
      go.Node,
      go.Panel.Auto,
      _0xb4d2d7(
        go.Shape,
        {
          figure: "RoundedRectangle",
        },
        new go.Binding("fill", "color"),
      ),
      _0xb4d2d7(
        go.Panel,
        go.Panel.Table,
        {
          defaultAlignment: go.Spot.Left,
          margin: 4,
        },
        _0xb4d2d7(go.RowColumnDefinition, {
          column: 1,
          width: 4,
        }),
        _0xb4d2d7(
          go.TextBlock,
          {
            row: 0,
            column: 0,
            columnSpan: 1,
            alignment: go.Spot.Center,
          },
          {
            font: "bold 14pt sans-serif",
          },
          new go.Binding("text", "text"),
        ),
        _0xb4d2d7(
          go.TextBlock,
          {
            row: 1,
            column: 0,
          },
          {
            font: "11pt sans-serif",
          },
          new go.Binding("text", "key"),
        ),
        _0xb4d2d7(
          go.TextBlock,
          {
            row: 2,
            column: 0,
            columnSpan: 1,
            alignment: go.Spot.Right,
          },
          {
            font: "bold 8pt sans-serif",
          },
          new go.Binding("text", "tipo"),
        ),
        _0xb4d2d7(
          go.TextBlock,
          {
            row: 2,
            column: 0,
            columnSpan: 1,
            alignment: go.Spot.Left,
          },
          {
            font: "bold 8pt sans-serif",
          },
          new go.Binding("text", "personalizado"),
        ),
        {
          contextMenu: _0xb4d2d7(
            go.Adornment,
            go.Panel.Vertical,
            _0xb4d2d7("ContextMenuButton", _0xb4d2d7(go.TextBlock, "Personalizar"), {
              click: function (_0x1b2a18, _0x1c66e9) {
                var _0x374f20 = myDiagram[diagramaId].selection.iterator;
                _0x374f20.next();
                var _0x2a57d5 = _0x374f20.value;
                eval(_0x2a57d5.data.personalizar);
                return false;
              },
            }),
          ),
        },
      ),
    );
    myDiagram[diagramaId].nodeTemplateMap.add(
      "botao",
      _0xb4d2d7(
        go.Node,
        go.Panel.Auto,
        _0xb4d2d7(
          go.Shape,
          {
            figure: "RoundedRectangle",
          },
          new go.Binding("fill", "color"),
        ),
        _0xb4d2d7(
          go.Panel,
          go.Panel.Table,
          {
            defaultAlignment: go.Spot.Left,
            margin: 4,
          },
          _0xb4d2d7(go.RowColumnDefinition, {
            column: 1,
            width: 4,
          }),
          _0xb4d2d7(
            go.TextBlock,
            {
              row: 0,
              column: 0,
              columnSpan: 1,
              alignment: go.Spot.Center,
            },
            {
              font: "bold 14pt sans-serif",
            },
            new go.Binding("text", "text"),
          ),
          _0xb4d2d7(
            go.TextBlock,
            {
              row: 1,
              column: 0,
              columnSpan: 1,
              alignment: go.Spot.Right,
            },
            {
              font: "bold 8pt sans-serif",
            },
            new go.Binding("text", "tipo"),
          ),
        ),
      ),
    );
    myDiagram[diagramaId].nodeTemplateMap.add(
      "classe",
      _0xb4d2d7(
        go.Node,
        go.Panel.Auto,
        _0xb4d2d7(
          go.Shape,
          {
            figure: "RoundedRectangle",
          },
          new go.Binding("fill", "color"),
        ),
        _0xb4d2d7(
          go.Panel,
          go.Panel.Table,
          {
            defaultAlignment: go.Spot.Left,
            margin: 4,
          },
          _0xb4d2d7(go.RowColumnDefinition, {
            column: 1,
            width: 4,
          }),
          _0xb4d2d7(
            go.TextBlock,
            {
              row: 0,
              column: 0,
              columnSpan: 1,
              alignment: go.Spot.Center,
            },
            {
              font: "bold 14pt sans-serif",
            },
            new go.Binding("text", "text"),
          ),
          _0xb4d2d7(
            go.TextBlock,
            {
              row: 2,
              column: 0,
              columnSpan: 1,
              alignment: go.Spot.Right,
            },
            {
              font: "bold 8pt sans-serif",
            },
            new go.Binding("text", "tipo"),
          ),
          _0xb4d2d7(
            go.TextBlock,
            {
              row: 2,
              column: 0,
              columnSpan: 1,
              alignment: go.Spot.Left,
            },
            {
              font: "bold 8pt sans-serif",
            },
            new go.Binding("text", "personalizado"),
          ),
          {
            contextMenu: _0xb4d2d7(
              go.Adornment,
              go.Panel.Vertical,
              _0xb4d2d7("ContextMenuButton", _0xb4d2d7(go.TextBlock, "Personalizar"), {
                click: function (_0x31725c, _0x5729d2) {
                  var _0x2dda6d = myDiagram[diagramaId].selection.iterator;
                  _0x2dda6d.next();
                  var _0x5c4b1d = _0x2dda6d.value;
                  eval(_0x5c4b1d.data.personalizar);
                  return false;
                },
              }),
            ),
          },
        ),
      ),
    );
    myDiagram[diagramaId].groupTemplate = _0xb4d2d7(
      go.Group,
      go.Panel.Auto,
      {
        layout: _0xb4d2d7(go.LayeredDigraphLayout, {
          direction: 0,
          columnSpacing: 10,
        }),
      },
      _0xb4d2d7(go.Shape, {
        figure: "RoundedRectangle",
        parameter1: 10,
        fill: "rgba(128,128,128,0.33)",
      }),
      _0xb4d2d7(
        go.Panel,
        go.Panel.Vertical,
        _0xb4d2d7(
          go.TextBlock,
          {
            font: "Bold 12pt Sans-Serif",
          },
          new go.Binding("text", "key"),
        ),
        _0xb4d2d7(go.Placeholder, {
          padding: 5,
          background: "white",
        }),
      ),
    );
    myDiagram[diagramaId].linkTemplate = _0xb4d2d7(
      go.Link,
      {
        curve: go.Link.JumpGap,
        corner: 2,
      },
      _0xb4d2d7(go.Shape),
      _0xb4d2d7(go.Shape, {
        toArrow: "Standard",
      }),
    );
    myDiagram[diagramaId].addDiagramListener("ObjectSingleClicked", function (_0x444c36) {
      var _0x3e1cd3 = _0x444c36.subject.part;
      if (_0x3e1cd3 instanceof go.Node) {
        eval(_0x3e1cd3.data.expandir);
      }
    });
    myDiagram[diagramaId].toolManager.linkingTool.direction = go.LinkingTool.ForwardsOnly;
    myDiagram[diagramaId].initialAutoScale = go.Diagram.Uniform;
    myDiagram[diagramaId].initialContentAlignment = go.Spot.Center;
    myDiagram[diagramaId].layout = _0xb4d2d7(go.LayeredDigraphLayout, {
      isOngoing: false,
      layerSpacing: 50,
      direction: 90,
    });
    myDiagram[diagramaId].model = new go.GraphLinksModel(
      diagramaNodeDataArray,
      diagramaLinkDataArray,
    );
    myDiagram[diagramaId].undoManager.isEnabled = true;
    jQuery("#myDiagram" + diagramaId).focus();
  }, 200);
}

// --- src/sistema/utilitarios.ts
// Funções soltas que o resto usa: teste de valor, formatação, texto, cor e cookie.

function isset() {
  var _0x572f09 = arguments,
    _0x46087b = _0x572f09.length,
    _0x446472 = 0;
  while (_0x446472 != _0x46087b) {
    try {
      if (typeof _0x572f09[_0x446472] == "undefined") return false;
      else _0x446472++;
    } catch (_0x816613) {
      return false;
    }
  }
  return true;
}

function isempty(_0x548b59) {
  for (var _0x4dd745 in _0x548b59) {
    if (_0x548b59.hasOwnProperty(_0x4dd745)) return false;
  }
  return _0x548b59 == "" || _0x548b59 == null || _0x548b59 == false ? true : false;
}

function unique() {
  var _0x52212a = "",
    _0x383881 = "0123456789abcdefghijklmnopqurstuvwxyzABCDEFGHIJKLMNOPQURSTUVWXYZ";
  for (var _0xd8c409 = 0; _0xd8c409 < 13; _0xd8c409++) {
    _0x52212a += _0x383881.substr(Math.floor(Math.random() * 62), 1);
  }
  return _0x52212a;
}

function mt_rand(_0x5711b7, _0x2254dc) {
  var _0x50dff4 = arguments.length;
  if (_0x50dff4 === 0) {
    _0x5711b7 = 0;
    _0x2254dc = 2147483647;
  } else {
    if (_0x50dff4 === 1)
      throw new Error("Warning: mt_rand() expects exactly 2 parameters, 1 given");
  }
  return Math.floor(Math.random() * (_0x2254dc - _0x5711b7 + 1)) + _0x5711b7;
}

function countObj(_0x537cec) {
  var _0x5edc2b = 0;
  for (var _0x3c51a7 in _0x537cec) {
    _0x5edc2b++;
  }
  return _0x5edc2b;
}

function Formatar_Valor(
  _0x323fb9,
  _0x4cec70,
  _0x378852,
  _0x958a76,
  _0x1c1897,
  _0x1c55e2,
  _0x2cae82,
  _0x22f0d,
) {
  if (_0x1c1897.keyCode == 13 || _0x1c1897.keyCode == 9) {
    if ($(_0x4cec70).closest("td").hasClass("campoEditavel")) return false;
  }
  var _0x59595b = 0,
    _0x505e5a = "",
    _0x1b5b75 = (j = 0),
    _0x43656b = (len2 = 0),
    _0x775f25 = "-0123456789",
    _0x3bf05a = (aux2 = ""),
    _0x11a659 = window.Event ? _0x1c1897.which : _0x1c1897.keyCode,
    _0x25a07c = 0,
    _0x1c55e2,
    _0x543d21 = 1;
  if (_0x11a659 == 8 || _0x11a659 == 0 || _0x11a659 == 13) return true;
  _0x505e5a = String.fromCharCode(_0x11a659);
  if (_0x775f25.indexOf(_0x505e5a) == -1) return false;
  _0x43656b = _0x4cec70.value.length;
  for (_0x1b5b75 = 0; _0x1b5b75 < _0x43656b; _0x1b5b75++) {
    if (
      _0x4cec70.value.substr(_0x1b5b75, 1) != 0 &&
      _0x4cec70.value.substr(_0x1b5b75, 1) != "," &&
      _0x4cec70.value.substr(_0x1b5b75, 1) != "."
    ) {
      _0x543d21++;
    }
  }
  if (_0x43656b >= _0x2cae82 && _0x543d21 == _0x43656b) return false;
  for (_0x1b5b75 = 0; _0x1b5b75 < _0x43656b; _0x1b5b75++)
    if (_0x4cec70.value.charAt(_0x1b5b75) != "0" && _0x4cec70.value.charAt(_0x1b5b75) != _0x958a76)
      break;
  _0x3bf05a = "";
  for (; _0x1b5b75 < _0x43656b; _0x1b5b75++)
    if (_0x775f25.indexOf(_0x4cec70.value.charAt(_0x1b5b75)) != -1)
      _0x3bf05a += _0x4cec70.value.charAt(_0x1b5b75);
  _0x3bf05a += _0x505e5a;
  _0x43656b = _0x3bf05a.length;
  for (z = 1; z < _0x1c55e2 - _0x43656b; z++) _0x25a07c = _0x25a07c + "0";
  for (c = 0; c <= _0x1c55e2; c++) {
    if (_0x43656b != _0x1c55e2) {
      if (_0x43656b == c) _0x4cec70.value = "0" + _0x958a76 + _0x25a07c + _0x3bf05a;
    } else {
      if (_0x43656b == _0x1c55e2) _0x4cec70.value = "0" + _0x958a76 + _0x3bf05a;
    }
  }
  if (_0x43656b > _0x1c55e2) {
    aux2 = "";
    for (j = 0, _0x1b5b75 = _0x43656b - (_0x1c55e2 + 1); _0x1b5b75 >= 0; _0x1b5b75--) {
      if (j == 3) {
        aux2 += _0x378852;
        j = 0;
      }
      aux2 += _0x3bf05a.charAt(_0x1b5b75);
      j++;
    }
    _0x4cec70.value = "";
    len2 = aux2.length;
    for (_0x1b5b75 = len2 - 1; _0x1b5b75 >= 0; _0x1b5b75--)
      _0x4cec70.value += aux2.charAt(_0x1b5b75);
    _0x4cec70.value += _0x958a76 + _0x3bf05a.substr(_0x43656b - _0x1c55e2, _0x43656b);
  }
  return false;
}

function Corrige_Valor(_0x3c0013, _0x3569a4, _0x12e5d8) {
  var _0x10dc95 = $(_0x3569a4).val();
  _0x10dc95 = _0x10dc95.replace(".", "");
  _0x10dc95 = _0x10dc95.replace(",", ".");
  _0x10dc95 = number_format(_0x10dc95, _0x12e5d8, ",", ".");
  $(_0x3569a4).val(_0x10dc95);
}

function Verifica_Caracter(_0xac46e7, _0x2c9c10) {
  var _0x337087 = window.Event ? _0xac46e7.which : _0xac46e7.keyCode;
  return (_0x337087 > 47 && _0x337087 < 58) ||
    _0x337087 < 31 ||
    _0x337087 == 44 ||
    _0x337087 == 127 ||
    _0x337087 == 46 ||
    _0x337087 == 45
    ? true
    : false;
}

function number_format(_0x3c68c4, _0x23e79b, _0x25f1b9, _0x2fd25c) {
  var _0x4a42c6 = _0x3c68c4,
    _0x5aed05 = _0x23e79b;
  _0x4a42c6 = !isFinite(+_0x4a42c6) ? 0 : +_0x4a42c6;
  _0x5aed05 = !isFinite(+_0x5aed05) ? 0 : Math.abs(_0x5aed05);
  var _0x13b3f3 = typeof _0x2fd25c == "undefined" ? "," : _0x2fd25c,
    _0x23e31b = typeof _0x25f1b9 == "undefined" ? "." : _0x25f1b9,
    _0x17b12f =
      _0x5aed05 > 0 ? _0x4a42c6.toFixed(_0x5aed05) : Math.round(_0x4a42c6).toFixed(_0x5aed05),
    _0x24ed98 = Math.abs(_0x4a42c6).toFixed(_0x5aed05),
    _0x39e55e,
    _0xdd0192;
  if (_0x24ed98 >= 1000) {
    _0x39e55e = _0x24ed98.split(/\D/);
    _0xdd0192 = _0x39e55e[0].length % 3 || 3;
    _0x39e55e[0] =
      _0x17b12f.slice(0, _0xdd0192 + (_0x4a42c6 < 0)) +
      _0x39e55e[0].slice(_0xdd0192).replace(/(\d{3})/g, _0x13b3f3 + "$1");
    _0x17b12f = _0x39e55e.join(_0x23e31b);
  } else {
    _0x17b12f = _0x17b12f.replace(".", _0x23e31b);
  }
  return _0x17b12f;
}

function Formatar_Tempo(_0x1ecf5a) {
  var _0x4f61d7 = $(_0x1ecf5a),
    _0x5c8b6c = _0x4f61d7.val(),
    _0x13b68e = "",
    _0x50aef2 = 0;
  if (_0x5c8b6c.length == 1) _0x5c8b6c = "00:0" + _0x5c8b6c;
  else {
    if (_0x5c8b6c.length < 5)
      for (i = _0x5c8b6c.length; i < 5; i++) {
        _0x5c8b6c = "0" + _0x5c8b6c;
      }
  }
  if (_0x5c8b6c.length > 5) {
    var _0x113488 = "";
    for (i = _0x5c8b6c.length - 5; i < _0x5c8b6c.length; i++) {
      _0x113488 += _0x5c8b6c.charAt(i);
    }
    _0x5c8b6c = _0x113488;
  }
  for (i = 0; i < _0x5c8b6c.length; i++) {
    if (_0x13b68e.length > 4) continue;
    var _0x3e0349 = _0x5c8b6c.charAt(i);
    if (_0x3e0349.match(/[0-9]/gi)) {
      _0x50aef2++;
      if (_0x50aef2 == 3) {
        _0x13b68e += ":";
        _0x50aef2 = 0;
      }
      _0x13b68e += _0x3e0349;
    }
  }
  _0x4f61d7.val(_0x13b68e);
  return false;
}

function Formatar_Data(_0x567e9e, _0x2e0c33, _0x1eaea1, _0x110514, _0x11d7bc) {
  var _0x13db84 = "0123456789",
    _0xdb37f5 = "",
    _0x2c2547 = window.Event ? _0x1eaea1.which : _0x1eaea1.keyCode,
    _0x43a069 = 0,
    _0x3337ec = "";
  if (_0x2c2547 == 8 || _0x2c2547 == 0 || _0x2c2547 == 13) return true;
  _0x3337ec = _0x2e0c33.value;
  _0xdb37f5 = String.fromCharCode(_0x2c2547);
  if (_0x13db84.indexOf(_0xdb37f5) == -1) return false;
  _0x43a069 = _0x3337ec.length;
  if (_0x43a069 < 10) {
    if (_0x3337ec.length == 2) _0x3337ec = _0x3337ec.substring(0, 2) + _0x110514;
    if (_0x3337ec.length == 5) _0x3337ec = _0x3337ec.substring(0, 5) + _0x110514;
    _0x2e0c33.value = _0x3337ec;
  } else _0x2e0c33.value = _0x2e0c33.value.substring(0, _0x43a069 - 1);
}

function Formatar_Cnpj(_0xb7f376, _0x3c88c6, _0x1eb796, _0x3b1250) {
  var _0x1ed5c3 = _0x3c88c6.value,
    _0x16db4d = _0x1ed5c3.length,
    _0x1919d3 = "0123456789",
    _0x5a0c7c = "",
    _0xa70e05 = window.Event ? _0x1eb796.which : _0x1eb796.keyCode,
    _0x51638d = _0x1ed5c3;
  if (_0xa70e05 == 8 || _0xa70e05 == 0 || _0xa70e05 == 13) return true;
  _0x5a0c7c = String.fromCharCode(_0xa70e05);
  if (_0x1919d3.indexOf(_0x5a0c7c) == -1) return false;
  if (_0x16db4d == 2) _0x51638d = _0x1ed5c3.substr(0, 2) + ".";
  if (_0x16db4d == 6) _0x51638d = _0x1ed5c3.substr(0, 6) + ".";
  if (_0x16db4d == 10) _0x51638d = _0x1ed5c3.substr(0, 10) + "/";
  if (_0x16db4d == 15) _0x51638d = _0x1ed5c3.substr(0, 15) + "-";
  _0x3c88c6.value = _0x51638d;
}

function Formatar_Cpf(_0x41b827, _0x8bfa0a, _0x5852bf, _0x3db10c) {
  var _0x2c0826 = _0x8bfa0a.value,
    _0x48cde6 = _0x2c0826.length,
    _0x599966 = "0123456789",
    _0x2ea60d = "",
    _0x1e13b3 = window.Event ? _0x5852bf.which : _0x5852bf.keyCode,
    _0x11dbb6 = _0x2c0826;
  if (_0x1e13b3 == 8 || _0x1e13b3 == 0 || _0x1e13b3 == 13) return true;
  _0x2ea60d = String.fromCharCode(_0x1e13b3);
  if (_0x599966.indexOf(_0x2ea60d) == -1) return false;
  if (_0x48cde6 == 3) _0x11dbb6 = _0x2c0826.substr(0, 3) + ".";
  if (_0x48cde6 == 7) _0x11dbb6 = _0x2c0826.substr(0, 7) + ".";
  if (_0x48cde6 == 11) _0x11dbb6 = _0x2c0826.substr(0, 11) + "-";
  _0x8bfa0a.value = _0x11dbb6;
}

function shadeColor(_0xc12dfb, _0x2c87d4) {
  var _0x26bd94 = parseInt(_0xc12dfb.substring(1, 3), 16),
    _0x1b12a8 = parseInt(_0xc12dfb.substring(3, 5), 16),
    _0x469023 = parseInt(_0xc12dfb.substring(5, 7), 16);
  _0x26bd94 = parseInt((_0x26bd94 * (100 + _0x2c87d4)) / 100);
  _0x1b12a8 = parseInt((_0x1b12a8 * (100 + _0x2c87d4)) / 100);
  _0x469023 = parseInt((_0x469023 * (100 + _0x2c87d4)) / 100);
  _0x26bd94 = _0x26bd94 < 255 ? _0x26bd94 : 255;
  _0x1b12a8 = _0x1b12a8 < 255 ? _0x1b12a8 : 255;
  _0x469023 = _0x469023 < 255 ? _0x469023 : 255;
  var _0x21f2f8 =
      _0x26bd94.toString(16).length == 1 ? "0" + _0x26bd94.toString(16) : _0x26bd94.toString(16),
    _0x37a0b3 =
      _0x1b12a8.toString(16).length == 1 ? "0" + _0x1b12a8.toString(16) : _0x1b12a8.toString(16),
    _0x153920 =
      _0x469023.toString(16).length == 1 ? "0" + _0x469023.toString(16) : _0x469023.toString(16);
  return "#" + _0x21f2f8 + _0x37a0b3 + _0x153920;
}

function setCookie(_0x55a013, _0x449acc, _0x34539b, _0x44c30b) {
  var _0x44c30b = typeof _0x44c30b == "undefined" ? true : false,
    _0x4db6eb = new Date();
  _0x4db6eb.setTime(_0x4db6eb.getTime() + _0x34539b * 1000);
  if (_0x44c30b)
    var _0x450e0c =
      escape(_0x449acc) + (_0x34539b == null ? "" : "; expires=" + _0x4db6eb.toUTCString());
  else var _0x450e0c = escape(_0x449acc);
  document.cookie = _0x55a013 + "=" + _0x450e0c + "; path=/";
}

function getCookie(_0x2bcacd) {
  var _0x49f59c,
    _0x5796eb,
    _0x47f6d6,
    _0x5ac383 = document.cookie.split(";");
  for (_0x49f59c = 0; _0x49f59c < _0x5ac383.length; _0x49f59c++) {
    _0x5796eb = _0x5ac383[_0x49f59c].substr(0, _0x5ac383[_0x49f59c].indexOf("="));
    _0x47f6d6 = _0x5ac383[_0x49f59c].substr(_0x5ac383[_0x49f59c].indexOf("=") + 1);
    _0x5796eb = _0x5796eb.replace(/^\s+|\s+$/g, "");
    if (_0x5796eb == _0x2bcacd) return unescape(_0x47f6d6);
  }
}

function trim(_0x21b417, _0x1a18f0) {
  var _0x1cf284,
    _0x55d18f = 0,
    _0x100d25 = 0;
  _0x21b417 += "";
  if (!_0x1a18f0) {
    _0x1cf284 =
      " \n\r\t\f\xA0\u2000\u2001\u2002\u2003\u2004\u2005\u2006\u2007\u2008\u2009\u200A​\u2028\u2029\u3000";
  } else {
    _0x1a18f0 += "";
    _0x1cf284 = _0x1a18f0.replace(/([\[\]\(\)\.\?\/\*\{\}\+\$\^\:])/g, "$1");
  }
  _0x55d18f = _0x21b417.length;
  for (_0x100d25 = 0; _0x100d25 < _0x55d18f; _0x100d25++) {
    if (_0x1cf284.indexOf(_0x21b417.charAt(_0x100d25)) === -1) {
      _0x21b417 = _0x21b417.substring(_0x100d25);
      break;
    }
  }
  _0x55d18f = _0x21b417.length;
  for (_0x100d25 = _0x55d18f - 1; _0x100d25 >= 0; _0x100d25--) {
    if (_0x1cf284.indexOf(_0x21b417.charAt(_0x100d25)) === -1) {
      _0x21b417 = _0x21b417.substring(0, _0x100d25 + 1);
      break;
    }
  }
  return _0x1cf284.indexOf(_0x21b417.charAt(0)) === -1 ? _0x21b417 : "";
}

function strpos(_0x21ebc7, _0x166d79, _0x5189c6) {
  var _0x3867be = (_0x21ebc7 + "").indexOf(_0x166d79, _0x5189c6 || 0);
  return _0x3867be === -1 ? false : _0x3867be;
}

function Corrige_Numero(_0x331a9a) {
  _0x331a9a = _0x331a9a.replace(",", "");
  _0x331a9a = _0x331a9a.replace(".", ",");
  return _0x331a9a;
}

function Corrige_Numero_Inverte(_0x22e07b) {
  _0x22e07b = _0x22e07b.replace(".", "");
  _0x22e07b = _0x22e07b.replace(",", ".");
  return _0x22e07b;
}

function strPad(_0x53b604, _0x12313c, _0x3f4740) {
  _0x3f4740 = _0x3f4740 || "0";
  _0x53b604 = _0x53b604 + "";
  return _0x53b604.length >= _0x12313c
    ? _0x53b604
    : new Array(_0x12313c - _0x53b604.length + 1).join(_0x3f4740) + _0x53b604;
}

async function copyToClipboard(_0x3efa4e) {
  const _0x3a7dea = $("<textarea>");
  $("body").append(_0x3a7dea);
  _0x3a7dea.val(_0x3efa4e).select();
  try {
    const _0x2c92eb = document.execCommand("copy");
    return _0x2c92eb;
  } catch (_0x54d987) {
    console.error("execCommand error:", _0x54d987);
    return false;
  } finally {
    _0x3a7dea.remove();
  }
}

// --- src/sistema/menu.ts
// O menu do topo do Hardness.

function menuId(_0x3e2e18) {
  if (!isset(menuUniques[_0x3e2e18])) {
    menuUniques[_0x3e2e18] = unique();
  }
  return menuUniques[_0x3e2e18];
}

function carregaMenu() {
  $(".menuvertical a").bind("mouseover", function (_0x3b0492) {
    var _0x15fff7 = $("#topoMenu #barra li a.hover");
    if (!(_0x3b0492.originalEvent instanceof MouseEvent)) {
      if (_0x15fff7.size() != 0) {
        _0x3b0492.stopPropagation();
        _0x3b0492.preventDefault();
        return true;
      }
      clearTimeout(menuKeyboardTimeout);
      menuKeyboardTimeout = setTimeout(function () {
        menuKeyboardTimeout = false;
      }, 5000);
    }
    var _0x382660 = $(this);
    menuOut = false;
    if (_0x382660.parent().hasClass("menuvertical")) {
      if ($("ul.menu:visible").size() > 0) {
        $("#fixMenu").remove();
        $("ul.menu").hide();
        $(".menuvertical a").removeClass("ahover");
      }
      if (!_0x382660.hasClass("hover")) {
        $("#topoMenu #barra li a.hover").removeClass("hover");
        _0x382660.addClass("hover");
        _0x382660.addClass("ahover");
      }
      _0x382660.parent().find("ul").show();
      if ($("#fixMenu").size() == 0) {
        $("<div>")
          .attr("id", "fixMenu")
          .width(_0x382660.parent().find("a").outerWidth() - 1)
          .height(3)
          .css({
            position: "absolute",
            "z-index": "9001",
            "margin-left": "0",
            "margin-top": "25px",
          })
          .prependTo(_0x382660.parent());
      }
    } else if (_0x382660.parent().hasClass("submenu")) {
      if (!_0x382660.hasClass("hover")) {
        $("#topoMenu #barra li a.hover").removeClass("hover");
        _0x382660.addClass("hover");
      }
    }
  });
  $(".menuvertical a").bind("mouseout", function (_0x5e4b62) {
    if (_0x5e4b62.originalEvent instanceof MouseEvent && menuKeyboardTimeout) {
      _0x5e4b62.stopPropagation();
      _0x5e4b62.preventDefault();
      return true;
    }
    $("#topoMenu #barra li a.hover").removeClass("hover");
    menuOut = true;
    var _0x409991 = this;
    setTimeout(function () {
      if (menuOut) {
        $(_0x409991).closest(".menuvertical").find("ul").hide();
        $(_0x409991).closest(".menuvertical").find("a").removeClass("ahover");
        $("#fixMenu").remove();
      }
    }, 50);
  });
  $(".menuvertical a").bind("click", function () {});
}

function carregaMenuMobile() {
  $("#barra").bind("scroll", function (_0x37fca6) {
    $(".menuvertical .menu").hide();
    $(".ahover, .hover").removeClass("ahover hover").addClass("no-hover");
  });
  $(".menuvertical a").bind("click mouseover", function (_0x341097) {
    var _0xb03df = $(this);
    menuOut = false;
    if (_0xb03df.parent().hasClass("menuvertical")) {
      if ($("ul.menu:visible").size() > 0) {
        $("ul.menu").hide();
        $(".menuvertical a").removeClass("ahover hover");
      }
      if (!_0xb03df.hasClass("hover")) {
        $("#topoMenu #barra li a.hover").removeClass("hover");
        _0xb03df.addClass("hover");
        _0xb03df.addClass("ahover");
      }
      var _0x8c1827 = _0xb03df.parent().find("ul");
      _0x8c1827
        .css({
          top: _0xb03df.offset().top + _0xb03df.outerHeight() - getExtraVerticalSpace(_0xb03df) / 2,
          left: _0xb03df.offset().left + "px",
        })
        .show();
    } else if (_0xb03df.parent().hasClass("submenu")) {
      if (!_0xb03df.hasClass("hover")) {
        $("#topoMenu #barra li a.hover").removeClass("hover");
        _0xb03df.addClass("hover");
      }
    }
  });
  $(".menuvertical a").bind("mouseout", function (_0x213bdb) {
    if (_0x213bdb.originalEvent instanceof MouseEvent && menuKeyboardTimeout) {
      _0x213bdb.stopPropagation();
      _0x213bdb.preventDefault();
      return true;
    }
    $("#topoMenu #barra li a.hover").removeClass("hover");
    menuOut = true;
    var _0x1d1820 = this;
    setTimeout(function () {
      if (menuOut) {
        $(_0x1d1820).closest(".menuvertical").find("ul").hide();
        $(_0x1d1820).closest(".menuvertical").find("a").removeClass("ahover");
      }
    }, 50);
  });
}

function abrirMenuPorNome(_0x4d59dd) {
  return function (_0x61124) {
    if (_0x61124.code == "F5") return;
    var _0x1297b9 = $("#topoMenu #barra li a.hover");
    if (_0x1297b9.size() != 0) {
      _0x1297b9.trigger("mouseout");
    }
    $('#topoMenu #barra .menuvertical a:contains("' + _0x4d59dd + '")').trigger("mouseover");
  };
}

// --- src/sistema/notificacoes.ts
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

// --- src/sistema/aparencia.ts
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
function alterarTamanhoFonte(tamanho                 ) {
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

// --- src/sistema/acesso.ts
// Troca da empresa e do usuário em uso.

// index.tpl chama as duas com o select da empresa e o do usuário: onchange com this.
function changeEmpresaAtual(select                   ) {
  $.ajax({
    url: "/empresa/" + $(select).val() + "/",
    dataType: "html",
    type: "post",
    success: function (_0xbc12e9) {
      g.empresaAtual = $(select).val();
      var _0x5f0a62 = $(".ui-dialog-content:first").data("janelaPermissao");
      if (typeof _0x5f0a62 != "undefined") {
        $.getJSON(
          "/sistema/funcoes/util/verificaPermissao/?ajax=true&permissao=" +
            _0x5f0a62 +
            "&callback=?",
          function (_0x25c8ee) {
            if (_0x25c8ee == 0) {
              window.location = "/erp";
            }
          },
        );
      }
      _0xbc12e9 = _0xbc12e9.split("</head>");
      _0xbc12e9 = _0xbc12e9[1];
      var _0x778e01 = $(_0xbc12e9),
        _0xa545aa = $("<div></div>").html(_0xbc12e9);
      $(".main:first").html(_0xa545aa.find(".main").html());
      _0x778e01.each(function () {
        var _0x4a5861 = $(this).html();
        if (
          typeof _0x4a5861 == "string" &&
          _0x4a5861.match(/typeof jQuery/) &&
          _0x4a5861.match(/esconderUsuario/)
        ) {
          eval(_0x4a5861);
        }
      });
      carregaMenu();
      $(".ui-dialog-titlebar-close .ui-icon-closethick").trigger("click");
      document.title = g.nomeEmpresaAbreviado;
      divRefresh($(".content:first").attr("id"));
      $("#messageAlert .alerts").html(0);
      $(".msgalert").remove();
      acoesNotificacoes();
      setTimeout(function () {
        $.each(funcoesMensagens, function (_0x3bdd2e, _0x19c98d) {
          _0x19c98d();
        });
      }, 500);
    },
  });
}

function changeUsuarioAtual(select                   ) {
  $.ajax({
    url: "/usuario/" + $(select).val() + "/",
    dataType: "html",
    type: "post",
    success: function (_0x532157) {
      var _0x3932b7 = $(".ui-dialog-content:first").data("janelaPermissao");
      if (typeof _0x3932b7 != "undefined") {
        $.getJSON(
          "/sistema/funcoes/util/verificaPermissao/?ajax=true&permissao=" +
            _0x3932b7 +
            "&callback=?",
          function (_0x4c7e4f) {
            if (_0x4c7e4f == 0) {
              window.location = "/erp";
            }
          },
        );
      }
      _0x532157 = _0x532157.split("</head>");
      _0x532157 = _0x532157[1];
      var _0xc08fcf = $(_0x532157),
        _0x5e09ae = $("<div></div>").html(_0x532157);
      $(".main:first").html(_0x5e09ae.find(".main").html());
      _0xc08fcf.each(function () {
        var _0x1304bd = $(this).html();
        if (
          typeof _0x1304bd == "string" &&
          _0x1304bd.match(/typeof jQuery/) &&
          _0x1304bd.match(/esconderUsuario/)
        ) {
          eval(_0x1304bd);
        }
      });
      carregaMenu();
      $('.messages [id*="empresa-"]').remove();
      $(".ui-dialog-titlebar-close .ui-icon-closethick").trigger("click");
      divRefresh($(".content:first").attr("id"));
      $("#messageAlert .alerts").html(0);
      $(".msgalert").remove();
      acoesNotificacoes();
      setTimeout(function () {
        $.each(funcoesMensagens, function (_0x29045b, _0x219b3f) {
          _0x219b3f();
        });
      }, 500);
    },
  });
}

// --- src/sistema/teclado.ts
// Teclado e foco.

/** O evento que o atalho entrega ao eventosTeclado. Só isto é usado dele. */
                                                                                           

// tecla é o nome que a partida dá ao atalho: "Up", "Down", "Enter", "Esc", "Tab",
// "Shift_Tab"… interna só chega true nas chamadas que o eventosTeclado faz a si mesmo.
function eventosTeclado(tecla        , evento               , interna          ) {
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

// --- src/sistema/etapas.ts
// Processamento em etapas, com barra de progresso.

function processaEtapas(
  _0x424034,
  _0x2a823b,
  _0x38d0a0,
  _0x168290,
  _0x310564,
  _0x572f9a,
  _0x5372e6,
  _0x5c619c,
  _0x344de9,
  _0xbddfe7,
) {
  var _0x4d5971 = _0x38d0a0.split(";"),
    _0x3f5bd3 = _0x310564 + 1,
    _0x5db7d5 = _0x4d5971[_0x310564].split("|"),
    _0x150f27 = _0x344de9 === true;
  if (_0x4d5971.length > _0x310564) {
    if (_0x310564 == 0) {
      var _0x280d16 = function () {
        idProgressBar = dialogAlert(
          _0x424034,
          "<span id='progressBar'><br />Processando: processo: " +
            _0x3f5bd3 +
            "/" +
            _0x4d5971.length +
            " = 0%</span><img src='/hardness3/static/img/loading.gif' style='width: 24px; height: 24px; margin: 6px; float: left;' />",
        );
        if (_0x5db7d5[1] == "false") {
          processaEtapasProgressBar(_0x424034, _0x3f5bd3, _0x4d5971.length, 0, 0);
          processaEtapaUnica(
            idProgressBar,
            _0x424034,
            _0x2a823b,
            _0x5db7d5[0],
            _0x168290,
            _0x310564,
            _0x38d0a0,
            _0x572f9a,
            _0x5372e6,
            _0x5c619c,
            _0x150f27,
            _0xbddfe7,
          );
        } else {
          processaEtapasLoop(
            idProgressBar,
            1,
            _0x424034,
            _0x2a823b,
            _0x4d5971[_0x310564],
            _0x168290,
            _0x310564,
            _0x38d0a0,
            _0x572f9a,
            _0x5372e6,
            _0x5c619c,
            _0x150f27,
            _0xbddfe7,
          );
        }
      };
      if (_0x150f27) _0x280d16();
      else {
        var _0xfec17a = {
          Sim: function () {
            $(this).dialog("destroy").remove();
            _0x280d16();
          },
          Não: function () {
            $(this).dialog("destroy").remove();
          },
        };
        $(this).dialog("destroy").remove();
        dialogConfirm(_0x424034, "Deseja iniciar o processo " + _0x424034, _0xfec17a);
      }
    } else if (_0x5db7d5[1] == "false") {
      _0x310564 += 1;
      processaEtapasProgressBar(_0x424034, _0x3f5bd3, _0x4d5971.length, 0, 0);
      processaEtapaUnica(
        idProgressBar,
        _0x424034,
        _0x2a823b,
        _0x5db7d5[0],
        _0x168290,
        _0x310564,
        _0x38d0a0,
        _0x572f9a,
        _0x5372e6,
        _0x5c619c,
        _0x150f27,
        _0xbddfe7,
      );
    } else {
      processaEtapasLoop(
        idProgressBar,
        1,
        _0x424034,
        _0x2a823b,
        _0x4d5971[_0x310564],
        _0x168290,
        _0x310564,
        _0x38d0a0,
        _0x572f9a,
        _0x5372e6,
        _0x5c619c,
        _0x150f27,
        _0xbddfe7,
      );
    }
  }
}

function processaEtapasLoop(
  _0x2bd0ba,
  _0x27872c,
  _0x144ff5,
  _0x5115bb,
  _0x4ca31f,
  _0x5f0687,
  _0xfc7f65,
  _0x41acda,
  _0x25ad87,
  _0x1b1277,
  _0x45bebd,
  _0x5c3059,
  _0x31001c,
) {
  var _0x508aed = _0x41acda.split(";"),
    _0xfd04fe = _0xfc7f65 + 1;
  $.getJSON(
    "/sistema/outros/grid_func-ajax/ajaxEtapas/?ajax=true&inicio=" +
      _0x27872c +
      "&classe=" +
      _0x5115bb +
      "&metodo=" +
      encodeURIComponent(_0x4ca31f) +
      "&lote=" +
      encodeURIComponent(_0x31001c || 1) +
      "&sql=" +
      encodeURIComponent(_0x5f0687) +
      "&callback=?",
    function (_0x1b02df) {
      if (_0x1b02df.code) {
        if (_0x1b02df.concluido == 0) {
          processaEtapasProgressBar(
            _0x144ff5,
            _0xfd04fe,
            _0x508aed.length,
            _0x1b02df.percentual,
            _0x1b02df.ok,
          );
          processaEtapasLoop(
            _0x2bd0ba,
            0,
            _0x144ff5,
            _0x5115bb,
            _0x4ca31f,
            _0x5f0687,
            _0xfc7f65,
            _0x41acda,
            _0x25ad87,
            _0x1b1277,
            _0x45bebd,
            _0x5c3059,
            _0x31001c,
          );
        } else {
          _0xfc7f65 += 1;
          if (_0x508aed.length <= _0xfc7f65) {
            $("#dc-" + _0x2bd0ba)
              .dialog("destroy")
              .remove();
            processaEtapasProgressBar(
              _0x144ff5,
              _0xfd04fe,
              _0x508aed.length,
              _0x1b02df.percentual,
              _0x1b02df.ok,
              true,
            );
            divRefresh(_0x25ad87);
            if (typeof _0x1b1277 === "function") {
              _0x1b1277(_0x1b02df);
            }
          } else {
            processaEtapas(
              _0x144ff5,
              _0x5115bb,
              _0x41acda,
              _0x5f0687,
              _0xfc7f65,
              _0x25ad87,
              _0x1b1277,
              _0x45bebd,
              _0x5c3059,
              _0x31001c,
            );
          }
        }
      } else {
        $("#dc-" + _0x2bd0ba)
          .dialog("destroy")
          .remove();
        dialogConfirm(_0x144ff5, _0x1b02df.erros);
        if (typeof _0x45bebd === "function") {
          _0x45bebd(_0x1b02df);
        }
      }
    },
  );
}

function processaEtapaUnica(
  _0xb05eac,
  _0x571159,
  _0x1dc8df,
  _0x2ac426,
  _0x309890,
  _0x3d17e5,
  _0x3e1a9e,
  _0x24c89e,
  _0x367a4c,
  _0x523bf5,
  _0x1de1f7,
  _0xcd69c5,
) {
  var _0x3e1464 = _0x3e1a9e.split(";");
  console.log("aMetodos.length " + _0x3e1464.length);
  $.getJSON(
    "/sistema/outros/grid_func-ajax/ajaxEtapaUnica/?ajax=true&classe=" +
      _0x1dc8df +
      "&metodo=" +
      encodeURIComponent(_0x2ac426) +
      "&sql=" +
      encodeURIComponent(_0x309890) +
      "&callback=?",
    function (_0x535ada) {
      if (_0x535ada.code) {
        _0x3d17e5 += 1;
        if (_0x3e1464.length <= _0x3d17e5) {
          $("#dc-" + _0xb05eac)
            .dialog("destroy")
            .remove();
          console.log("terminou");
          processaEtapasProgressBar(_0x571159, _0x3d17e5, _0x3e1464.length, 100, 0, true);
          divRefresh(_0x24c89e);
          if (typeof _0x367a4c === "function") {
            _0x367a4c(_0x535ada);
          }
        } else {
          processaEtapas(
            _0x571159,
            _0x1dc8df,
            _0x3e1a9e,
            _0x309890,
            _0x3d17e5,
            _0x24c89e,
            _0x367a4c,
            _0x523bf5,
            _0x1de1f7,
            _0xcd69c5,
          );
        }
      } else {
        $("#dc-" + _0xb05eac)
          .dialog("destroy")
          .remove();
        dialogConfirm(_0x571159, _0x535ada.erros);
        if (typeof _0x523bf5 === "function") {
          _0x523bf5(_0x535ada);
        }
      }
    },
  );
}

function processaEtapasAsync(
  _0x4efb46,
  _0x844839,
  _0x44873c,
  _0x44e0d1,
  _0x364d45,
  _0x58aeea,
  _0x6748fc,
  _0x3ffffa,
) {
  return new Promise(function (_0x3cd7dc, _0x4573b9) {
    processaEtapas(
      _0x4efb46,
      _0x844839,
      _0x44873c,
      _0x44e0d1,
      _0x364d45 || 0,
      _0x58aeea,
      function (_0x10c3e0) {
        _0x3cd7dc(_0x10c3e0 || true);
      },
      function (_0x1fd06c) {
        _0x4573b9(_0x1fd06c || new Error("Erro ao processar etapas"));
      },
      _0x6748fc === true,
      _0x3ffffa,
    );
  });
}

function processaEtapasProgressBar(
  _0x4f2eef,
  _0x849d44,
  _0x1e00f5,
  _0x549d28,
  _0x3e095a,
  _0x45966e,
) {
  if (_0x45966e === true) {
    if (_0x3e095a > 0) {
      dialogConfirm(
        _0x4f2eef,
        "<br />Processado: " + _0x3e095a + " registro(s) = " + _0x549d28 + "% concluído",
      );
    } else {
      dialogConfirm(_0x4f2eef, "<br />Processado: " + _0x549d28 + "% concluído");
    }
  } else {
    $("#progressBar").html(
      "<br />Processo " +
        _0x849d44 +
        "/" +
        _0x1e00f5 +
        ": " +
        _0x3e095a +
        " registro(s)  = " +
        _0x549d28 +
        "% concluído",
    );
  }
}

function processarEtapasGrid(
  _0x51a1b0,
  _0x47a8e9,
  _0x567d6c,
  _0x58cd3b,
  _0x5c7cb2,
  _0x37502b,
  _0x58a57e,
  _0x3b3633,
  _0x4d7676,
  _0x47e06d,
  _0x1c66a1,
) {
  if (_0x47a8e9 == 0) {
    alert("Nenhum registro selecionado no grid.");
    return;
  }
  var _0x4ad59b = " Total " + _0x47a8e9 + " " + (_0x47a8e9 == 1 ? "registro" : "registros") + ".",
    _0x2101cb = _0x1c66a1 ? _0x1c66a1 + _0x4ad59b : "Deseja iniciar o processamento?" + _0x4ad59b,
    _0xcf38b7 = {
      Sim: function () {
        $(this).dialog("destroy").remove();
        idProgressBar = dialogAlert(
          _0x51a1b0,
          "<div id='progressBar' style='margin: 40px 10px; display: flex'><div><img src='/hardness3/static/img/loading.gif' style='width: 24px; height: 24px; margin: 6px; float: left;' /></div><div style='margin-left: 10px; line-height: 32px;'>Processando registros: <span id='" +
            _0x567d6c +
            "'>" +
            1 +
            "/" +
            _0x47a8e9 +
            " = 0%</span></div></div>",
        );
        processaEtapasLoopGrid(
          idProgressBar,
          0,
          _0x51a1b0,
          _0x47a8e9,
          _0x567d6c,
          _0x58cd3b,
          _0x5c7cb2,
          _0x37502b,
          _0x58a57e,
          _0x3b3633,
          _0x4d7676,
          _0x47e06d,
        );
      },
      Não: function () {
        $(this).dialog("destroy").remove();
      },
    };
  $(this).dialog("destroy").remove();
  dialogConfirm(_0x51a1b0, _0x2101cb, _0xcf38b7);
}

function processaEtapasLoopGrid(
  _0x3daa29,
  _0x40bbab,
  _0x1c0636,
  _0x2a1c5a,
  _0x233ea8,
  _0x4630ff,
  _0x292d05,
  _0x306880,
  _0x4f5c1e,
  _0x8fc35d,
  _0x4fa196,
  _0x3c374e,
) {
  const _0x314862 = _0x306880 ? $("#" + _0x306880).data() : [];
  if (typeof _0x314862.divId == "undefined") {
    _0x314862.divId = _0x314862.janelaId;
    _0x314862.divIdChain = "";
    _0x314862.divIdRoot = _0x314862.janelaIdRoot;
    _0x314862.divIdParent = _0x314862.janelaIdParent;
    _0x314862.divIdParentChain = _0x314862.janelaIdParentChain;
  }
  $.ajax({
    url: "/sistema/outros/grid_func-ajax/ajaxEtapasGrid/",
    dataType: "jsonp",
    data:
      "ajax=true&registro=" +
      _0x40bbab +
      "&gridId=" +
      _0x4630ff +
      "&id=" +
      _0x292d05 +
      "&cacheDados=" +
      encodeURIComponent(_0x233ea8) +
      "&lote=" +
      _0x4f5c1e +
      "&camposForm=" +
      encodeURIComponent(_0x8fc35d) +
      ("&divId=" +
        _0x314862.divId +
        "&divIdChain=" +
        _0x314862.divIdChain +
        "&divIdRoot=" +
        _0x314862.divIdRoot +
        "&divIdParent=" +
        _0x314862.divIdParent +
        "&divIdParentChain=" +
        _0x314862.divIdParentChain +
        "&uniqId=") +
      _0x3c374e +
      _0x4fa196 +
      "&callback=?",
    type: "post",
    success: function (_0x4cb244) {
      if (_0x4f5c1e == "js")
        $("#" + _0x306880).append(
          '<div class="divHidden"><script type="text/javascript"> if (typeof jQuery != \'undefined\') { ' +
            _0x4cb244 +
            " } </script></div>",
        );
      else if (_0x4cb244.code) {
        if (!_0x4cb244.concluido) {
          $("#" + _0x233ea8).html(
            _0x40bbab +
              (_0x4f5c1e > 0 ? _0x4f5c1e : 1) +
              "/" +
              _0x2a1c5a +
              " = " +
              Math.round((_0x40bbab / _0x2a1c5a) * 100) +
              "%",
          );
          _0x40bbab = _0x40bbab + _0x4f5c1e;
          processaEtapasLoopGrid(
            _0x3daa29,
            _0x40bbab,
            _0x1c0636,
            _0x2a1c5a,
            _0x233ea8,
            _0x4630ff,
            _0x292d05,
            _0x306880,
            _0x4f5c1e,
            _0x8fc35d,
            _0x4fa196,
            _0x3c374e,
          );
        } else {
          $("#dc-" + _0x3daa29)
            .dialog("destroy")
            .remove();
          if (typeof _0x4cb244.data === "undefined") {
            _0x4cb244.data = "Finalizado";
          }
          dialogConfirm(_0x1c0636, _0x4cb244.data);
          if (_0x306880) {
            divRefresh(_0x306880, true);
          }
          if (typeof _0x4cb244.janela != "undefined") {
            abrirJanela(
              "",
              divIdRootAberto(),
              divIdRootAberto(),
              unique(),
              "",
              _0x1c0636,
              _0x4cb244.janela,
              _0x4cb244.janelaParametros,
              [1000, 610],
            );
          }
        }
      } else {
        $("#dc-" + _0x3daa29)
          .dialog("destroy")
          .remove();
        dialogConfirm(
          _0x1c0636,
          '<span style="color:red">Ocorreu um erro:</span>&nbsp;' + _0x4cb244.data,
        );
      }
    },
  });
}

// --- src/sistema/impressao.ts
// Etiquetas, applets de impressão e QR code.

function impressaoEtiquetas(
  _0x5db4d6,
  _0x144de9,
  _0x111b9d,
  _0x242a99,
  _0x4759f1,
  _0x3e8d23,
  _0x1b12c1,
) {
  _0x1b12c1 = typeof _0x1b12c1 == "undefined" ? "" : _0x1b12c1;
  if ($(_0x5db4d6).closest(".popover-content").size() > 0)
    var _0xb5c0bc = "popover",
      _0x233fb8 = $(_0x5db4d6).closest(".popover-content");
  else {
    var _0xb5c0bc = "dialog",
      _0x233fb8 = $(_0x5db4d6).closest(".dialogConfirm");
    _0x233fb8.css({
      padding: "20px",
      "min-height": "0",
    });
  }
  if (typeof _0x3e8d23 == "undefined" || !_0x3e8d23) {
    var _0xde2dbb = $("#appletImpressaoPreCarregado")
      .contents()
      .find("applet")[0]
      .listarImpressoras();
    if (_0xde2dbb == "") {
      _0x233fb8.html("Não existe nenhuma impressora configurada no seu sistema.");
      if (_0x233fb8 == "popover") {
        setTimeout(function () {
          _0x233fb8.closest(".popover").find(".ui-icon-closethick").trigger("click");
        }, 1000);
      }
    } else {
      var _0xae49f4 = getCookie(_0x144de9 + _0x242a99);
      _0xde2dbb = _0xde2dbb.split("\n");
      var _0x369a41 = '<select id="selecionarImpressora">';
      $.each(_0xde2dbb, function (_0x31fa7a, _0x2c13c5) {
        _0x369a41 +=
          '<option value="' +
          _0x2c13c5 +
          '" ' +
          (_0x2c13c5 == _0xae49f4 ? " selected" : "") +
          ">" +
          _0x2c13c5 +
          "</option>";
      });
      _0x369a41 += "</select>";
      _0x369a41 +=
        "&nbsp;&nbsp;<button onclick=\"impressaoEtiquetas(this, '" +
        _0x144de9 +
        "', '" +
        _0x111b9d +
        "', '" +
        _0x242a99 +
        "', '" +
        _0x4759f1 +
        "', $('#selecionarImpressora').val(), '" +
        _0x1b12c1 +
        "'); return false;\";>Imprimir</button>";
      $(_0x5db4d6).parent().css("display", "none");
      $("<div></div>").html(_0x369a41).appendTo(_0x233fb8);
      $("#selecionarImpressora").focus();
      return false;
    }
  } else {
    setCookie(_0x144de9 + _0x242a99, _0x3e8d23, 0, true);
    $.ajax({
      url: _0x144de9,
      dataType: "html",
      data:
        "ajax=true&acaoId=" +
        encodeURIComponent(_0x111b9d) +
        "&imprimir=" +
        encodeURIComponent(_0x242a99) +
        "&quantidade=" +
        encodeURIComponent(_0x4759f1) +
        "&impressora=" +
        encodeURIComponent(_0x3e8d23) +
        _0x1b12c1,
      type: "post",
      success: function (_0x546ecf) {
        var _0x1dbd81 = $("#appletImpressaoPreCarregado")
          .contents()
          .find("applet")[0]
          .imprimir(_0x3e8d23, _0x546ecf.replace("\n", ""));
        _0x1dbd81 = _0x1dbd81.replace("\n", "<br/>");
        _0x233fb8.html(_0x1dbd81);
        setTimeout(
          function () {
            _0x233fb8.closest(".popover").find(".ui-icon-closethick").trigger("click");
          },
          _0x1dbd81.match(/conclu.da/g) ? 1500 : 5000,
        );
      },
    });
  }
}

function impressaoPreCarregarApplet() {
  if ($("#appletImpressaoPreCarregado").size() == 0) {
    $("<iframe></iframe>")
      .attr("id", "appletImpressaoPreCarregado")
      .css({
        width: "0",
        height: "0",
        position: "fixed",
        top: "-1000px",
        right: "-1000px",
      })
      .attr("src", "/hardness3/static/java/ImpByApplet.html")
      .appendTo("body");
  } else {
    alert("não carregar");
  }
}

function mp2032PreCarregarApplet() {
  if ($("#appletmp2032PreCarregado").size() == 0) {
    $("<iframe></iframe>")
      .attr("id", "appletmp2032PreCarregado")
      .css({
        width: "0",
        height: "0",
        position: "fixed",
        top: "-1000px",
        right: "-1000px",
      })
      .attr("src", "/hardness3/static/java/mp2032/Mp2032.html")
      .appendTo("body");
  }
}

function qrCode(_0x464a35, _0xf63a4c, _0x1ef4d3, _0x2ca6b8, _0x305565) {
  console.log("qrCode chamado:", {
    string: _0x464a35,
    novaJanela: _0xf63a4c,
    name: _0x1ef4d3,
    format: _0x2ca6b8,
    size: _0x305565,
  });
  _0xf63a4c = typeof _0xf63a4c === "undefined" ? 0 : _0xf63a4c;
  _0x2ca6b8 = (_0x2ca6b8 || "svg").toString().toLowerCase();
  _0x305565 = _0x305565 || 300;
  _0x1ef4d3 = _0x1ef4d3 || "qrcode";
  $.ajax({
    url: "/sistema/personalizacao/outro/e1173362bd6c65f0ac19d23997612331/",
    dataType: "jsonp",
    data: {
      ajax: true,
      string: _0x464a35,
      name: _0x1ef4d3,
      format: _0x2ca6b8,
      size: _0x305565,
      novaJanela: _0xf63a4c,
    },
    success: function (_0x4912d1) {
      console.log("retorno jsonp:", _0x4912d1);
      if (!_0x4912d1.code) {
        gGeraAlertMsg("Erro!", _0x4912d1.data);
        return;
      }
      var _0x3032bb = _0x4912d1.data;
      if (/^https?:\/\//i.test(_0x3032bb)) _0x3032bb = _0x3032bb.replace("/erp/", "/hardness3/");
      else {
        if (_0x3032bb[0] !== "/") {
          _0x3032bb = "/" + _0x3032bb;
        }
        if (_0x3032bb.indexOf("/erp/") === 0) _0x3032bb = _0x3032bb.replace("/erp/", "/hardness3/");
        else if (!_0x3032bb.startsWith("/hardness3/")) {
          _0x3032bb = "/hardness3" + _0x3032bb;
        }
      }
      var _0x58ff9a =
        _0x4912d1.novaJanela === true || _0x4912d1.novaJanela === 1 || _0x4912d1.novaJanela === "1";
      if (_0x58ff9a) {
        abrirJanela(
          false,
          divIdRootAberto(),
          "",
          unique(),
          "",
          "QR Code",
          _0x3032bb,
          "",
          [_0x305565 + 10, _0x305565 + 40],
          false,
          "center",
        );
        return;
      }
      fetch(_0x3032bb, {
        credentials: "include",
      })
        .then(async function (_0x81458e) {
          if (!_0x81458e.ok) throw new Error("HTTP " + _0x81458e.status);
          var _0x11d008 = await _0x81458e.blob(),
            _0x3deeb0 = URL.createObjectURL(_0x11d008),
            _0x59786c = document.createElement("a"),
            _0x27425b = _0x3032bb.split("/").pop() || "qrcode." + _0x2ca6b8;
          _0x59786c.href = _0x3deeb0;
          _0x59786c.download = _0x27425b;
          document.body.appendChild(_0x59786c);
          _0x59786c.click();
          _0x59786c.remove();
          URL.revokeObjectURL(_0x3deeb0);
        })
        ["catch"](function (_0x2f9b82) {
          console.error("Falha ao baixar:", _0x2f9b82);
          gGeraAlertMsg("Erro!", "Não foi possível baixar o arquivo.");
        });
    },
    error: function (_0x499515, _0x3a2f26, _0x13f385) {
      console.error("AJAX error:", _0x3a2f26, _0x13f385, _0x499515 && _0x499515.responseText);
    },
  });
}

// --- src/sistema/ajuda.ts
// Ajuda da tela.

function wikiAjuda(_0xa8c4d0, _0x55cae1, _0x278507, _0x436f0d, _0x40704c) {
  $(".colunaAcoes").remove();
  $(".list-options-form").remove();
  $elem = $("#" + _0xa8c4d0);
  $janela = $elem.closest(".ui-dialog-content");
  titulo = $elem.data("titleTab");
  if (!titulo) {
    titulo = $elem.closest(".ui-tabs-panel").data("titleTab");
  }
  if (!titulo) {
    titulo = "?";
  }
  var _0x1934bb =
    "&janelaTipo=JANELA" +
    "&janelaHref=" +
    encodeURIComponent($janela.data("janelaHref")) +
    "&janelaTitulo=" +
    encodeURIComponent($janela.data("janelaTituloWin"));
  if (_0x55cae1) {
    _0x1934bb +=
      "&itemTipo=" +
      encodeURIComponent(_0x55cae1) +
      "&itemHref=" +
      encodeURIComponent($elem.data("href")) +
      "&itemTitulo=" +
      encodeURIComponent(titulo);
  }
  if (_0x278507) {
    _0x1934bb +=
      "&subitemTipo=" +
      encodeURIComponent(_0x278507) +
      "&subitemHref=" +
      encodeURIComponent(_0x436f0d) +
      "&subitemTitulo=" +
      encodeURIComponent(_0x40704c);
  }
  const _0xf0f5f = $elem.data("divIdRoot") ? $elem.data("divIdRoot") : divIdRootAberto();
  abrirJanela(
    false,
    _0xf0f5f,
    _0xa8c4d0,
    unique(),
    "",
    "Ajuda",
    "/etc/etc019/outro/etc019OutroAjuda/",
    _0x1934bb,
  );
}
