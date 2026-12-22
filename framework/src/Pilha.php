<?php

namespace Fx\Framework;

final class Pilha
{
    private const ORDEM = array('app', 'global', 'perfil', 'usuario');

    public static function aplicar(Definicao $definicao, array $camadas): Definicao
    {
        if ($definicao->tipo === 'formulario') {
            $campos = $definicao->campos;
            foreach (self::ORDEM as $nome) {
                if (!isset($camadas[$nome]) || !is_array($camadas[$nome])) {
                    continue;
                }
                $campos = self::camadaFormulario($campos, $camadas[$nome]);
            }
            return self::repor($definicao, $definicao->colunas, $campos);
        }

        $colunas = $definicao->colunas;
        foreach (self::ORDEM as $nome) {
            if (!isset($camadas[$nome]) || !is_array($camadas[$nome])) {
                continue;
            }
            $colunas = self::camadaGrade($colunas, $camadas[$nome]);
        }
        return self::repor($definicao, $colunas, $definicao->campos);
    }

    /**
     * app.php e global.php valem para todos; perfil/<id>.php e usuario/<id>.php só para aquele perfil e usuário.
     */
    public static function doDiretorio(string $diretorio, int $perfil = 0, int $usuario = 0): array
    {
        $arquivos = array(
            'app' => 'app.php',
            'global' => 'global.php',
            'perfil' => $perfil > 0 ? 'perfil' . DIRECTORY_SEPARATOR . $perfil . '.php' : '',
            'usuario' => $usuario > 0 ? 'usuario' . DIRECTORY_SEPARATOR . $usuario . '.php' : '',
        );
        $camadas = array();
        foreach (self::ORDEM as $nome) {
            if ($arquivos[$nome] === '') {
                continue;
            }
            $arquivo = $diretorio . DIRECTORY_SEPARATOR . $arquivos[$nome];
            if (!is_file($arquivo)) {
                continue;
            }
            $camada = include $arquivo;
            if (is_array($camada)) {
                $camadas[$nome] = $camada;
            }
        }
        return $camadas;
    }

    private static function repor(Definicao $origem, array $colunas, array $campos): Definicao
    {
        return new Definicao(
            tipo: $origem->tipo,
            colunas: $colunas,
            origem: $origem->origem,
            extra: $origem->extra,
            filtros: $origem->filtros,
            tabela: $origem->tabela,
            chave: $origem->chave,
            campos: $campos,
            travar: $origem->travar,
            dependencias: $origem->dependencias,
            filtroObrigatorio: $origem->filtroObrigatorio,
            vinculo: $origem->vinculo,
            ligadas: $origem->ligadas,
            marcacao: $origem->marcacao,
            contar: $origem->contar,
            conforme: $origem->conforme,
        );
    }

    private static function camadaGrade(array $colunas, array $camada): array
    {
        $ocultar = isset($camada['ocultar']) && is_array($camada['ocultar']) ? $camada['ocultar'] : array();
        if ($ocultar !== array()) {
            $colunas = array_values(array_filter(
                $colunas,
                static function ($coluna) use ($ocultar): bool {
                    if (!is_array($coluna)) {
                        return false;
                    }
                    $valor = isset($coluna['colunaValor']) ? (string) $coluna['colunaValor'] : '';
                    return !in_array($valor, $ocultar, true);
                }
            ));
        }
        if (isset($camada['acrescentar']) && is_array($camada['acrescentar'])) {
            foreach ($camada['acrescentar'] as $nova) {
                if (!is_array($nova)) {
                    continue;
                }
                $valor = isset($nova['colunaValor']) ? (string) $nova['colunaValor'] : '';
                $trocou = false;
                foreach ($colunas as $indice => $coluna) {
                    $atual = is_array($coluna) && isset($coluna['colunaValor']) ? (string) $coluna['colunaValor'] : '';
                    if ($valor !== '' && $atual === $valor) {
                        $colunas[$indice] = $nova;
                        $trocou = true;
                        break;
                    }
                }
                if (!$trocou) {
                    $colunas[] = $nova;
                }
            }
        }
        if (isset($camada['rotulos']) && is_array($camada['rotulos'])) {
            foreach ($colunas as $indice => $coluna) {
                if (!is_array($coluna)) {
                    continue;
                }
                $valor = isset($coluna['colunaValor']) ? (string) $coluna['colunaValor'] : '';
                if (array_key_exists($valor, $camada['rotulos'])) {
                    $colunas[$indice]['colunaTitulo'] = (string) $camada['rotulos'][$valor];
                }
            }
        }
        return $colunas;
    }

    private static function camadaFormulario(array $campos, array $camada): array
    {
        if (isset($camada['ocultar']) && is_array($camada['ocultar'])) {
            foreach ($camada['ocultar'] as $id) {
                unset($campos[$id]);
            }
        }
        if (isset($camada['acrescentar']) && is_array($camada['acrescentar'])) {
            foreach ($camada['acrescentar'] as $id => $campo) {
                if (is_array($campo)) {
                    $campos[$id] = $campo;
                }
            }
        }
        if (isset($camada['rotulos']) && is_array($camada['rotulos'])) {
            foreach ($camada['rotulos'] as $id => $rotulo) {
                if (isset($campos[$id]) && is_array($campos[$id])) {
                    $campos[$id]['label'] = (string) $rotulo;
                }
            }
        }
        return $campos;
    }
}
