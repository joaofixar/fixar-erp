<?php

namespace Fx\Prog\Ven\Crm;

use Fx\Dominio\Vendas\AlcadaDoDocumento;
use Fx\Framework\Contexto;

/**
 * A alçada do documento para quem está na sessão (o perfil é o C007_Flag_Vendedor do usuário),
 * com a C031 da empresa. Toma o lugar das pontes alcada-legado.ts e aprovar-legado.ts.
 */
final class AlcadaDaSessao
{
    /** @return array<string, string> */
    public static function configuracao(Contexto $contexto): array
    {
        $config = array();
        foreach (AlcadaDoDocumento::chavesDaConfiguracao() as $chave) {
            $config[$chave] = $contexto->configuracao($chave);
        }
        return $config;
    }

    /** Só lê: a janela mostra se exige aprovação. */
    public static function avaliar(Contexto $contexto, string $tipo, string $id): array|string
    {
        if ($contexto->banco === null) {
            return AlcadaDoDocumento::FALHA;
        }
        return AlcadaDoDocumento::avaliar($contexto->banco, $tipo, $id, $contexto->usuario, self::configuracao($contexto));
    }

    /** Confere e grava a liberação (0 dentro, 4 fora), a alçada pedida e o motivo. */
    public static function conferir(Contexto $contexto, string $tipo, string $id): array|string
    {
        if ($contexto->banco === null) {
            return AlcadaDoDocumento::FALHA;
        }
        return AlcadaDoDocumento::conferir($contexto->banco, $tipo, $id, $contexto->usuario, self::configuracao($contexto));
    }

    public static function aprovar(Contexto $contexto, string $tipo, string $id): ?string
    {
        if ($contexto->banco === null) {
            return AlcadaDoDocumento::FALHA_APROVAR;
        }
        return AlcadaDoDocumento::aprovar($contexto->banco, $tipo, $id, $contexto->usuario, $contexto->configuracao('precopadraoVendaProduto'));
    }
}
