<?php
namespace hardness;

// Mensagens do login da Fixar. O Hardness escreve as recusas em
// src/hardness3/outros/login/index.php como alert('...'), algumas com o
// número do ramo que recusou, como "Login ou Senha inválida (3).". Aqui cada
// recusa conhecida vira uma frase objetiva; o motivo técnico vai para o log do
// servidor, nunca para a tela. Texto que não está no mapa vira a frase genérica.
//
// Usuário inexistente e senha errada mostram a mesma frase, para a tela não
// dizer quais logins existem.

const FX_LOGIN_CREDENCIAL = 'Usuário ou senha incorretos.';
const FX_LOGIN_GENERICA = 'Não foi possível entrar. Fale com a T.I.';
const FX_LOGIN_EMPRESA = 'A empresa não está liberada para acesso. Fale com a T.I.';

function fxRegistrarRecusaDoLogin(string $motivo, string $login): void
{
    $ip = (string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '');
    error_log(sprintf('fx login recusado: motivo=%s usuario=%s ip=%s', $motivo, $login, $ip));
}

function fxMensagemDoLogin(string $texto, string $login): string
{
    $fixas = [
        'Digite o login.' => 'Informe o usuário.',
        'Digite a senha.' => 'Informe a senha.',
        'Selecione a empresa.' => 'Selecione a empresa.',
        'Acesso não permitido, o usuário está ausente. Por favor procure a gerência.'
            => 'Usuário marcado como ausente. Fale com a gerência.',
        'Acesso não permitido por este dispositivo. Por favor procure a gerência.'
            => 'Acesso não liberado neste dispositivo. Fale com a gerência.',
        'Acesso não liberado em dias não úteis (Final de semana)' => 'Acesso não liberado no fim de semana.',
    ];
    if (isset($fixas[$texto])) {
        return $fixas[$texto];
    }

    if (preg_match('/^Login ou Senha inválida \((\d+)\)\.$/u', $texto, $m)) {
        fxRegistrarRecusaDoLogin('credencial-' . $m[1], $login);
        return FX_LOGIN_CREDENCIAL;
    }
    // A checagem de login duplicado roda antes da senha; na tela ela não pode
    // confirmar que o login existe.
    if ($texto === 'Existe mais de um usuário cadastrado com seu login, comunique o administrador do seu sistema.') {
        fxRegistrarRecusaDoLogin('login-duplicado', $login);
        return FX_LOGIN_CREDENCIAL;
    }
    if ($texto === 'Cadastro de usuário não encontrado.') {
        fxRegistrarRecusaDoLogin('usuario-nao-encontrado', $login);
        return FX_LOGIN_CREDENCIAL;
    }
    if ($texto === 'Banco de configuração nao definido.' || $texto === 'Pasta da empresa não definida.') {
        fxRegistrarRecusaDoLogin($texto, $login);
        return FX_LOGIN_EMPRESA;
    }
    if (preg_match('/^Acesso não liberado em dias não úteis \(Feriado de (.+)\)$/u', $texto, $m)) {
        return 'Acesso não liberado hoje, feriado de ' . $m[1] . '.';
    }
    if (preg_match('/^Acesso não liberado neste horário \(Permitido : (\d{2}:\d{2})(?::\d{2})? às (\d{2}:\d{2})(?::\d{2})?\)$/u', $texto, $m)) {
        return 'Acesso liberado só das ' . $m[1] . ' às ' . $m[2] . '.';
    }
    if (preg_match('/^Desculpe, o acesso foi negado para este local\. \((.*)\)$/u', $texto, $m)) {
        fxRegistrarRecusaDoLogin('local-' . $m[1], $login);
        return 'Acesso não liberado deste local. Fale com a T.I.';
    }
    // Texto que o mapa não conhece (uma publicação nova, por exemplo) não vai
    // para a tela como veio: fica no log e a tela recebe a frase genérica.
    fxRegistrarRecusaDoLogin('fora-do-mapa: ' . $texto, $login);
    return FX_LOGIN_GENERICA;
}

// Troca o texto de cada alert('...') do $js do login pela mensagem da Fixar.
function fxMensagensDoLogin(string $js, string $login): string
{
    return preg_replace_callback(
        "/alert\\('((?:[^'\\\\]|\\\\.)*)'\\);/u",
        function (array $m) use ($login): string {
            $texto = fxMensagemDoLogin(stripslashes($m[1]), $login);
            return "alert('" . addcslashes($texto, "'\\") . "');";
        },
        $js
    );
}