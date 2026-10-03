# Schema pack v0.5

Dialect: JSON Schema Draft 2020-12. Each file has local references; keep directory together. Normalized schema version `0.5.0` is independent from original calendar upstream schema `1.0.0`.

These are analyst implementation contracts, not the missing upstream producer `month.schema.json`. `upstream-month-subset.schema.json` checks used upstream fields and intentionally permits other source fields. All original bytes must be preserved.

Use a pinned standards validator in PHP implementation; format checking must be enabled and semantic validators must check date completeness, cycle/index/elements, deity/path, raw/activity/glossary/flags, full-day segment coverage, method approval, referential integrity, username uniqueness, last Owner and version transactions. JSON Schema alone cannot certify these.

`sample_validation_report.json` is generated with a local authoring harness that validates only the schema keywords used in this pack. It does not establish compatibility with a full production validator. No real user credentials are included. `samples/normalized-2026-10-pending.json` is derived from an actual source, structurally valid but domain method pending; it is not authorized for production recommendations.

Schema catalog: common, member, admin, registry, day, normalized-month, upstream-month-subset, rulepack, derived-glossary, session, otp, throttle, email-job, pdf-job, audit, consent, privacy-request, manifest, deletion-ledger, auth-index, transaction-journal.
