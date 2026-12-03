// @ts-nocheck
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
