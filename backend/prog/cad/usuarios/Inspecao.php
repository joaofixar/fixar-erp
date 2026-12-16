<?php

namespace Fx\Prog\Cad\Usuarios;

use Fx\Dominio\Acesso\Equipes;
use Fx\Dominio\Acesso\Historico;
use Fx\Dominio\Acesso\Visibilidade;
use Fx\Framework\Contexto;
use Fx\Framework\Seguranca\Acesso;
use Fx\Framework\Seguranca\Permissoes;
use Fx\Framework\Seguranca\Senha;

/**
 * O usuário no inspetor da bancada (modelo F): ACESSO (login, situação, administrador, último
 * acesso, senha, restrições), COMERCIAL (tipo, supervisor, equipes, o que vê, alçada) e EMPRESAS
 * (o perfil em cada uma); no painel, as permissões do perfil nesta empresa e o histórico do acesso.
 * A senha nunca sai: só se é a guardada em bcrypt ou a antiga, que vira bcrypt no próximo login.
 */
final class Inspecao
{
    public const TIPOS = array('N' => 'Normal', 'V' => 'Vendedor', 'S' => 'Supervisor', 'C' => 'Comprador', 'D' => 'Diretoria (importado)', 'P' => 'Promotor', '' => 'Normal');

    /** @return array<string, mixed>|null */
    public static function doUsuario(Contexto $contexto, string $id): ?array
    {
        $banco = $contexto->banco;
        if ($banco === null || !ctype_digit($id)) {
            return null;
        }
        $linhas = $banco->consultar(
            'SELECT u.C007_Id, u.C007_Login, u.C007_Nome, u.C007_Primeiro_Nome, u.C007_Cargo, u.C007_Ativo, u.C007_Senha, u.C007_Ultimo_Acesso,'
            . ' u.C007_Data_Alteracao_Senha, u.C007_Acesso_Hora_Inicio, u.C007_Acesso_Hora_Fim, u.C007_IP_Acesso, u.C007_Flag_Vendedor,'
            . ' s.C007_Primeiro_Nome AS supervisor FROM C007 u LEFT JOIN C007 s ON s.C007_Id = u.C007_C007_Id WHERE u.C007_Id = ?',
            array($id)
        );
        if (!is_array($linhas) || !isset($linhas[0])) {
            return null;
        }
        $u = $linhas[0];
        $usuario = (int) $id;
        $texto = static fn (string $coluna): string => trim((string) ($u[$coluna] ?? ''));
        $novo = Acesso::fonte($banco) !== null;
        $administrador = Acesso::administrador($banco, $usuario);
        $hash = Senha::ehHash($texto('C007_Senha'));
        $inicio = substr($texto('C007_Acesso_Hora_Inicio'), 0, 5);
        $fim = substr($texto('C007_Acesso_Hora_Fim'), 0, 5);
        $horario = $inicio !== '' && $fim !== '' && !($inicio === '00:00' && $fim === '00:00') ? $inicio . ' às ' . $fim : 'Qualquer hora';
        $acesso = array(
            array('rotulo' => 'Login', 'valor' => $texto('C007_Login')),
            array('rotulo' => 'Situação', 'valor' => $texto('C007_Ativo') === 'S' ? 'Ativo' : 'Inativo', 'tom' => $texto('C007_Ativo') === 'S' ? 'sucesso' : 'perigo'),
            array('rotulo' => 'Administrador', 'valor' => $administrador ? 'Sim' : 'Não') + ($administrador ? array('destaque' => true) : array()),
            array('rotulo' => 'Último acesso', 'valor' => self::quando($texto('C007_Ultimo_Acesso'))),
            array('rotulo' => 'Senha', 'valor' => $texto('C007_Senha') === '' ? 'Sem senha' : ($hash ? 'Protegida' : 'Antiga (renova no próximo login)'))
                + ($hash ? array() : array('tom' => 'atencao')),
            array('rotulo' => 'Horário', 'valor' => $horario),
            array('rotulo' => 'IP', 'valor' => $texto('C007_IP_Acesso') !== '' ? $texto('C007_IP_Acesso') : 'Qualquer'),
        );
        $equipes = array();
        if ($novo) {
            foreach (Equipes::listar($banco) as $equipe) {
                foreach ($equipe['membros'] as $membro) {
                    if ($membro['usuario'] === $usuario) {
                        $equipes[] = $equipe['nome'] . ($membro['papel'] === Equipes::RESPONSAVEL ? ' (responsável)' : '') . ($equipe['ativo'] ? '' : ' · inativa');
                    }
                }
            }
        }
        $vendedores = Visibilidade::vendedores($banco, $usuario, self::perfil($contexto, $usuario));
        $comercial = array(
            array('rotulo' => 'Tipo', 'valor' => self::TIPOS[$texto('C007_Flag_Vendedor')] ?? $texto('C007_Flag_Vendedor')),
            array('rotulo' => 'Supervisor', 'valor' => $texto('supervisor') !== '' ? $texto('supervisor') : '—'),
            array('rotulo' => 'Equipes', 'valor' => $novo ? ($equipes !== array() ? implode('; ', $equipes) : 'Nenhuma') : 'Depois da virada'),
            array('rotulo' => 'Clientes que vê', 'valor' => $vendedores === null ? 'Todos' : ($vendedores === array($usuario) ? 'Só os dele' : 'Os da equipe (' . count($vendedores) . ' vendedores)')),
            array('rotulo' => 'Aprova qualquer alçada', 'valor' => Visibilidade::semLimite($banco, $usuario) ? 'Sim' : 'Não'),
        );
        $empresas = $banco->consultar(
            "SELECT CONVERT(IFNULL(C004_Nome_Abreviado, C004_Nome_Empresa) USING utf8mb4) AS empresa, CONVERT(IFNULL(C021_Nome_Perfil, '') USING utf8mb4) AS perfil"
            . ' FROM C019 LEFT JOIN C004 ON C004_Id = C019_C004_Id LEFT JOIN C021 ON C021_Id = C019_C021_Id WHERE C019_C007_Id = ? ORDER BY C019_Ordem_Empresa, C019_Id',
            array($id)
        );
        $porEmpresa = array_map(static fn (array $l): array => array('rotulo' => trim((string) $l['empresa']), 'valor' => trim((string) $l['perfil'])), is_array($empresas) ? $empresas : array());
        $secoes = array(
            array('titulo' => 'Acesso', 'linhas' => $acesso),
            array('titulo' => 'Comercial', 'linhas' => $comercial),
            array('titulo' => 'Empresas', 'linhas' => $porEmpresa !== array() ? $porEmpresa : array(array('rotulo' => 'Nenhuma', 'valor' => 'Sem acesso a empresa', 'tom' => 'perigo'))),
        );
        $selos = array();
        if ($administrador) {
            $selos[] = 'Administrador';
        }
        if ($texto('C007_Ativo') !== 'S') {
            $selos[] = 'Inativo';
        }
        return array(
            'cabecalho' => array(
                'titulo' => $texto('C007_Primeiro_Nome') !== '' ? $texto('C007_Primeiro_Nome') : $texto('C007_Login'),
                'resumo' => array_values(array_filter(array(
                    array('rotulo' => 'Nome', 'valor' => $texto('C007_Nome')),
                    array('rotulo' => 'Cargo', 'valor' => $texto('C007_Cargo')),
                ), static fn (array $l): bool => $l['valor'] !== '')),
                'selos' => $selos,
            ),
            'secoes' => $secoes,
            'tabelas' => array(self::permissoes($contexto, $usuario), self::historico($contexto, $usuario)),
        );
    }

