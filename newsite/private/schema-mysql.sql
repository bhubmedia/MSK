CREATE TABLE IF NOT EXISTS enquiries (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  source VARCHAR(30) NOT NULL,
  child_name VARCHAR(120) NULL,
  child_age VARCHAR(30) NULL,
  parent_name VARCHAR(120) NOT NULL,
  relation VARCHAR(30) NULL,
  email VARCHAR(190) NULL,
  phone VARCHAR(20) NOT NULL,
  class_applying VARCHAR(40) NULL,
  curriculum VARCHAR(30) NULL,
  message TEXT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'New',
  assigned_to INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  INDEX idx_enq_status (status),
  INDEX idx_enq_created (created_at),
  INDEX idx_enq_source (source),
  INDEX idx_enq_phone (phone)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS career_applications (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL,
  phone VARCHAR(20) NOT NULL,
  position VARCHAR(80) NOT NULL,
  qualification VARCHAR(160) NULL,
  cover_note TEXT NULL,
  cv_file VARCHAR(80) NULL,
  cv_original VARCHAR(190) NULL,
  cv_url VARCHAR(500) NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'Pending',
  assigned_to INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  INDEX idx_car_status (status),
  INDEX idx_car_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS admin_users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role VARCHAR(10) NOT NULL DEFAULT 'staff',
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL,
  last_login DATETIME NULL,
  UNIQUE KEY uq_admin_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS activity (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  entity VARCHAR(10) NOT NULL,
  entity_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NULL,
  author VARCHAR(120) NULL,
  action VARCHAR(20) NOT NULL,
  detail TEXT NULL,
  created_at DATETIME NOT NULL,
  INDEX idx_act_entity (entity, entity_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS login_attempts (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  ip_hash VARCHAR(64) NOT NULL,
  email VARCHAR(190) NOT NULL,
  attempted_at DATETIME NOT NULL,
  INDEX idx_login_time (attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------- Meta Ads integration
CREATE TABLE IF NOT EXISTS meta_settings (
  k VARCHAR(60) NOT NULL PRIMARY KEY,
  v TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS meta_leads_raw (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  leadgen_id VARCHAR(40) NOT NULL,
  page_id VARCHAR(40) NULL,
  form_id VARCHAR(40) NULL,
  ad_id VARCHAR(40) NULL,
  payload MEDIUMTEXT NULL,
  received_at DATETIME NOT NULL,
  processed_at DATETIME NULL,
  enquiry_id INT UNSIGNED NULL,
  error TEXT NULL,
  UNIQUE KEY uq_meta_leadgen (leadgen_id),
  INDEX idx_meta_raw_form (form_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS meta_forms (
  form_id VARCHAR(40) NOT NULL PRIMARY KEY,
  page_id VARCHAR(40) NULL,
  name VARCHAR(190) NULL,
  status VARCHAR(30) NULL,
  questions MEDIUMTEXT NULL,
  mapping MEDIUMTEXT NULL,
  form_defaults TEXT NULL,
  updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS meta_campaigns (
  id VARCHAR(40) NOT NULL PRIMARY KEY,
  name VARCHAR(190) NULL,
  status VARCHAR(30) NULL,
  effective_status VARCHAR(30) NULL,
  objective VARCHAR(60) NULL,
  updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS meta_ads (
  id VARCHAR(40) NOT NULL PRIMARY KEY,
  campaign_id VARCHAR(40) NULL,
  adset_id VARCHAR(40) NULL,
  adset_name VARCHAR(190) NULL,
  name VARCHAR(190) NULL,
  status VARCHAR(30) NULL,
  effective_status VARCHAR(30) NULL,
  updated_at DATETIME NOT NULL,
  INDEX idx_meta_ads_campaign (campaign_id),
  INDEX idx_meta_ads_status (effective_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS meta_insights (
  ad_id VARCHAR(40) NOT NULL,
  stat_date DATE NOT NULL,
  spend DECIMAL(12,2) NOT NULL DEFAULT 0,
  impressions INT UNSIGNED NOT NULL DEFAULT 0,
  clicks INT UNSIGNED NOT NULL DEFAULT 0,
  leads INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (ad_id, stat_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS meta_log (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  level VARCHAR(10) NOT NULL,
  message TEXT NULL,
  created_at DATETIME NOT NULL,
  INDEX idx_meta_log_time (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------- Website CMS (see CMS-PLAN.md)
CREATE TABLE IF NOT EXISTS cms_settings (
  k VARCHAR(60) NOT NULL PRIMARY KEY,
  v TEXT NULL,
  updated_by INT UNSIGNED NULL,
  updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS cms_pages (
  path VARCHAR(190) NOT NULL PRIMARY KEY,
  draft MEDIUMTEXT NULL,
  draft_by INT UNSIGNED NULL,
  draft_at DATETIME NULL,
  published_rev INT UNSIGNED NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS cms_revisions (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  path VARCHAR(190) NOT NULL,
  content MEDIUMTEXT NOT NULL,
  note VARCHAR(190) NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  INDEX idx_rev_path (path, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS cms_media (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  kind VARCHAR(10) NOT NULL,
  name VARCHAR(80) NOT NULL,
  alt VARCHAR(200) NOT NULL DEFAULT '',
  width INT UNSIGNED NOT NULL DEFAULT 0,
  height INT UNSIGNED NOT NULL DEFAULT 0,
  bytes INT UNSIGNED NOT NULL DEFAULT 0,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  UNIQUE KEY uq_media (kind, name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;