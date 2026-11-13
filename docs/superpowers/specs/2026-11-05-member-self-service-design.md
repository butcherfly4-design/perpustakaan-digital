# Member Self-Service Lending Design

## Intent

Extend the existing native PHP MVC library application so authenticated members can request loans and returns themselves, while staff retain approval, stock control, fine collection, reports, and auditability.

## Constraints

- Preserve the `perpustakaan-mvc` project, existing MVC structure, routes, and functioning staff circulation flow.
- Reuse `users`, `anggota`, `buku`, `peminjaman`, `pengaturan`, and `log_aktivitas`; make additive database changes only.
- Transaction states must show waiting approval, borrowed, rejected, and returned.
- Fine is Rp1.000 per overdue day, with unpaid and paid states.

## Approach

Add request and notification state to the existing `peminjaman` record rather than creating a parallel transaction system. The model owns atomic approval/return transitions and stock changes; controllers expose role-limited endpoints; existing dashboards, history, catalog, and layout gain the related actions and status views.

## Out of scope

Email/SMS delivery and payments are not added. Notifications are in-app records and their read state.
