-- Existing activities remain uncategorized; no history or ownership is inferred.
SET @category_missing = NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE()
    AND TABLE_NAME='activities' AND COLUMN_NAME='category'
);
SET @category_sql = IF(@category_missing,
    'ALTER TABLE activities ADD COLUMN category ENUM(''environment'',''education'',''health'',''humanitarian'',''community'',''other'') NULL DEFAULT NULL,
     ADD KEY idx_activity_category (category,status,publication_status,mulai_at)',
    'SELECT 1');
PREPARE category_migration FROM @category_sql;
EXECUTE category_migration;
DEALLOCATE PREPARE category_migration;
