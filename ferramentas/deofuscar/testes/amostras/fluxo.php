<?php

namespace amostra;

echo topo(3), "\n";

if (classificar(7) === 'grande') {
    echo "sete é grande\n";
} elseif (classificar(7) === 'medio') {
    echo "sete é médio\n";
} else {
    echo "sete é pequeno\n";
}

function topo($n)
{
    return "topo {$n}";
}

function classificar($n)
{
    if ($n < 0) {
        return 'negativo';
    }
    if ($n == 0) {
        return 'zero';
    } elseif ($n < 5) {
        return 'pequeno';
    } elseif ($n < 10) {
        return 'medio';
    }
    return 'grande';
}

function lacos()
{
    $out = [];
    $i = 0;
    while ($i < 10) {
        $i++;
        if ($i % 2 == 0) {
            continue;
        }
        if ($i > 7) {
            break;
        }
        $out[] = "w{$i}";
    }
    $j = 0;
    do {
        $j += 3;
        if ($j == 6) {
            continue;
        }
        $out[] = "d{$j}";
    } while ($j < 12);
    for ($k = 0; $k < 6; $k++) {
        if ($k == 1) {
            continue;
        }
        if ($k == 4) {
            break;
        }
        $out[] = "f{$k}";
    }
    for ($a = 0, $b = 10; $a < $b; $a += 3, $b--) {
        $out[] = "ab{$a}-{$b}";
    }
    return implode(',', $out);
}

function aninhados()
{
    $out = [];
    for ($i = 0; $i < 4; $i++) {
        $j = 0;
        while (true) {
            $j++;
            if ($j > 3) {
                break;
            }
            if ($i == 1 && $j == 2) {
                continue 2;
            }
            if ($i == 3) {
                break 2;
            }
            $out[] = "{$i}{$j}";
        }
        $out[] = "fim{$i}";
    }
    return implode(',', $out);
}

function escolhas($v)
{
    $out = '';
    switch ($v) {
        case 1:
            $out .= 'um';
            // sem break: cai no dois
        case 2:
            $out .= 'dois';
            break;
        case 'x':
        case 'y':
            $out .= 'letra';
            if ($v == 'y') {
                break;
            }
            $out .= '-x';
            break;
        case 9:
            return 'nove direto';
        default:
            $out .= 'outro';
    }
    return $out . '!';
}

function escolhaEmLaco()
{
    $out = [];
    foreach ([1, 2, 3, 4, 5] as $n) {
        switch ($n) {
            case 2:
                continue 2;
            case 4:
                break 2;
            default:
                $out[] = "n{$n}";
        }
        $out[] = "pos{$n}";
    }
    $i = 0;
    while ($i < 5) {
        $i++;
        switch ($i) {
            case 2:
                continue 2;
            case 4:
                break 2;
        }
        $out[] = "i{$i}";
    }
    return implode(',', $out);
}

function dentroDeForeach($itens)
{
    $total = 0;
    foreach ($itens as $chave => $item) {
        if ($item < 0) {
            continue;
        }
        $n = $item;
        while ($n > 0) {
            if ($n == 13) {
                break 2;
            }
            $total += $n % 10;
            $n = intdiv($n, 10);
        }
        if ($chave == 'fim') {
            break;
        }
    }
    return $total;
}

function comTry($v)
{
    $out = [];
    try {
        for ($i = 0; $i < 3; $i++) {
            if ($i == $v) {
                throw new \RuntimeException("erro {$i}");
            }
            $out[] = "t{$i}";
        }
    } catch (\RuntimeException $e) {
        if ($v == 1) {
            return 'pego cedo: ' . $e->getMessage();
        }
        $out[] = $e->getMessage();
    } finally {
        $out[] = 'finally';
    }
    return implode(',', $out);
}

function comClosure()
{
    $soma = function ($lista) {
        $s = 0;
        foreach ($lista as $x) {
            if ($x % 2) {
                $s += $x;
            } else {
                $s -= 1;
            }
        }
        return $s;
    };
    return $soma([1, 2, 3, 4, 5]);
}

function retornoNoMeio(&$log, $n)
{
    $log[] = 'a';
    if ($n > 2) {
        if ($n > 5) {
            $log[] = 'muito';
            return;
        }
        $log[] = 'b';
    } else {
        $log[] = 'c';
    }
    $log[] = 'd';
}

class Caixa
{
    public $v = [];

    public function por($x)
    {
        if (is_array($x)) {
            foreach ($x as $y) {
                $this->por($y);
            }
            return $this;
        }
        if ($x === null) {
            return $this;
        }
        $this->v[] = $x;
        return $this;
    }

    public function texto()
    {
        $s = '';
        $i = 0;
        while (isset($this->v[$i])) {
            $s .= ($i ? '|' : '') . $this->v[$i];
            $i++;
        }
        return $s;
    }
}

foreach ([-3, 0, 2, 7, 40] as $n) {
    echo classificar($n), ' ';
}
echo "\n", lacos(), "\n", aninhados(), "\n";
foreach ([1, 2, 'x', 'y', 9, 'z'] as $v) {
    echo escolhas($v), ' ';
}
echo "\n", escolhaEmLaco(), "\n";
echo dentroDeForeach([12, -4, 305, 'meio' => 7]), ' ', dentroDeForeach([12, 13, 99]), ' ', dentroDeForeach([1, 'fim' => 2, 3]), "\n";
foreach ([0, 1, 2, 5] as $v) {
    echo comTry($v), ' / ';
}
echo "\n", comClosure(), "\n";
foreach ([1, 4, 9] as $n) {
    $log = [];
    retornoNoMeio($log, $n);
    echo implode('', $log), ' ';
}
echo "\n", (new Caixa())->por([1, [2, null, 3]])->por('z')->texto(), "\n";

$i = 0;
while (true) {
    $i++;
    if ($i < 3) {
        continue;
    }
    echo "topo saiu em {$i}\n";
    break;
}
