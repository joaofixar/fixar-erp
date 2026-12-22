<?php

// Clientes e Fornecedores: duas telas sobre a D024, uma por papel, respondendo em JSON para o
// desktop novo (docs/adr/0020). Roda sem base: a conexão é de mentira e guarda o que recebeu.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Framework\Formulario\Documento;
use Fx\Framework\Json\Desenho;
use Fx\Framework\Rota\Tela as Rota;

/** Três cadastros: 15 cliente em pré-cadastro, 16 fornecedor, 17 cliente inativo. */
function bancoD024(): BancoFalso
{
    $registros = array(
        15 => array(
            'D024_Id' => '15', 'D024_Nome_Empresa' => 'ACME LTDA', 'D024_Cnpj' => '11.222.333/0001-81', 'D024_Cpf' => '',
            'D024_Flag_Cliente' => 'S', 'D024_Flag_Fornecedor' => 'N', 'D024_Flag_Ativo' => 'S',
            'D024_Flag_Pre_Cadastro' => 'S', 'D024_Flag_Pessoa_Fisica_Juridica' => 'J', 'D024_C007_Vendedor_Interno' => '4',
            'D024_DDD_Telefone_1' => '11', 'D024_DDD_Celular' => '0', 'D024_Valor_Limite' => '1234.5', 'D024_IPV_1' => '1.25',
        ),
        16 => array(
            'D024_Id' => '16', 'D024_Nome_Empresa' => 'BETA SA', 'D024_Cnpj' => '45.723.174/0001-10', 'D024_Cpf' => '',
            'D024_Flag_Cliente' => 'N', 'D024_Flag_Fornecedor' => 'S', 'D024_Flag_Ativo' => 'S',
            'D024_Flag_Pre_Cadastro' => 'N', 'D024_Flag_Pessoa_Fisica_Juridica' => 'J', 'D024_C007_Vendedor_Interno' => '',
        ),
        17 => array(
            'D024_Id' => '17', 'D024_Nome_Empresa' => 'GAMA ME', 'D024_Cnpj' => '', 'D024_Cpf' => '529.982.247-25',
            'D024_Flag_Cliente' => 'S', 'D024_Flag_Fornecedor' => 'N', 'D024_Flag_Ativo' => 'N',
            'D024_Flag_Pre_Cadastro' => 'S', 'D024_Flag_Pessoa_Fisica_Juridica' => 'F', 'D024_C007_Vendedor_Interno' => '',
        ),
    );
    $padrao = array(array('D024_Id' => '15', 'D024_Nome_Empresa' => 'ACME LTDA', 'documento' => '11.222.333/0001-81'));
    return (new BancoFalso($padrao, '77'))
        ->quando('FROM D030 WHERE', array(array('D030_Id' => '271')))
        ->quando(
            static fn (string $sql): bool => str_contains($sql, 'fx_valor') && str_contains($sql, 'FROM D030'),
            array(array('fx_valor' => '271', 'fx_texto' => 'BRASIL'))
        )
        ->quando('fx_valor', static fn (string $sql): array => str_contains($sql, "D020_D018_Id = '20'") ? array(array('fx_valor' => '4075', 'fx_texto' => 'SAO PAULO')) : array())
        ->quando('FROM C020', array())
        ->quando('COUNT(*)', array(array('n' => 1)))
        ->quando('AS cidade', array(array('cidade' => 'SAO PAULO', 'uf' => 'SP')))
        // A procura do documento sem pontuação: devolve o cadastro com o mesmo, fora o próprio.
        ->quando('REPLACE(REPLACE(REPLACE(UPPER(', static function (string $sql) use ($registros): array {
            preg_match('/UPPER\((D024_\w+)\).*?\) = \'([A-Z0-9]+)\'/', $sql, $partes);
            $fora = preg_match('/D024_Id <> (\d+)/', $sql, $proprio) === 1 ? $proprio[1] : '';
            foreach ($registros as $registro) {
                if ($registro['D024_Id'] !== $fora && Documento::limpo($registro[$partes[1]]) === $partes[2]) {
                    return array($registro);
                }
            }
            return array();
        })
        ->quando(
            static fn (string $sql): bool => preg_match('/FROM D024 WHERE D024_Id = \'?(\d+)/', $sql) === 1,
            static function (string $sql) use ($registros): array {
                preg_match('/FROM D024 WHERE D024_Id = \'?(\d+)/', $sql, $partes);
                return isset($registros[(int) $partes[1]]) ? array($registros[(int) $partes[1]]) : array();
            }
        );
}

/** Pede em JSON e devolve [status, dados, banco]. */
function pedir(string $tela, string $caminho = '', string $query = '', array $post = array(), bool $envio = false, array $permissoes = array(1, 103), ?BancoFalso $banco = null): array
{
    return pedirJson('cad', $tela, $caminho, $query, $post, $envio, $permissoes, $banco ?? bancoD024(), array(
        'C031' => array('validarCadastroClienteCnpjCpfDuplidade' => 'S'),
    ));
}

function campo(array $formulario, string $id): ?array
{
    foreach ($formulario['campos'] as $campo) {
        if ($campo['id'] === $id) {
            return $campo;
        }
    }
    return null;
}

// Quem pede dado sem sessão recebe 401, não a página de login.
$semSessao = Rota::atender(false, modulo: 'cad', tela: 'clientes', formato: 'json');
exigir($semSessao['status'] === 401 && $semSessao['destino'] === '', 'sem sessao o json responde 401 e nao desvia');
exigir(Rota::atender(false, modulo: 'cad', tela: 'clientes')['status'] === 302, 'sem sessao o html continua indo ao login');

// A pasta do que as duas telas têm em comum não é uma tela.
exigir(Rota::classe('cad', 'd024') === null, 'prog/cad/d024 nao responde como tela');

