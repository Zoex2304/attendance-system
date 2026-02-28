#!/bin/bash

# =============================================================================
# VIRTUAL MAILBOX SYSTEM AUTO SETUP SCRIPT WITH ROLLBACK
# =============================================================================
# Description: Automated setup for Postfix + Dovecot + MariaDB Virtual Mailbox
#              with Roundcube webmail on Ubuntu with rollback capability
# Domain:      chillandbreak.com
# Author:      Enhanced with rollback functionality
# Version:     2.0
# =============================================================================

# --- Script Configuration ---
set -e  # Exit immediately if a command exits with a non-zero status.
set -u  # Treat unset variables as an error when substituting.

# --- Colors for Output ---
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# --- Main Configuration Variables ---
DOMAIN="chillandbreak.com"
MAIL_USER="vmail"
MAIL_UID=5000
MAIL_GID=5000
MAIL_BASE="/var/mail/vhosts"

# Database for Mail Server (Postfix/Dovecot)
DB_NAME="mailserver"
DB_USER="mailuser"
DB_PASS="Zikri234mailserver" # Ganti dengan password yang kuat

# Database for Roundcube
RC_DB_NAME="roundcubedb"
RC_DB_USER="roundcubeuser"
RC_DB_PASS="Zikri234mailserver" # Ganti dengan password yang kuat

# MySQL Root Password (untuk setup non-interaktif)
MYSQL_ROOT_PASS="Zikri234mailserver" # Ganti dengan password yang kuat

# Roundcube Version
RC_VERSION="1.6.7" # Gunakan versi stabil terbaru

# --- Rollback Variables ---
ROLLBACK_NEEDED=false
BACKUP_DIR=""
SERVICES_TO_RESTORE=()
USERS_CREATED=()
GROUPS_CREATED=()
PACKAGES_INSTALLED=()
DATABASES_CREATED=()
DB_USERS_CREATED=()
FILES_MODIFIED=()
DIRECTORIES_CREATED=()

# --- Trap untuk menangkap error dan melakukan rollback ---
trap 'handle_error $? $LINENO' ERR EXIT

# --- Helper Functions ---
print_status() {
    echo -e "${GREEN}[INFO]${NC} $1"
}

print_warning() {
    echo -e "${YELLOW}[WARNING]${NC} $1"
}

print_error() {
    echo -e "${RED}[ERROR]${NC} $1"
}

print_header() {
    echo -e "\n${BLUE}=======================================================${NC}"
    echo -e "${BLUE} $1 ${NC}"
    echo -e "${BLUE}=======================================================${NC}"
}

# --- Error Handler dan Rollback Functions ---
handle_error() {
    local exit_code=$1
    local line_number=$2
    
    if [[ $exit_code -ne 0 ]]; then
        print_error "Script failed at line $line_number with exit code $exit_code"
        ROLLBACK_NEEDED=true
        perform_rollback
        exit $exit_code
    fi
}

perform_rollback() {
    if [[ $ROLLBACK_NEEDED == true ]]; then
        print_header "PERFORMING ROLLBACK - UNDOING ALL CHANGES"
        
        # Stop services yang mungkin sudah dimodifikasi
        rollback_services
        
        # Rollback database changes
        rollback_databases
        
        # Rollback file modifications
        rollback_files
        
        # Rollback user and group creation
        rollback_users_groups
        
        # Rollback directory creation
        rollback_directories
        
        # Rollback package installations (optional - commented out by default)
        # rollback_packages
        
        print_status "Rollback completed. System restored to original state."
    fi
}

rollback_services() {
    print_status "Stopping and restoring services..."
    
    # Stop services
    systemctl stop postfix 2>/dev/null || true
    systemctl stop dovecot 2>/dev/null || true
    systemctl stop apache2 2>/dev/null || true
    
    # Restore original configurations if backup exists
    if [[ -n "$BACKUP_DIR" && -d "$BACKUP_DIR" ]]; then
        [[ -f "$BACKUP_DIR/main.cf" ]] && cp "$BACKUP_DIR/main.cf" /etc/postfix/main.cf
        [[ -f "$BACKUP_DIR/master.cf" ]] && cp "$BACKUP_DIR/master.cf" /etc/postfix/master.cf
        [[ -d "$BACKUP_DIR/dovecot" ]] && rm -rf /etc/dovecot && cp -r "$BACKUP_DIR/dovecot" /etc/dovecot
        [[ -f "$BACKUP_DIR/config.inc.php" ]] && cp "$BACKUP_DIR/config.inc.php" /var/www/html/roundcube/config/config.inc.php
    fi
    
    # Restart services with original configurations
    systemctl restart postfix 2>/dev/null || true
    systemctl restart dovecot 2>/dev/null || true
    systemctl restart apache2 2>/dev/null || true
}

