USE ideal_crm;

CREATE TABLE IF NOT EXISTS version_changes (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  client_version_id BIGINT UNSIGNED NOT NULL,
  release_version VARCHAR(50) NOT NULL,
  release_date DATE NULL,
  release_time TIME NULL,
  change_type ENUM('feature', 'improvement', 'bugfix') NOT NULL,
  description TEXT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_version_changes_version (client_version_id, release_date, release_time),
  CONSTRAINT fk_version_changes_client_version
    FOREIGN KEY (client_version_id) REFERENCES client_versions (id) ON DELETE CASCADE
) ENGINE=InnoDB;