// Pedida pela janela do Hardness, a tela entrega só o nó em que o desktop novo a monta.
$no = Rota::atender(true, modulo: 'cad', tela: 'clientes');
exigir($no['corpo'] === '<div data-fx-tela="/fx/cad/clientes/"></div>', 'o html e o no do react: ' . $no['corpo']);
$ficha = Rota::atender(true, caminho: 'ficha', query: 'acaoId=15', modulo: 'cad', tela: 'fornecedores');
exigir(
    $ficha['corpo'] === '<div data-fx-tela="/fx/cad/fornecedores/" data-fx-ficha="15"></div>',
    'a ficha abre o registro pedido: ' . $ficha['corpo']
);

// Sem a C029 da tela não se lê nada dela.
[$status, $dados] = pedir('clientes', permissoes: array(9));
exigir($status === 403 && isset($dados['erro']), 'sem a permissao da tela a lista responde 403');

// Lista: cada tela só consulta o seu papel.
[$status, $lista, $banco] = pedir('clientes', query: 'D024_Nome_Empresa%2C+D024_Nome_Fantasia=acme&pagina=2');
exigir($status === 200 && $lista['titulo'] === 'Clientes', 'a lista de clientes responde');
exigir(array_column($lista['colunas'], 'id') === array('D024_Id', 'D024_Nome_Empresa', 'D024_Nome_Fantasia', 'documento', 'D020_Nome_Cidade', 'D018_UF'), 'as colunas tem id estavel');
exigir($lista['colunas'][0]['tipo'] === 'numero' && $lista['colunas'][0]['estreita'] === true, 'o codigo e numero e estreito');
exigir($lista['linhas'][0] === array('chave' => '15', 'titulo' => 'ACME LTDA', 'celulas' => array('15', 'ACME LTDA', '', '11.222.333/0001-81', '', '')), 'a linha traz chave, titulo e celulas');
exigir($lista['edicao'] === 'ficha' && $lista['incluir'] === array('permitido' => true), 'a edicao abre em ficha e incluir e permitido');
exigir($lista['pagina'] === 2 && $lista['porPagina'] === 20 && $lista['total'] === 1, 'a pagina e o total acompanham');
[, $listaAlta, $bancoAlto] = pedir('clientes', query: 'pagina=1&tamanho=37');
exigir($listaAlta['porPagina'] === 37 && preg_match('/LIMIT (0, )?37\b/', $bancoAlto->ultima('LIMIT')) === 1, 'a tela pede as linhas que cabem: ' . $bancoAlto->ultima('LIMIT'));
[, $listaGrande] = pedir('clientes', query: 'pagina=1&tamanho=500');
exigir($listaGrande['porPagina'] === 20, 'tamanho fora da faixa volta ao padrao');
$select = $banco->ultima('LIMIT 20, 20');
exigir(str_contains($select, "WHERE D024_Flag_Cliente='S' AND D024_Flag_Ativo='S'"), 'clientes consulta so quem e cliente e esta ativo: ' . $select);
exigir(!str_contains($select, 'D024_Flag_Fornecedor'), 'clientes nao olha o flag de fornecedor');
exigir(str_contains($select, "(D024_Nome_Empresa LIKE '%acme%' OR D024_Nome_Fantasia LIKE '%acme%')"), 'o filtro do pedido entra na consulta');
[, , $banco] = pedir('fornecedores');
exigir(str_contains(implode("\n", $banco->consultas), "WHERE D024_Flag_Fornecedor='S' AND D024_Flag_Ativo='S'"), 'fornecedores consulta so quem e fornecedor');

// Formulário de inclusão: seções, valores iniciais e o que a 103 libera.
[$status, $novo] = pedir('clientes', 'form');
exigir($status === 200 && $novo['chave'] === '', 'o formulario de inclusao abre sem chave');
exigir(array_column($novo['secoes'], 'rotulo') === array('Cadastro', 'Comercial', 'Financeiro', 'Fiscal'), 'cliente tem as quatro secoes');
exigir($novo['secoes'][0]['grupos'][0] === array('rotulo' => 'Identificação', 'campos' => $novo['secoes'][0]['grupos'][0]['campos']), 'a secao agrupa os campos');
exigir(campo($novo, 'D024_Flag_Pessoa_Fisica_Juridica')['valor'] === 'J', 'pessoa nasce juridica');
exigir(campo($novo, 'D024_D030_Id')['valor'] === '271', 'o pais nasce Brasil');
exigir(campo($novo, 'D024_Nome_Empresa')['maximo'] === 100, 'o limite do nome e o da coluna, nao o do legado');
exigir(campo($novo, 'D024_Nome_Empresa')['obrigatorio'] === true, 'razao social e obrigatoria');
exigir(campo($novo, 'D024_Cnpj')['quando'] === array('campo' => 'D024_Flag_Pessoa_Fisica_Juridica', 'valores' => array('J')), 'o cnpj so aparece para pessoa juridica');
exigir(campo($novo, 'D024_Cnpj')['confere'] === 'documento' && campo($novo, 'D024_Cnpj')['tipo'] === 'cnpj', 'o cnpj e conferido ao sair do campo');
exigir(campo($novo, 'D024_D020_Id')['dependeDe'] === 'D024_D018_Id', 'a cidade depende da UF');
exigir(array_column(campo($novo, 'D024_Flag_Pre_Cadastro')['opcoes'], 'valor') === array('S', 'N'), 'pre-cadastro fica com uma opcao por valor');
exigir(campo($novo, 'D024_Flag_Cliente') === null && campo($novo, 'D024_Flag_Fornecedor') === null, 'o papel nao e campo: quem decide e a tela');
exigir(campo($novo, 'buttonSearchCnpj') === null && campo($novo, 'D024_Fax') === null, 'botao do legado e fax ficam fora');
exigir($novo['cabecalho']['titulo'] === 'Novo cliente', 'o cabecalho da inclusao');
exigir(campo($novo, 'D024_Valor_Limite')['tipo'] === 'valor' && campo($novo, 'D024_Valor_Limite')['casas'] === 2, 'o limite e valor com 2 casas');
exigir(campo($novo, 'D024_IPV_1')['casas'] === 4 && campo($novo, 'D024_IPV_1')['valor'] === '0,0000', 'o IPV tem as 4 casas do legado');

