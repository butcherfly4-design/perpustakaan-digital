# Member Self-Service Lending Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Add safe member-requested lending and return workflows to the existing library MVC project.

**Architecture:** Expand the existing `peminjaman` state machine with request, approval, rejection, and return-request states. Keep business transitions in `Peminjaman`, use controllers only for authorization and flash/log handling, and expose the workflows through the existing catalog, dashboards, history, and panel layout.

**Tech Stack:** PHP 8 native MVC, MySQL/MariaDB, HTML, CSS, JavaScript.

**Spec:** `docs/superpowers/specs/2026-11-05-member-self-service-design.md`

## Global Constraints

- Preserve existing project structure and working staff circulation behavior.
- Apply only additive database changes; do not drop user data.
- Fine tariff is Rp1.000 per late day.
- All state and stock updates must be atomic and role-protected.

## Review Focus

- A member must never request or change another member's transaction.
- Stock must decrement only once on approval and increment only once on confirmed return.
- A rejected or returned transaction must not be approved again.
- Member loan limits, duplicate loans, inactive members, and unpaid fines block approval.
- In-app notifications must be visible only to their intended account.

---

### Task 1: Additive schema and transition tests

**Files:**
- Modify: `database/database.sql`
- Create: `tests/PeminjamanWorkflowTest.php`

**Interfaces:**
- Produces `Peminjaman::ajukan`, `setujui`, `tolak`, and `ajukanKembali` behavioral contracts for later controller tasks.

- [ ] Write failing tests for each valid transaction state and duplicate-stock protection.
- [ ] Run the test file and verify it fails because the member workflow is absent.
- [ ] Add request/approval/return fields, in-app notification table, safe migration comments, and model transition methods.
- [ ] Run workflow tests and PHP syntax checks.

### Task 2: Member and staff endpoints

**Files:**
- Modify: `app/Config/routes.php`, `app/Controllers/SirkulasiController.php`, `app/Controllers/CatalogController.php`
- Create: `app/Controllers/NotifikasiController.php`

**Interfaces:**
- Consumes Task 1 state transitions.
- Produces role-protected request, approval, rejection, return-request, and notification endpoints.

- [ ] Write failing endpoint/route assertions.
- [ ] Add routes and controllers that always derive member identity from the authenticated session.
- [ ] Verify PHP lint and tests pass.

### Task 3: Dashboards, catalog and histories

**Files:**
- Modify: `app/Controllers/DashboardController.php`, `app/Controllers/RiwayatController.php`, `app/Views/dashboard/anggota.php`, `app/Views/dashboard/staf.php`, `app/Views/catalog/index.php`, `app/Views/riwayat/index.php`, `app/Views/layouts/panel.php`, `public/assets/js/catalog.js`, `public/assets/css/style.css`

**Interfaces:**
- Consumes state, notification, and query APIs from Tasks 1–2.
- Produces member loan actions and staff approval/return controls without replacing existing pages.

- [ ] Write failing view/UI presence tests.
- [ ] Render pending requests, active loans, fines, notifications, and actions using existing layout conventions.
- [ ] Verify all PHP files and workflow tests pass.

### Task 4: Integration verification

**Files:**
- Modify: `README.md`

- [ ] Add migration/import and workflow verification instructions.
- [ ] Run project-wide PHP lint and workflow tests.
- [ ] Inspect route authorization, state transitions, and stock SQL for the review-focus cases.
