<?php
namespace hardness;

// A Loja de apps fica em Configuração para o administrador (isRoot: o 63 no legado, a chave de
// administrador depois da virada, docs/adr/0061) ou o usuário de suporte.
// O flag de sessão do gVerificaRoot não entra: um Diretor não herda o root.
// O item de criar app sai. O grupo Apps entra depois de Gerencial.
// Cada atalho abre o endereço de hoje numa aba nova do navegador.

function fxEhRoot(array $acesso): bool
{
    $suporte = isset($acesso['suporte']) ? (string) $acesso['suporte'] : '';
    if (array_key_exists('root', $acesso)) {
        return !empty($acesso['root']) || $suporte === 'S';
    }
    $usuario = isset($acesso['usuario']) ? (string) $acesso['usuario'] : '';
    return $usuario === '63' || $suporte === 'S';
}

function fxTemPermissao(array $acesso, int $id): bool
{
    $ids = isset($acesso['permissoes']) && is_array($acesso['permissoes']) ? $acesso['permissoes'] : array();
    return !empty($ids[$id]) || !empty($ids[(string) $id]);
}

function fxAbrirFora(string $url): string
{
    $segura = str_replace(array('\\', "'"), array('\\\\', "\\'"), $url);
    return "window.open('{$segura}', '_blank', 'noopener,noreferrer');";
}

function fxAcaoDaLoja(): string
{
    return "abrirJanela(event, 'Loja Apps', '', menuId('lojaAppsCliente'), 'Loja Apps', '.: Loja Apps :.', '/sistema/personalizacaoLowCode/content/appsListarCliente/', '', 'full', false, 'topleft', false);";
}

function fxEhCriarApp($nome, $valor): bool
{
    if ((string) $nome === 'Loja Apps') {
        return true;
    }
    $texto = is_array($valor) ? implode(' ', array_map('strval', $valor)) : (string) $valor;
    return strpos($texto, "content/appsListar/'") !== false
        || strpos($texto, 'content/appsListar/",') !== false;
}

function fxItensApps(array $acesso): array
{
    $usuario = isset($acesso['usuario']) ? (int) $acesso['usuario'] : 0;
    if ($usuario <= 0) {
        return array();
    }
    $empresa = isset($acesso['empresa']) ? (int) $acesso['empresa'] : 0;
    $nivel = isset($acesso['nivel']) ? (int) $acesso['nivel'] : 0;
    $itens = array();
    if (fxTemPermissao($acesso, 304)) {
        $itens['Integrações'] = fxAbrirFora('/hardness3/integradores/');
    }
    if (fxTemPermissao($acesso, 306) && $nivel === 4) {
        $itens['Conexões MCP'] = fxAbrirFora('/gerencial/mcp/content/McpAdminStandalone/?ajax=true');
    }
    if (fxTemPermissao($acesso, 307)) {
        $itens['Webhooks'] = fxAbrirFora('/gerencial/webhooks/content/WebhooksAdminContent/?ajax=true');
    }
    if (fxTemPermissao($acesso, 203) && fxTemPermissao($acesso, 308)) {
        $itens['Apontamento PCP'] = fxAbrirFora('/apontamento/');
    }
    if (fxTemPermissao($acesso, 310)) {
        $itens['GNRE'] = fxAbrirFora(
            '/hardness3/aplicacoes/fiscal/gnre/public/?view=list&gnre_company=' . $empresa
        );
    }
    $itens['Reforma Tributária'] = fxAbrirFora('/hardness3/aplicacoes/fiscal/reformaTributaria/public/');
    $dashboard = isset($acesso['dashboard']) ? (string) $acesso['dashboard'] : '';
    if ($dashboard !== '') {
        $itens['Dashboard'] = fxAbrirFora($dashboard);
    }
    $painel = isset($acesso['painel']) ? (string) $acesso['painel'] : '';
    if ($painel !== '') {
        $itens['Painel TV'] = fxAbrirFora($painel);
    }
    return $itens;
}

