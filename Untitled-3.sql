-- 1. USERS_LOCAL: Stores user login information
CREATE TABLE IF NOT EXISTS USERS_LOCAL (
    local_user_id INTEGER PRIMARY KEY AUTOINCREMENT,
    first_name TEXT NOT NULL,
    last_name TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

-- 2. ACCOUNTS_LOCAL: Stores user's bank/cash accounts
CREATE TABLE IF NOT EXISTS ACCOUNTS_LOCAL (
    local_account_id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_local_id INTEGER NOT NULL,
    account_name TEXT NOT NULL,
    account_type TEXT NOT NULL CHECK(account_type IN ('Bank', 'Cash', 'Card')),
    balance REAL NOT NULL DEFAULT 0.00,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY(user_local_id) REFERENCES USERS_LOCAL(local_user_id) ON DELETE CASCADE
);

-- 3. CATEGORIES_LOCAL: Stores income/expense categories
CREATE TABLE IF NOT EXISTS CATEGORIES_LOCAL (
    local_category_id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_local_id INTEGER NOT NULL,
    category_name TEXT NOT NULL,
    category_type TEXT NOT NULL CHECK(category_type IN ('Income', 'Expense')),
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY(user_local_id) REFERENCES USERS_LOCAL(local_user_id) ON DELETE CASCADE
);

-- 4. TRANSACTIONS_LOCAL: Your table for all income/expense records
CREATE TABLE IF NOT EXISTS TRANSACTIONS_LOCAL (
    local_txn_id INTEGER PRIMARY KEY AUTOINCREMENT,
    client_txn_uuid TEXT NOT NULL UNIQUE,
    user_local_id INTEGER NOT NULL,
    account_local_id INTEGER NOT NULL,
    category_local_id INTEGER NOT NULL,
    txn_type TEXT NOT NULL CHECK(txn_type IN ('Income','Expense')),
    amount REAL NOT NULL,
    txn_date TEXT NOT NULL, -- ISO-8601 (YYYY-MM-DD)
    note TEXT,
    sync_status TEXT NOT NULL DEFAULT 'PENDING' CHECK(sync_status IN ('PENDING','SYNCED','CONFLICT')),
    server_txn_id INTEGER,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now')),
    last_sync_at TEXT,
    FOREIGN KEY(user_local_id) REFERENCES USERS_LOCAL(local_user_id) ON DELETE CASCADE,
    FOREIGN KEY(account_local_id) REFERENCES ACCOUNTS_LOCAL(local_account_id) ON DELETE CASCADE,
    FOREIGN KEY(category_local_id) REFERENCES CATEGORIES_LOCAL(local_category_id) ON DELETE CASCADE
);

-- 5. BUDGETS_LOCAL: Stores monthly budget information
CREATE TABLE IF NOT EXISTS BUDGETS_LOCAL (
    local_budget_id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_local_id INTEGER NOT NULL,
    category_local_id INTEGER NOT NULL,
    budget_amount REAL NOT NULL,
    start_date TEXT NOT NULL, -- (YYYY-MM-DD)
    end_date TEXT NOT NULL, -- (YYYY-MM-DD)
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY(user_local_id) REFERENCES USERS_LOCAL(local_user_id) ON DELETE CASCADE,
    FOREIGN KEY(category_local_id) REFERENCES CATEGORIES_LOCAL(local_category_id) ON DELETE CASCADE
);

-- 6. SAVINGS_GOALS_LOCAL: Stores savings goals
CREATE TABLE IF NOT EXISTS SAVINGS_GOALS_LOCAL (
    local_goal_id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_local_id INTEGER NOT NULL,
    goal_name TEXT NOT NULL,
    target_amount REAL NOT NULL,
    current_amount REAL NOT NULL DEFAULT 0.00,
    target_date TEXT, -- (YYYY-MM-DD)
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY(user_local_id) REFERENCES USERS_LOCAL(local_user_id) ON DELETE CASCADE
);

-- 7. SAVINGS_TRANSACTIONS_LOCAL: Stores deposits/withdrawals for goals
CREATE TABLE IF NOT EXISTS SAVINGS_TRANSACTIONS_LOCAL (
    local_saving_tx_id INTEGER PRIMARY KEY AUTOINCREMENT,
    goal_local_id INTEGER NOT NULL,
    user_local_id INTEGER NOT NULL,
    amount REAL NOT NULL, -- Positive for deposit, negative for withdrawal
    transaction_date TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY(goal_local_id) REFERENCES SAVINGS_GOALS_LOCAL(local_goal_id) ON DELETE CASCADE,
    FOREIGN KEY(user_local_id) REFERENCES USERS_LOCAL(local_user_id) ON DELETE CASCADE
);