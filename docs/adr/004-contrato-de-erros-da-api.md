# ADR 004 — Padronizar erros da API com códigos numéricos e mensagens públicas genéricas

## Status

Aceita e implementada.

## Contexto

Antes de `fa82832`, erros do domínio e do framework tinham formatos diferentes, e algumas respostas expunham detalhes internos. Duas falhas de autenticação podem compartilhar o status `401` e exigir ações diferentes do cliente. [Testes da superfície de erros](../../modules/Shared/Tests/Feature/ErrorSurfaceTest.php)

## Problema

Oferecer ao cliente um contrato de erro estável e apropriado para tratamento automático, limitando o conteúdo interno que chega à resposta.

## Alternativas consideradas

O histórico registra respostas heterogêneas, um envelope de códigos semânticos (`fa82832`) e sua substituição por códigos numéricos opacos (`5de7282`). A formatação central dos erros chegou a sobrescrever o formato OAuth. `986019c` restaurou a resposta do Passport, e `79512d4` registrou como o framework preserva esse formato após a atualização.

## Decisão

Centralizar o envelope `{code, message}` no `Handler`. Reservar faixas de códigos por módulo, usar mensagens públicas genéricas e incluir `errors` por campo no `422`. Preservar os cabeçalhos HTTP relevantes e o contrato de erro nativo dos endpoints OAuth. [Handler](../../app/Exceptions/Handler.php) · [Testes do contrato](../../modules/Shared/Tests/Feature/ErrorSurfaceTest.php)

## Justificativa

O código permite ao cliente decidir o que fazer sem interpretar a mensagem. A mensagem pública limita a exposição de detalhes da exceção. E-mail inexistente e senha incorreta recebem a mesma resposta de credencial inválida. [Catálogo de Auth](../../modules/Auth/Exceptions/AuthErrorCode.php) · [Testes de autenticação](../../modules/Shared/Tests/Feature/ErrorSurfaceTest.php)

## Consequências positivas

Clientes podem mapear os códigos a ações e textos próprios. O mesmo tratamento mantém informações de protocolo, como `Retry-After`, e as respostas esperadas pelos clientes OAuth.

## Consequências negativas

Os clientes precisam conhecer o catálogo para interpretar os códigos. O servidor precisa manter a estabilidade desse catálogo e sua divisão em faixas.

## Trade-offs

As mensagens genéricas limitam detalhes na resposta, enquanto códigos distintos preservam a informação de que clientes precisam para reagir. A interpretação diagnóstica depende do catálogo e da observabilidade interna.

## Condições para reconsiderar a decisão

Como critério de revisão futura, propõe-se reavaliar o contrato se uma integração externa exigir um formato interoperável diferente ou se a evolução do catálogo exigir versionamento explícito.