function fxGrupoDepois(array $menu, string $depois, string $antes, string $nome, array $itens): array
{
    unset($menu[$nome]);
    $novo = array();
    $posto = false;
    $temDepois = isset($menu[$depois]);
    foreach ($menu as $grupo => $entradas) {
        if (!$posto && !$temDepois && $grupo === $antes) {
            $novo[$nome] = $itens;
            $posto = true;
        }
        $novo[$grupo] = $entradas;
        if ($grupo === $depois) {
            $novo[$nome] = $itens;
            $posto = true;
        }
    }
    if (!$posto) {
        $novo[$nome] = $itens;
    }
    return $novo;
}

function fxMontarMenu(array $menu, array $acesso): array
{
    foreach ($menu as $grupo => $itens) {
        if (!is_array($itens)) {
            continue;
        }
        foreach ($itens as $nome => $valor) {
            if (fxEhCriarApp($nome, $valor)) {
                unset($menu[$grupo][$nome]);
            }
        }
    }
    if (fxEhRoot($acesso)) {
        if (!isset($menu['Configuração']) || !is_array($menu['Configuração'])) {
            $menu['Configuração'] = array();
        }
        $menu['Configuração']['Loja de apps'] = fxAcaoDaLoja();
    }
    // O vendedor de fato fica só com as entradas doVendedor: sem o grupo Apps.
    $apps = fxEhVendedorDeFato($acesso) ? array() : fxItensApps($acesso);
    if ($apps) {
        return fxGrupoDepois($menu, 'Gerencial', 'Outros', 'Apps', $apps);
    }
    unset($menu['Apps']);
    return $menu;
}

function fxEhVendedorDeFato(array $acesso): bool
{
    return isset($acesso['vendedor']) && (string) $acesso['vendedor'] === 'V';
}

// As telas que a rota /fx/{modulo}/{tela}/ serve ao vendedor de fato: as das entradas doVendedor e as de
// apoio do shell (cad/usuario: Meu usuário e a conferência da sessão; etc/notificacoes: o sino; etc/email: a janela Enviar por e-mail, que confere a carteira). As listas filhas (contatos,
// endereços) vão pela rota da tela mãe e não precisam entrar aqui.
const FX_TELAS_DE_APOIO_DO_VENDEDOR = array('cad/usuario', 'etc/notificacoes', 'etc/email');

function fxTelaDoVendedor(array $entradas, string $modulo, string $tela): bool
{
    $alvo = $modulo . '/' . $tela;
    if (in_array($alvo, FX_TELAS_DE_APOIO_DO_VENDEDOR, true)) {
        return true;
    }
    foreach ($entradas as $entrada) {
        if (!empty($entrada['doVendedor']) && isset($entrada['tela']) && (string) $entrada['tela'] === $alvo) {
            return true;
        }
    }
    return false;
}

function fxLinhaUsuario($g): array
{
    if (isset($g['C007']) && is_array($g['C007'])) {
        return $g['C007'];
    }
    if (isset($g['c007']) && is_array($g['c007'])) {
        return $g['c007'];
    }
    return array();
}

function fxCarregarAtalhos(): void
{
    // Na base esta pasta fica ao lado do hardness3, em /var/www/html. No repositório ele está em src/.
    $raiz = dirname(__DIR__) . '/hardness3';
    if (!is_dir($raiz)) {
        $raiz = dirname(__DIR__, 2) . '/src/hardness3';
    }
    $arquivos = array(
        $raiz . '/dashboard-personalizado/config.php',
        $raiz . '/dashboard-personalizado/access.php',
        $raiz . '/painel-personalizado/config.php',
        $raiz . '/painel-personalizado/session.php',
    );
    foreach ($arquivos as $arquivo) {
        if (is_file($arquivo)) {
            require_once $arquivo;
        }
    }
}