rollback_databases() {
    print_status "Removing created databases and users..."
    
    for db in "${DATABASES_CREATED[@]}"; do
        mysql -u root -p"${MYSQL_ROOT_PASS}" -e "DROP DATABASE IF EXISTS $db;" 2>/dev/null || true
        print_status "Dropped database: $db"
    done
    
    for user in "${DB_USERS_CREATED[@]}"; do
        mysql -u root -p"${MYSQL_ROOT_PASS}" -e "DROP USER IF EXISTS '$user'@'localhost';" 2>/dev/null || true
        print_status "Dropped database user: $user"
    done
}

rollback_files() {
    print_status "Removing created configuration files..."
    
    # Remove Postfix MySQL config files
    rm -f /etc/postfix/mysql-virtual-domains.cf
    rm -f /etc/postfix/mysql-virtual-users.cf
    rm -f /etc/postfix/mysql-virtual-aliases.cf
    
    # Remove Dovecot SQL config
    rm -f /etc/dovecot/dovecot-sql.conf.ext
    
    # Remove SSL certificates (if they were self-signed)
    rm -f /etc/ssl/certs/postfix-selfsigned.pem
    rm -f /etc/ssl/private/postfix-selfsigned.key
    
    # Remove Roundcube installation
    rm -rf /var/www/html/roundcube
    
    print_status "Configuration files removed."
}

rollback_users_groups() {
    print_status "Removing created users and groups..."
    
    for user in "${USERS_CREATED[@]}"; do
        userdel -r "$user" 2>/dev/null || true
        print_status "Removed user: $user"
    done
    
    for group in "${GROUPS_CREATED[@]}"; do
        groupdel "$group" 2>/dev/null || true
        print_status "Removed group: $group"
    done
}

rollback_directories() {
    print_status "Removing created directories..."
    
    for dir in "${DIRECTORIES_CREATED[@]}"; do
        if [[ -d "$dir" ]]; then
            rm -rf "$dir"
            print_status "Removed directory: $dir"
        fi
    done
}

