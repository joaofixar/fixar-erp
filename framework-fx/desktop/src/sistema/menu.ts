// @ts-nocheck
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
