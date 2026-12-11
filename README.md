# ⚡ GearRent Pro — Equipment Rental & Deposit Settlement System

A full-stack web application built with **PHP (PDO)** and **MariaDB** to automate equipment rentals, condition inspections, late/damage penalty calculations, and security deposit settlements.

---

## 🚀 Key Features

- **Dynamic Rental Management:** Register new customers on the fly or select existing clients and issue equipment rentals.
- **Automated Status Transitions (Triggers):** Automatically switches equipment status between `Available`, `Rented`, and `Damaged` based on rental and inspection events.
- **Real-Time Inventory Views:** Uses SQL Views (`vw_available_equipment`, `vw_active_rentals`) to display live availability and active bookings.
- **ACID-Compliant Deposit Settlements (Stored Procedures & Transactions):** Automatically calculates rental duration, overdue late fees (`1.5x` daily rate via custom SQL Function), and damage deductions to determine final customer refunds or extra balances due.
- **Inventory & Repair Tracking:** Add new gear and mark repaired items back to `Available`.

---

## 🗄️ Database Architecture (ER Diagram)

```mermaid
erDiagram
    CUSTOMERS ||--o{ RENTALS : places
    EQUIPMENT ||--o{ RENTALS : "rented in"
    RENTALS ||--o| INSPECTIONS : undergoes
    RENTALS ||--o| SETTLEMENTS : generates

    CUSTOMERS {
        int customer_id PK
        varchar full_name
        varchar nic_number UK
        varchar phone
        timestamp created_at
    }

    EQUIPMENT {
        int equipment_id PK
        varchar equipment_name
        varchar serial_number UK
        decimal daily_rate
        decimal deposit_amount
        enum status
    }

    RENTALS {
        int rental_id PK
        int customer_id FK
        int equipment_id FK
        date start_date
        date expected_return_date
        date actual_return_date
        decimal deposit_held
        enum rental_status
    }

    INSPECTIONS {
        int inspection_id PK
        int rental_id FK
        enum condition_status
        decimal damage_fee
        varchar notes
        timestamp inspected_at
    }

    SETTLEMENTS {
        int settlement_id PK
        int rental_id FK
        decimal total_rental_fee
        decimal late_fee
        decimal damage_fee
        decimal deposit_refunded
        decimal extra_amount_due
        timestamp settled_at
    }