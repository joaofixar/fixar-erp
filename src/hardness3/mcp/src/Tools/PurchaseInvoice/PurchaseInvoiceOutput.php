<?php
declare(strict_types=1);
namespace HardnessMcp\Tools\PurchaseInvoice;
final class PurchaseInvoiceOutput
{
    /** @param array<string,mixed> $row @return array<string,mixed> */
    public static function header(array $row): array
    {
        $supplierName=(string)($row['D024_Nome_Fantasia']??''); if($supplierName==='')$supplierName=(string)($row['D024_Nome_Empresa']??'');
        return [
            'id' => (int)$row['T013_Id'], 'number' => (string)($row['T013_Numero_Nota_Fiscal'] ?? ''), 'series' => self::nullable($row['T013_Serie'] ?? null),
            'issued_at' => self::date($row['T013_Data_Emissao'] ?? null), 'entered_at' => self::date($row['T013_Data_Entrada'] ?? null), 'stock_finalized_at' => self::date($row['T013_Data_Entrada_Estoque'] ?? null), 'financial_finalized_at' => self::date($row['T013_Data_Financeiro'] ?? null), 'type' => self::nullable($row['T013_Tipo'] ?? null),
            'supplier' => isset($row['D024_Id']) && $row['D024_Id'] !== null ? ['id'=>(int)$row['D024_Id'],'name'=>$supplierName,'document'=>self::nullable($row['D024_Cnpj']??null) ?? self::nullable($row['D024_Cpf']??null),'state'=>self::nullable($row['D018_UF']??null)] : null,
            'access_key' => self::nullable($row['T013_Chave_Acesso_Nfe'] ?? null), 'protocol' => self::nullable($row['T013_Numero_Protocolo_Nfe'] ?? null), 'cfop' => self::nullable($row['D006_Codigo_CFOP'] ?? null), 'cfop_description' => self::nullable($row['D006_Descricao'] ?? null),
            'workflow' => ['purchasing'=>self::stage($row['T013_Flag_Travar_Nota']??null,$row['T013_Data_Entrada']??null),'stock'=>self::stage($row['T013_Flag_Estoque_Finalizado']??null,$row['T013_Data_Entrada_Estoque']??null),'financial'=>self::stage($row['T013_Flag_Financeiro_Finalizado']??null,$row['T013_Data_Financeiro']??null),'cancelled'=>(($row['T013_Flag_Cancelada']??'N')==='S')],
            'xml_registered' => !empty($row['T013_Numero_Protocolo_Nfe']),
            'amounts' => ['products'=>(string)($row['T013_Valor_Total_Produtos']??'0'),'freight'=>(string)($row['T013_Valor_Frete']??'0'),'ipi'=>(string)($row['T013_Valor_Total_IPI']??'0'),'icms'=>(string)($row['T013_Valor_Total_ICMS']??'0'),'icms_st'=>(string)($row['T013_Valor_ICMS_Substituicao']??'0'),'pis'=>(string)($row['T013_Valor_Total_PIS']??'0'),'cofins'=>(string)($row['T013_Valor_Total_COFINS']??'0'),'total'=>(string)($row['T013_Valor_Total']??'0')],
        ];
    }
    /** @param array<string,mixed> $record @return array<string,mixed> */
    public static function detail(array $record): array
    {
        $result=self::header($record['header']);$result['items']=array_map([self::class,'item'],$record['items']);$result['items_has_more']=count($record['items'])>500;if($result['items_has_more'])$result['items']=array_slice($result['items'],0,500);$result['orders']=array_map([self::class,'order'],$record['orders']);$result['titles']=array_map([self::class,'title'],$record['titles']);$result['titles_has_more']=count($record['titles'])>200;if($result['titles_has_more'])$result['titles']=array_slice($result['titles'],0,200);return $result;
    }
    /** @param array<string,mixed> $row @return array<string,mixed> */
    public static function item(array $row): array { return ['id'=>(int)$row['T014_Id'],'source_product_code'=>self::nullable($row['T014_Codigo_Produto']??null),'supplier_product_code'=>self::nullable($row['T014_Codigo_Produto_Fornecedor']??null),'product'=>isset($row['D001_Id'])&&$row['D001_Id']!==null?['id'=>(int)$row['D001_Id'],'code'=>(string)$row['D001_Codigo_Produto'],'description'=>self::nullable($row['D001_Descricao_Produto']??null)]:null,'description'=>self::nullable($row['T014_Descricao_Produto']??null),'unit'=>self::nullable($row['D037_Unidade']??null),'quantity'=>(string)($row['T014_Quantidade']??'0'),'invoice_unit_cost'=>(string)($row['T014_Valor_Custo_Unitario']??'0'),'invoice_total_cost'=>(string)($row['T014_Valor_Total_Custo']??'0'),'final_unit_cost'=>(string)($row['T014_Valor_Custo_Final_Unitario']??'0'),'final_total_cost'=>(string)($row['T014_Valor_Total_Custo_Final']??'0'),'ipi'=>(string)($row['T014_Valor_IPI']??'0'),'icms'=>(string)($row['T014_Valor_ICMS']??'0'),'icms_st'=>(string)($row['T014_Valor_ICMS_Substituicao']??'0'),'order_item_id'=>isset($row['T014_T225_Id'])?(int)$row['T014_T225_Id']:null,'order_id'=>isset($row['order_id'])?(int)$row['order_id']:null,'divergent'=>(($row['T014_Flag_Divergencia']??'N')==='S')]; }
    /** @param array<string,mixed> $row @return array<string,mixed> */
    private static function order(array $row): array{return ['id'=>(int)$row['T224_Id'],'issued_at'=>self::date($row['T224_Data_Emissao']??null),'status'=>self::nullable($row['T224_Nome_Status']??null),'total'=>(string)($row['T224_Valor_Total']??'0')];}
    /** @param array<string,mixed> $row @return array<string,mixed> */
    private static function title(array $row): array{return ['id'=>(int)$row['T015_Id'],'due_at'=>self::date($row['T015_Data_Vencimento']??null),'paid_at'=>self::date($row['T015_Data_Pagamento']??null),'total'=>(string)($row['T015_Valor_Total']??'0'),'balance'=>(string)($row['T015_Valor_Saldo']??'0'),'cancelled'=>(($row['T015_Flag_Cancelada']??'N')==='S')];}
    /** @return array{status:string,completed_at:?string} */ private static function stage($flag,$date):array{return ['status'=>((string)$flag==='S'?'completed':'pending'),'completed_at'=>self::date($date)];}
    private static function nullable($value):?string{return $value===null||$value===''?null:(string)$value;}
    private static function date($value):?string{$value=self::nullable($value);return $value===null||substr($value,0,10)==='0000-00-00'?null:substr($value,0,10);}
}
