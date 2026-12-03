// @ts-nocheck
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
