<?php
declare(strict_types=1);
namespace HardnessMcp\Tools\PurchaseInvoice\Infrastructure;
use HardnessMcp\Tools\PurchaseInvoice\PurchaseInvoiceRepositoryInterface;
use PDO;
final class PdoPurchaseInvoiceRepository implements PurchaseInvoiceRepositoryInterface
{
    private PDO $pdo;
    public function __construct(PDO $pdo) { $this->pdo=$pdo; }
    public function search(int $companyId, array $filters, int $limit): array
    {
        // Emission date has an ERP index and is the safe default for list searches.
        // The other operational dates remain available as explicit filters.
        $dateColumn=['issued_at'=>'t.T013_Data_Emissao','entered_at'=>'t.T013_Data_Entrada','stock_finalized_at'=>'t.T013_Data_Entrada_Estoque','financial_finalized_at'=>'t.T013_Data_Financeiro'][$filters['date_field'] ?? 'issued_at'] ?? 't.T013_Data_Emissao';
        $sql=$this->headerSelect().' FROM T013 t LEFT JOIN D024 d ON d.D024_Id=t.T013_D024_Id LEFT JOIN D018 uf ON uf.D018_Id=d.D024_D018_Id LEFT JOIN D006 cfop ON cfop.D006_Id=t.T013_D006_Id WHERE t.T013_C004_Id=:company_id AND '.$dateColumn.' >= :date_from AND '.$dateColumn.' < DATE_ADD(:date_to, INTERVAL 1 DAY)';
        $params=['company_id'=>$companyId,'date_from'=>(string)$filters['date_from'],'date_to'=>(string)$filters['date_to']];
        foreach (['supplier_id'=>'t.T013_D024_Id','invoice_number'=>'t.T013_Numero_Nota_Fiscal','access_key'=>'t.T013_Chave_Acesso_Nfe'] as $filter=>$column) {
            if (!isset($filters[$filter]) || $filters[$filter] === '' || $filters[$filter] === null) continue;
            $sql.=' AND '.$column.' = :'.$filter; $params[$filter]=$filters[$filter];
        }
        foreach (['purchasing_status'=>'T013_Flag_Travar_Nota','stock_status'=>'T013_Flag_Estoque_Finalizado','financial_status'=>'T013_Flag_Financeiro_Finalizado'] as $filter=>$column) {
            if (!isset($filters[$filter]) || $filters[$filter] === '') continue;
            $sql.=' AND IFNULL(t.'.$column.',\'N\') = :'.$filter; $params[$filter]=$filters[$filter]==='completed'?'S':'N';
        }
        if (($filters['cancelled'] ?? null) !== null) { $sql.=" AND IFNULL(t.T013_Flag_Cancelada,'N') = :cancelled"; $params['cancelled']=$filters['cancelled']?'S':'N'; }
        if (!empty($filters['order_id'])) { $sql.=' AND EXISTS (SELECT 1 FROM T014 i INNER JOIN T225 oi ON oi.T225_Id=i.T014_T225_Id WHERE i.T014_T013_Id=t.T013_Id AND oi.T225_T224_Id=:order_id)'; $params['order_id']=(int)$filters['order_id']; }
        $sql.=' ORDER BY '.$dateColumn.' DESC,t.T013_Id DESC LIMIT :limit';
        $statement=$this->pdo->prepare($sql); foreach($params as $key=>$value){$statement->bindValue(':'.$key,$value,is_int($value)?PDO::PARAM_INT:PDO::PARAM_STR);} $statement->bindValue(':limit',min($limit,51),PDO::PARAM_INT); $statement->execute(); return $statement->fetchAll();
    }
    public function findById(int $companyId, int $invoiceId): ?array
    {
        $sql=$this->headerSelect().' FROM T013 t LEFT JOIN D024 d ON d.D024_Id=t.T013_D024_Id LEFT JOIN D018 uf ON uf.D018_Id=d.D024_D018_Id LEFT JOIN D006 cfop ON cfop.D006_Id=t.T013_D006_Id WHERE t.T013_C004_Id=:company_id AND t.T013_Id=:invoice_id LIMIT 1';
        $statement=$this->pdo->prepare($sql);$statement->execute(['company_id'=>$companyId,'invoice_id'=>$invoiceId]);$header=$statement->fetch(); if(!is_array($header))return null;
        $items=$this->pdo->prepare("SELECT i.T014_Id,i.T014_T225_Id,i.T014_Codigo_Produto,i.T014_Codigo_Produto_Fornecedor,i.T014_Descricao_Produto,i.T014_Quantidade,i.T014_Valor_Custo_Unitario,i.T014_Valor_Total_Custo,i.T014_Valor_Custo_Final_Unitario,i.T014_Valor_Total_Custo_Final,i.T014_Valor_ICMS,i.T014_Valor_IPI,i.T014_Valor_ICMS_Substituicao,i.T014_Flag_Divergencia,d001.D001_Id,d001.D001_Codigo_Produto,d001.D001_Descricao_Produto,d037.D037_Unidade,oi.T225_T224_Id AS order_id FROM T014 i LEFT JOIN D009 d009 ON d009.D009_Id=i.T014_D009_Id LEFT JOIN D049 d049 ON d049.D049_Id=d009.D009_D049_Id LEFT JOIN D001 d001 ON d001.D001_Id=d049.D049_D001_Id LEFT JOIN D037 d037 ON d037.D037_Id=d001.D001_D037_Id LEFT JOIN T225 oi ON oi.T225_Id=i.T014_T225_Id WHERE i.T014_T013_Id=:invoice_id ORDER BY i.T014_Id ASC LIMIT 501");$items->execute(['invoice_id'=>$invoiceId]);
        $orders=$this->pdo->prepare("SELECT DISTINCT o.T224_Id,o.T224_Data_Emissao,o.T224_Nome_Status,o.T224_Valor_Total FROM T014 i INNER JOIN T225 oi ON oi.T225_Id=i.T014_T225_Id INNER JOIN T224 o ON o.T224_Id=oi.T225_T224_Id WHERE i.T014_T013_Id=:invoice_id ORDER BY o.T224_Id ASC");$orders->execute(['invoice_id'=>$invoiceId]);
        $titles=$this->pdo->prepare("SELECT T015_Id,T015_Numero_Nota_Fiscal,T015_Data_Vencimento,T015_Data_Pagamento,T015_Valor_Total,T015_Valor_Saldo,T015_Flag_Cancelada FROM T015 WHERE T015_T013_Id=:invoice_id ORDER BY T015_Data_Vencimento ASC,T015_Id ASC LIMIT 201");$titles->execute(['invoice_id'=>$invoiceId]);
        return ['header'=>$header,'items'=>$items->fetchAll(),'orders'=>$orders->fetchAll(),'titles'=>$titles->fetchAll()];
    }
    private function headerSelect(): string
    {
        return "SELECT t.T013_Id,t.T013_Numero_Nota_Fiscal,t.T013_Serie,t.T013_Data_Emissao,t.T013_Data_Entrada,t.T013_Data_Entrada_Estoque,t.T013_Data_Financeiro,t.T013_Flag_Travar_Nota,t.T013_Flag_Estoque_Finalizado,t.T013_Flag_Financeiro_Finalizado,t.T013_Flag_Cancelada,t.T013_Tipo,t.T013_Chave_Acesso_Nfe,t.T013_Numero_Protocolo_Nfe,t.T013_Valor_Total,t.T013_Valor_Total_Produtos,t.T013_Valor_Frete,t.T013_Valor_Total_IPI,t.T013_Valor_Total_ICMS,t.T013_Valor_ICMS_Substituicao,t.T013_Valor_Total_PIS,t.T013_Valor_Total_COFINS,d.D024_Id,d.D024_Nome_Empresa,d.D024_Nome_Fantasia,d.D024_Cnpj,d.D024_Cpf,uf.D018_UF,cfop.D006_Codigo_CFOP,cfop.D006_Descricao";
    }
}
