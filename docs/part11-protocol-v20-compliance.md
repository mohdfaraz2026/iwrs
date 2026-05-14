# 21 CFR Part 11 and Protocol V2.0 Compliance Notes

Date: 2026-05-14

Scope:
- EDC application at `c:\laragon\www\edc`
- IWRS application at `c:\laragon\www\iwrs.innayatcro.com`
- Protocol: `CLINICAL TRIAL PROTOCOL V 2.0 - Copy.docx`, dated 30/03/2026

Implemented in IWRS:
- Electronic signature middleware for authenticated write actions.
- Signature prompt in IWRS and sponsor layouts.
- Failed-login lockout support using the shared EDC users table.
- Tamper-evident IWRS audit trail hash chain with `previous_hash` and `record_hash`.
- Workflow audit rows carry signature reason and signature meaning.
- Protocol V2.0 blinded randomization setup: three arms, 1:1:1 ratio, block size six, 18 allocation entries.
- 18 blinded depot kits with oral/topical metadata, lot, batch, expiry, matched presentation, and storage notes.
- IWRS and sponsor audit screens expose signature meaning, reason, current hash, and previous hash.
- Legacy AJAX create/delete helpers now collect electronic signature payloads before regulated requests.
- `part11:seal-legacy-audits` seals pre-existing IWRS audit rows with a system legacy-sealing meaning.
- `part11:verify-audit-chain` verifies the IWRS audit hash chain for QA/auditor review.
- Session defaults tightened to 30-minute lifetime, expire-on-close, encrypted sessions, and strict SameSite cookies.
- Password changes require at least 12 characters with mixed case, numbers, and symbols.

Linked EDC updates:
- Protocol V2.0 eCRF/visit template seed for screening, baseline/randomization, daily treatment, Day 7, Day 14, and Day 21.
- EDC eCRF audit rows now include reason, signature meaning, IP, user agent, event type, timestamp, previous hash, and record hash.

Operational items still required for a full validated Part 11 claim:
- Formal CSV package and QA approval.
- SOPs for access control, audit review, backup/restore, incident handling, and periodic review.
- Production backup restore testing and time synchronization evidence.
- UAT sign-off for each clinical workflow.

Verification:
- IWRS migrations applied.
- `ProtocolV20IwrsSeeder` applied.
- IWRS test suite passed: 2 tests.
- IWRS electronic signature tests added.
- IWRS current test suite passed: 4 tests.
- IWRS legacy audit sealing run: 40 rows sealed.
- IWRS audit hash verification run: 40 checked, 0 missing hash, 0 failures.
- EDC test suite passed: 22 tests.
