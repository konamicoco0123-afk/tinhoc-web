# CLAUDE.md

Guidance for Claude Code when working in this repo.

## Overview

`learnpress-scorm` is a SCORM add-on for the LearnPress plugin (WordPress LMS). The add-on only
loads when the `learnpress/learnpress.php` plugin is active and satisfies the required version
(`Require_LP_Version` in `learnpress-scorm.php`).

- Entry point: `learnpress-scorm.php` — preload class `LPAddonScormPreload` checks LP conditions,
  then hooks into the `learn-press/ready` action to load `LearnPress\Scorm\LPAddonScorm`
  (`inc/LPAddonScorm.php`).
- Root namespace: `LearnPress\Scorm\` → maps to the `inc/` directory (PSR-4, see `composer.json`).
- Current version: 4.0.0. Requires PHP >= 7.4. LearnPress version requirement is read from the
  `Require_LP_Version` plugin header (currently 4.4.4).

## `inc/` directory structure

- `Admin/` — WordPress admin integrations (e.g. Classic Editor button).
- `Ajax/` — handles AJAX requests (WordPress ajax actions).
- `Databases/` — DB table installation (`ScormInstaller`), DB queries (`ScormDB`).
- `Filters/` — WordPress filter hooks.
- `Helper/` — shared utility functions.
- `LPAddonScorm.php` — main addon class, registered from `learnpress-scorm.php`.
- `Menus/` — admin menu registrations under LearnPress.
- `Models/` — models representing SCORM data (`ScormModel`).
- `Services/` — business logic (upload, manifest parsing, list handling).
- `Shortcodes/` — WordPress shortcodes.
- `TemplateHooks/` — template render hooks; subfolders: `Admin/` and `CourseBuilder/`.
- `templates/` — template files for frontend and admin.

## Database

- time save to database always GMT(UTC+0)

## File templates

- User class default of LP like: button must use 'lp-button', table use 'lp-list-table', hidden use 'lp-hidden', etc.
- In addition, buttons, forms, tables, and any JS-interactive components must have a class with the prefix `lp-scorm-`.

## Build & common commands

PHP (run inside this addon directory):
```bash
composer install
composer run lint      # phpcs --standard=phpcs.xml
composer run format    # phpcbf --standard=phpcs.xml
```

Format a specific file after creating/editing it:
```bash
php vendor/squizlabs/php_codesniffer/bin/phpcs --standard=phpcs.xml <file-path>
```

JS/assets:
```bash
npm run start   # wp-scripts start, dev
npm run build   # wp-scripts build, production
npm run watchCss
```

## Coding conventions

- Follows the `WordPress-Core` standard (see `phpcs.xml`); some rules are excluded — don't re-enable
  them without reason.
- Classes use PascalCase, namespace `LearnPress\Scorm\...` matches the path under `inc/`.
- Singleton pattern uses the `LearnPress\Helpers\Singleton` trait (see `LPAddonScorm`).
- Always include `defined( 'ABSPATH' ) || exit;` at the top of PHP files.
- Text domain: `learnpress-scorm`.
- Don't modify code outside the task scope; match the existing style of the file.

### Ajax response format

- Every AJAX handler under `inc/Ajax/` must return data via `LearnPress\Helpers\Response` and
  `wp_send_json()`:
  ```php
  $response = new Response();
  // ... set $response->status, $response->message, $response->data ...
  wp_send_json( $response );
  ```
- Reference implementation: `learnpress/inc/Ajax/LoadContentViaAjax.php`.

### Security

- Any parameter coming from a form, URL query, or request (`$_GET`/`$_POST`/`$_REQUEST`) must be
  read with `LP_Request::get_param()`, or sanitized with `LP_Helper::sanitize_params_submitted()`
  when the value needs sanitizing. Never access superglobals directly.
- For template files that output raw HTML, sanitize it with
  `LearnPress\Helpers\Template::sanitize_html_content()` before echoing.

## Specs

Feature specs (spec.md / plan.md / progress.md) are managed via the `/new-spec`, `/plan-spec`,
`/resume` workflows under `.claude/specs/<feature-slug>/`.

## Andrej Karpathy Skills - Global Version

Behavioral guidelines to reduce common LLM coding mistakes. Merge with project-specific instructions as needed.

**Tradeoff:** These guidelines bias toward caution over speed. For trivial tasks, use judgment.

## 1. Think Before Coding

**Don't assume. Don't hide confusion. Surface tradeoffs.**

Before implementing:
- State your assumptions explicitly. If uncertain, ask.
- If multiple interpretations exist, present them - don't pick silently.
- If a simpler approach exists, say so. Push back when warranted.
- If something is unclear, stop. Name what's confusing. Ask.

## 2. Simplicity First

**Minimum code that solves the problem. Nothing speculative.**

- No features beyond what was asked.
- No abstractions for single-use code.
- No "flexibility" or "configurability" that wasn't requested.
- No error handling for impossible scenarios.
- If you write 200 lines and it could be 50, rewrite it.

Ask yourself: "Would a senior engineer say this is overcomplicated?" If yes, simplify.

## 3. Surgical Changes

**Touch only what you must. Clean up only your own mess.**

When editing existing code:
- Don't "improve" adjacent code, comments, or formatting.
- Don't refactor things that aren't broken.
- Match existing style, even if you'd do it differently.
- If you notice unrelated dead code, mention it - don't delete it.

When your changes create orphans:
- Remove imports/variables/functions that YOUR changes made unused.
- Don't remove pre-existing dead code unless asked.

The test: Every changed line should trace directly to the user's request.

## 4. Goal-Driven Execution

**Define success criteria. Loop until verified.**

Transform tasks into verifiable goals:
- "Add validation" → "Write tests for invalid inputs, then make them pass"
- "Fix the bug" → "Write a test that reproduces it, then make it pass"
- "Refactor X" → "Ensure tests pass before and after"

For multi-step tasks, state a brief plan:
```
1. [Step] → verify: [check]
2. [Step] → verify: [check]
3. [Step] → verify: [check]
```

Strong success criteria let you loop independently. Weak criteria ("make it work") require constant clarification.

---

**These guidelines are working if:** fewer unnecessary changes in diffs, fewer rewrites due to overcomplication, and clarifying questions come before implementation rather than after mistakes.

## Usage Instructions

### For New Projects
1. Copy this file to `.windsurf/global-rules.md`
2. Create project-specific rules in `.windsurf/rules.md`
3. Windsurf will automatically load both files

### For Existing Projects
1. Add this file to your project's `.windsurf/` directory
2. Merge with any existing project-specific rules
3. Restart Windsurf to reload rules

### Project-Specific Customization
Create `.windsurf/rules.md` for project-specific guidelines:

```markdown
# Project-Specific Rules

## Technology Stack
- Framework: [Name]
- Language: [Name]
- Testing: [Framework]

## Conventions
- Naming: [Style]
- File structure: [Pattern]
- API design: [Guidelines]

## Integration with Global Rules
- Global rules apply unless overridden here
- Add project-specific success criteria
- Include domain-specific patterns
```

## Verification

The rules are working when you see:
- Fewer unnecessary changes in code reviews
- More clarifying questions before implementation
- Simpler, more focused solutions
- Better adherence to existing code patterns
