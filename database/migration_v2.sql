USE stockx;
-- Run only on an existing STOCKX database whose transactions table predates V2.
ALTER TABLE transactions
  ADD COLUMN cash_amount DECIMAL(20,2) NOT NULL DEFAULT 0 AFTER total,
  ADD COLUMN fx_rate DECIMAL(14,4) NOT NULL DEFAULT 1 AFTER cash_amount,
  ADD COLUMN realized_pnl DECIMAL(20,2) NULL AFTER fx_rate;
-- Historical transaction cash amounts are reconstructed using the market currency where possible.
UPDATE transactions t JOIN stocks s ON s.id=t.stock_id
SET t.cash_amount=CASE WHEN s.market='US' THEN t.total*16000 ELSE t.total END,
    t.fx_rate=CASE WHEN s.market='US' THEN 16000 ELSE 1 END
WHERE t.cash_amount=0;
