# ADR 002 — Executar trabalho assíncrono com eventos e listeners do Laravel

## Status

Aceita e implementada.

## Contexto

O cadastro de usuário pode disparar uma reação assíncrona. O projeto usa conexão RabbitMQ para executar trabalho enfileirado. [Fluxo de cadastro](../../README.md#cadastro-e-processamento-assíncrono)

## Problema

Permitir que a action publique um fato de negócio sem precisar definir o trabalho diferido, a fila ou a estratégia de reentrega.

## Alternativas consideradas

O histórico registra o helper estático de fila e sua refatoração para a porta `MessageQueue` (`fdcce2d`), os jobs nativos do Laravel sobre RabbitMQ (`6df93ad`) e a troca do dispatch direto por evento com listener enfileirado (`bbe777e`).

## Decisão

A action `RegisterUser` publica `UserRegistered` pelo dispatcher do Laravel. O provider Auth liga o evento a `SendWelcomeNotification`, um listener `ShouldQueue`. O Laravel executa o listener por meio do worker, e o listener define os limites de tentativa e pode solicitar reentrega. [Action](../../modules/Auth/Actions/RegisterUser.php) · [Provider](../../modules/Auth/Providers/AuthModuleServiceProvider.php) · [Listener](../../modules/Auth/Listeners/SendWelcomeNotification.php)

## Justificativa

O subsistema próprio exigia manter serialização, despacho e worker. A fila nativa delega essas responsabilidades ao framework. O evento separa o fato de cadastro da reação executada pelo listener. [Fluxo assíncrono no README](../../README.md#cadastro-e-processamento-assíncrono)

## Consequências positivas

A action pode continuar publicando o mesmo fato se a reação mudar. O worker e o tratamento de tentativas usam os mecanismos do Laravel.

## Consequências negativas

O fluxo precisa de um worker para executar a reação. O código da action grava o usuário e publica o evento em passos distintos, sem uma gravação transacional da intenção de enfileirar. [Implementação do cadastro](../../modules/Auth/Actions/RegisterUser.php)

## Trade-offs

O uso do framework reduz a manutenção da fila própria e vincula a execução assíncrona ao seu modelo de eventos e jobs.

## Condições para reconsiderar a decisão

Como critério de revisão futura, propõe-se reavaliar a publicação se o produto passar a exigir que toda reação seja recuperável após uma falha entre a persistência do usuário e o enfileiramento.
