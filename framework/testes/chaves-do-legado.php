<?php

// As chaves que o login atual grava, mais a alçada que doLegado já lê (ADR 0027).
// A conexão é o banco falso. O mapa é o que o chamador recebe; reler devolve os quatro números.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once __DIR__ . '/apoio/teste-de-tela.php';

use Fx\Framework\Seguranca\Sessao;

// Quarta de manhã em Fortaleza: horário preenchido entra, e o dia não é fim de semana.
$aberta = (new DateTimeImmutable('2026-12-09 10:00:00', new DateTimeZone('America/Fortaleza')))->getTimestamp();

$banco = (new BancoFalso())
    ->quando('FROM C007', array(array(
        'C007_Id' => '7',
        'C007_Senha' => password_hash('segredo', PASSWORD_BCRYPT),
        'C007_Ativo' => 'S',
        'C007_IP_Acesso' => '',
        'C007_Nome' => 'Ana Silva',
        'C007_Primeiro_Nome' => 'Ana',
        'C007_Flag_Vendedor' => 'S',
        'C007_Cargo' => 'Compras',
        'C007_Usuario_Suporte' => 'N',
        'C007_Acesso_Hora_Inicio' => '08:00:00',
        'C007_Acesso_Hora_Fim' => '18:00:00',
    )))
    ->quando('FROM C019', array(
        array(
            'C019_C004_Id' => '1',
            'C019_C021_Id' => '57',
            'C021_Id' => '57',
            'C019_Ordem_Empresa' => '1',
            'C004_Id' => '1',
            'C004_Ordem_Empresa' => '1',
            'C004_Flag_Ativo' => 'S',
            'C004_Nome_Empresa' => 'Fixar',
            'C004_Caminho_Sistema' => 'fixar',
            'C004_Banco_Configuracao' => 'e001',
        ),
        array(
            'C019_C004_Id' => '20',
            'C019_C021_Id' => '8',
            'C021_Id' => '8',
            'C019_Ordem_Empresa' => '2',
            'C004_Id' => '20',
            'C004_Ordem_Empresa' => '2',
            'C004_Flag_Ativo' => 'S',
            'C004_Nome_Empresa' => 'Filial',
            'C004_Caminho_Sistema' => 'filial',
            'C004_Banco_Configuracao' => 'e020',
        ),
    ));

$sessao = Sessao::entrar($banco, 'ana', 'segredo', $aberta, '127.0.0.1');
exigir($sessao instanceof Sessao, 'a entrada abre a sessao');

// A ordem é a das atribuições do login, e no fim a alçada numérica que a entrada não grava.
$chaves = $sessao->chaves();
exigir($chaves === array(
    'Modulo_NFe' => 'S',
    'Usuario_Atual' => '7',
    'Nome_Usuario' => 'Ana Silva',
    'Primeiro_Nome_Usuario' => 'Ana',
    'Alcada_Usuario' => 'S',
    'Cargo_Usuario' => '  -   (  Compras  )',
    'Perfil_Usuario' => '57',
    'Empresa_Atual' => '1',
    'Empresa_Logada' => '1',
    'Nome_Empresa_Atual' => 'Fixar',
    'Banco_Dados' => '',
    'sb' => '',
    'nWidth_Padrao' => '',
    'nHeight_Padrao' => '',
    'Pasta_Empresa' => 'fixar',
    'cBd_Configuracao' => 'e001',
    'Usuario_Suporte' => 'N',
    'User_Suport' => '',
    'Usuario_Contador' => '',
    'Empresa_Usuaria' => '',
    'Data_Hora_Login' => $aberta,
    'Cliente_Atual' => null,
    'Cliente_Atual_Contato' => null,
    'Usuario_Alcada' => 'S',
    'Acesso_Hora_Inicio' => '08:00:00',
    'Acesso_Hora_Fim' => '18:00:00',
    'URL_Historico' => '',
    'URL_Tipo_Historico' => '',
    'URL_Descricao_Historico' => '',
    'URL_Entidade_Principal' => '',
    'Pagina_Monta_Consulta' => '',
    'Chave_Pagina_Monta_Consulta' => '',
    'PaginaQueIniciou' => '',
    'nivelAlcadaUsuarioSistema' => 0,
), 'as chaves da entrada sao as do login, com a alcada zero');

$relida = Sessao::doLegado($chaves);
exigir(
    array($relida->empresa, $relida->usuario, $relida->perfil, $relida->alcada) === array(1, 7, 57, 0),
    'reler as chaves devolve a mesma empresa, usuario, perfil e alcada'
);

// Trocar de empresa muda o id, o nome, a pasta, o banco e o perfil. O usuário fica.
$trocada = $sessao->trocarEmpresa($banco, 20);
exigir($trocada instanceof Sessao, 'a troca devolve outra sessao');
$daFilial = $trocada->chaves();
exigir($daFilial === array(
    'Modulo_NFe' => 'S',
    'Usuario_Atual' => '7',
    'Nome_Usuario' => 'Ana Silva',
    'Primeiro_Nome_Usuario' => 'Ana',
    'Alcada_Usuario' => 'S',
    'Cargo_Usuario' => '  -   (  Compras  )',
    'Perfil_Usuario' => '8',
    'Empresa_Atual' => '20',
    'Empresa_Logada' => '20',
    'Nome_Empresa_Atual' => 'Filial',
    'Banco_Dados' => '',
    'sb' => '',
    'nWidth_Padrao' => '',
    'nHeight_Padrao' => '',
    'Pasta_Empresa' => 'filial',
    'cBd_Configuracao' => 'e020',
    'Usuario_Suporte' => 'N',
    'User_Suport' => '',
    'Usuario_Contador' => '',
    'Empresa_Usuaria' => '',
    'Data_Hora_Login' => $aberta,
    'Cliente_Atual' => null,
    'Cliente_Atual_Contato' => null,
    'Usuario_Alcada' => 'S',
    'Acesso_Hora_Inicio' => '08:00:00',
    'Acesso_Hora_Fim' => '18:00:00',
    'URL_Historico' => '',
    'URL_Tipo_Historico' => '',
    'URL_Descricao_Historico' => '',
    'URL_Entidade_Principal' => '',
    'Pagina_Monta_Consulta' => '',
    'Chave_Pagina_Monta_Consulta' => '',
    'PaginaQueIniciou' => '',
    'nivelAlcadaUsuarioSistema' => 0,
), 'depois da troca a empresa muda e o usuario fica');
$relidaFilial = Sessao::doLegado($daFilial);
exigir(
    array($relidaFilial->empresa, $relidaFilial->usuario, $relidaFilial->perfil, $relidaFilial->alcada) === array(20, 7, 8, 0),
    'reler as chaves da troca devolve a empresa nova e o mesmo usuario'
);
exigir($chaves['Nome_Empresa_Atual'] === 'Fixar' && $chaves['Empresa_Atual'] === '1', 'a sessao de origem continua na Fixar');
