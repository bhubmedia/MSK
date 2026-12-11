CREATE TABLE IF NOT EXISTS enquiries (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  source TEXT NOT NULL,
  child_name TEXT NULL,
  child_age TEXT NULL,
  parent_name TEXT NOT NULL,
  relation TEXT NULL,
  email TEXT NULL,
  phone TEXT NOT NULL,
  class_applying TEXT NULL,
  curriculum TEXT NULL,
  message TEXT NULL,
  status TEXT NOT NULL DEFAULT 'New',
  assigned_to INTEGER NULL,
  created_at TEXT NOT NULL,
  updated_at TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS career_applications (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL,
  email TEXT NOT NULL,
  phone TEXT NOT NULL,
  position TEXT NOT NULL,
  qualification TEXT NULL,
  cover_note TEXT NULL,
  cv_file TEXT NULL,
  cv_original TEXT NULL,
  cv_url TEXT NULL,
  status TEXT NOT NULL DEFAULT 'Pending',
  assigned_to INTEGER NULL,
  created_at TEXT NOT NULL,
  updated_at TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS admin_users (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL,
  email TEXT NOT NULL UNIQUE,
  password_hash TEXT NOT NULL,
  role TEXT NOT NULL DEFAULT 'staff',
  active INTEGER NOT NULL DEFAULT 1,
  created_at TEXT NOT NULL,
  last_login TEXT NULL
);

CREATE TABLE IF NOT EXISTS activity (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  entity TEXT NOT NULL,
  entity_id INTEGER NOT NULL,
  user_id INTEGER NULL,
  author TEXT NULL,
  action TEXT NOT NULL,
  detail TEXT NULL,
  created_at TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS login_attempts (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  ip_hash TEXT NOT NULL,
  email TEXT NOT NULL,
  attempted_at TEXT NOT NULL
);

-- ---------------------------------------------------------------- Meta Ads integration
CREATE TABLE IF NOT EXISTS meta_settings (
  k TEXT NOT NULL PRIMARY KEY,
  v TEXT NULL
);

CREATE TABLE IF NOT EXISTS meta_leads_raw (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  leadgen_id TEXT NOT NULL UNIQUE,
  page_id TEXT NULL,
  form_id TEXT NULL,
  ad_id TEXT NULL,
  payload TEXT NULL,
  received_at TEXT NOT NULL,
  processed_at TEXT NULL,
  enquiry_id INTEGER NULL,
  error TEXT NULL
);

CREATE TABLE IF NOT EXISTS meta_forms (
  form_id TEXT NOT NULL PRIMARY KEY,
  page_id TEXT NULL,
  name TEXT NULL,
  status TEXT NULL,
  questions TEXT NULL,
  mapping TEXT NULL,
  form_defaults TEXT NULL,
  updated_at TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS meta_campaigns (
  id TEXT NOT NULL PRIMARY KEY,
  name TEXT NULL,
  status TEXT NULL,
  effective_status TEXT NULL,
  objective TEXT NULL,
  updated_at TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS meta_ads (
  id TEXT NOT NULL PRIMARY KEY,
  campaign_id TEXT NULL,
  adset_id TEXT NULL,
  adset_name TEXT NULL,
  name TEXT NULL,
  status TEXT NULL,
  effective_status TEXT NULL,
  updated_at TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS meta_insights (
  ad_id TEXT NOT NULL,
  stat_date TEXT NOT NULL,
  spend REAL NOT NULL DEFAULT 0,
  impressions INTEGER NOT NULL DEFAULT 0,
  clicks INTEGER NOT NULL DEFAULT 0,
  leads INTEGER NOT NULL DEFAULT 0,
  PRIMARY KEY (ad_id, stat_date)
);

CREATE TABLE IF NOT EXISTS meta_log (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  level TEXT NOT NULL,
  message TEXT NULL,
  created_at TEXT NOT NULL
);

-- ---------------------------------------------------------------- Website CMS (see CMS-PLAN.md)
CREATE TABLE IF NOT EXISTS cms_settings (
  k TEXT NOT NULL PRIMARY KEY,
  v TEXT NULL,
  updated_by INTEGER NULL,
  updated_at TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS cms_pages (
  path TEXT NOT NULL PRIMARY KEY,
  draft TEXT NULL,
  draft_by INTEGER NULL,
  draft_at TEXT NULL,
  published_rev INTEGER NULL
);

CREATE TABLE IF NOT EXISTS cms_revisions (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  path TEXT NOT NULL,
  content TEXT NOT NULL,
  note TEXT NULL,
  created_by INTEGER NULL,
  created_at TEXT NOT NULL
);

CREATE INDEX IF NOT EXISTS idx_rev_path ON cms_revisions (path, id);

CREATE TABLE IF NOT EXISTS cms_media (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  kind TEXT NOT NULL,
  name TEXT NOT NULL,
  alt TEXT NOT NULL DEFAULT '',
  width INTEGER NOT NULL DEFAULT 0,
  height INTEGER NOT NULL DEFAULT 0,
  bytes INTEGER NOT NULL DEFAULT 0,
  created_by INTEGER NULL,
  created_at TEXT NOT NULL,
  UNIQUE (kind, name)
);