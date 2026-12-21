<?php

declare(strict_types=1);

namespace Fx\Dominio\Fiscal\Nfe;

use Fx\Dominio\Email\Caixa;
use Fx\Dominio\Email\Enderecos;
use Fx\Dominio\Email\Formato;
use Fx\Dominio\Email\Modelo;
use Fx\Framework\Contexto;

/**
 * O e-mail da NF-e autorizada ao cliente: XML (nfeProc) e DANFE em anexo (docs/adr/0062). Porta o
 * VEN003::montarEmail (VEN003.php:12164) e o etapa4-enviarEmail do queueNF, sem certificado de
 * qualidade, carta de correção nem boletos (o boleto segue no FIN005).
 *
 * Destinatários: o e-mail de nota do cliente (ou o geral), mais o vendedor interno com
 * NFeEnviarEmailVendedorInterno = S; os contatos do cliente (D013) vão em cópia, salvo
 * NFeEnviarEmailIncluirContatosCC = N. Remetente: a caixa da NF-e na configuração (NFe_Email e
 * NFe_Email_SMTP_*), senão a caixa de quem envia (C007, ADR 0031).
 */
final class EmailDaNota implements Modelo
{
    public const SEM_DESTINATARIO = 'O cliente não tem e-mail cadastrado (nota ou geral).';
    public const NAO_ACHADA = 'NF-e não encontrada.';
    public const SEM_AUTORIZACAO = 'A NF-e ainda não foi autorizada pela Sefaz.';
    public const FALHA = 'Não foi possível ler a NF-e.';

    public function chave(): string
    {
        return 'nfe';
    }

    public function permissoes(): array
    {
        // Expedição Mercadorias [20] e Emitir NF [17], as telas de onde a nota sai, e Notas Fiscais [16].
        return array(20, 17, 16);
    }

    public function rascunho(Contexto $contexto, int $id): array|string
    {
        $banco = $contexto->banco;
        if ($banco === null) {
            return self::FALHA;
        }
        $linhas = $banco->consultar(
            'SELECT T007_Id, T007_C004_Id, T007_D024_Id, T007_Numero_Nota_Fiscal, T007_Chave_Acesso_Nfe, T007_Numero_Protocolo_Nfe,'
            . ' T007_Numero_Protocolo_Cancelamento_Nfe, T007_Empresa_Usuaria_Nome, T007_Empresa_Usuaria_Cnpj, T007_Data_Emissao, T007_Valor_Total,'
            . ' D024_Nome_Empresa, D024_E_Mail, D024_E_Mail_Nota, Vendedor.C007_Email AS Vendedor_Email'
            . ' FROM T007 LEFT JOIN D024 ON D024_Id = T007_D024_Id'
            . ' LEFT JOIN C007 AS Vendedor ON Vendedor.C007_Id = T007_C007_Id_Vendedor_Interno WHERE T007_Id = ?',
            array($id)
        );
        if ($linhas === false) {
            return self::FALHA;
        }
        $t = $linhas[0] ?? null;
        if ($t === null || ($contexto->empresa > 0 && (int) $t['T007_C004_Id'] !== $contexto->empresa)) {
            return self::NAO_ACHADA;
        }
        if (trim((string) $t['T007_Numero_Protocolo_Nfe']) === '') {
            return self::SEM_AUTORIZACAO;
        }
        $nota = trim((string) $t['T007_D024_Id']);
        $emailDeNota = trim((string) $t['D024_E_Mail_Nota']);
        $para = Enderecos::ler($emailDeNota !== '' ? $emailDeNota : (string) $t['D024_E_Mail']);
        if ($para === array()) {
            return self::SEM_DESTINATARIO;
        }
        if ($contexto->configuracao('NFeEnviarEmailVendedorInterno') === 'S') {
            $para = Enderecos::juntar($para, Enderecos::ler((string) $t['Vendedor_Email']));
        }
        $cc = array();
        if ($contexto->configuracao('NFeEnviarEmailIncluirContatosCC') !== 'N') {
            $contatos = $banco->consultar('SELECT D013_E_Mail FROM D013 WHERE D013_D024_Id = ?', array((int) $t['T007_D024_Id']));
            foreach (is_array($contatos) ? $contatos : array() as $contato) {
                $cc = Enderecos::juntar($cc, Enderecos::ler((string) $contato['D013_E_Mail']));
            }
            $cc = array_values(array_diff($cc, $para));
        }
        $numero = (string) $t['T007_Numero_Nota_Fiscal'];
        $chave = trim((string) $t['T007_Chave_Acesso_Nfe']);
        $empresa = trim((string) $t['T007_Empresa_Usuaria_Nome']);
        $cancelamento = trim((string) $t['T007_Numero_Protocolo_Cancelamento_Nfe']);
        $resumo = array(
            array('rotulo' => 'Cliente', 'valor' => trim((string) $t['D024_Nome_Empresa'])),
            array('rotulo' => 'Emissão', 'valor' => Formato::dia((string) $t['T007_Data_Emissao'])),
            array('rotulo' => 'Valor total', 'valor' => Formato::moeda($t['T007_Valor_Total'])),
            array('rotulo' => 'Emitente', 'valor' => $empresa . ' · CNPJ ' . trim((string) $t['T007_Empresa_Usuaria_Cnpj'])),
            array('rotulo' => 'Chave de acesso', 'valor' => $chave),
            array('rotulo' => 'Protocolo de autorização', 'valor' => trim((string) $t['T007_Numero_Protocolo_Nfe'])),
        );
        if ($cancelamento !== '') {
            $resumo[] = array('rotulo' => 'Protocolo de cancelamento', 'valor' => $cancelamento);
        }
        return array(
            'documento' => 'NFE ' . $numero,
            'titulo' => 'NF-e ' . $numero,
            'cliente' => $nota,
            'empresa' => $empresa,
            'para' => $para,
            'cc' => $cc,
            'assunto' => ($contexto->configuracao('NFeModificarTituloEmail') === 'S' ? 'Aviso de Faturamento - ' : '') . 'Nota Fiscal Nº[' . $numero . ']',
            'texto' => trim((string) $t['D024_Nome_Empresa']) . ",\n\nSegue em anexo o XML e o DANFE da NF-e " . $numero . '.',
            'resumo' => $resumo,
            'itens' => null,
            'anexos' => array('NFe' . $chave . '-procNFe.xml', 'DANFE ' . $numero . '.pdf'),
            'avisos' => array(),
        );
    }

    public function remetente(Contexto $contexto): ?array
    {
        if ($contexto->banco === null) {
            return null;
        }
        $c031 = array();
        foreach (Caixa::CHAVES_NFE as $chave) {
            $c031[$chave] = $contexto->configuracao($chave);
        }
        return Caixa::daNfe($contexto->banco, $c031, $contexto->usuario);
    }

    public function anexos(Contexto $contexto, int $id): array|string
    {
        if ($contexto->banco === null) {
            return self::FALHA;
        }
        $danfe = Danfe::gerar($contexto->banco, $id, $contexto->dados, false);
        if (is_string($danfe)) {
            return $danfe;
        }
        return array(
            array('nome' => 'NFe' . $danfe['chave'] . '-procNFe.xml', 'conteudo' => $danfe['xml'], 'tipo' => 'application/xml'),
            array('nome' => $danfe['nome'], 'conteudo' => $danfe['pdf'], 'tipo' => 'application/pdf'),
        );
    }

    public function enviado(Contexto $contexto, int $id): void
    {
        $contexto->banco?->executar('UPDATE T007 SET T007_Data_Envio_Email = NOW() WHERE T007_Id = ?', array($id));
    }
}