rollback_packages() {
    print_status "Removing installed packages..."
    
    if [[ ${#PACKAGES_INSTALLED[@]} -gt 0 ]]; then
        apt-get remove --purge -y "${PACKAGES_INSTALLED[@]}" 2>/dev/null || true
        apt-get autoremove -y 2>/dev/null || true
        print_status "Packages removed."
    fi
}

# --- Core Functions with Rollback Tracking ---

# 1. Check if the script is run as root
check_root() {
    if [[ $EUID -ne 0 ]]; then
        print_error "This script must be run as root. Please use 'sudo'."
        exit 1
    fi
}

# 2. Backup existing configurations
backup_configs() {
    print_header "BACKING UP EXISTING CONFIGURATIONS"
    BACKUP_DIR="/root/mail_server_backup_$(date +%Y%m%d_%H%M%S)"
    mkdir -p "$BACKUP_DIR"
    print_status "Backup directory created at ${BACKUP_DIR}"

    [[ -f /etc/postfix/main.cf ]] && cp /etc/postfix/main.cf "$BACKUP_DIR/"
    [[ -f /etc/postfix/master.cf ]] && cp /etc/postfix/master.cf "$BACKUP_DIR/"
    [[ -d /etc/dovecot ]] && cp -r /etc/dovecot "$BACKUP_DIR/"
    [[ -f /var/www/html/roundcube/config/config.inc.php ]] && cp /var/www/html/roundcube/config/config.inc.php "$BACKUP_DIR/"
    
    print_status "Existing configurations backed up."
}

# 3. Install all required packages
install_packages() {
    print_header "INSTALLING REQUIRED PACKAGES"
    
    # Record packages that will be installed (for potential rollback)
    PACKAGES_INSTALLED=(
        "postfix" "postfix-mysql" 
        "dovecot-core" "dovecot-imapd" "dovecot-pop3d" "dovecot-lmtpd" "dovecot-mysql"
        "mariadb-server" "mariadb-client"
        "apache2"
        "php" "php-mysql" "php-mbstring" "php-intl" "php-xml" "php-zip" "php-curl" "php-json" "php-gd"
        "wget" "curl" "openssl" "mailutils" "netcat-openbsd"
    )
    
    apt-get update
    # Pre-configure Postfix to avoid interactive prompts
    debconf-set-selections <<< "postfix postfix/mailname string ${DOMAIN}"
    debconf-set-selections <<< "postfix postfix/main_mailer_type string 'Internet Site'"
    
    DEBIAN_FRONTEND=noninteractive apt-get install -y "${PACKAGES_INSTALLED[@]}"
    
    print_status "All packages installed successfully."
}

# 4. Secure MariaDB and set root password
secure_mysql() {
    print_header "SECURING MARIADB INSTALLATION"
    systemctl start mariadb
    systemctl enable mariadb

    mysql -u root -p"${MYSQL_ROOT_PASS}" -e "ALTER USER 'root'@'localhost' IDENTIFIED BY '${MYSQL_ROOT_PASS}';"
mysql -u root -p"${MYSQL_ROOT_PASS}" -e "DELETE FROM mysql.user WHERE User='root' AND Host NOT IN ('localhost', '127.0.0.1', '::1');"
mysql -u root -p"${MYSQL_ROOT_PASS}" -e "DELETE FROM mysql.user WHERE User='';"
mysql -u root -p"${MYSQL_ROOT_PASS}" -e "DROP DATABASE IF EXISTS test;"
mysql -u root -p"${MYSQL_ROOT_PASS}" -e "DELETE FROM mysql.db WHERE Db='test' OR Db='test\\_%';"
mysql -u root -p"${MYSQL_ROOT_PASS}" -e "FLUSH PRIVILEGES;"


    print_status "MariaDB secured successfully. Root password is set."
}

# 5. Create the virtual mail user and directory structure
create_vmail_user() {
    print_header "CREATING VIRTUAL MAIL USER (vmail)"
    
    # Check if group exists before creating
    if ! getent group "${MAIL_USER}" > /dev/null 2>&1; then
        groupadd -g "${MAIL_GID}" "${MAIL_USER}"
        GROUPS_CREATED+=("${MAIL_USER}")
        print_status "Group '${MAIL_USER}' created."
    else
        print_warning "Group '${MAIL_USER}' already exists."
    fi
    
    # Check if user exists before creating
    if ! getent passwd "${MAIL_USER}" > /dev/null 2>&1; then
        useradd -g "${MAIL_USER}" -u "${MAIL_UID}" -d "${MAIL_BASE}" -s /bin/false "${MAIL_USER}"
        USERS_CREATED+=("${MAIL_USER}")
        print_status "User '${MAIL_USER}' created."
    else
        print_warning "User '${MAIL_USER}' already exists."
    fi
    
    # Create directory structure
    if [[ ! -d "${MAIL_BASE}" ]]; then
        mkdir -p "${MAIL_BASE}/${DOMAIN}"
        DIRECTORIES_CREATED+=("${MAIL_BASE}")
        chown -R "${MAIL_USER}:${MAIL_USER}" "${MAIL_BASE}"
        chmod -R 755 "${MAIL_BASE}"
        print_status "Mail directory structure created."
    fi
    
    print_status "Virtual mail user and directory structure ready."
    id "${MAIL_USER}"
    ls -ld "${MAIL_BASE}"
}

# 6. Setup the database for Postfix and Dovecot
setup_database() {
    print_header "SETTING UP VIRTUAL MAILBOX DATABASE"
    
    # Track databases and users for rollback
    DATABASES_CREATED+=("${DB_NAME}")
    DB_USERS_CREATED+=("${DB_USER}")
    
    mysql -u root -p"${MYSQL_ROOT_PASS}" <<EOF
CREATE DATABASE IF NOT EXISTS ${DB_NAME} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';
GRANT ALL PRIVILEGES ON ${DB_NAME}.* TO '${DB_USER}'@'localhost';
FLUSH PRIVILEGES;

USE ${DB_NAME};

CREATE TABLE IF NOT EXISTS virtual_domains (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS virtual_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    domain_id INT NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    password VARCHAR(150) NOT NULL,
    active TINYINT(1) DEFAULT 1,
    FOREIGN KEY (domain_id) REFERENCES virtual_domains(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS virtual_aliases (
    id INT AUTO_INCREMENT PRIMARY KEY,
    domain_id INT NOT NULL,
    source VARCHAR(100) NOT NULL,
    destination VARCHAR(100) NOT NULL,
    FOREIGN KEY (domain_id) REFERENCES virtual_domains(id) ON DELETE CASCADE
);

-- Clear tables before inserting to ensure a clean state
DELETE FROM virtual_aliases;
DELETE FROM virtual_users;
DELETE FROM virtual_domains;


-- Insert domain and sample users (passwords will be hashed later)
-- Insert domain
INSERT INTO virtual_domains (name) VALUES ('${DOMAIN}');

-- Insert users (domain_id by lookup)
INSERT INTO virtual_users (domain_id, email, password)
VALUES
(
  (SELECT id FROM virtual_domains WHERE name = '${DOMAIN}'),
  'admin@${DOMAIN}', 'admin123'
),
(
  (SELECT id FROM virtual_domains WHERE name = '${DOMAIN}'),
  'user1@${DOMAIN}', 'user123'
),
(
  (SELECT id FROM virtual_domains WHERE name = '${DOMAIN}'),
  'user2@${DOMAIN}', 'user123'
);

EOF
    
    print_status "Database '${DB_NAME}' and tables created successfully."
}

# 7. Configure Postfix for virtual mailboxes
configure_postfix() {
    print_header "CONFIGURING POSTFIX"
    
    # Track files for rollback
    FILES_MODIFIED+=("/etc/postfix/mysql-virtual-domains.cf")
    FILES_MODIFIED+=("/etc/postfix/mysql-virtual-users.cf")
    FILES_MODIFIED+=("/etc/postfix/mysql-virtual-aliases.cf")
    FILES_MODIFIED+=("/etc/postfix/main.cf")
    FILES_MODIFIED+=("/etc/postfix/master.cf")
    
    # --- Create MySQL configuration files ---
    tee /etc/postfix/mysql-virtual-domains.cf > /dev/null <<EOF
user = ${DB_USER}
password = ${DB_PASS}
hosts = localhost
dbname = ${DB_NAME}
query = SELECT 1 FROM virtual_domains WHERE name='%s'
EOF

    tee /etc/postfix/mysql-virtual-users.cf > /dev/null <<EOF
user = ${DB_USER}
password = ${DB_PASS}
hosts = localhost
dbname = ${DB_NAME}
query = SELECT 1 FROM virtual_users WHERE email='%s' AND active=1
EOF

    tee /etc/postfix/mysql-virtual-aliases.cf > /dev/null <<EOF
user = ${DB_USER}
password = ${DB_PASS}
hosts = localhost
dbname = ${DB_NAME}
query = SELECT destination FROM virtual_aliases WHERE source='%s'
EOF
    
    chmod 640 /etc/postfix/mysql-virtual-*.cf
    chown root:postfix /etc/postfix/mysql-virtual-*.cf
    print_status "Postfix MySQL maps created."

    # --- Create main.cf ---
    cp /etc/postfix/main.cf /etc/postfix/main.cf.backup
    tee /etc/postfix/main.cf > /dev/null <<EOF
# === Postfix Main Configuration for Virtual Mailbox System ===
smtpd_banner = \$myhostname ESMTP \$mail_name (Ubuntu)
biff = no
append_dot_mydomain = no
readme_directory = no
compatibility_level = 2

# Hostname & Domain
myhostname = mail.${DOMAIN}
mydomain = ${DOMAIN}
myorigin = \$mydomain

# Network
inet_interfaces = all
inet_protocols = all
mynetworks = 127.0.0.0/8 [::ffff:127.0.0.0]/104 [::1]/128

# Virtual Mailbox Configuration
virtual_mailbox_domains = mysql:/etc/postfix/mysql-virtual-domains.cf
virtual_mailbox_maps = mysql:/etc/postfix/mysql-virtual-users.cf
virtual_alias_maps = mysql:/etc/postfix/mysql-virtual-aliases.cf
virtual_mailbox_base = ${MAIL_BASE}
virtual_uid_maps = static:${MAIL_UID}
virtual_gid_maps = static:${MAIL_GID}
virtual_minimum_uid = 100

# Delivery
mydestination = localhost
alias_maps = hash:/etc/aliases
alias_database = hash:/etc/aliases

# SASL Authentication (via Dovecot)
smtpd_sasl_type = dovecot
smtpd_sasl_path = private/auth
smtpd_sasl_auth_enable = yes
smtpd_sasl_security_options = noanonymous
smtpd_sasl_local_domain = \$myhostname

# Recipient Restrictions
smtpd_recipient_restrictions =
    permit_mynetworks,
    permit_sasl_authenticated,
    reject_unauth_destination

# TLS Configuration
smtpd_tls_cert_file=/etc/ssl/certs/postfix-selfsigned.pem
smtpd_tls_key_file=/etc/ssl/private/postfix-selfsigned.key
smtpd_use_tls=yes
smtpd_tls_auth_only = yes
smtp_tls_security_level = may
smtpd_tls_security_level = may
smtpd_tls_protocols = !SSLv2, !SSLv3
smtpd_tls_loglevel = 1

# Mailbox Size
# Max message size: 20MB
message_size_limit = 20480000
EOF
    print_status "Postfix main.cf configured."

    # --- Configure master.cf for Submission port ---
    cp /etc/postfix/master.cf /etc/postfix/master.cf.backup
    sed -i -e 's/^#submission/submission/' \
           -e 's/^#  -o smtpd_tls_security_level=encrypt/  -o smtpd_tls_security_level=encrypt/' \
           -e 's/^#  -o smtpd_sasl_auth_enable=yes/  -o smtpd_sasl_auth_enable=yes/' \
           -e 's/^#  -o smtpd_reject_unlisted_recipient=no/  -o smtpd_reject_unlisted_recipient=no/' \
           -e 's/^#  -o smtpd_client_restrictions=permit_sasl_authenticated,reject/  -o smtpd_client_restrictions=permit_sasl_authenticated,reject/' \
           -e 's/^#  -o smtpd_relay_restrictions=permit_sasl_authenticated,reject/  -o smtpd_relay_restrictions=permit_sasl_authenticated,reject/' \
           -e 's/^#smtps/smtps/' /etc/postfix/master.cf
    print_status "Postfix master.cf configured for submission."
}

# 8. Configure Dovecot for virtual mailboxes
configure_dovecot() {
    print_header "CONFIGURING DOVECOT"

    # Track files for rollback
    FILES_MODIFIED+=("/etc/dovecot/dovecot-sql.conf.ext")
    FILES_MODIFIED+=("/etc/dovecot/dovecot.conf")

    # --- Create SQL configuration file ---
    tee /etc/dovecot/dovecot-sql.conf.ext > /dev/null <<EOF
driver = mysql
connect = host=localhost dbname=${DB_NAME} user=${DB_USER} password=${DB_PASS}
default_pass_scheme = SHA512-CRYPT
password_query = SELECT email as user, password FROM virtual_users WHERE email = '%u' AND active = 1;
user_query = SELECT '${MAIL_BASE}/%d/%n' as home, ${MAIL_UID} as uid, ${MAIL_GID} as gid FROM virtual_users WHERE email = '%u' AND active = 1;
iterate_query = SELECT email as user FROM virtual_users;
EOF
    chmod 640 /etc/dovecot/dovecot-sql.conf.ext
    chown root:dovecot /etc/dovecot/dovecot-sql.conf.ext
    print_status "Dovecot SQL map created."

    # --- Create main dovecot.conf ---
cp /etc/dovecot/dovecot.conf /etc/dovecot/dovecot.conf.backup
tee /etc/dovecot/dovecot.conf > /dev/null <<EOF
# === Dovecot Main Configuration for Virtual Mailbox System ===
protocols = imap pop3 lmtp
listen = *, ::

# Logging
log_path = /var/log/dovecot.log
auth_debug = yes
auth_debug_passwords = yes
mail_debug = yes

# SSL/TLS
ssl = required
ssl_cert = </etc/ssl/certs/postfix-selfsigned.pem
ssl_key = </etc/ssl/private/postfix-selfsigned.key
ssl_min_protocol = TLSv1.2
ssl_prefer_server_ciphers = yes

# Authentication
# Set to 'no' because TLS is required anyway
disable_plaintext_auth = no
auth_mechanisms = plain login
auth_username_format = %Lu

# Mailbox Location
mail_location = maildir:${MAIL_BASE}/%d/%n

# Database Lookups
passdb {
  driver = sql
  args = /etc/dovecot/dovecot-sql.conf.ext
}
userdb {
  driver = sql
  args = /etc/dovecot/dovecot-sql.conf.ext
}

# Namespaces for special folders
namespace inbox {
  type = private
  separator = /
  prefix =
  inbox = yes
  mailbox Drafts {
    auto = create
    special_use = \Drafts
  }
  mailbox Junk {
    auto = create
    special_use = \Junk
  }
  mailbox Sent {
    auto = create
    special_use = \Sent
  }
  mailbox "Sent Messages" {
    special_use = \Sent
  }
  mailbox Trash {
    auto = create
    special_use = \Trash
  }
}

# Services
service auth {
  unix_listener /var/spool/postfix/private/auth {
    mode = 0660
    user = postfix
    group = postfix
  }
}

service lmtp {
  unix_listener /var/spool/postfix/private/dovecot-lmtp {
    mode = 0600
    user = postfix
    group = postfix
  }
}

# User/Group IDs
mail_uid = ${MAIL_UID}
mail_gid = ${MAIL_GID}
first_valid_uid = ${MAIL_UID}
first_valid_gid = ${MAIL_GID}
mail_privileged_group = ${MAIL_USER}
EOF

    print_status "Dovecot main configuration created."
}

# 9. Generate self-signed SSL certificates
generate_ssl() {
    print_header "GENERATING SELF-SIGNED SSL CERTIFICATES"
    
    # Track files for rollback
    FILES_MODIFIED+=("/etc/ssl/certs/postfix-selfsigned.pem")
    FILES_MODIFIED+=("/etc/ssl/private/postfix-selfsigned.key")
    
    # Create directories if they don't exist
    mkdir -p /etc/ssl/private
    mkdir -p /etc/ssl/certs

    openssl req -new -x509 -days 3650 -nodes \
        -out /etc/ssl/certs/postfix-selfsigned.pem \
        -keyout /etc/ssl/private/postfix-selfsigned.key \
        -subj "/C=ID/ST=DKI Jakarta/L=Jakarta/O=${DOMAIN}/CN=mail.${DOMAIN}"
        
    chmod 600 /etc/ssl/private/postfix-selfsigned.key
    print_status "Self-signed SSL certificate generated."
}

# 10. Install and configure Roundcube
install_roundcube() {
    print_header "INSTALLING AND CONFIGURING ROUNDCUBE"
    
    # Track database and files for rollback
    DATABASES_CREATED+=("${RC_DB_NAME}")
    DB_USERS_CREATED+=("${RC_DB_USER}")
    DIRECTORIES_CREATED+=("/var/www/html/roundcube")

    # Step 1: Create Roundcube database and user (jangan pakai DROP DATABASE)
    mysql -u root -p"${MYSQL_ROOT_PASS}" <<EOF
CREATE DATABASE IF NOT EXISTS ${RC_DB_NAME} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${RC_DB_USER}'@'localhost' IDENTIFIED BY '${RC_DB_PASS}';
GRANT ALL PRIVILEGES ON ${RC_DB_NAME}.* TO '${RC_DB_USER}'@'localhost';
FLUSH PRIVILEGES;
EOF
    print_status "Roundcube database created."

    # Step 2: Download and extract Roundcube
    cd /tmp
    wget -q "https://github.com/roundcube/roundcubemail/releases/download/${RC_VERSION}/roundcubemail-${RC_VERSION}-complete.tar.gz"
    tar -xzf "roundcubemail-${RC_VERSION}-complete.tar.gz"
    [[ -d /var/www/html/roundcube ]] && rm -rf /var/www/html/roundcube
    mv "roundcubemail-${RC_VERSION}" /var/www/html/roundcube
    chown -R www-data:www-data /var/www/html/roundcube
    print_status "Roundcube downloaded and installed."

    # Step 3: Import Roundcube schema
    if ! mysql -u "${RC_DB_USER}" -p"${RC_DB_PASS}" "${RC_DB_NAME}" < /var/www/html/roundcube/SQL/mysql.initial.sql 2>/dev/null; then
        print_warning "⚠️ Failed to import schema. Table might already exist. Skipping schema import."
    else
        print_status "Roundcube database schema imported."
    fi

    # Step 4: Create Roundcube config
    tee /var/www/html/roundcube/config/config.inc.php > /dev/null <<EOF
<?php
\$config = [];
\$config['db_dsnw'] = 'mysql://${RC_DB_USER}:${RC_DB_PASS}@localhost/${RC_DB_NAME}';
\$config['default_host'] = 'ssl://localhost';
\$config['default_port'] = 993;
\$config['imap_conn_options'] = [
    'ssl' => ['verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true],
];
\$config['smtp_server'] = 'tls://localhost';
\$config['smtp_port'] = 587;
\$config['smtp_user'] = '%u';
\$config['smtp_pass'] = '%p';
\$config['smtp_conn_options'] = [
    'ssl' => ['verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true],
];
\$config['support_url'] = 'mailto:admin@${DOMAIN}';
\$config['product_name'] = 'Chill&Break Webmail';
\$config['des_key'] = 'aB1cD2eF3gH4iJ5kL6mN7oP8qR9sT0uV';
\$config['plugins'] = ['archive', 'zipdownload'];
\$config['language'] = 'en_US';
\$config['skin'] = 'elastic';
\$config['drafts_mbox'] = 'Drafts';
\$config['junk_mbox'] = 'Junk';
\$config['sent_mbox'] = 'Sent';
\$config['trash_mbox'] = 'Trash';
\$config['create_default_folders'] = true;
?>
EOF

    rm -rf /var/www/html/roundcube/installer
    print_status "Roundcube configured and secured."
}


# 11. Hash user passwords
update_user_passwords() {
    print_header "UPDATING USER PASSWORDS WITH HASHES"
    
    ADMIN_HASH=$(doveadm pw -s SHA512-CRYPT -p admin123)
    USER_HASH=$(doveadm pw -s SHA512-CRYPT -p user123)
    
    mysql -u root -p"${MYSQL_ROOT_PASS}" "${DB_NAME}" <<EOF
UPDATE virtual_users SET password = '${ADMIN_HASH}' WHERE email = 'admin@${DOMAIN}';
UPDATE virtual_users SET password = '${USER_HASH}' WHERE email = 'user1@${DOMAIN}';
UPDATE virtual_users SET password = '${USER_HASH}' WHERE email = 'user2@${DOMAIN}';
EOF
    
    print_status "User passwords updated with SHA512-CRYPT hashes."
}

# 12. Restart all services
restart_services() {
    print_header "RESTARTING ALL SERVICES"
    systemctl restart postfix
    systemctl restart dovecot
    systemctl restart apache2
    systemctl restart mariadb
    print_status "All services have been restarted."
}

# 13. Display final information
display_final_info() {
    print_header "INSTALLATION COMPLETED SUCCESSFULLY"
    
    # Disable trap since installation completed successfully
    trap - ERR EXIT
    
    LOCAL_IP=$(hostname -I | awk '{print $1}')
    
    echo -e "${GREEN}Virtual Mailbox System has been installed successfully!${NC}"
    echo ""
    echo -e "${BLUE}---[ ACCESS INFORMATION ]---${NC}"
    echo -e "Domain:          ${YELLOW}${DOMAIN}${NC}"
    echo -e "Webmail URL:     ${YELLOW}http://${LOCAL_IP}/roundcube/${NC}"
    echo ""
    echo -e "${BLUE}---[ EXAMPLE USER ACCOUNTS ]---${NC}"
    echo -e "Administrator:   ${YELLOW}admin@${DOMAIN}${NC} / ${YELLOW}admin123${NC}"
    echo -e "User 1:          ${YELLOW}user1@${DOMAIN}${NC} / ${YELLOW}user123${NC}"
    echo -e "User 2:          ${YELLOW}user2@${DOMAIN}${NC} / ${YELLOW}user123${NC}"
    echo ""
    echo -e "${BLUE}---[ MAIL CLIENT SETTINGS (e.g., Thunderbird, Outlook) ]---${NC}"
    echo -e "IMAP Server:     ${YELLOW}${LOCAL_IP}${NC}"
    echo -e "IMAP Port:       ${YELLOW}993${NC} (SSL/TLS)"
    echo -e "SMTP Server:     ${YELLOW}${LOCAL_IP}${NC}"
    echo -e "SMTP Port:       ${YELLOW}587${NC} (STARTTLS)"
    echo -e "Authentication:  ${YELLOW}Normal Password${NC}"
    echo -e "Username:        Your full email address (e.g., admin@${DOMAIN})"
    echo ""
    print_warning "This setup uses a self-signed SSL certificate. You will need to accept a security exception in your mail client and browser."
    print_warning "For production use, replace the self-signed certificate with one from Let's Encrypt."
    echo ""
    print_status "To check logs, use: 'tail -f /var/log/mail.log' or 'tail -f /var/log/dovecot.log'"
    echo ""
    print_status "Backup of original configurations saved in: ${BACKUP_DIR}"
}

# 14. Cleanup function for successful installation
cleanup_success() {
    print_status "Cleaning up temporary files..."
    rm -f /tmp/roundcubemail-${RC_VERSION}-complete.tar.gz
    rm -rf /tmp/roundcubemail-${RC_VERSION}
    print_status "Cleanup completed."
}

# 15. Manual rollback function (can be called separately)
manual_rollback() {
    print_header "MANUAL ROLLBACK REQUESTED"
    print_warning "This will undo all changes made by the mail server installation."
    read -p "Are you sure you want to proceed? (y/N): " -n 1 -r
    echo
    if [[ $REPLY =~ ^[Yy]$ ]]; then
        ROLLBACK_NEEDED=true
        
        # Set arrays for rollback (you may need to adjust these based on your installation)
        DATABASES_CREATED=("${DB_NAME}" "${RC_DB_NAME}")
        DB_USERS_CREATED=("${DB_USER}" "${RC_DB_USER}")
        USERS_CREATED=("${MAIL_USER}")
        GROUPS_CREATED=("${MAIL_USER}")
        DIRECTORIES_CREATED=("${MAIL_BASE}" "/var/www/html/roundcube")
        
        perform_rollback
        print_status "Manual rollback completed."
    else
        print_status "Rollback cancelled."
    fi
}

# 16. Test installation function
test_installation() {
    print_header "TESTING INSTALLATION"
    
    # Test database connectivity
    print_status "Testing database connectivity..."
    if mysql -u "${DB_USER}" -p"${DB_PASS}" "${DB_NAME}" -e "SELECT COUNT(*) FROM virtual_users;" > /dev/null 2>&1; then
        print_status "✓ Database connectivity test passed"
    else
        print_error "✗ Database connectivity test failed"
        return 1
    fi
    
    # Test Postfix configuration
    print_status "Testing Postfix configuration..."
    if postfix check > /dev/null 2>&1; then
        print_status "✓ Postfix configuration test passed"
    else
        print_error "✗ Postfix configuration test failed"
        postfix check
        return 1
    fi
    
    # Test Dovecot configuration
    print_status "Testing Dovecot configuration..."
    if doveconf > /dev/null 2>&1; then
        print_status "✓ Dovecot configuration test passed"
    else
        print_error "✗ Dovecot configuration test failed"
        return 1
    fi
    
    # Test services are running
    print_status "Testing services status..."
    local services=("postfix" "dovecot" "apache2" "mariadb")
    for service in "${services[@]}"; do
        if systemctl is-active --quiet "$service"; then
            print_status "✓ $service is running"
        else
            print_error "✗ $service is not running"
            return 1
        fi
    done
    
    # Test SSL certificate
    print_status "Testing SSL certificate..."
    if [[ -f /etc/ssl/certs/postfix-selfsigned.pem ]] && [[ -f /etc/ssl/private/postfix-selfsigned.key ]]; then
        print_status "✓ SSL certificate files exist"
    else
        print_error "✗ SSL certificate files missing"
        return 1
    fi
    
    # Test Roundcube installation
    print_status "Testing Roundcube installation..."
    if [[ -d /var/www/html/roundcube ]] && [[ -f /var/www/html/roundcube/config/config.inc.php ]]; then
        print_status "✓ Roundcube installation test passed"
    else
        print_error "✗ Roundcube installation test failed"
        return 1
    fi
    
    print_status "All tests passed successfully!"
    return 0
}

# --- Main Execution ---
main() {
    print_header "STARTING MAIL SERVER INSTALLATION WITH ROLLBACK CAPABILITY"
    
    # Enable strict error handling
    set -eE
    
    # Check if user wants to perform manual rollback
    if [[ "${1:-}" == "--rollback" ]]; then
        manual_rollback
        exit 0
    fi
    
    # Check if user wants to test existing installation
    if [[ "${1:-}" == "--test" ]]; then
        test_installation
        exit $?
    fi
    
    print_status "Starting installation process..."
    print_warning "If any step fails, automatic rollback will be performed."
    echo ""
    
    # Execute installation steps
    check_root
    backup_configs
    install_packages
    secure_mysql
    create_vmail_user
    setup_database
    generate_ssl
    configure_postfix
    configure_dovecot
    install_roundcube
    update_user_passwords
    
    # Test installation before finalizing
    if ! test_installation; then
        print_error "Installation tests failed. Performing rollback..."
        ROLLBACK_NEEDED=true
        perform_rollback
        exit 1
    fi
    
    restart_services
    cleanup_success
    display_final_info
    
    print_status "Installation completed successfully without any issues!"
}

# Handle command line arguments
case "${1:-}" in
    --help|-h)
        echo "Usage: $0 [OPTION]"
        echo ""
        echo "Options:"
        echo "  --help, -h     Show this help message"
        echo "  --rollback     Manually rollback previous installation"
        echo "  --test         Test existing installation"
        echo ""
        echo "Default: Run full installation with automatic rollback on failure"
        exit 0
        ;;
    --rollback)
        manual_rollback
        exit 0
        ;;
    --test)
        test_installation
        exit $?
        ;;
    *)
        # Run main installation
        main "$@"
        ;;
esac