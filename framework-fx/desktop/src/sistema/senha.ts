// @ts-nocheck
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
