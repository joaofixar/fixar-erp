<?php

namespace Fx\Prog\Cad\Empresas;

use Fx\Framework\Banco\Conexao;
use Fx\Framework\Contexto;

/**
 * A logomarca e as imagens do B2B, como o cad031 grava (prog/cad/cad031/form.php:640-700 e 840-920),
 * em dados_usuarios/{base}/imagens/logo:
 * - Logo: {id}.{ext}, que o DANFE e o PDF do pedido leem pela extensão do C004_Logo_Marca, e
 *   imagens/{id}_nfe.{ext}, que o pré-DANFE e o DAMDFE do Hardness leem (hardness/include/pasta_usuario.inc:164,
 *   nota_emitida2/gerar_pre_danfe.php:174, damdfe/imprimir_damdfe.php:109).
 * - Logo B2B: B2B_{id}.{ext} e B2B_Celular_{id}.{ext}, que o B2B lê pelo nome gravado na C004
 *   (outros/b2b/index.php:153). O legado dava à logo a extensão da imagem do celular; aqui cada uma
 *   leva a do seu conteúdo. O legado mandava as duas juntas; o framework exige todo arquivo de um
 *   comando, então são dois.
 * Os arquivos só tomam o lugar dos antigos depois do UPDATE.
 */
final class Logo
{
    public const LOGO = 'logo';
    public const B2B = 'logoB2B';
    public const CELULAR = 'celularB2B';
    public const NAO_E_IMAGEM = 'O arquivo tem de ser uma imagem PNG, JPG ou GIF.';
    public const NAO_GRAVOU = 'A imagem não foi gravada. Tente de novo.';
    public const TAMANHO_MAXIMO = 2 * 1024 * 1024;
    private const EXTENSOES = array('png', 'jpg', 'jpeg', 'gif');
    private const TIPOS = array(IMAGETYPE_PNG => 'png', IMAGETYPE_JPEG => 'jpg', IMAGETYPE_GIF => 'gif');

    public static function comandos(int $permissao): array
    {
        // O framework exige todo campo de arquivo de um comando: a logo do B2B e a do celular são dois.
        $imagem = static fn (string $id, string $rotulo) => array('id' => $id, 'rotulo' => $rotulo, 'tipo' => 'arquivo', 'extensoes' => self::EXTENSOES, 'obrigatorio' => true);
        return array(
            array('nome' => self::LOGO, 'rotulo' => 'Trocar logomarca', 'permissao' => $permissao,
                'descricao' => 'A logo do DANFE, do PDF do pedido e dos e-mails.',
                'campos' => array($imagem('logo', 'Logomarca'))),
            array('nome' => self::B2B, 'rotulo' => 'Trocar logo do B2B', 'permissao' => $permissao,
                'descricao' => 'A logo que o B2B mostra no computador.',
                'campos' => array($imagem('logo', 'Logo B2B'))),
            array('nome' => self::CELULAR, 'rotulo' => 'Trocar imagem do B2B no celular', 'permissao' => $permissao,
                'descricao' => 'A imagem que o B2B mostra no celular.',
                'campos' => array($imagem('celular', 'Imagem do celular'))),
        );
    }

    /** @param array<string, mixed> $dados o envio, com os arquivos {nome, origem} que a rota conferiu */
    public static function receber(string $comando, Contexto $contexto, Conexao $banco, string $id, array $dados): array
    {
        // [campo do envio, coluna da C004, nome do arquivo sem extensão]
        [$campo, $coluna, $base] = match ($comando) {
            self::LOGO => array('logo', 'C004_Logo_Marca', $id),
            self::B2B => array('logo', 'C004_Logo_Marca_B2B', 'B2B_' . $id),
            default => array('celular', 'C004_Imagem_Celular_B2B', 'B2B_Celular_' . $id),
        };
        $arquivo = is_array($dados[$campo] ?? null) ? $dados[$campo] : array();
        $origem = (string) ($arquivo['origem'] ?? '');
        // A extensão sai do conteúdo, não do nome: um PNG enviado como .gif fica .png.
        $tipo = is_file($origem) && (int) filesize($origem) <= self::TAMANHO_MAXIMO ? @getimagesize($origem) : false;
        $extensao = is_array($tipo) ? (self::TIPOS[$tipo[2]] ?? '') : '';
        if ($extensao === '') {
            return array('ok' => false, 'erros' => array($campo => self::NAO_E_IMAGEM));
        }
        $pasta = rtrim($contexto->dados, "/\\") . '/imagens/logo';
        // A logo guarda o nome enviado, como o legado (o Hardness só lê a extensão dele); as do B2B, o nome em disco.
        $nome = $comando === self::LOGO ? pathinfo(basename((string) ($arquivo['nome'] ?? '')), PATHINFO_FILENAME) . '.' . $extensao : $base . '.' . $extensao;
        $arquivos = array($base . '.' . $extensao => $origem);
        if ($comando === self::LOGO) {
            $arquivos['../' . $id . '_nfe.' . $extensao] = $origem;
        }
        if ($contexto->dados === '' || !(is_dir($pasta) || mkdir($pasta, 0770, true))) {
            return array('ok' => false, 'geral' => self::NAO_GRAVOU);
        }
        $temporarios = array();
        foreach ($arquivos as $destino => $copiada) {
            $temporarios[$destino] = $pasta . '/' . $destino . '.' . bin2hex(random_bytes(4)) . '.tmp';
            if (!copy($copiada, $temporarios[$destino])) {
                self::apagar($temporarios);
                return array('ok' => false, 'geral' => self::NAO_GRAVOU);
            }
        }
        if ($banco->executar("UPDATE C004 SET {$coluna} = ? WHERE C004_Id = ?", array(mb_substr($nome, 0, 80), $id)) === false) {
            self::apagar($temporarios);
            return array('ok' => false, 'geral' => self::NAO_GRAVOU);
        }
        foreach ($temporarios as $destino => $temporario) {
            rename($temporario, $pasta . '/' . $destino);
        }
        return array('ok' => true, 'chave' => $id);
    }

    /** @param array<string, string> $temporarios */
    private static function apagar(array $temporarios): void
    {
        foreach ($temporarios as $temporario) {
            if (is_file($temporario)) {
                unlink($temporario);
            }
        }
    }
}
