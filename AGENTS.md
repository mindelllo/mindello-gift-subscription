# Repository Practices

## Context and structure

- This repository contains the WordPress plugin **Mindello - Gift Subscriptions**.
- The entry point is `src/mindello-gift-subscription.php`; plugin classes are in `src/includes/`.
- Keep each responsibility in its corresponding class/file and follow the patterns already used in the codebase.
- Tests are in `tests/` and use PHPUnit with the WordPress test suite.

## Development

- Make small, focused changes that address the requested behavior.
- Preserve compatibility with WordPress and the plugin's dependencies.
- For external input, use WordPress validation and sanitization functions; escape values when rendering them.
- When changing functionality, update or add tests for the relevant behavior. For external HTTP calls, prefer mocking responses instead of relying on the network.
- Do not include credentials, tokens, or local configuration in versioned changes.

## Tests

- Run the test suite with:

  ```bash
  composer test
  ```

- Tests require the WordPress test library and a database configured in `tests/wp-tests-config.php`. These dependencies and configuration are prepared automatically in the Dev Container.
- **Before creating any commit, add or update the necessary unit tests and run `composer test`.** Fix failures related to the changes before committing.

## Commits

- Use **Conventional Commits**: `<type>(<optional scope>): <description>`.
- Keep the description concise, use the imperative mood, and state the purpose of the change.
- Common types include `feat` for a feature, `fix` for a bug fix, `test` for tests, `docs` for documentation, `refactor` for refactoring, and `chore` for maintenance.
- Examples:

  ```text
  feat(cities): add state filter
  fix(subscriptions): correct sorting by city
  test(cities): cover invalid API response
  docs: document repository practices
  ```
