-- Add ip_address column to fund_requests table for fraud detection
ALTER TABLE fund_requests 
ADD COLUMN ip_address VARCHAR(45) NULL AFTER deadline;