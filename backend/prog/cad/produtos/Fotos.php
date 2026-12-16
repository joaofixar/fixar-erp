<?php

namespace Fx\Prog\Cad\Produtos;

use Fx\Framework\Contexto;

/**
 * As fotos do produto no bucket do ERP (Cloudflare R2, ADR 0058), em vez do disco do legado
 * (T172 em dados_usuarios). Cada foto é um arquivo privado em produtos/{D001_Id}/fotos/ e uma
 * linha da fx_produto_foto; quem mostra pede um endereço temporário. A ficha envia e remove
 * pelo inspetor: o navegador já manda o WebP reduzido, a rota confere de novo o que chega.
 *
 * Quem troca foto é quem altera o produto (Regras::travado: 187 no pré-cadastro, senão 186).
 */
final class Fotos
{
    public const TAMANHO_MAXIMO = 4 * 1024 * 1024;
    public const LADO_MAXIMO = 2400;
    public const MAXIMO = 12;
    public const TIPO = 'image/webp';
    public const VALIDADE = 3600;
    /** Os comandos da ficha e o campo arquivo do envio. */
    public const ENVIAR = 'foto';
    public const REMOVER = 'semFoto';
    public const CAMPO = 'imagem';
    public const CAMPO_DA_FOTO = 'foto';
    public const RECUSADA = 'A foto tem de ser um WebP de até 4 MB e 2400 px de lado.';
    public const CHEIO = 'O produto já tem ' . self::MAXIMO . ' fotos. Remova uma antes de enviar outra.';
    public const NAO_GRAVOU = 'A foto não foi gravada. Tente de novo.';
    public const NAO_REMOVEU = 'A foto não foi removida. Tente de novo.';
    public const NAO_ACHADA = 'Esta foto não é deste produto.';
    public const SEM_PRODUTO = 'Grave o produto antes de enviar fotos.';
    public const INDISPONIVEL = 'As fotos não estão disponíveis neste ambiente.';

    /** Os comandos escondidos da barra (o inspetor os usa). Sem armazenador, nenhum. */
    public static function comandos(Contexto $contexto): array
    {
        if ($contexto->armazenador === null) {
            return array();
        }
        return array(
            array('nome' => self::ENVIAR, 'rotulo' => 'Adicionar foto', 'permissao' => null, 'escondido' => true, 'campos' => array(
                array('id' => self::CAMPO, 'rotulo' => 'Foto', 'tipo' => 'arquivo', 'extensoes' => array('webp')),
            )),
            array('nome' => self::REMOVER, 'rotulo' => 'Remover foto', 'permissao' => null, 'escondido' => true, 'perigo' => true),
        );
    }

    /**
     * O que o inspetor diz à ficha sobre o envio: os nomes dos comandos e se a pessoa pode.
     *
     * @return array{enviar: string, remover: string, permitido: bool, motivo?: string}|null
     */
    public static function envio(Contexto $contexto, string $id): ?array
    {
        if ($contexto->armazenador === null) {
            return null;
        }
        $recusa = Regras::travado($contexto, $id);
        $envio = array('enviar' => self::ENVIAR, 'remover' => self::REMOVER, 'permitido' => $recusa === null);
        if ($recusa !== null) {
            $envio['motivo'] = $recusa;
        }
        return $envio;
    }

    /** @return list<array{id: string, url: string, titulo: string}> */
    public static function lista(Contexto $contexto, string $id): array
    {
        $armazenador = $contexto->armazenador;
        if ($armazenador === null || $contexto->banco === null || !ctype_digit($id)) {
            return array();
        }
        $linhas = $contexto->banco->consultar('SELECT id, chave, nome FROM fx_produto_foto WHERE produto_id = ' . $id . ' ORDER BY ordem, id LIMIT ' . self::MAXIMO);
        $fotos = array();
        foreach (is_array($linhas) ? $linhas : array() as $linha) {
            $fotos[] = array(
                'id' => (string) $linha['id'],
                'url' => $armazenador->endereco((string) $linha['chave'], self::VALIDADE),
                'titulo' => (string) ($linha['nome'] ?? ''),
            );
        }
        return $fotos;
    }

