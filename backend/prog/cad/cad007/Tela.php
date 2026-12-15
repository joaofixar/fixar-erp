<?php

namespace Fx\Prog\Cad\Cad007;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;

/**
 * Certificados (T140). Edita em ficha: no legado a janela tem a aba Produtos (cad007tab02,
 * tab.php:36-54), que aqui é a lista filha da T303, com o formulário ao lado.
 */
final class Tela extends Base
{
    public const ABRIR = 'abrir';
    public const SEM_ARQUIVO = 'Este certificado não tem arquivo guardado.';

    private const TIPOS = array(
        'pdf' => 'application/pdf',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
    );

    public function permissao(): ?int
    {
        // Sem C029 própria para gravar: Regras::recusa decide pela 186/187 e pelo pré-cadastro.
        return null;
    }

    public function titulo(): string
    {
        return 'Novo certificado';
    }

    public function nome(): string
    {
        return 'Certificados';
    }

    public function tituloEditar(): string
    {
        return 'Certificado';
    }

    public function edicao(): string
    {
        return 'ficha';
    }

    public function exclui(): bool
    {
        return true;
    }

    public function filhas(): array
    {
        return array('produtos' => array(
            'rotulo' => 'Produtos',
            'tela' => 'cad/certificadoprodutos',
            'coluna' => 'T303_T140_Id',
            'edicao' => 'aoLado',
        ));
    }

    /** O abreCertificado do legado (grid_func-ajax.php:33-52), na barra da ficha. */
    public function comandos(Contexto $contexto, ?string $acaoId): array
    {
        return array(array('nome' => self::ABRIR, 'rotulo' => 'Abrir arquivo', 'permissao' => null, 'arquivo' => true));
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        if ($nome !== self::ABRIR) {
            return null;
        }
        $id = (string) ($dados['chave'] ?? '');
        $linhas = ctype_digit($id) && $contexto->banco !== null
            ? $contexto->banco->consultar('SELECT T140_Nome_Arquivo AS nome FROM T140 WHERE T140_Id = ' . $id . ' LIMIT 1')
            : array();
        $nomeDoArquivo = is_array($linhas) && isset($linhas[0]['nome']) ? trim((string) $linhas[0]['nome']) : '';
        $caminho = $nomeDoArquivo === '' || $contexto->dados === ''
            ? ''
            : $this->regras()->destinoArquivo($contexto->dados, $id, $nomeDoArquivo);
        $conteudo = $caminho !== '' && is_file($caminho) ? file_get_contents($caminho) : false;
        if ($conteudo === false) {
            return array('ok' => false, 'geral' => self::SEM_ARQUIVO);
        }
        $extensao = strtolower(pathinfo($nomeDoArquivo, PATHINFO_EXTENSION));
        return array('ok' => true, 'chave' => $id, 'arquivo' => array(
            'nome' => $nomeDoArquivo,
            'tipo' => self::TIPOS[$extensao] ?? 'application/octet-stream',
            'conteudo' => $conteudo,
        ));
    }
}
