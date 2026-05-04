# MySQL to PDO Migrator

[![PHP](https://img.shields.io/badge/PHP-8.x-777BB4?logo=php)](https://php.net)
[![Tests](https://img.shields.io/badge/Tests-Pest-green)](https://pestphp.com)
[![License](https://img.shields.io/badge/License-MIT-green)](LICENSE)

**Automatic migration tool for legacy PHP `mysql_*` / `mysqli_*` code to PDO.**

Detects old MySQL function calls in PHP codebases, analyzes SQL patterns, and generates PDO equivalents with dry-run mode and detailed diff reports.

---

## 🎯 The Problem

Thousands of PHP applications still use deprecated `mysql_*` functions (removed in PHP 7.0+) or outdated `mysqli_*` patterns. Manual migration is:
- ⏱️ **Time-consuming** — hundreds of files to review
- 🐛 **Error-prone** — subtle differences in error handling
- 🔒 **Security risk** — SQL injection vectors in legacy code

This tool automates the process with safety guarantees.

---

## 🚀 Quick Start

```bash
# Install
composer require neuraldev/mysql-to-pdo-migrator --dev

# Analyze a codebase (dry-run — no changes)
vendor/bin/mysql-to-pdo migrate /path/to/legacy-app --dry-run

# Generate migration report
vendor/bin/mysql-to-pdo migrate /path/to/legacy-app --report report.html

# Apply migrations (with automatic backup)
vendor/bin/mysql-to-pdo migrate /path/to/legacy-app --apply
```

---

## 📋 Features

| Feature | Description |
|---------|-------------|
| 🔍 **AST Analysis** | Detects `mysql_*`, `mysqli_*`, and related function calls |
| 🧪 **Dry-Run Mode** | Shows changes without modifying files |
| 📊 **HTML Reports** | Generates detailed migration reports for management |
| 🔄 **Compatibility Shims** | Optional backward-compatible wrappers |
| 🛡️ **Safety First** | Automatic backups before modifications |
| ⚡ **Rector Rules** | Compatible with rectorphp/rector for advanced refactoring |

---

## 📁 Structure

```
mysql-to-pdo-migrator/
├── src/
│   ├── Analyzer/         # Scans for legacy mysql_* calls
│   ├── Transformer/      # Generates PDO equivalents
│   ├── Shims/            # Compatibility layer
│   └── Report/           # HTML/JSON diff reports
├── tests/
│   ├── Unit/
│   └── fixtures/         # Legacy PHP code snippets for testing
├── examples/
│   └── before-after/     # Before/after migration examples
├── docs/
│   └── migration-guide.md
├── .github/workflows/
├── Makefile
├── composer.json
└── README.md
```

---

## 🔧 Usage Examples

### Analyze a file

```bash
mysql-to-pdo analyze src/old-app/login.php
```

Output:
```
📄 Analyzing: src/old-app/login.php
──────────────────────────────────
⚠️  mysql_connect() found at line 12
⚠️  mysql_select_db() found at line 14
⚠️  mysql_query() found at line 23
⚠️  mysql_fetch_array() found at line 25
⚠️  mysql_real_escape_string() found at line 18
⚠️  SQL injection risk: unsanitized input in query at line 23

📊 Summary: 6 issues found, 3 high-risk
```

### Generate migration

```bash
mysql-to-pdo migrate src/old-app/login.php --apply
```

### Before → After example

**Before (`login.php`):**
```php
$conn = mysql_connect('localhost', 'user', 'pass');
mysql_select_db('app_db', $conn);
$user = mysql_real_escape_string($_POST['user']);
$pass = mysql_real_escape_string($_POST['pass']);
$result = mysql_query("SELECT * FROM users WHERE user='$user' AND pass='$pass'", $conn);
$row = mysql_fetch_assoc($result);
```

**After:**
```php
$pdo = new PDO('mysql:host=localhost;dbname=app_db', 'user', 'pass');
$stmt = $pdo->prepare("SELECT * FROM users WHERE user=:user AND pass=:pass");
$stmt->execute(['user' => $_POST['user'], 'pass' => $_POST['pass']]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);
```

---

## 🛡️ Security Checks

The migrator automatically detects and flags:
- ❌ Unescaped user input in SQL queries
- ❌ Unsafe `unserialize()` calls
- ❌ `extract()` on `$_GET`/`$_POST`
- ❌ `eval()` with user input
- ❌ Old password hashing (MD5 without salts)

---

## 🤝 Related Projects

| Project | Description |
|---------|-------------|
| [php-rpg-bridge](https://github.com/joalvarezweingartt/php-rpg-bridge) | PHP ↔ RPG/IBM i integration |
| [legacy-php-security-scanner](https://github.com/joalvarezweingartt/legacy-php-security-scanner) | Security auditing for legacy PHP |

---

## 👤 Author

**Joshua** — Senior PHP Developer
- Neuraldev LLC (Florida, USA)
- GitHub: [@joalvarezweingartt](https://github.com/joalvarezweingartt)
- Email: joalvarezweingartt@gmail.com
