// @ts-nocheck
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
