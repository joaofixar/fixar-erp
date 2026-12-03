// @ts-nocheck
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
