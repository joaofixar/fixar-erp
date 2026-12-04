<?php

// Valor, data e hora, tempo e documentos: o que a tela digita e o que a base guarda.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once __DIR__ . '/apoio/teste-de-tela.php';

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Formulario\Documento;
use Fx\Framework\Formulario\Gravacao;
use Fx\Framework\Formulario\Validacao;

$definicao = Construtor::de('X001', 'X001_Id')
    ->valor('X001_Preco', 'Preço')
    ->valor('X001_Indice', 'Índice', 4)
    ->dataHora('X001_Quando', 'Quando')
    ->tempo('X001_Hora', 'Hora')
    ->cnpj('X001_Cnpj', 'CNPJ')
    ->cpf('X001_Cpf', 'CPF')
    ->cep('X001_Cep', 'CEP')
    ->definicao();

// A conversão, como o legado grava.
exigir(Validacao::convertido('moeda', '1.234,5', 2) === '1234.50', 'valor com milhar e virgula');
exigir(Validacao::convertido('moeda', '-0,125', 2) === '-0.13', 'valor arredonda nas casas');
exigir(Validacao::convertido('moeda', 'dez', 2) === null, 'texto nao e valor');
exigir(Validacao::convertido('dataHora', '31/12/2026 08:30', 2) === '2026-12-31 08:30:00', 'data e hora sem segundos');
exigir(Validacao::convertido('dataHora', '31/02/2026 08:30', 2) === null, 'data que nao existe');
exigir(Validacao::convertido('tempo', '08:30', 2) === '08:30:00', 'tempo ganha os segundos');
exigir(Validacao::convertido('tempo', '25:00', 2) === null, 'hora que nao existe');

// A gravação: cada tipo no formato da base, e o documento sem pontuação.
$sql = Gravacao::sql($definicao, array(
    'X001_Preco' => '1.234,5',
    'X001_Indice' => '1,5',
    'X001_Quando' => '31/12/2026 08:30',
    'X001_Hora' => '08:30',
    'X001_Cnpj' => 'ab.cde.fgh/0001-00',
    'X001_Cpf' => '529.982.247-25',
    'X001_Cep' => '89201-000',
), null);
exigir(
    $sql === "INSERT INTO X001 (X001_Preco, X001_Indice, X001_Quando, X001_Hora, X001_Cnpj, X001_Cpf, X001_Cep)"
    . " VALUES ('1234.50', '1.5000', '2026-12-31 08:30:00', '08:30:00', 'ABCDEFGH000100', '52998224725', '89201000')",
    'grava no formato da base: ' . $sql
);
exigir(str_contains(Gravacao::sql($definicao, array('X001_Preco' => ''), null), "VALUES ('')"), 'valor vazio fica vazio');

// A validação: o que não cabe no tipo não grava; a conta do documento é pedida pelo campo.
exigir(Validacao::erros($definicao->campos, array('X001_Preco' => 'dez')) === array('X001_Preco' => 'Informe um número.'), 'valor invalido');
exigir(Validacao::erros($definicao->campos, array('X001_Quando' => '31/12/2026')) === array('X001_Quando' => 'Informe data e hora válidas.'), 'data sem hora');
exigir(Validacao::erros($definicao->campos, array('X001_Hora' => '8h')) === array('X001_Hora' => 'Informe uma hora válida.'), 'tempo invalido');
exigir(Validacao::erros($definicao->campos, array('X001_Cnpj' => '33.000.167/0001-02')) === array('X001_Cnpj' => Documento::CNPJ_INVALIDO), 'cnpj com digito errado');
exigir(Validacao::erros($definicao->campos, array('X001_Cpf' => '111.111.111-11')) === array('X001_Cpf' => Documento::CPF_INVALIDO), 'cpf repetido');
exigir(Validacao::erros($definicao->campos, array('X001_Cnpj' => '', 'X001_Preco' => '', 'X001_Cpf' => '52998224725')) === array(), 'vazio e documento certo passam');