    /** @return array{ok: bool, chave?: string, erros?: array<string, string>, geral?: string} */
    public static function adicionar(Contexto $contexto, string $id, array $imagem): array
    {
        $recusa = self::recusa($contexto, $id);
        if ($recusa !== null) {
            return array('ok' => false, 'geral' => $recusa);
        }
        $banco = $contexto->banco;
        $contagem = $banco->consultar('SELECT COUNT(*) AS total FROM fx_produto_foto WHERE produto_id = ' . $id);
        $total = is_array($contagem) && isset($contagem[0]) ? (int) ($contagem[0]['total'] ?? 0) : 0;
        if ($total >= self::MAXIMO) {
            return array('ok' => false, 'geral' => self::CHEIO);
        }
        $conteudo = self::webpConferido((string) ($imagem['origem'] ?? ''));
        if ($conteudo === null) {
            return array('ok' => false, 'erros' => array(self::CAMPO => self::RECUSADA));
        }
        $chave = 'produtos/' . $id . '/fotos/' . bin2hex(random_bytes(12)) . '.webp';
        if (!$contexto->armazenador->guardar($chave, $conteudo, self::TIPO)) {
            return array('ok' => false, 'geral' => self::NAO_GRAVOU);
        }
        $nome = mb_substr(trim((string) ($imagem['nome'] ?? '')), 0, 150);
        $gravou = $banco->executar(
            'INSERT INTO fx_produto_foto (produto_id, chave, nome, ordem, criado_por) VALUES (?, ?, ?, ?, ?)',
            array((int) $id, $chave, $nome, $total, $contexto->usuario),
        );
        if ($gravou === false) {
            // Sem a linha, o arquivo não aparece em lugar nenhum: sai do bucket.
            $contexto->armazenador->apagar($chave);
            return array('ok' => false, 'geral' => self::NAO_GRAVOU);
        }
        return array('ok' => true, 'chave' => $id);
    }

    /** @return array{ok: bool, chave?: string, geral?: string} */
    public static function remover(Contexto $contexto, string $id, string $foto): array
    {
        $recusa = self::recusa($contexto, $id);
        if ($recusa !== null) {
            return array('ok' => false, 'geral' => $recusa);
        }
        if (!ctype_digit($foto)) {
            return array('ok' => false, 'geral' => self::NAO_ACHADA);
        }
        $linhas = $contexto->banco->consultar('SELECT chave FROM fx_produto_foto WHERE id = ' . $foto . ' AND produto_id = ' . $id . ' LIMIT 1');
        if (!is_array($linhas) || !isset($linhas[0])) {
            return array('ok' => false, 'geral' => self::NAO_ACHADA);
        }
        if (!$contexto->armazenador->apagar((string) $linhas[0]['chave'])) {
            return array('ok' => false, 'geral' => self::NAO_REMOVEU);
        }
        if ($contexto->banco->executar('DELETE FROM fx_produto_foto WHERE id = ' . $foto . ' AND produto_id = ' . $id) === false) {
            return array('ok' => false, 'geral' => self::NAO_REMOVEU);
        }
        return array('ok' => true, 'chave' => $id);
    }

    /** Sem armazenador, sem produto gravado ou sem a permissão de alterar produto: o motivo. */
    private static function recusa(Contexto $contexto, string $id): ?string
    {
        if ($contexto->armazenador === null || $contexto->banco === null) {
            return self::INDISPONIVEL;
        }
        if (!ctype_digit($id)) {
            return self::SEM_PRODUTO;
        }
        $existe = $contexto->banco->consultar('SELECT D001_Id FROM D001 WHERE D001_Id = ' . $id . ' LIMIT 1');
        if (!is_array($existe) || !isset($existe[0])) {
            return self::SEM_PRODUTO;
        }
        return Regras::travado($contexto, $id);
    }

    /** O conteúdo, se for WebP de até 4 MB e 2400 px de lado; confere pelo conteúdo, não pelo nome. */
    private static function webpConferido(string $origem): ?string
    {
        if ($origem === '' || !is_file($origem)) {
            return null;
        }
        $tamanho = filesize($origem);
        if ($tamanho === false || $tamanho === 0 || $tamanho > self::TAMANHO_MAXIMO) {
            return null;
        }
        $conteudo = file_get_contents($origem);
        if ($conteudo === false) {
            return null;
        }
        $medida = @getimagesizefromstring($conteudo);
        if (!is_array($medida) || $medida[2] !== IMAGETYPE_WEBP || $medida[0] > self::LADO_MAXIMO || $medida[1] > self::LADO_MAXIMO) {
            return null;
        }
        return $conteudo;
    }
}
