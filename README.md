# BoltLedger

**A fractional-yardage fabric bolt inventory and quilt kit allocation engine built with PHP 8.4 and MySQL.**

BoltLedger models the real-world inventory workflows of independent quilt shops and online fabric retailers—solving the exact data integrity problems that cause standard, whole-integer retail systems to break down at the cutting counter and warehouse floor.

---

## The Domain Problem

Standard e-commerce and point-of-sale platforms assume products are sold in discrete whole units (1 shirt, 2 mugs). Fabric retail introduces four operational constraints that require specialized relational modeling and strict transactional integrity:

1. **Fractional Yardage & Floating-Point Drift:** Customers purchase fabric in 1/8-yard, 1/4-yard, and 1/2-yard increments. Using `FLOAT` or `DECIMAL` arithmetic across thousands of cuts introduces rounding drift over time.
2. **Continuous-Cut Bolt Contention:** Having 4 total yards of a SKU in stock does not mean a shop can fulfill a 4-yard quilt backing order if that inventory is split across two separate 2-yard bolts.
3. **Remnant Thresholds:** Once a physical bolt drops below 1 yard (`8` eighths), it can no longer fulfill standard yardage cuts and must automatically transition to remnant status.
4. **Multi-Fabric Kit Allocations:** Assembling quilt kits or Block-of-the-Month (BOM) bundles requires deducting exact fractional cuts across 3 to 15+ distinct fabric SKUs at once. If the final fabric in a kit runs short, every earlier deduction must roll back cleanly.

---

## Architectural & Data Integrity Highlights

### 1. Integer Base-Unit Normalization
* **Eighth-Yard Base Units:** All fabric measurements are stored as unsigned integers representing **1/8-yard increments** (`1` = 1/8 yd, `8` = 1 yd, `120` = standard 15-yard bolt).
* **Cent-Based Currency:** All retail prices are stored as integer cents (`1299` = `$12.99`), eliminating floating-point inaccuracies across the entire application.

### 2. Normalized Relational Schema (`database/schema.sql`)
* **One-to-Many Bolt Tracking (`fabric_skus` → `fabric_bolts`):** Separates the abstract vendor SKU from individual physical bolts and dye lots, allowing queries to evaluate both aggregate stock and maximum continuous cut length (`MAX(remaining_eighths)`).
* **Many-to-Many Kit Bill of Materials (`quilt_kits` ↔ `fabric_skus` via `kit_bom_components`):** Defines exact per-kit fractional requirements across multiple fabrics.
* **Referential Integrity & Composite Indexing:** Enforces `ON DELETE RESTRICT` foreign keys to prevent orphaned inventory records and uses a composite index on `(sku_id, status, remaining_eighths)` to keep continuous-cut queries fast.

### 3. Atomic Transactions & Append-Only Audit Ledger
* **All-or-Nothing Kit Assembly (`KitAllocationService`):** Wraps multi-fabric kit allocations in a single `PDO` transaction (`beginTransaction()` / `commit()`). If any fabric SKU lacks sufficient continuous yardage for the batch, `$pdo->rollBack()` reverts all bolt deductions, ledger writes, and kit counts.
* **Immutable Audit Trail (`inventory_ledger`):** Every cutting-counter sale, online order, kit allocation, remnant conversion, and audit adjustment writes an append-only signed delta (`change_eighths`), allowing any bolt's balance to be reconciled at any time (`initial_eighths + SUM(change_eighths)`).

---

## Modern PHP 8.4 Features Showcased

This repository uses strict typing (`declare(strict_types=1);`) and modern PHP 8.4 language constructs to enforce domain invariants with minimal boilerplate:

* **Asymmetric Visibility (`public private(set)`):** Used on `FabricBolt::$remainingEighths` and `FabricBolt::$status` so external callers can read bolt state directly without getter boilerplate while preventing mutations outside `recordCut()`.
* **Property Hooks (`set` validation):** Attached directly to `Yardage::$eighths` and `FabricBolt::$remainingEighths` to reject negative yardage or out-of-bounds assignments at the domain boundary.
* **Backed Enums:** `BoltStatus` and `LedgerReason` eliminate magic strings between PHP domain services and MySQL `ENUM` columns.
* **Readonly Services & Repositories:** `BoltRepository`, `KitRepository`, and `KitAllocationService` are declared `final readonly` with constructor property promotion and prepared PDO statements.

---

## Repository Structure

```text
bolt-ledger/
├── database/
│   ├── schema.sql                  # Normalized MySQL 8+ DDL, foreign keys, and composite indexes
│   └── seed.sql                    # Sample Moda/Riley Blake SKUs, bolts, ledger history, and kit BOM
├── src/
│   ├── Domain/
│   │   ├── BoltStatus.php          # PHP 8.4 Backed Enum for physical bolt lifecycle states
│   │   ├── FabricBolt.php          # Domain entity with asymmetric visibility & remnant rules
│   │   ├── LedgerReason.php        # PHP 8.4 Backed Enum for immutable audit trail reasons
│   │   └── Yardage.php             # Value object with PHP 8.4 property hooks & fraction formatter
│   ├── Repository/
│   │   ├── BoltRepository.php      # PDO persistence for bolts and append-only ledger entries
│   │   └── KitRepository.php       # PDO queries for many-to-many kit BOM components
│   └── Service/
│       └── KitAllocationService.php # Transactional multi-bolt kit allocation & rollback engine
├── composer.json                   # PSR-4 autoloading and PHP >= 8.4 constraint
├── demo.php                        # Runnable CLI demonstration of allocation and rollback
└── README.md
```

---

## Quick Start (Local Setup)

### Prerequisites
* PHP **8.4+** with `pdo_mysql` enabled
* MySQL **8.0+**
* Composer

### Installation & Running the Demo

1. **Install PSR-4 autoloader:**
   ```bash
   composer dump-autoload
   ```

2. **Create the database schema and local application user:**
   ```bash
   mysql -u root < database/schema.sql
   mysql -u root -e "CREATE USER IF NOT EXISTS 'app_user'@'localhost' IDENTIFIED BY 'local_password'; GRANT ALL PRIVILEGES ON bolt_ledger.* TO 'app_user'@'localhost'; FLUSH PRIVILEGES;"
   ```

3. **Load realistic sample bolts and quilt kit data:**
   ```bash
   mysql -u app_user -plocal_password bolt_ledger < database/seed.sql
   ```

4. **Run the CLI demo:**
   ```bash
   php demo.php
   ```

### Expected Output
```text
--- Step 1: Allocate 2 Ohio Star Kits ---
Deducted 3 yds from BOLT-1001
Deducted 1 1/2 yds from BOLT-1003
Deducted 2 yds from BOLT-1004

--- Step 2: Attempt 1 More Kit (Expect Rollback) ---
Rolled back cleanly: Insufficient continuous yardage for SKU MODA-9900-184 (needed 1 kits of 3/4 yds).
```
*(In Step 1, deducting 1 1/2 yards from `BOLT-1003` leaves 3/4 yard—automatically transitioning that bolt to `remnant` status so Step 2 rolls back cleanly without partially deducting the other fabrics.)*

---

## About the Author

Built by **Kelley O’Connor**—a Backend PHP & MySQL Software Engineer with 12+ years of experience focused on relational data integrity, query optimization, and safely modernizing established PHP codebases, paired with 15+ years as an active quilter and hands-on retail experience working behind a quilt shop cutting counter.
