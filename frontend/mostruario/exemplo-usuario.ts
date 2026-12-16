// O cadastro de quem está na sessão, de exemplo: o formulário que backend/prog/cad/usuario
// devolve (copiado da resposta da rota), com os dados na memória. Grava com as mesmas recusas
// da rota: nome obrigatório, CPF de 11 números e senha da caixa quando o endereço muda. O avatar
// fica na memória como a rota o guardaria no bucket: o comando avatar recebe o WebP recortado e
// a consulta sessao devolve o endereço. Com window.fxAvatarFalha, o envio diz que não gravou.
import type { Fonte, Formulario } from "../src/desktop";

declare global {
  interface Window {
    // Os WebP que o comando avatar recebeu, para o teste conferir (testes/janela-do-usuario-no-mostruario.mjs).
    fxAvataresRecebidos?: File[];
    fxAvatarFalha?: boolean;
  }
}

const espera = (ms: number) => new Promise((pronto) => setTimeout(pronto, ms));

const texto = (id: string, rotulo: string, valor: string, extra: Record<string, unknown> = {}) => ({
  id,
  rotulo,
  tipo: "texto" as const,
  valor,
  maximo: 60,
  largura: 4,
  ...extra,
});

export function usuario(): Fonte {
  const gravado: Record<string, string> = {
    C007_Login: "ana",
    C007_Nome: "ANA SILVA",
    C007_DDD_Telefone: "47",
    C007_Telefone: "3333-4444",
    C007_Cpf: "",
    C007_Endereco: "RUA DAS FLORES",
    C007_Numero: "120",
    C007_Complemento: "",
    C007_Email: "ana@fixar.com.br",
    C007_Email_Assinatura:
      '<p><strong>Ana Silva</strong><br><span style="color: #4b5563">Vendas · Fixar Industrial</span></p><p><a href="https://fixar.com.br" target="_blank">fixar.com.br</a> · (41) 3333-0000</p>',
  };

  function formulario(): Formulario {
    return {
      chave: "7",
      campos: [
        texto("C007_Login", "Login", gravado.C007_Login!, { somenteLeitura: true }),
        texto("C007_Nome", "Nome", gravado.C007_Nome!, { obrigatorio: true, maiusculas: true }),
        texto("C007_DDD_Telefone", "Telefone", gravado.C007_DDD_Telefone!, { maiusculas: true }),
        texto("C007_Telefone", "", gravado.C007_Telefone!, { maiusculas: true }),
        texto("C007_Cpf", "CPF", gravado.C007_Cpf!, { maximo: 20, maiusculas: true }),
        texto("C007_Endereco", "Endereço", gravado.C007_Endereco!, { maiusculas: true }),
        texto("C007_Numero", "Número", gravado.C007_Numero!, { maximo: 20, maiusculas: true }),
        texto("C007_Complemento", "Complemento", gravado.C007_Complemento!, { maximo: 20, maiusculas: true }),
        texto("C007_Email", "E-mail", gravado.C007_Email!),
        texto("C007_Email_SMTP_Senha", "Senha do e-mail", "", { segredo: true }),
        { id: "C007_Email_Assinatura", rotulo: "Assinatura do e-mail", tipo: "html", valor: gravado.C007_Email_Assinatura!, imagens: "imagemAssinatura", largura: 12 },
      ],
      gravar: { permitido: true },
      cabecalho: { titulo: gravado.C007_Nome || gravado.C007_Login!, resumo: [{ rotulo: "Login", valor: gravado.C007_Login! }], selos: [] },
      comandos: [
        {
          nome: "senha",
          rotulo: "Alterar senha",
          permitido: { permitido: true },
          campos: [
            { id: "atual", rotulo: "Senha atual", tipo: "texto", valor: "", obrigatorio: true, segredo: true },
            { id: "nova", rotulo: "Nova senha", tipo: "texto", valor: "", obrigatorio: true, segredo: true },
            { id: "confirmacao", rotulo: "Confirme a nova senha", tipo: "texto", valor: "", obrigatorio: true, segredo: true },
          ],
        },
        {
          nome: "avatar",
          rotulo: "Trocar avatar",
          permitido: { permitido: true },
          campos: [{ id: "imagem", rotulo: "Imagem", tipo: "arquivo", valor: "", extensoes: ["webp"] }],
        },
        { nome: "semAvatar", rotulo: "Remover avatar", permitido: { permitido: true } },
      ],
    };
  }

  let leituras = 0;
  // O endereço do avatar gravado; vazio, a inicial.
  let avatar = "";

  return {
    id: "exemplo/usuario",
    lista: () => Promise.reject(new Error("O cadastro do usuário não tem lista.")),
    async formulario() {
      // A releitura depois de gravar demora mais: dá tempo de a pessoa abrir outra janela antes
      // de ela chegar, e o desenho não pode puxar o foco de volta (testes/janela-do-usuario-no-mostruario.mjs).
      await espera(leituras++ === 0 ? 80 : 600);
      return formulario();
    },
    async gravar(_chave, envio) {
      await espera(120);
      const valor = (id: string) => String(envio.get(id) ?? "");
      const erros: Record<string, string> = {};
      if (valor("C007_Nome").trim() === "") erros["C007_Nome"] = "Preencha o campo.";
      const cpf = valor("C007_Cpf").replace(/\D/g, "");
      if (cpf !== "" && cpf.length !== 11) erros["C007_Cpf"] = "O CPF tem 11 números: 000.000.000-00.";
      const email = valor("C007_Email").trim().toLowerCase();
      if (email !== "" && email !== gravado.C007_Email && valor("C007_Email_SMTP_Senha") === "") {
        erros["C007_Email_SMTP_Senha"] = "Informe a senha da caixa de e-mail.";
      }
      if (Object.keys(erros).length > 0) return { ok: false, erros };
      for (const id of Object.keys(gravado)) {
        if (id === "C007_Login" || !envio.has(id)) continue;
        gravado[id] = id === "C007_Email" ? email : id === "C007_Email_Assinatura" ? valor(id) : valor(id).toUpperCase();
      }
      return { ok: true, chave: "7" };
    },
    async consultar(nome, _dados, esquema) {
      await espera(40);
      if (nome === "acesso") {
        return esquema.parse({
          secoes: [
            { titulo: "Acesso", linhas: [
              { rotulo: "Login", valor: gravado.C007_Login },
              { rotulo: "Situação", valor: "Ativo", tom: "sucesso" },
              { rotulo: "Administrador", valor: "Não" },
              { rotulo: "Último acesso", valor: "16/12/2026 08:12" },
              { rotulo: "Senha", valor: "Protegida" },
              { rotulo: "Horário", valor: "Qualquer hora" },
              { rotulo: "IP", valor: "Qualquer" },
            ] },
            { titulo: "Comercial", linhas: [
              { rotulo: "Tipo", valor: "Vendedor" },
              { rotulo: "Supervisor", valor: "ANA" },
              { rotulo: "Equipes", valor: "TELEVENDAS" },
              { rotulo: "Clientes que vê", valor: "Só os dele" },
              { rotulo: "Aprova qualquer alçada", valor: "Não" },
            ] },
            { titulo: "Empresas", linhas: [{ rotulo: "FIXAR MATRIZ", valor: "TELEVENDAS" }] },
          ],
        });
      }
      if (nome !== "sessao") throw new Error("Não encontrado.");
      return esquema.parse({ login: gravado.C007_Login, nome: gravado.C007_Nome, avatar: avatar || null });
    },
    async comando(nome, _chave, dados = {}) {
      await espera(120);
      if (nome === "avatar") {
        const imagem = dados["imagem"];
        if (window.fxAvatarFalha || !(imagem instanceof File)) return { ok: false, geral: "O avatar não foi gravado. A imagem anterior continua." };
        (window.fxAvataresRecebidos ??= []).push(imagem);
        avatar = URL.createObjectURL(imagem);
        return { ok: true, chave: "7" };
      }
      // A imagem da assinatura: a rota guardaria no bucket e devolveria /fx/imagem/assinaturas/…
      if (nome === "imagemAssinatura") return { ok: true, chave: "/fx/favicon.svg" };
      if (nome === "semAvatar") {
        avatar = "";
        return { ok: true, chave: "7" };
      }
      if (nome !== "senha") return { ok: false, geral: "Não encontrado." };
      if (dados["atual"] !== "Segredo1") return { ok: false, erros: { atual: "A senha atual informada não confere." } };
      return { ok: true, chave: "7" };
    },
  };
}
