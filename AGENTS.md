# AGENTS.md

## 1. Project Context

Flowboard is a collaborative project management application built with Symfony.

- Read `SPEC.md` before implementing any feature.
- Follow the existing architecture and project conventions.
- Keep the application simple, maintainable and secure.
- Do not introduce unnecessary dependencies or abstractions.

## 2. Git Workflow

- Never work directly on `main`.
- Create a dedicated branch for each task:
  - `feature/<name>`
  - `fix/<name>`
  - `refactor/<name>`
  - `docs/<name>`
  - `chore/<name>`
- Keep changes focused on the current task.
- Never merge into `main` without explicit approval.
- Never force-push or rewrite shared Git history.

## 3. Commit Conventions

Follow Conventional Commits:

- `feat:` New functionality.
- `fix:` Bug fix.
- `refactor:` Code restructuring.
- `docs:` Documentation changes.
- `test:` Test additions or improvements.
- `style:` Formatting changes.
- `chore:` Maintenance and configuration.
- `ci:` CI/CD changes.

Example: `feat(tasks): add task assignment`

Commits must be atomic, meaningful and written in English.

## 4. Code Quality

- Follow Symfony conventions and PSR-12.
- Use explicit types and meaningful names.
- Keep controllers lightweight.
- Place business logic in dedicated services when appropriate.
- Use Doctrine for database access.
- Avoid code duplication and premature optimization.
- Write comments only when they provide useful context.
- Preserve existing functionality unless explicitly requested otherwise.

## 5. Security

Perform a security review after every implementation or modification.

Always verify:

- Authentication and authorization.
- Workspace and resource access isolation.
- Server-side input validation.
- CSRF protection.
- SQL injection and XSS prevention.
- Safe handling of passwords, secrets and sensitive data.
- Secure error handling.

Never commit credentials or secrets. Never bypass security controls to make a feature work.

## 6. Testing and Validation

Before considering a task complete:

- Run relevant automated tests.
- Add or update tests for modified business logic.
- Verify permissions and important edge cases.
- Validate configuration, templates and database migrations when applicable.
- Check the final Git diff.
- Report any failing checks or tests that could not be executed.

Never claim that a test passed if it was not executed.

## 7. Database

- Use Doctrine migrations for schema changes.
- Review generated migrations before execution.
- Never modify previously applied migrations.
- Never execute destructive database operations without explicit approval.

## 8. Documentation

- Keep documentation consistent with the implementation.
- Update `SPEC.md` when approved functional requirements change.
- Update `README.md` when installation or usage instructions change.

## 9. Agent Workflow

For every task:

1. Understand the requirements and inspect the existing code.
2. Check Git status and preserve unrelated changes.
3. Create or switch to the appropriate branch.
4. Implement the smallest complete solution.
5. Run tests and perform a code and security review.
6. Fix identified issues.
7. Create meaningful commits.
8. Summarize changes, validation results and remaining issues.

Do not implement unrelated features, silently change requirements or hide errors.

When requirements are unclear, ask before making significant architectural or functional decisions.