// Cada aba tem o perfil que só a consulta (form.php:79-97); o frete fica livre na comercial.
[, $travado] = pedir('clientes', 'form', permissoes: array(1, 103, 231, 235));
exigir(!empty(campo($travado, 'D024_Nome_Empresa')['somenteLeitura']) && empty(campo($travado, 'D024_Nome_Empresa')['obrigatorio']), 'a 231 trava o cadastro e nao exige o que trava');
exigir(!empty(campo($travado, 'D024_D021_Id')['somenteLeitura']) && empty(campo($travado, 'D024_Flag_Frete')['somenteLeitura']), 'a 235 trava o comercial, menos o frete');
exigir(empty(campo($travado, 'D024_Flag_Ativo')['somenteLeitura']) && empty(campo($novo, 'D024_Nome_Empresa')['somenteLeitura']), 'sem a trava o campo fica editavel');
[, $preCadastro] = pedir('clientes', 'form', permissoes: array(1, 183));
exigir(!empty(campo($preCadastro, 'D024_Flag_Pre_Cadastro')['somenteLeitura']), 'quem so faz pre-cadastro nao muda o pre-cadastro');
exigir(campo($novo, 'D024_Cnpj')['tipo'] === 'cnpj', 'o cnpj segue com mascara na tela');

[, $semA103] = pedir('clientes', 'form', permissoes: array(1));
exigir(array_column($semA103['secoes'], 'rotulo') === array('Cadastro'), 'sem a 103 so a secao cadastro');
[, $fornecedor] = pedir('fornecedores', 'form');
exigir(array_column($fornecedor['secoes'], 'rotulo') === array('Cadastro', 'Financeiro', 'Fiscal'), 'fornecedor nao tem a secao comercial');
exigir(campo($fornecedor, 'D024_Flag_Liberado') === null, 'credito liberado e so do cliente');

// Opções de um campo que depende de outro.
[$status, $cidades] = pedir('clientes', 'form/opcoes', 'campo=D024_D020_Id&valor=20');
exigir($status === 200 && in_array(array('valor' => '4075', 'rotulo' => 'SAO PAULO'), $cidades['opcoes'], true), 'as cidades vem pela UF');
exigir(pedir('clientes', 'form/opcoes', 'campo=D024_Nome_Empresa&valor=1')[0] === 404, 'campo sem dependencia nao tem opcoes a pedir');

// Edição: o registro abre na tela do papel dele, e só nela.
[$status, $edicao] = pedir('clientes', 'form', 'acaoId=15');
exigir($status === 200 && $edicao['chave'] === '15', 'o cliente 15 abre em clientes');
exigir($edicao['cabecalho']['titulo'] === 'ACME LTDA' && $edicao['cabecalho']['selos'] === array('Cliente', 'Pré-cadastro'), 'o cabecalho traz nome e selos');
exigir($edicao['cabecalho']['resumo'][1] === array('rotulo' => 'Cidade', 'valor' => 'SAO PAULO'), 'o cabecalho traz a cidade');
// O 4 do vendedor não é opção (a C007 de mentira não tem ninguém): o campo abre vazio, como o
// select do Hardness abriria, em vez de mostrar um número solto.
exigir(campo($edicao, 'D024_C007_Vendedor_Interno')['valor'] === '', 'valor que nao e opcao abre vazio');
exigir(campo($edicao, 'D024_DDD_Celular')['valor'] === '', 'o 0 do DDD nao preenchido abre vazio');
exigir(campo($edicao, 'D024_DDD_Telefone_1')['valor'] === '11', 'o DDD preenchido abre como esta');
exigir(campo($edicao, 'D024_Valor_Limite')['valor'] === '1.234,50', 'o valor abre com milhar e casas');
exigir(campo($edicao, 'D024_IPV_1')['valor'] === '1,2500', 'o IPV abre nas 4 casas');
exigir(pedir('fornecedores', 'form', 'acaoId=15')[0] === 404, 'o cliente 15 nao abre em fornecedores');
exigir(pedir('clientes', 'form', 'acaoId=999')[0] === 404, 'registro que nao existe responde 404');
[, $travado] = pedir('fornecedores', 'form', 'acaoId=16', permissoes: array(1));
exigir($travado['gravar']['permitido'] === false && $travado['gravar']['motivo'] === Rota::SEM_PERMISSAO, 'fora do pre-cadastro, alterar exige a 103');

// Gravação.
$validos = array(
    'D024_Flag_Pessoa_Fisica_Juridica' => 'J',
    'D024_Cnpj' => '33.000.167/0001-01',
    'D024_Nome_Empresa' => 'delta ltda',
    'D024_Nome_Fantasia' => 'delta',
    'D024_Flag_Contribuinte' => '5',
    'D024_Bairro' => 'centro',
    'D024_D018_Id' => '20',
    'D024_D020_Id' => '4075',
    'D024_D030_Id' => '271',
    'D024_DDD_Telefone_1' => '11',
    'D024_Telefone_1' => '3333-4444',
    'D024_Flag_Pre_Cadastro' => 'N',
    'D024_Codigo_Regime_Tributario' => '3',
    'D024_Flag_Lista_Preco' => '1',
    'D024_Flag_Ativo' => 'S',
);

[$status, $recusa, $banco] = pedir('clientes', 'form', post: array('D024_Nome_Empresa' => ''), envio: true);
exigir($status === 200 && $recusa['ok'] === false && $recusa['erros']['D024_Nome_Empresa'] === 'Preencha o campo.', 'o erro volta no campo');
exigir($banco->passos === array(), 'com erro nada e gravado');

[, $recusa, $banco] = pedir('clientes', 'form', post: array('D024_Cnpj' => '33.000.167/0001-02') + $validos, envio: true);
exigir($recusa['erros'] === array('D024_Cnpj' => Documento::CNPJ_INVALIDO) && $banco->passos === array(), 'cnpj com digito errado nao grava');

