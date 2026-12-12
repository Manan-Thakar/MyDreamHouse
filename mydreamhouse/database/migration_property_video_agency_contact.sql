-- Apply this migration once after selecting the mydreamhouse database.
-- It is intentionally separate; importing schema.sql alone does not run it.
ALTER TABLE property
    ADD COLUMN p_video_url VARCHAR(255) NULL AFTER area_sqft;

ALTER TABLE agency
    ADD COLUMN ag_contact_no VARCHAR(20) NULL AFTER ag_name;
