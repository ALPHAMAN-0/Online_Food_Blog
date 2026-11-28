-- Extra tables for cloud hosting (Vercel / Render / Docker).
-- These only ADD tables; the shared schema in schema.sql is left untouched.
-- Safe to run more than once.

-- PHP sessions (SESSION_DRIVER=db), so logins survive across serverless instances
CREATE TABLE IF NOT EXISTS app_sessions (
    id            VARCHAR(128) NOT NULL PRIMARY KEY,
    data          MEDIUMBLOB   NOT NULL,
    last_activity INT UNSIGNED NOT NULL,
    INDEX idx_app_sessions_activity (last_activity)
) ENGINE=InnoDB;

-- uploaded images (UPLOAD_DRIVER=db), served by the /media/{id} route
CREATE TABLE IF NOT EXISTS app_uploads (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    folder     VARCHAR(50)  NOT NULL,
    mime       VARCHAR(50)  NOT NULL,
    data       MEDIUMBLOB   NOT NULL,
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