[, $recusa, $banco] = pedir('clientes', 'form', post: array('D024_Valor_Limite' => 'mil') + $validos, envio: true);
exigir($recusa['erros'] === array('D024_Valor_Limite' => 'Informe um número.') && $banco->passos === array(), 'valor que nao e numero nao grava');
[, , $banco] = pedir('clientes', 'form', post: array('D024_Valor_Limite' => '12.345,6') + $validos, envio: true);
exigir(str_contains($banco->passos[0], "'12345.60'"), 'o valor e gravado com ponto decimal: ' . $banco->passos[0]);

[, $recusa] = pedir('clientes', 'form', post: array('D024_Cnpj' => '') + $validos, envio: true);
exigir($recusa['erros'] === array('D024_Cnpj' => 'Preencha o campo.'), 'fora do pre-cadastro o cnpj e obrigatorio');
[, $aceito] = pedir('clientes', 'form', post: array('D024_Cnpj' => '', 'D024_Flag_Pre_Cadastro' => 'S') + $validos, envio: true);
exigir($aceito['ok'] === true, 'no pre-cadastro de cliente o cnpj pode ficar vazio');
[, $recusa] = pedir('fornecedores', 'form', post: array('D024_Cnpj' => '', 'D024_Flag_Pre_Cadastro' => 'S') + $validos, envio: true);
exigir(($recusa['erros']['D024_Cnpj'] ?? '') === 'Preencha o campo.', 'de fornecedor o cnpj e sempre obrigatorio');

[, $recusa] = pedir('clientes', 'form', post: array('D024_Flag_Pre_Cadastro' => 'N', 'D024_Codigo_Regime_Tributario' => '') + $validos, envio: true);
exigir(isset($recusa['erros']['D024_Codigo_Regime_Tributario']), 'fora do pre-cadastro o CRT e obrigatorio');

// O documento que já tem dono nunca vira segundo cadastro, com ou sem pontuação.
[, $recusa, $banco] = pedir('clientes', 'form', post: array('D024_Cnpj' => '11222333000181') + $validos, envio: true);
exigir(str_contains($recusa['erros']['D024_Cnpj'] ?? '', 'ACME LTDA (15)') && $banco->passos === array(), 'cnpj de outro cadastro nao grava: ' . json_encode($recusa));

// O nome fantasia vazio recebe a razão social (prog/cad/cad001/form_func-js.php:57-61).
$ficha = pedir('clientes', 'form')[1];
exigir((campo($ficha, 'D024_Nome_Empresa')['calcula'] ?? false) === true, 'a razao social calcula ao sair');
[, $calculo] = pedir('clientes', 'form/calcular', post: array('campo' => 'D024_Nome_Empresa', 'D024_Nome_Empresa' => 'delta ltda', 'D024_Nome_Fantasia' => ''), envio: true);
exigir(($calculo['valores'] ?? null) === array('D024_Nome_Fantasia' => 'delta ltda'), 'sair do nome com o fantasia vazio traz o nome: ' . json_encode($calculo));
[, $calculo] = pedir('clientes', 'form/calcular', post: array('campo' => 'D024_Nome_Empresa', 'D024_Nome_Empresa' => 'delta ltda', 'D024_Nome_Fantasia' => 'delta'), envio: true);
exigir(($calculo['valores'] ?? null) === array(), 'o fantasia preenchido fica');
[, $aceito, $banco] = pedir('clientes', 'form', post: array('D024_Nome_Fantasia' => '') + $validos, envio: true);
exigir(($aceito['ok'] ?? false) === true && substr_count($banco->passos[0] ?? '', "'DELTA LTDA'") === 2, 'gravar com o fantasia vazio grava a razao social nele: ' . json_encode($aceito));

[$status, $gravado, $banco] = pedir('clientes', 'form', post: $validos, envio: true);
exigir($status === 200 && $gravado === array('ok' => true, 'chave' => '77'), 'a inclusao devolve a chave: ' . json_encode($gravado));
exigir(str_starts_with($banco->passos[0], 'INSERT INTO D024 ') && str_contains($banco->passos[0], "'DELTA LTDA'"), 'inclui em maiusculas');
exigir(str_contains($banco->passos[0], "'33000167000101'"), 'o cnpj e gravado sem a pontuacao: ' . $banco->passos[0]);
exigir(!str_contains($banco->passos[0], 'D024_Flag_Cliente'), 'o papel nao vem do envio');
exigir(
    $banco->passos[1] === "UPDATE D024 SET D024_Flag_Cliente = 'S', D024_Flag_Fornecedor = 'N', D024_Data_Cadastro = CURDATE() WHERE D024_Id = 77",
    'quem nasce em clientes nasce cliente: ' . $banco->passos[1]
);
exigir($banco->passos[2] === 'COMMIT' && str_starts_with($banco->passos[3], 'INSERT INTO T162 '), 'confirma e audita');
[, , $banco] = pedir('fornecedores', 'form', post: $validos, envio: true);
exigir(str_contains($banco->passos[1] ?? '', "D024_Flag_Fornecedor = 'S', D024_Flag_Cliente = 'N'"), 'quem nasce em fornecedores nasce fornecedor');

// O vendedor de fato (C007_Flag_Vendedor V): o cliente que ele inclui nasce na carteira dele,
// a lista só traz a carteira, e o fornecedor não muda.
$vendedorDeFato = static fn (): BancoFalso => bancoD024()->quando('FROM C007', array(array('C007_Flag_Vendedor' => 'V')));
[, $gravado, $banco] = pedirJson('cad', 'clientes', 'form', '', $validos, true, array(1, 103), $vendedorDeFato());
exigir(($gravado['ok'] ?? false) === true && in_array('UPDATE D024 SET D024_C007_Vendedor_Interno = 7 WHERE D024_Id = 77', $banco->passos, true), 'o cliente do vendedor nasce na carteira dele: ' . json_encode($banco->passos));
[, , $banco] = pedirJson('cad', 'fornecedores', 'form', '', $validos, true, array(1, 103), $vendedorDeFato());
exigir(!str_contains(implode("\n", $banco->passos), 'D024_C007_Vendedor_Interno = 7'), 'o fornecedor nao entra na carteira');
$banco = $vendedorDeFato();
pedirJson('cad', 'clientes', '', 'pagina=1', permissoes: array(1, 103), banco: $banco);
exigir(str_contains($banco->ultima('FROM D024'), 'D024_C007_Vendedor_Interno = 7'), 'a lista do vendedor e a carteira: ' . $banco->ultima('FROM D024'));
$banco = $vendedorDeFato();
pedirJson('cad', 'fornecedores', '', 'pagina=1', permissoes: array(1, 103), banco: $banco);
exigir(!str_contains($banco->ultima('FROM D024'), 'Vendedor_Interno = 7'), 'a lista de fornecedores nao filtra pela carteira');

