# Mindello - Gift Subscriptions

Addon para o plugin [Subscriptions for WooCommerce](https://wordpress.org/plugins/subscriptions-for-woocommerce/). Ele permite que perfis autorizados paguem uma assinatura e a atribuam a outra conta já existente no WordPress.

## Comportamento

- O administrador configura os papéis autorizados em **WooCommerce > Gift Subscriptions**. Por padrão, nenhum papel pode comprar para outra pessoa.
- No checkout clássico e no checkout em blocos compatível com a API de campos adicionais do WooCommerce, compradores autorizados veem, na seção de contato, um campo opcional para informar o e-mail da conta beneficiária.
- O beneficiário precisa ter uma conta existente e não pode ser o próprio comprador. Para comprar para si, deixe o campo em branco.
- O pedido de checkout continua associado ao comprador; a assinatura do Subscriptions for WooCommerce é atribuída ao beneficiário.
- A área **Minha conta > Subscriptions given** exibe as assinaturas dadas com o mesmo padrão visual da tela nativa **Subscriptions**, incluindo o usuário beneficiário e as ações de gerenciamento. O pagador também pode gerir cancelamentos e o método de pagamento das assinaturas dadas quando essas opções estiverem disponíveis no plugin de assinaturas.
- O beneficiário continua vendo a assinatura na área nativa de assinaturas, mas os detalhes mostram quem a deu. O pagador vê, nos detalhes, quem recebeu a assinatura.
- O beneficiário não pode cancelar a assinatura nem alterar o método de pagamento do presente.
- Pedidos de renovação são associados ao comprador original para que o gateway continue usando a conta pagadora; o método de pagamento salvo e o suporte do gateway escolhido ainda são necessários para cobranças recorrentes.
- O plugin não cria usuários, não coleta dados de cartão e não altera as rotinas de pagamento do WooCommerce.
- O campo aparece somente para compradores autorizados e quando o carrinho contém um produto de assinatura reconhecido pelo plugin de assinaturas.

## Dependências

- WordPress 6.7 ou superior
- PHP 7.4 ou superior
- WooCommerce
- Subscriptions for WooCommerce

## Instalação

1. Instale e ative WooCommerce e Subscriptions for WooCommerce.
2. Comprima a pasta `src` como `mindello-gift-subscription.zip` ou gere o pacote por uma release.
3. Envie o ZIP em **Plugins > Adicionar plugin > Enviar plugin** e ative-o.
4. Em **WooCommerce > Gift Subscriptions**, selecione os papéis que poderão comprar para outra conta.

## Desenvolvimento com Dev Container

Requisitos: Docker e Visual Studio Code com a extensão Dev Containers.

1. Abra este projeto no VS Code e escolha **Reabrir no Contêiner**.
2. Aguarde a instalação do WordPress, WooCommerce e Subscriptions for WooCommerce.
3. Acesse [http://localhost:8080](http://localhost:8080). O ambiente de desenvolvimento usa `admin` / `admin`; não reutilize essas credenciais em produção.
4. Dependências de desenvolvimento são instaladas pelo Composer. Execute `composer test` para os testes.

O WordPress e o banco local usam volumes Docker `wordpress-files` e `wordpress-db`.

## Testes

```bash
composer install
composer lint
composer test
composer test:coverage
```

Os testes PHPUnit usam a suíte oficial de testes do WordPress e exigem um banco MySQL/MariaDB de teste. A integração contínua configura esses serviços automaticamente.
O relatório de cobertura é gerado em `coverage/html/` e em `coverage/clover.xml`.

As traduções do plugin ficam em `src/languages/`. O catálogo `mindello-gift-subscription.pot` serve de modelo para novos idiomas; a tradução pt_BR é distribuída com o plugin.

## Releases

Publique uma release com uma tag `vMAJOR.MINOR.PATCH` (por exemplo, `v1.0.1`). O workflow de CD gera e anexa um ZIP instalável ao GitHub Release.
