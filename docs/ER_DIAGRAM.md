# RMS Database — ER Diagram

Database: `rms_mvc` (MariaDB / MySQL, InnoDB). Schema source: `rms_mvc/database/schema.sql`.

```mermaid
erDiagram
    CUSTOMERS |o--o{ ORDERS : "places (customer_code)"
    ORDERS ||--o| INVOICES : "has (order_code)"
    CUSTOMERS |o..o| USERS : "account link (customer_code)"

    USERS {
        int id PK
        varchar user_code
        varchar username
        varchar full_name
        varchar email
        varchar phone
        varchar role
        varchar outlet
        varchar status
        varchar customer_code
        varchar password
    }

    CUSTOMERS {
        int id PK
        varchar customer_code
        varchar full_name
        varchar phone
        varchar email
        varchar outlet
        varchar order_option
        varchar address_or_token
    }

    FOODS {
        int id PK
        varchar food_code
        varchar name
        varchar category
        decimal price
        varchar availability
    }

    ORDERS {
        int id PK
        varchar order_code
        varchar slip_id
        varchar customer_code FK
        varchar customer_name
        varchar phone
        varchar outlet
        varchar order_option
        varchar payment_option
        varchar mock_trx_id
        varchar fulfillment_detail
        longtext items
        decimal subtotal
        decimal discount
        decimal vat
        decimal total_amount
        varchar settlement_status
        varchar order_status
        varchar staff_note
        datetime created_at
        datetime updated_at
    }

    INVOICES {
        int id PK
        varchar slip_id
        varchar order_code FK
        varchar order_option
        varchar payment_option
        varchar mock_trx_id
        decimal subtotal
        decimal discount
        decimal vat
        decimal total_amount
        varchar settlement_status
        datetime issued_at
    }
```

## Relationships

| Relation | Type | Rule |
|---|---|---|
| `customers.customer_code` → `orders.customer_code` | One customer has many orders; an order has zero or one customer | Foreign key, column is nullable. `ON DELETE SET NULL` keeps old orders when a customer is deleted. |
| `orders.order_code` → `invoices.order_code` | One order has zero or one invoice | Foreign key. Unique key on `invoices.order_code`. `ON DELETE CASCADE`. |
| `users.customer_code` → `customers.customer_code` | A customer has zero or one login account | Logical link in code, no foreign key. Staff and Admin users store an empty value. |
| `orders.items` → `foods.food_code` | Each order line item points to a food | Line items are stored as JSON text inside `orders.items`. Contains `food_code`, `food_item`, `unit_price`, `quantity`, `special_note`, `line_total`. |

## Notes

- Codes are generated in PHP, not by `AUTO_INCREMENT`: `CUST-101`, `ORD-501`, `INV-501`, `MENU-01`, `U001`.
- `orders.items` is JSON text. `Order.php` decodes it to an array when an order is read.
- Passwords in `users` are bcrypt hashes, never plain text.
