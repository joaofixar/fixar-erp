-- Usuário de teste do fluxo de vendas (orçamento → pedido → expedição → NF-e).
-- Só na Base local: a produção é só leitura e não recebe este arquivo.
--
-- Login: vendedor   Senha: teste
-- A senha é fraca de propósito e nem passa na política do sistema (8 a 20 caracteres,
-- maiúscula, minúscula e número; framework/src/Seguranca/Senha.php). Fica em base64, o
-- formato antigo que a entrada ainda confere (Senha::confere), como o usuário fixar da
-- fotografia. Não copie esta conta para a produção.
--
-- Roda a cada subida e não duplica: perfil pelo nome, usuário pelo login, ligação e
-- permissão pela chave natural.

-- O perfil (C021) só com vendas e expedição.
INSERT INTO C021 (C021_Nome_Perfil, C021_Visualizar_Pedido)
SELECT 'Vendedor (teste)', 'S' FROM DUAL
 WHERE NOT EXISTS (SELECT 1 FROM C021 WHERE C021_Nome_Perfil = 'Vendedor (teste)');

SET @perfil := (SELECT MIN(C021_Id) FROM C021 WHERE C021_Nome_Perfil = 'Vendedor (teste)');

-- O usuário (C007). C007_Flag_Vendedor = S dá a alçada de vendedor (nível 2).
-- C007_Tema_Layout é NOT NULL sem default.
INSERT INTO C007 (C007_Login, C007_Senha, C007_Nome, C007_Primeiro_Nome, C007_Ativo,
                  C007_Flag_Vendedor, C007_Cargo, C007_Tema_Layout, C007_Flag_Senha_Nao_Expira)
SELECT 'vendedor', 'dGVzdGU=', 'Vendedor Teste', 'Vendedor', 'S', 'S', 'Vendedor', '', 'S' FROM DUAL
 WHERE NOT EXISTS (SELECT 1 FROM C007 WHERE C007_Login = 'vendedor');

-- Quem já existia volta à senha e ao estado de teste.
UPDATE C007
   SET C007_Senha = 'dGVzdGU=', C007_Ativo = 'S', C007_Flag_Vendedor = 'S', C007_Flag_Senha_Nao_Expira = 'S'
 WHERE C007_Login = 'vendedor';

SET @vendedor := (SELECT MIN(C007_Id) FROM C007 WHERE C007_Login = 'vendedor');

-- As empresas ativas (C019), com o perfil de teste.
INSERT INTO C019 (C019_C021_Id, C019_C004_Id, C019_C007_Id, C019_Ordem_Empresa)
SELECT @perfil, C004_Id, @vendedor, 0 FROM C004
 WHERE C004_Flag_Ativo = 'S'
   AND NOT EXISTS (SELECT 1 FROM C019 WHERE C019_C007_Id = @vendedor AND C019_C004_Id = C004_Id);

UPDATE C019 SET C019_C021_Id = @perfil WHERE C019_C007_Id = @vendedor;

-- As permissões do perfil (C030 → C029), as entradas do menu do fluxo (backend/menu/entradas.php):
-- 1 Clientes, 2 Transportadoras, 4 Agenda de Contatos, 5 Produtos, 14 Orçamentos e pedidos,
-- 16 Notas Fiscais, 17 Gerar Notas Fiscais (o Gerar NF-e da Expedição nova), 20 Expedição de Mercadorias.
INSERT INTO C030 (C030_C021_Id, c030_C029_Id, C030_Id_Perfil, C030_Acesso_Liberado)
SELECT @perfil, p.id, @perfil, 'S'
  FROM (SELECT 1 AS id UNION ALL SELECT 2 UNION ALL SELECT 4 UNION ALL SELECT 5
        UNION ALL SELECT 14 UNION ALL SELECT 16 UNION ALL SELECT 17 UNION ALL SELECT 20) AS p
 WHERE NOT EXISTS (SELECT 1 FROM C030 WHERE C030_C021_Id = @perfil AND c030_C029_Id = p.id);

UPDATE C030 SET C030_Acesso_Liberado = 'S'
 WHERE C030_C021_Id = @perfil AND c030_C029_Id IN (1, 2, 4, 5, 14, 16, 17, 20);
