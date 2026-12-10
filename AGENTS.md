# Práticas do repositório

## Contexto e estrutura

- Este repositório contém o plugin WordPress **Mindêllo – Lista de Parceiros**.
- O arquivo de entrada é `src/lista-parceiros.php`; as classes do plugin ficam em `src/includes/`.
- Mantenha cada responsabilidade na classe/arquivo correspondente e siga os padrões já usados no código.
- Os testes ficam em `tests/` e usam PHPUnit com a suíte de testes do WordPress.

## Desenvolvimento

- Faça alterações pequenas e focadas no comportamento solicitado.
- Preserve compatibilidade com WordPress e com as dependências do plugin.
- Para entradas externas, aplique as funções de validação e sanitização do WordPress; escape os valores no momento de renderizá-los.
- Ao alterar funcionalidades, atualize ou crie testes que verifiquem o comportamento relevante. Para chamadas HTTP externas, prefira simular as respostas em vez de depender da rede.
- Não inclua credenciais, tokens ou configuração local em alterações versionadas.

## Testes

- Execute a suíte com:

  ```bash
  composer test
  ```

- Os testes exigem a biblioteca de testes do WordPress e um banco de dados configurado conforme `tests/wp-tests-config.php`. No Dev Container, essas dependências e a configuração são preparadas automaticamente.
- **Antes de qualquer novo commit, crie ou atualize os testes unitários necessários e execute `composer test`.** Corrija falhas relacionadas às alterações antes de fazer o commit.

## Commits

- Use **Conventional Commits**: `<tipo>(<escopo opcional>): <descrição>`.
- Escreva a descrição de forma concisa, no imperativo, e indique o propósito da alteração.
- Tipos comuns: `feat` para funcionalidade, `fix` para correção, `test` para testes, `docs` para documentação, `refactor` para refatoração e `chore` para manutenção.
- Exemplos:

  ```text
  feat(cidades): adicionar filtro por UF
  fix(parceiros): corrigir ordenação por cidade
  test(cidades): cobrir resposta inválida da API
  docs: documentar práticas do repositório
  ```