function fxUrlDashboard($g): string
{
    fxCarregarAtalhos();
    if (!function_exists('dashboardPersonalizadoHabilitado')
        || !function_exists('dashboardPersonalizadoPodeAcessar')
        || !function_exists('dashboardPersonalizadoCriarTokenSessao')) {
        return '';
    }
    $empresa = isset($g['empresaAtual']) ? (int) $g['empresaAtual'] : 0;
    $linha = fxLinhaUsuario($g);
    $flag = isset($linha['C007_Flag_Vendedor']) ? (string) $linha['C007_Flag_Vendedor'] : '';
    $autorizacao = array(
        'usuario' => isset($g['usuarioAtual']) ? (int) $g['usuarioAtual'] : 0,
        'perfil' => isset($g['perfilUsuario']) ? (int) $g['perfilUsuario'] : 0,
        'root' => isset($g['isRoot']) ? !empty($g['isRoot']) : (isset($g['usuarioAtual']) && (int) $g['usuarioAtual'] === 63),
        'diretor' => (isset($g['nivelAlcada']) && (int) $g['nivelAlcada'] === 4) || $flag === 'D',
    );
    if (!dashboardPersonalizadoHabilitado($empresa) || !dashboardPersonalizadoPodeAcessar($autorizacao, $empresa)) {
        return '';
    }
    $token = dashboardPersonalizadoCriarTokenSessao();
    if (!is_string($token) || $token === '') {
        return '';
    }
    return '/hardness3/dashboard-personalizado/#session=' . $token;
}

function fxUrlPainel(): string
{
    fxCarregarAtalhos();
    if (!function_exists('painelPersonalizadoContexto')
        || !function_exists('painelPersonalizadoConfiguracao')
        || !function_exists('painelPersonalizadoPermitidos')
        || !function_exists('painelPersonalizadoCriarTokenSessao')) {
        return '';
    }
    $contexto = painelPersonalizadoContexto();
    $config = painelPersonalizadoConfiguracao(isset($contexto['empresa']) ? $contexto['empresa'] : 0);
    if (!painelPersonalizadoPermitidos($config, $contexto)) {
        return '';
    }
    $token = painelPersonalizadoCriarTokenSessao();
    if (!is_string($token) || $token === '') {
        return '';
    }
    return '/hardness3/painel.php#session=' . $token;
}

function fxAcessoDoShell($g): array
{
    $linha = fxLinhaUsuario($g);
    return array(
        'usuario' => isset($g['usuarioAtual']) ? $g['usuarioAtual'] : 0,
        'suporte' => isset($linha['C007_Usuario_Suporte']) ? $linha['C007_Usuario_Suporte'] : '',
        'root' => isset($g['isRoot']) ? !empty($g['isRoot']) : (isset($g['usuarioAtual']) && (string) $g['usuarioAtual'] === '63'),
        'permissoes' => isset($g['c029Ids']) && is_array($g['c029Ids']) ? $g['c029Ids'] : array(),
        'nivel' => isset($g['nivelAlcada']) ? $g['nivelAlcada'] : 0,
        'empresa' => isset($g['empresaAtual']) ? $g['empresaAtual'] : 0,
        'vendedor' => isset($linha['C007_Flag_Vendedor']) ? (string) $linha['C007_Flag_Vendedor'] : '',
    );
}

// A fonte única do menu (docs/adr/0024). Na base o backend fica em /backend; no repositório, uma pasta acima.
function fxEntradasDoMenu(): array
{
    foreach (array('/backend/menu/entradas.php', dirname(__DIR__) . '/menu/entradas.php') as $arquivo) {
        if (is_file($arquivo)) {
            return require $arquivo;
        }
    }
    return array();
}

// A tela do framework abre do jeito padrão. O título é o nome sem o recuo (&nbsp;&nbsp;> Certificados).
function fxAcaoDaTela(array $entrada): string
{
    list($modulo, $tela) = explode('/', (string) $entrada['tela']);
    $titulo = trim(ltrim(trim(html_entity_decode((string) $entrada['nome'], ENT_QUOTES, 'UTF-8'), " \u{a0}"), '> '));
    $titulo = str_replace(array('\\', "'"), array('\\\\', "\\'"), $titulo);
    $janela = empty($entrada['cheia']) ? "'auto', false, 'center'" : "'full', false, 'topleft', false";
    return "abrirJanela(event, divIdRootAberto(), '', menuId('{$tela}'), '{$titulo}', '.: {$titulo} :.', '/fx/{$modulo}/{$tela}/', '', {$janela});";
}

