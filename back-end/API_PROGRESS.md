# Dmanak API implementation progress

Completed:
- Authentication profile and password endpoints
- Shop registration, review, suspension, and reactivation
- Database-backed shop context middleware
- Staff memberships and active-admin enforcement
- Device CRUD and shop isolation
- Repair order CRUD, guest tracking, registered customer history
- Validated status transitions and append-only status history
- Warranties
- Customer reviews
- In-app notifications
- API Resources and pagination conventions

Database and migration design remain sourced from `database/sql/damanak_schema_v1.1.sql` and the existing migrations. No migrations or real database data were modified.
