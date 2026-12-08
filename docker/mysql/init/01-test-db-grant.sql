-- Läuft nur beim ersten Start des MySQL-Containers (leeres Volume database_data).
-- Rechte für die Test-DB(s), damit 'make test' sie selbst anlegen kann. \_ = echter Unterstrich, % = Suffixe (ParaTest).
GRANT ALL PRIVILEGES ON `phpbackend\_test%`.* TO 'app'@'%';
