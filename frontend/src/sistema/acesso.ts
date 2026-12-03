// @ts-nocheck
// Troca da empresa e do usuário em uso.

// index.tpl chama as duas com o select da empresa e o do usuário: onchange com this.
function changeEmpresaAtual(select: HTMLSelectElement) {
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

function changeUsuarioAtual(select: HTMLSelectElement) {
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
