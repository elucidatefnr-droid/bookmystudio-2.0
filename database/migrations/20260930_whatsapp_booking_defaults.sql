-- Apply this to an existing database so new booking rows default to the WhatsApp flow.
-- Existing bookings and their historical payment metadata are left unchanged.
ALTER TABLE `bookings`
    MODIFY `status` ENUM('pending','confirmed','completed','cancelled','rejected') NOT NULL DEFAULT 'pending',
    MODIFY `payment_status` ENUM('unpaid','paid','refunded') NOT NULL DEFAULT 'unpaid',
    MODIFY `payment_method` VARCHAR(50) DEFAULT 'whatsapp';