// As entradas que o perfil vê, na ordem da fonte: a C029 (uma, ou qualquer de uma lista), a alçada,
// o usuário e o recorte do vendedor de fato (só as entradas doVendedor). O menu e o Ir para (rota /fx/ir) leem daqui.
function fxEntradasDoPerfil(array $entradas, array $acesso): array
{
    $usuario = isset($acesso['usuario']) ? (int) $acesso['usuario'] : 0;
    $nivel = isset($acesso['nivel']) ? (int) $acesso['nivel'] : 0;
    $vendedorDeFato = fxEhVendedorDeFato($acesso);
    $liberadas = array();
    foreach ($entradas as $entrada) {
        $ids = isset($entrada['c029']) ? (array) $entrada['c029'] : array();
        $liberada = $ids === array();
        foreach ($ids as $id) {
            $liberada = $liberada || fxTemPermissao($acesso, (int) $id);
        }
        if (!$liberada
            || (isset($entrada['alcada']) && $nivel !== (int) $entrada['alcada'])
            || (isset($entrada['usuario']) && $usuario !== (int) $entrada['usuario'])
            || ($vendedorDeFato && empty($entrada['doVendedor']))) {
            continue;
        }
        $liberadas[] = $entrada;
    }
    return $liberadas;
}

// O menu do perfil no formato que o Hardness desenha: grupo => nome => ação, ou array('(F2)', ação).
function fxMenuDoPerfil(array $entradas, array $acesso): array
{
    $menu = array();
    foreach (fxEntradasDoPerfil($entradas, $acesso) as $entrada) {
        $acao = isset($entrada['tela']) ? fxAcaoDaTela($entrada) : (string) $entrada['legado'];
        $menu[$entrada['grupo']][$entrada['nome']] = isset($entrada['atalho']) ? array('(' . $entrada['atalho'] . ')', $acao) : $acao;
    }
    return $menu;
}

// O menu para o shell (rota /fx/menu): a tela do framework vai como tela; o resto, como ação.
function fxMenuEmJson(array $menu, array $entradas): array
{
    $daFonte = array();
    foreach ($entradas as $entrada) {
        $daFonte[$entrada['grupo'] . '|' . $entrada['nome']] = $entrada;
    }
    $grupos = array();
    foreach ($menu as $grupo => $itens) {
        $lista = array();
        foreach ((array) $itens as $nome => $valor) {
            $item = array('nome' => (string) $nome);
            if (is_array($valor)) {
                $item['atalho'] = trim((string) $valor[0], '()');
                $valor = $valor[1];
            }
            $fonte = $daFonte[$grupo . '|' . $nome] ?? null;
            // O código de transação (ADR 0048). A Loja e o grupo Apps não vêm da fonte e ficam sem.
            if (isset($fonte['codigo'])) {
                $item['codigo'] = (string) $fonte['codigo'];
            }
            $tela = isset($fonte['tela']) ? $fonte : null;
            if ($tela !== null) {
                $item['tela'] = $tela['tela'];
                $item['cheia'] = !empty($tela['cheia']);
            } else {
                $item['acao'] = (string) $valor;
            }
            $lista[] = $item;
        }
        $grupos[] = array('nome' => (string) $grupo, 'entradas' => $lista);
    }
    return array('grupos' => $grupos);
}

// O menu que o Hardness entrega é o do menu.php do fornecedor; o fx monta o dele da fonte única.
function fxMenuDoShell($menu, $g): array
{
    if (!is_array($g)) {
        $g = array();
    }
    $acesso = fxAcessoDoShell($g);
    $acesso['dashboard'] = fxUrlDashboard($g);
    $acesso['painel'] = fxUrlPainel();
    return fxMontarMenu(fxMenuDoPerfil(fxEntradasDoMenu(), $acesso), $acesso);
}