    /** O perfil do usuário na empresa da sessão (o primeiro da C019, como o legado). */
    private static function perfil(Contexto $contexto, int $usuario): int
    {
        $linhas = $contexto->banco?->consultar(
            'SELECT C019_C021_Id FROM C019 WHERE C019_C007_Id = ? AND C019_C004_Id = ? ORDER BY C019_Id LIMIT 1',
            array($usuario, $contexto->empresa)
        );
        return is_array($linhas) ? (int) ($linhas[0]['C019_C021_Id'] ?? 0) : 0;
    }

    /** As permissões que o usuário tem nesta empresa, agrupadas pelo módulo da C029. */
    private static function permissoes(Contexto $contexto, int $usuario): array
    {
        $banco = $contexto->banco;
        $ids = $banco === null ? array() : Permissoes::doPerfil($banco, self::perfil($contexto, $usuario), $usuario);
        $linhas = $ids === array() ? array() : $banco?->consultar(
            "SELECT C029_Id, CONVERT(IFNULL(C029_Grupo, '') USING utf8mb4) AS grupo, CONVERT(IFNULL(C029_Descricao_Acesso, '') USING utf8mb4) AS descricao, C029_Flag_Tipo"
            . ' FROM C029 WHERE C029_Id IN (' . implode(', ', array_map('intval', $ids)) . ') ORDER BY C029_Grupo, C029_Descricao_Acesso'
        );
        return array(
            'id' => 'permissoes',
            'titulo' => 'Permissões nesta empresa',
            'colunas' => array(array('rotulo' => 'Módulo'), array('rotulo' => 'Permissão'), array('rotulo' => 'Tipo'), array('rotulo' => 'Nº', 'numero' => true)),
            'linhas' => array_map(static fn (array $l): array => array(
                trim((string) $l['grupo']),
                trim((string) $l['descricao']),
                (string) ($l['C029_Flag_Tipo'] ?? '') === 'A' ? 'Ação' : 'Menu',
                (string) $l['C029_Id'],
            ), is_array($linhas) ? $linhas : array()),
        );
    }

    private static function historico(Contexto $contexto, int $usuario): array
    {
        $linhas = $contexto->banco === null || Acesso::fonte($contexto->banco) === null ? array() : Historico::de($contexto->banco, Historico::USUARIO, $usuario);
        return array(
            'id' => 'historico',
            'titulo' => 'Histórico do acesso',
            'colunas' => array(array('rotulo' => 'Quando'), array('rotulo' => 'Quem'), array('rotulo' => 'O quê'), array('rotulo' => 'Detalhe')),
            'linhas' => array_map(static fn (array $l): array => array(self::quando($l['quando']), $l['autor'], $l['acao'], $l['detalhe']), $linhas),
        );
    }

    private static function quando(string $valor): string
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})(?: (\d{2}):(\d{2}))?/', $valor, $m) !== 1 || $m[1] === '0000') {
            return 'Nunca';
        }
        return $m[3] . '/' . $m[2] . '/' . $m[1] . (isset($m[4]) ? ' ' . $m[4] . ':' . $m[5] : '');
    }
}
