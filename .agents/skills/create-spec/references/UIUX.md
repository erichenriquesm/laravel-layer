# UI/UX — [Nome da funcionalidade]

Referências: [especificação e contratos](spec.md), [histórias e aceitação](user_stories.md) e [testes](tests.md).

## Superfície e limites

[Público, canal, plataforma, identidade visual e restrições. Em produto sem interface visual própria, registre isso e detalhe somente as interações de texto ou canal existentes. Não acrescente telas ao escopo para preencher o template.]

## Fluxos de usuário

| Fluxo | História e slice | Entrada/gatilho | Interações | Saída e recuperação |
| --- | --- | --- | --- | --- |
| [nome] | [US-*/SL-*] | [condição inicial] | [jornada de uso] | [resultado, cancelamento e falha] |

## Telas e navegação

### [Nome da tela ou não aplicável]

- Propósito e acesso: [rota/canal, perfil e permissões].
- Hierarquia: [conteúdo, ações principais e secundárias].
- Componentes: [referências ao catálogo abaixo].
- Estados: [inicial, carregamento, vazio, sucesso, parcial, erro e indisponível aplicáveis].
- Navegação e foco: [entrada, saída, retorno, teclado e recuperação].
- Referências: [CA-*, SL-* e contratos CT-*].

[Repita para cada tela aplicável.]

## Componentes e estados

| Componente | Dados/contrato | Estados e mensagens | Interações e acessibilidade |
| --- | --- | --- | --- |
| [nome] | [campos de CT-*] | [conteúdo e feedback] | [ações, foco, rótulos e semântica] |

## Conteúdo e acessibilidade

[Idioma, tom, clareza das mensagens, unidades e datas, rótulos, erros, navegação por teclado, contraste e leitores de tela, conforme a superfície. Respostas de texto devem ser compreensíveis no canal previsto.]

## Layout e responsividade

[Hierarquia visual, padrões existentes, breakpoints e comportamento por tamanho. Justifique quando não se aplicar.]

## Insumos para protótipos

[Descreva cada tela e estado de forma suficiente para gerar um protótipo. Reutilize fixtures do contrato compartilhado, incluindo vazio, erro e degradação, e dados fictícios identificados como tais. Vincule fluxos e ações aos critérios de aceitação. Não condicione a prototipação à conclusão do back-end.]

## Verificação da experiência

[Links para CA-* e E2E-* relevantes e resultados observáveis. Os passos e casos detalhados são mantidos em tests.md.]
