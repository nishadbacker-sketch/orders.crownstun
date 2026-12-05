-- Reporting-only exclusion. Never delete receipts or issue refunds via this table.
CREATE TABLE IF NOT EXISTS agency_test_bookings (
 booking_id BIGINT UNSIGNED PRIMARY KEY,
 marked_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (booking_id) REFERENCES agency_bookings(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
-- Insert only explicitly verified internal test booking IDs via the private database console.
