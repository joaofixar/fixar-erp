// @ts-nocheck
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
