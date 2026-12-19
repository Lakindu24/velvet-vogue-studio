CREATE TABLE IF NOT EXISTS order_sample_cards (
    order_id INT UNSIGNED PRIMARY KEY,
    cardholder VARCHAR(80) NOT NULL,
    brand VARCHAR(20) NOT NULL,
    last_four CHAR(4) NOT NULL,
    expiry_month TINYINT UNSIGNED NOT NULL,
    expiry_year SMALLINT UNSIGNED NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;
