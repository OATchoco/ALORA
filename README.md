# ALORA — AI-Powered HR Agent System (Laravel Mini Assessment Prototype)

A lightweight, pure **Laravel + Blade + Tailwind CSS (CDN) + MySQL** prototype of **ALORA (AI-Powered HR Agent System with Fuzzy Logic Autonomy Control and Role-Based Intelligent Q&A)** built for the Laravel Final Assessment.

- **Zero external build/API dependencies:** No React/Node build step, no Python microservice, no VectorDB, and no paid LLM API keys required.
- **100% simulated HR data:** Malaysian employee profiles & RM currency. Never connects to live banking or payment disbursement APIs.

---

## Demo Accounts (1-Click Login Available on `/login`)

| Role | Email | Password | RBAC Policy Scopes |
| :--- | :--- | :--- | :--- |
| **Staff** (Operations Executive) | `staff@alora.demo` | `password` | `public` |
| **Manager** (Operations Manager) | `manager@alora.demo` | `password` | `public`, `manager` |
| **HR Admin** (HR Administrator) | `admin@alora.demo` | `password` | `public`, `manager`, `hr_admin` |

---

## Core Features

1. **Session Authentication & 3-Role Middleware (`RoleMiddleware`)**
   - Standard Laravel session authentication with 1-click Demo Login buttons and a sidebar Role Switcher for rapid testing.
   - `role:manager,hr_admin` protects HITL approval routes and `/audit-logs`.
2. **Normalized MySQL Schema (InnoDB + Foreign Keys)**
   - 9 domain tables (`users`, `departments`, `employees`, `shifts`, `attendance_logs`, `policy_documents`, `action_requests`, `payroll_drafts`, `audit_logs`) with explicit foreign keys (`foreignId()->constrained()`), `decimal(10,2)` RM currency columns, and `json` fuzzy traces — designed to render cleanly in **SQLyog Schema Designer**.
3. **Deterministic Mamdani Fuzzy Logic Service (`app/Services/MamdaniFuzzyService.php`)**
   - 4 crisp inputs: `intent_confidence` (0.0–1.0), `impact_magnitude` (0–100), `data_sensitivity` (0–100), `action_reversibility` (0–100).
   - 12 linguistic IF–THEN rules with centroid defuzzification mapping to 3 Autonomy Tiers:
     - **Tier 1 (0–29): Autonomous Execution** — Weekly Shift & Break Scheduling (auto-commits to `shifts` + logs to `audit_logs`).
     - **Tier 2 (30–59): Draft for Approval** — Attendance Anomaly Detection (creates draft in `action_requests`).
     - **Tier 3 (60–100): Human-Only Escalation (HITL)** — Monthly Payroll Drafting (calculates simulated RM payroll in `payroll_drafts`, locks in HR Admin HITL queue, NEVER auto-disburses).
4. **Pre-Retrieval RBAC-RAG Chat (`/chat`)**
   - Filters `policy_documents.access_scope` inside MySQL `WHERE IN` before retrieval and blocks restricted salary/payroll queries **before** hitting the database, logging every block to `audit_logs`.
5. **HR Dashboard, Interactive Fuzzy Simulator & Audit Logs**
   - `/dashboard`: KPI cards, HITL Approval Queue (Approve & Commit / Reject with Comment), and Objective 3 Evaluation Overview (ALORA vs. Human HR Officer baseline).
   - `/fuzzy-simulator`: 4 interactive sliders calling `POST /fuzzy-simulator/evaluate` with live risk score gauge and fired IF–THEN rules.
   - `/audit-logs`: Filterable & paginated MySQL audit trail.

---

## Setup Instructions (Laragon / XAMPP + SQLyog)

### 1. Create the MySQL Database in SQLyog
1. Start MySQL in **Laragon** (or XAMPP).
2. Open **SQLyog** and connect to `127.0.0.1:3306` (`root`, blank password).
3. Run:
   ```sql
   CREATE DATABASE IF NOT EXISTS alora_hr_mini
     CHARACTER SET utf8mb4
     COLLATE utf8mb4_unicode_ci;
   ```
   *(Optional)* You can also directly import the ready-to-use SQL dump at `database/alora_hr_mini.sql` via **SQLyog → Database → Import → Execute SQL Script** to inspect all tables and seeded records immediately.

### 2. Configure Environment & Run Migrations + Seeder
Ensure `.env` has the MySQL settings (already pre-configured in `.env` and `.env.example`):
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=alora_hr_mini
DB_USERNAME=root
DB_PASSWORD=
```

Run migrations and seed all 12 simulated Malaysian employees, policies, anomalies, and sample HITL actions:
```bash
php artisan migrate:fresh --seed
```

### 3. Run the Application & Automated Tests
Start the Laravel development server:
```bash
php artisan serve
```
Open [http://127.0.0.1:8000](http://127.0.0.1:8000) in your browser.

To run the PHPUnit feature test suite:
```bash
php artisan test
```
