<?php

// O acesso próprio (docs/adr/0061) sem banco: as tabelas batem com infra/banco/acessos.sql e a
// subida aplica o arquivo; o catálogo liga cada chave a uma C029; o tipo comercial vai e volta
// pela letra do legado; a conta do legado é classificada como o legado a trata.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Dominio\Acesso\Catalogo;
use Fx\Dominio\Acesso\Comercial;
use Fx\Dominio\Acesso\Estrutura;
use Fx\Dominio\Acesso\Fonte;
use Fx\Dominio\Acesso\Importacao;
use Fx\Framework\Seguranca\Acesso;
use Fx\Framework\Seguranca\Recusa;
use Fx\Framework\Seguranca\Sessao;

// --- Estrutura: o mesmo DDL no arquivo da subida do banco e no código.
$raiz = dirname(__DIR__, 2);
$arquivo = (string) file_get_contents($raiz . '/infra/banco/acessos.sql');
$normal = static fn (string $sql): string => trim((string) preg_replace('/\s+/', ' ', $sql));
foreach (Estrutura::TABELAS as $ddl) {
    exigir(str_contains($normal($arquivo), $normal($ddl) . ';'), 'infra/banco/acessos.sql tem o mesmo DDL: ' . substr($ddl, 0, 60));
}
exigir(substr_count($arquivo, 'CREATE TABLE') === count(Estrutura::TABELAS), 'nenhuma tabela a mais no arquivo');
foreach (array('docker-compose.yml', 'infra/docker/db/Dockerfile', 'infra/docker/db/subir.sh', 'infra/banco/subir-com-rotinas.sh') as $subida) {
    exigir(str_contains((string) file_get_contents($raiz . '/' . $subida), 'acessos'), $subida . ' aplica as tabelas do acesso');
}

// --- Catálogo: C029 sem nome vira legado.N e volta; a nomeada vence e volta.
exigir(Catalogo::chaveDaC029(84) === 'legado.84', 'C029 sem nome vira legado.N');
exigir(Catalogo::c029DaChave('legado.84') === 84, 'legado.N volta para a C029');
exigir(Catalogo::c029DaChave('legado.x') === null && Catalogo::c029DaChave('legado.0') === null, 'legado.N inválida não vira C029');
exigir(Catalogo::c029DaChave('nao.existe') === null, 'chave desconhecida não vira C029');
$nomeadas = array('config.usuarios' => array('Usuários e perfis', 'Configuração', 84));
exigir(Catalogo::chaveDaC029(84, $nomeadas) === 'config.usuarios', 'a nomeada vence a legado.N');
exigir(Catalogo::c029DaChave('config.usuarios', $nomeadas) === 84, 'a nomeada volta para a C029');
$vistas = array();
foreach (Catalogo::NOMEADAS as $chave => $dados) {
    exigir(preg_match('/^[a-z]+(\.[a-z_]+)+$/', $chave) === 1 && !str_starts_with($chave, Catalogo::PREFIXO_LEGADO), 'chave com nome de verdade: ' . $chave);
    exigir(!isset($vistas[$dados[2]]), 'uma chave por C029: ' . $dados[2]);
    $vistas[$dados[2]] = true;
}

// normalizar troca legado.N pela nomeada nos perfis, sem duplicar quem já tinha as duas.
$banco = new BancoFalso();
exigir(Catalogo::normalizar($banco, $nomeadas), 'normalizar roda');
$passos = implode("\n", $banco->passos);
exigir(str_contains($passos, "UPDATE fx_perfil_permissao SET permissao = 'config.usuarios' WHERE permissao = 'legado.84'"), 'normalizar renomeia: ' . $passos);
exigir(strpos($passos, 'DELETE a FROM fx_perfil_permissao') < strpos($passos, 'UPDATE fx_perfil_permissao'), 'normalizar tira a duplicada antes');

// --- Comercial: a letra do legado vai e volta.
foreach (array('V' => 'vendedor', 'S' => 'supervisor', 'D' => 'diretor', 'C' => 'comprador', 'P' => 'p') as $letra => $tipo) {
    exigir(Comercial::tipo($letra) === $tipo && Comercial::letra($tipo) === $letra, 'tipo ' . $tipo . ' ida e volta');
}
exigir(Comercial::tipo('N') === '' && Comercial::tipo('') === '' && Comercial::letra('') === 'N', 'usuário comum é N');

// --- Conta: root e hard_* são do sistema; com cliente (C007_D024_Id), do portal.
exigir(Importacao::conta(array('C007_Login' => 'root')) === 'sistema', 'root é do sistema');
exigir(Importacao::conta(array('C007_Login' => 'HARD_suporte')) === 'sistema', 'hard_* é do sistema');
exigir(Importacao::conta(array('C007_Login' => 'maria', 'C007_D024_Id' => '55')) === 'portal', 'conta com cliente é do portal');
exigir(Importacao::conta(array('C007_Login' => 'maria', 'C007_D024_Id' => '0')) === 'pessoa', 'conta comum');
exigir(Importacao::hora('00:00:00') === null && Importacao::hora('') === null && Importacao::hora('08:00:00') === '08:00:00', 'hora zerada é sem restrição');

// Depois da virada a conta vem da fx_usuario, e as travas de ausente e de dispositivo seguem na C007.
Acesso::registrar(new Fonte());
$virado = (new BancoFalso())
    ->quando('FROM fx_acesso_estado', array(array('valor' => 'fx')))
    ->quando('FROM fx_usuario u', array(array(
        'id' => '7', 'senha' => password_hash('segredo', PASSWORD_BCRYPT), 'ativo' => '1', 'ip_acesso' => '', 'hora_inicio' => null, 'hora_fim' => null,
        'dias_nao_uteis' => '1', 'calendario' => null, 'nome' => 'Ana', 'primeiro_nome' => 'Ana', 'cargo' => '', 'administrador' => '1', 'conta' => 'pessoa', 'tipo' => '',
    )))
    ->quando('FROM fx_usuario_empresa', array(array('C019_C004_Id' => '1', 'C019_C021_Id' => '57', 'C004_Id' => '1', 'C004_Flag_Ativo' => 'S')))
    ->quando('FROM C007', array(array('C007_Flag_Ausente' => 'S', 'C007_Dispositivo_Acesso' => '0')));
$r = Sessao::entrar($virado, 'ana', 'segredo', 1_800_000_000, '10.0.0.1');
exigir($r instanceof Recusa && $r->mensagem === 'Usuário marcado como ausente. Fale com a gerência.', 'ausente é recusado depois da virada: ' . json_encode($r));
exigir(str_contains($virado->ultima('FROM C007'), "C007_Id = '7'"), 'as marcas são as da C007 da pessoa');

echo "ok\n";
