// @ts-nocheck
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