// Alteração: o próprio documento não é duplicidade; trocar o vendedor renova a data de ativo.
[, $alterado, $banco] = pedir('clientes', 'form', post: array('acaoId' => '15', 'D024_Cnpj' => '11.222.333/0001-81', 'D024_Flag_Pre_Cadastro' => 'S') + $validos, envio: true);
exigir($alterado === array('ok' => true, 'chave' => '15'), 'a alteracao devolve a mesma chave: ' . json_encode($alterado));
exigir(str_starts_with($banco->passos[0], 'UPDATE D024 SET '), 'altera com update');
exigir(
    $banco->passos[1] === "UPDATE D024 SET D024_Data_Ativo = CURDATE() WHERE D024_Id = 15 AND IFNULL(D024_C007_Vendedor_Interno, '') <> '4'",
    'o gatilho do vendedor compara com o de antes: ' . $banco->passos[1]
);
exigir($banco->passos[2] === 'UPDATE D024 SET D024_Data_Atualizacao = NOW() WHERE D024_Id = 15', 'toda alteracao marca a atualizacao');
[, $fora, $banco] = pedir('fornecedores', 'form', post: array('acaoId' => '15') + $validos, envio: true);
exigir($fora['ok'] === false && $banco->passos === array(), 'fornecedores nao grava um registro que e so cliente');
[, $semA103, $banco] = pedir('fornecedores', 'form', post: array('acaoId' => '16', 'D024_Cnpj' => '45.723.174/0001-10') + $validos, envio: true, permissoes: array(1));
exigir(($semA103['geral'] ?? '') === Rota::SEM_PERMISSAO && $banco->passos === array(), 'fora do pre-cadastro, sem a 103 nao altera');

// Ao sair do campo: quem já usa o documento, e o que a tela oferece.
[, $livre] = pedir('clientes', 'consulta/documento', 'campo=D024_Cnpj&valor=33.000.167%2F0001-01');
exigir($livre === array('tom' => 'ok'), 'documento livre');
[, $errado] = pedir('clientes', 'consulta/documento', 'campo=D024_Cpf&valor=111.111.111-11');
exigir($errado === array('tom' => 'erro', 'mensagem' => Documento::CPF_INVALIDO), 'cpf invalido e dito no campo');
[, $mesmo] = pedir('clientes', 'consulta/documento', 'campo=D024_Cnpj&valor=11.222.333%2F0001-81');
exigir($mesmo['tom'] === 'erro' && $mesmo['mensagem'] === 'Já cadastrado como cliente: ACME LTDA (15).', 'mesmo papel: erro com o nome');
exigir($mesmo['registro']['chave'] === '15' && $mesmo['acao'] === array('rotulo' => 'Abrir cadastro'), 'mesmo papel: oferece abrir');
[, $proprio] = pedir('clientes', 'consulta/documento', 'campo=D024_Cnpj&valor=11.222.333%2F0001-81&chave=15');
exigir($proprio === array('tom' => 'ok'), 'o documento do proprio registro nao e duplicidade');
[, $outro] = pedir('clientes', 'consulta/documento', 'campo=D024_Cnpj&valor=45723174000110');
exigir($outro['tom'] === 'atencao' && $outro['mensagem'] === 'Já cadastrado como fornecedor: BETA SA (16).', 'outro papel: aviso');
exigir($outro['acao'] === array('comando' => 'tornar', 'rotulo' => 'Tornar também cliente'), 'outro papel: oferece dar este papel');
[, $inativo] = pedir('fornecedores', 'consulta/documento', 'campo=D024_Cpf&valor=529.982.247-25');
exigir($inativo['tom'] === 'atencao' && $inativo['mensagem'] === 'Já cadastrado e inativo: GAMA ME (17).', 'inativo: aviso');
exigir($inativo['acao'] === array('comando' => 'reativar', 'rotulo' => 'Reativar como fornecedor'), 'inativo: oferece reativar');
exigir(pedir('clientes', 'consulta/outra')[0] === 404, 'consulta que a tela nao conhece responde 404');

// Os comandos mexem só no papel e no ativo, e deixam rastro.
[, $tornou, $banco] = pedir('clientes', 'comando/tornar', post: array('chave' => '16'), envio: true);
exigir($tornou === array('ok' => true, 'chave' => '16'), 'tornar devolve a chave');
exigir($banco->passos[0] === "UPDATE D024 SET D024_Flag_Cliente = 'S', D024_Data_Atualizacao = NOW() WHERE D024_Id = 16", 'tornar marca so o flag do papel: ' . $banco->passos[0]);
exigir(str_starts_with($banco->passos[1] ?? '', 'INSERT INTO T162 '), 'tornar audita');
[, $negado, $banco] = pedir('clientes', 'comando/tornar', post: array('chave' => '16'), envio: true, permissoes: array(1));
exigir($negado['ok'] === false && $banco->passos === array(), 'tornar respeita a trava da 103');
[, $reativou, $banco] = pedir('fornecedores', 'comando/reativar', post: array('chave' => '17'), envio: true);
exigir($reativou['ok'] === true, 'reativar devolve ok');
exigir(str_contains($banco->passos[0], "D024_Flag_Fornecedor = 'S', D024_Flag_Ativo = 'S'"), 'reativar ativa e da o papel da tela');
[, $inativoNaoTorna, $banco] = pedir('fornecedores', 'comando/tornar', post: array('chave' => '17'), envio: true);
exigir($inativoNaoTorna['ok'] === false && $banco->passos === array(), 'inativo nao ganha papel sem reativar');
exigir(pedir('clientes', 'comando/tornar', 'x=1')[0] === 404, 'comando so por envio');

