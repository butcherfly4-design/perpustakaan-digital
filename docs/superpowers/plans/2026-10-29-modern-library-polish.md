# Modern Library Polish Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Improve the existing PHP MVC library UI with clearer hierarchy, accessible interactive components, and responsive feedback.

**Architecture:** Keep rendering server-side and introduce only CSS design-system refinements and progressive JavaScript behavior. No routes, models, schema, or dependencies change.

**Tech Stack:** PHP 8+, HTML, CSS, vanilla JavaScript.

**Spec:** `docs/superpowers/specs/2026-10-29-modern-library-polish-design.md`

## Global Constraints

- Preserve all existing MVC routes and form field names.
- Add no third-party JavaScript or CSS dependencies.
- Support keyboard use for all new interactions.

## Review Focus

- A mobile user can open and close the sidebar without a stuck backdrop.
- A keyboard user cannot lose focus outside an open modal.
- A flash message stays visible while its close button has focus.
- A table with no matched rows explains the filtered-empty result.
- Reduced-motion users do not receive nonessential animation.

---

### Task 1: Visual System and Responsive Hierarchy

**Files:**
- Modify: `public/assets/css/style.css`
- Modify: `app/Views/layouts/panel.php`
- Modify: `app/Views/dashboard/staf.php`
- Test: `tests/ui_shell_test.php`

**Interfaces:**
- Produces: semantic utility classes `page-intro`, `action-row`, `toast-stack`, and responsive styles consumed by the panel and dashboard.

- [ ] **Step 1: Write the failing static UI contract test**
- [ ] **Step 2: Run `php tests/ui_shell_test.php` and verify it fails because the new UI hooks are absent**
- [ ] **Step 3: Add the semantic page header, toast container, dashboard priority callout, and CSS tokens/states**
- [ ] **Step 4: Run `php tests/ui_shell_test.php` and verify it passes**

### Task 2: Accessible Interaction Behaviors

**Files:**
- Modify: `public/assets/js/app.js`
- Modify: `public/assets/css/style.css`
- Test: `tests/ui_interaction_test.php`

**Interfaces:**
- Consumes: modal, sidebar, alert, and table-filter hooks from the existing layout.
- Produces: keyboard-safe modal lifecycle, toast lifecycle, mobile sidebar lifecycle, and filtered-empty messaging.

- [ ] **Step 1: Write the failing static interaction contract test**
- [ ] **Step 2: Run `php tests/ui_interaction_test.php` and verify it fails because focus management and empty-state hooks are absent**
- [ ] **Step 3: Implement focus restoration/trapping, scroll lock, ARIA state updates, safe toast timing, and table filter empty state**
- [ ] **Step 4: Run `php tests/ui_interaction_test.php` and verify it passes**

### Task 3: Full PHP and Asset Verification

**Files:**
- Test: `tests/smoke_test.php`

**Interfaces:**
- Consumes: all modified PHP templates, CSS, and JavaScript.
- Produces: regression checks for PHP syntax and required UI hooks.

- [ ] **Step 1: Write the failing smoke-test assertion for the new panel hooks**
- [ ] **Step 2: Run `php tests/smoke_test.php` and verify it fails before the final hooks exist**
- [ ] **Step 3: Complete the minimal integration changes required by the assertion**
- [ ] **Step 4: Run `php tests/smoke_test.php` plus `Get-ChildItem -Recurse -Filter *.php | ForEach-Object { php -l $_.FullName }` and verify both pass**
