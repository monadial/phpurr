-- Money Ledger schema
-- Applied automatically by LedgerRepoIO::initSchema()

CREATE TABLE IF NOT EXISTS entries (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    description VARCHAR(255)   NOT NULL,
    amount      DECIMAL(10, 2) NOT NULL,
    created_at  TIMESTAMP      DEFAULT CURRENT_TIMESTAMP
);