// Juntar: na ficha de um cadastro gravado, com a 103 do botão do cad001.
[, $ficha] = pedir('clientes', 'form', 'acaoId=15');
exigir($ficha['comandos'][0]['nome'] === 'juntar' && $ficha['comandos'][0]['permitido'] === array('permitido' => true), 'a ficha oferece juntar');
exigir($ficha['comandos'][0]['perigo'] === true && $ficha['comandos'][0]['campos'][0]['id'] === 'D024_Id_Novo', 'juntar pede o codigo que fica');
exigir(!isset($novo['comandos']), 'a inclusao nao tem comandos');
[, $semA103] = pedir('clientes', 'form', 'acaoId=15', permissoes: array(1));
exigir($semA103['comandos'][0]['permitido']['permitido'] === false, 'sem a 103 juntar aparece desabilitado');

$juntar = static fn (array $post, array $permissoes = array(1, 103), ?BancoFalso $banco = null): array
    => pedir('clientes', 'comando/juntar', post: $post, envio: true, permissoes: $permissoes, banco: $banco);
[, $recusa, $banco] = $juntar(array('chave' => '15', 'D024_Id_Novo' => ''));
exigir($recusa['erros'] === array('D024_Id_Novo' => 'Os dois códigos devem ser preenchidos.') && $banco->passos === array(), 'juntar exige o codigo novo');
[, $recusa] = $juntar(array('chave' => '15', 'D024_Id_Novo' => '15'));
exigir($recusa['erros'] === array('D024_Id_Novo' => 'Os códigos não podem ser o mesmo.'), 'juntar recusa o mesmo codigo');
[, $recusa] = $juntar(array('chave' => '15', 'D024_Id_Novo' => '999'));
exigir($recusa['erros'] === array('D024_Id_Novo' => 'Cadastro não encontrado.'), 'juntar recusa codigo que nao existe');
[, $recusa, $banco] = $juntar(array('chave' => '15', 'D024_Id_Novo' => '16', 'confirmado' => 'S'), array(1));
exigir(($recusa['geral'] ?? '') !== '' && $banco->passos === array(), 'sem a 103 juntar nao grava');

[, $pergunta, $banco] = $juntar(array('chave' => '15', 'D024_Id_Novo' => '16'));
exigir($pergunta['ok'] === false && str_starts_with($pergunta['confirmar'] ?? '', 'Juntar ACME LTDA (15) em BETA SA (16)?'), 'juntar pergunta com os dois nomes: ' . json_encode($pergunta));
exigir($banco->passos === array(), 'sem confirmar nada e gravado');

// As colunas da base: entra quem aponta para a D024; a propria chave, JUN, DIM e FAC ficam fora.
$comColunas = static function (): BancoFalso {
    return bancoD024()->quando('INFORMATION_SCHEMA.COLUMNS', array(
        array('TABLE_NAME' => 'D024', 'COLUMN_NAME' => 'D024_Id'),
        array('TABLE_NAME' => 'T005', 'COLUMN_NAME' => 'T005_D024_Id'),
        array('TABLE_NAME' => 'D024A', 'COLUMN_NAME' => 'D024A_D024_Id'),
        array('TABLE_NAME' => 'JUN001', 'COLUMN_NAME' => 'JUN001_D024_Id'),
        array('TABLE_NAME' => 'FAC001', 'COLUMN_NAME' => 'FAC001_D024_Id'),
        array('TABLE_NAME' => 'T005', 'COLUMN_NAME' => 'T005_Nome'),
    ));
};
$banco = $comColunas();
$banco->recusar = array('UPDATE D024A ');
[, $juntou] = $juntar(array('chave' => '15', 'D024_Id_Novo' => '16', 'confirmado' => 'S'), banco: $banco);
exigir($juntou === array('ok' => true, 'chave' => '16'), 'juntar devolve o cadastro que fica: ' . json_encode($juntou));
exigir(array_slice($banco->passos, 0, 4) === array(
    "UPDATE T005 SET T005_D024_Id = '16' WHERE T005_D024_Id = '15'",
    "DELETE FROM D024A WHERE D024A_D024_Id = '15'",
    'DELETE FROM D024 WHERE D024_Id = 15',
    'COMMIT',
), 'juntar troca as referencias, apaga na restricao que recusou e apaga o antigo: ' . json_encode($banco->passos));
exigir(str_starts_with($banco->passos[4] ?? '', "INSERT INTO T162 ") && str_contains($banco->passos[4], "'D'"), 'juntar audita a exclusao');

$banco = $comColunas();
$banco->recusar = array('UPDATE T005 ');
[, $falhou] = $juntar(array('chave' => '15', 'D024_Id_Novo' => '16', 'confirmado' => 'S'), banco: $banco);
exigir(str_contains($falhou['geral'] ?? '', 'T005') && $banco->passos === array('ROLLBACK'), 'falha fora da restricao desfaz tudo: ' . json_encode($banco->passos));

// Excluir: a lixeira do cad001 (excluirLinha), na ficha, depois dos comandos da tela.
exigir(array_column($ficha['comandos'], 'nome') === array('juntar', 'excluir'), 'a ficha oferece excluir depois de juntar');
exigir($ficha['comandos'][1]['perigo'] === true && !isset($ficha['comandos'][1]['campos']), 'excluir e perigoso e nao pede campos');
$semExcluir = new class extends Fx\Framework\Tela\Base {
    public function permissao(): ?int
    {
        return null;
    }

    public function titulo(): string
    {
        return 'X';
    }
};
exigir($semExcluir->exclui() === false, 'por padrao a tela nao exclui');

$excluir = static fn (array $post, string $tela = 'clientes', array $permissoes = array(1, 103), ?BancoFalso $banco = null): array
    => pedir($tela, 'comando/excluir', post: $post, envio: true, permissoes: $permissoes, banco: $banco);
