-- Optional. Run only on a database that still holds the demo tickets T-001 to T-005
-- (a fresh install gets these rows from csms_ws101.sql).
-- Adds the six sample proof photos, so the demo tickets past Pending have the photos their status needs.
-- Upload the matching uploads/proofs/sample_*.png files too, or the photos show as "File not found".
-- Safe to run twice: file_name is UNIQUE, so INSERT IGNORE skips rows that already exist,
-- and a ticket code that is not in the database adds nothing.

INSERT IGNORE INTO ticket_proofs (ticket_id, user_id, file_name, media_type, stage, mime_type, file_size, caption, created_at)
SELECT t.id, (SELECT id FROM users WHERE username = s.tech), s.file_name, 'photo', s.stage, 'image/png', s.file_size, 'Sample photo (demo data)', s.created_at
FROM (
    SELECT 'T-001' AS code, 'joshua' AS tech, 'sample_t001_before.png' AS file_name, 'before' AS stage, 18006 AS file_size, '2026-11-02 10:05:00' AS created_at
    UNION ALL SELECT 'T-001', 'joshua', 'sample_t001_after.png',  'after',  17767, '2026-11-04 16:35:00'
    UNION ALL SELECT 'T-002', 'rexter', 'sample_t002_before.png', 'before', 19546, '2026-11-10 09:40:00'
    UNION ALL SELECT 'T-003', 'joshua', 'sample_t003_before.png', 'before', 17618, '2026-11-12 11:20:00'
    UNION ALL SELECT 'T-003', 'joshua', 'sample_t003_after.png',  'after',  17384, '2026-11-13 14:00:00'
    UNION ALL SELECT 'T-005', 'rexter', 'sample_t005_before.png', 'before', 19015, '2026-11-16 13:20:00'
) AS s
JOIN tickets t ON t.ticket_code = s.code;

-- Rollback:
-- DELETE FROM ticket_proofs WHERE file_name LIKE 'sample\_t00%';
