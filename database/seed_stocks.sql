USE stockx;
INSERT INTO stocks(symbol,name,market,price) VALUES
('BBCA','Bank Central Asia','ID',9850),('BBRI','Bank Rakyat Indonesia','ID',4120),('BMRI','Bank Mandiri','ID',6375),('TLKM','Telkom Indonesia','ID',2980),('ASII','Astra International','ID',5125),('ANTM','Aneka Tambang','ID',1680),('GOTO','GoTo Gojek Tokopedia','ID',72),('BBNI','Bank Negara Indonesia','ID',4975),
('AAPL','Apple Inc.','US',231.50),('MSFT','Microsoft Corp.','US',428.20),('NVDA','NVIDIA Corp.','US',142.75),('TSLA','Tesla Inc.','US',338.10),('AMZN','Amazon.com Inc.','US',214.30),('GOOGL','Alphabet Inc.','US',189.80),('META','Meta Platforms','US',612.40),('NFLX','Netflix Inc.','US',925.60)
ON DUPLICATE KEY UPDATE name=VALUES(name),market=VALUES(market),price=VALUES(price);