// T005 aponta para a D024; a D024A é a estendida, apagada junto; T009_D024_Id_Cliente não é referência pelo nome.
$comReferencias = static fn (bool $usado): BancoFalso => bancoD024()
    ->quando('SELECT 1 FROM', $usado ? array(array('1' => '1')) : array())
    ->quando('INFORMATION_SCHEMA.COLUMNS', array(
        array('TABLE_NAME' => 'D024A', 'COLUMN_NAME' => 'D024A_D024_Id', 'TABLE_COMMENT' => ''),
        array('TABLE_NAME' => 'T005', 'COLUMN_NAME' => 'T005_D024_Id', 'TABLE_COMMENT' => 'Pedidos'),
        array('TABLE_NAME' => 'T009', 'COLUMN_NAME' => 'T009_D024_Id_Cliente', 'TABLE_COMMENT' => ''),
    ));

[, $pergunta, $banco] = $excluir(array('chave' => '15'), banco: $comReferencias(false));
exigir($pergunta === array('ok' => false, 'confirmar' => 'Excluir o registro 15? Não dá para desfazer.'), 'excluir pergunta antes: ' . json_encode($pergunta));
exigir($banco->passos === array(), 'sem confirmar nada e excluido');
exigir($banco->ultima('SELECT 1 FROM T005') === "SELECT 1 FROM T005 WHERE T005_D024_Id = '15' LIMIT 1", 'excluir confere a referencia');
exigir($banco->ultima('SELECT 1 FROM D024A') === '' && $banco->ultima('SELECT 1 FROM T009') === '', 'a estendida e a coluna de outro nome nao travam');

[, $usado, $banco] = $excluir(array('chave' => '15', 'confirmado' => 'S'), banco: $comReferencias(true));
exigir(str_contains($usado['geral'] ?? '', 'usado em T005 - Pedidos') && $banco->passos === array(), 'registro usado nao e excluido: ' . json_encode($usado));

[, $travado, $banco] = $excluir(array('chave' => '16', 'confirmado' => 'S'), 'fornecedores', array(1), $comReferencias(false));
exigir(($travado['geral'] ?? '') === Fx\Framework\Tela\Base::SEM_PERMISSAO && $banco->passos === array(), 'fora do pre-cadastro excluir exige a 103');
[, $fora, $banco] = $excluir(array('chave' => '16', 'confirmado' => 'S'), banco: $comReferencias(false));
exigir(($fora['geral'] ?? '') === Fx\Framework\Servico\Gravacao::FORA_DA_TELA && $banco->passos === array(), 'clientes nao exclui fornecedor');
[$status, , $banco] = $excluir(array('chave' => '15', 'confirmado' => 'S'), permissoes: array(103), banco: $comReferencias(false));
exigir($status === 403 && $banco->passos === array(), 'sem a C029 da tela nada e excluido');

[, $excluiu, $banco] = $excluir(array('chave' => '15', 'confirmado' => 'S'), banco: $comReferencias(false));
exigir($excluiu === array('ok' => true, 'chave' => ''), 'excluir devolve ok sem chave: ' . json_encode($excluiu));
exigir(array_slice($banco->passos, 0, 3) === array(
    'DELETE FROM D024A WHERE D024A_D024_Id = 15',
    'DELETE FROM D024 WHERE D024_Id = 15',
    'COMMIT',
), 'excluir apaga a estendida e o registro na transacao: ' . json_encode($banco->passos));
exigir(str_starts_with($banco->passos[3] ?? '', 'INSERT INTO T162 ') && str_contains($banco->passos[3], "'D'"), 'excluir audita com a acao D');

$banco = $comReferencias(false);
$banco->recusar = array('DELETE FROM D024 ');
[, $falhou] = $excluir(array('chave' => '15', 'confirmado' => 'S'), banco: $banco);
exigir(($falhou['geral'] ?? '') !== '' && end($banco->passos) === 'ROLLBACK' && !in_array('COMMIT', $banco->passos, true), 'falha ao apagar desfaz tudo: ' . json_encode($banco->passos));

// Abas da lista (cad001tabPrincipal): a principal diz quais são; cada aba se pede pelo nome.
[, $principal] = pedir('clientes');
exigir(($principal['abas'] ?? null) === array(
    array('id' => '', 'rotulo' => 'Clientes'),
    array('id' => 'inativos', 'rotulo' => 'Inativos'),
    array('id' => 'contatos', 'rotulo' => 'Contatos'),
), 'a lista principal traz as abas: ' . json_encode($principal['abas'] ?? null));
[$status, $inativos, $banco] = pedir('clientes', 'lista/inativos', 'pagina=1');
$sql = $banco->ultima('FROM D024');
exigir($status === 200 && !isset($inativos['abas']), 'a aba responde sem repetir as abas');
exigir(str_contains($sql, "D024_Flag_Ativo='N'") && str_contains($sql, "D024_Flag_Cliente='S'"), 'inativos sao os inativos do papel: ' . $sql);
[, , $banco] = pedir('fornecedores', 'lista/contatos', 'D013_Nome_Contato=ana');
$sql = $banco->ultima('FROM D013');
exigir(str_contains($sql, 'inner join D024 on D024_Id=D013_D024_Id') && str_contains($sql, "D024_Flag_Fornecedor='S'"), 'contatos sao de quem tem o papel: ' . $sql);
exigir(str_contains($sql, 'D013_Nome_Contato'), 'a aba usa o proprio filtro: ' . $sql);
$contatos = bancoD024()->quando('FROM D013', array(
    array('D013_Id' => '91', 'D024_Id' => '15', 'D024_Nome_Empresa' => 'ACME LTDA', 'D013_Nome_Contato' => 'ANA'),
    array('D013_Id' => '92', 'D024_Id' => '15', 'D024_Nome_Empresa' => 'ACME LTDA', 'D013_Nome_Contato' => 'RUI'),
));
[, $lidos] = pedir('clientes', 'lista/contatos', banco: $contatos);
exigir(array_map(static fn (array $l): array => array($l['chave'], $l['abre'] ?? '', $l['titulo']), $lidos['linhas']) === array(
    array('91', '15', 'ACME LTDA'),
    array('92', '15', 'ACME LTDA'),
), 'cada contato e uma linha e abre a ficha do dono: ' . json_encode($lidos['linhas']));
exigir(!in_array('D013_Id', array_column($lidos['colunas'], 'id'), true), 'o id do contato nao aparece');
exigir(pedir('clientes', 'lista/trabalho')[0] === 404, 'aba que a tela nao tem nao existe');
[, $semAbre] = pedir('clientes');
exigir(!isset($semAbre['linhas'][0]['abre']), 'a lista principal abre pela chave');

