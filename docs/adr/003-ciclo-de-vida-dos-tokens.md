# ADR 003 — Emitir tokens curtos com renovação rotativa e revogação por sessão

## Status

Aceita e implementada.

## Contexto

`/login` emitia um *personal access token* do Passport. O commit `28cc4b3` registra que esse token não oferecia renovação e que a expiração padrão era longa. [Autenticação no README](../../README.md)

## Problema

Limitar a vida útil do token usado nas requisições, permitir renovação sem pedir a senha a cada expiração e encerrar uma sessão de forma efetiva.

## Alternativas consideradas

O histórico registra a emissão anterior de *personal access tokens* e a troca pelo *password grant* do Passport. Para chamar o grant, `28cc4b3` também registra a escolha entre a chamada em processo e a requisição HTTP aninhada. Não há registro de avaliação formal de outros fluxos.

## Decisão

Emitir o par com o *password grant* em processo, com credenciais do cliente OAuth no servidor. Configurar as validades do access token e do refresh token. Na renovação, invalidar o par anterior. No logout, revogar o access token e os refresh tokens da sessão corrente. [Emissão de tokens](../../modules/Auth/Support/PassportTokenIssuer.php) · [Configuração](../../config/tokens.php) · [Logout](../../modules/Auth/Actions/Logout.php)

## Justificativa

`28cc4b3` registra a necessidade de obter refresh tokens e a decisão de evitar uma nova passagem pelo middleware de rate limiting na emissão. O tempo curto do token de acesso reduz o período em que um vazamento desse token é útil. [Configuração de validade](../../config/tokens.php)

## Consequências positivas

Uma sessão pode continuar após expirar o access token. A revogação no logout impede que o refresh token daquela sessão continue emitindo credenciais novas.

## Consequências negativas

O cliente precisa guardar o refresh token, serializar a renovação e trocar o par completo. Requisições ainda em voo podem falhar se usarem o token recém-revogado. [Autenticação no README](../../README.md)

## Trade-offs

Access tokens mais curtos reduzem a janela de exposição e geram mais renovações. O prazo do refresh token afeta tanto a duração de uma sessão quanto a exposição dessa credencial.

## Condições para reconsiderar a decisão

Como critério de revisão futura, propõe-se reavaliar o fluxo se uma nova categoria de cliente exigir autenticação sem entregar credenciais ao endpoint de login ou se a renovação concorrente se tornar um problema recorrente.