// O menu abre as duas telas; o cadastro antigo saiu e o F2 abre Clientes (ticket 21).
// O menu sai de backend/menu/entradas.php (docs/adr/0024).
$fonte = require dirname(__DIR__) . '/menu/entradas.php';
$menu = array_column(array_map(static fn ($e) => array($e['grupo'] . '|' . $e['nome'], $e), $fonte), 1, 0);
foreach (array('Clientes' => 'clientes', 'Fornecedores' => 'fornecedores') as $nome => $pasta) {
    $entrada = $menu['Cadastros|' . $nome] ?? array();
    exigir(($entrada['c029'] ?? null) === 1 && ($entrada['tela'] ?? '') === 'cad/' . $pasta, 'o menu abre ' . $nome);
}
exigir(!str_contains(var_export($fonte, true), '/cad/cad001/'), 'o cadastro do Hardness saiu do menu');
exigir(($menu['Cadastros|Clientes']['atalho'] ?? '') === 'F2', 'o F2 abre Clientes');// Modelo F (ADR 0053): o inspetor do cliente com CADASTRO e o painel A RECEBER e PEDIDOS.
$banco = (new BancoFalso())->quando('_Data_Vencimento AS Vencimento', array())->quando('FROM T005', array())->quando('LIMIT', array(array('D024_Id' => '56162', 'D024_Flag_Cliente' => 'S', 'D024_Nome_Empresa' => 'ACME', 'D024_Nome_Fantasia' => 'ACME')));
[$status, $inspetor] = pedirJson('cad', 'clientes', 'inspetor/56162', permissoes: array(1), banco: $banco);
exigir($status === 200 && ($inspetor['secoes'][0]['titulo'] ?? '') === 'Cadastro' && ($inspetor['cabecalho']['titulo'] ?? '') === 'ACME', 'o inspetor do cliente: ' . json_encode($inspetor));
exigir(array_column($inspetor['tabelas'] ?? array(), 'id') === array('titulos', 'pedidos'), 'o painel do cliente traz titulos e pedidos');
[, $inspetor] = pedirJson('cad', 'fornecedores', 'inspetor/56162', permissoes: array(1), banco: (new BancoFalso())->quando('_Data_Vencimento AS Vencimento', array())->quando('FROM T005', array())->quando('LIMIT', array(array('D024_Id' => '56162', 'D024_Flag_Fornecedor' => 'S'))));
exigir(array_column($inspetor['tabelas'] ?? array(), 'id') === array('titulos') && ($inspetor['tabelas'][0]['titulo'] ?? '') === 'A pagar', 'o fornecedor so tem os titulos a pagar: ' . json_encode($inspetor['tabelas'] ?? null));

// O cabeçalho do cadastro abre o S.R.M. quando a pessoa é fornecedor (cad001/outro.php:37-47).
[, $ficha] = pedir('fornecedores', 'form', 'acaoId=16', permissoes: array(1, 181));
$srm = array_column($ficha['comandos'] ?? array(), null, 'nome')['srm'] ?? array();
exigir(($srm['rotulo'] ?? '') === 'S.R.M.' && ($srm['permitido']['permitido'] ?? false) === true, 'o fornecedor oferece o S.R.M.: ' . json_encode($srm));
[, $ficha] = pedir('fornecedores', 'form', 'acaoId=16', permissoes: array(1));
$srm = array_column($ficha['comandos'] ?? array(), null, 'nome')['srm'] ?? array();
exigir(($srm['permitido']['permitido'] ?? true) === false && ($srm['permitido']['motivo'] ?? '') === Desenho::SEM_PERMISSAO_DO_COMANDO, 'sem a 181 o S.R.M. fica desabilitado: ' . json_encode($srm));
[, $clientes] = pedir('clientes', 'form', 'acaoId=15', permissoes: array(1, 181));
exigir(!isset(array_column($clientes['comandos'] ?? array(), null, 'nome')['srm']), 'o cliente nao oferece o S.R.M.');
[$status] = pedir('fornecedores', 'comando/srm', post: array('chave' => '16'), envio: true, permissoes: array(181));
exigir($status === 403, 'sem a C029 da tela nao abre: ' . $status);
[, $recusa] = pedir('fornecedores', 'comando/srm', post: array('chave' => '16'), envio: true, permissoes: array(1));
exigir(($recusa['ok'] ?? true) === false && ($recusa['geral'] ?? '') === Desenho::SEM_PERMISSAO_DO_COMANDO && !isset($recusa['abrir']), 'sem a 181 nao abre: ' . json_encode($recusa));
[, $abriu] = pedir('fornecedores', 'comando/srm', post: array('chave' => '16'), envio: true, permissoes: array(1, 181));
exigir($abriu === array('ok' => true, 'chave' => '16', 'abrir' => array('chave' => '16', 'titulo' => 'BETA SA', 'rota' => '/fx/est/srm/')), 'abre o S.R.M. do fornecedor: ' . json_encode($abriu));
[, $cliente] = pedir('fornecedores', 'comando/srm', post: array('chave' => '15'), envio: true, permissoes: array(1, 181));
exigir(($cliente['ok'] ?? true) === false && ($cliente['geral'] ?? '') === 'Cadastro não encontrado.' && !isset($cliente['abrir']), 'quem nao e fornecedor nao abre: ' . json_encode($cliente));


