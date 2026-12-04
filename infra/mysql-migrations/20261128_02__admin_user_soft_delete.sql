ALTER TABLE `nguoidung`
    ADD COLUMN IF NOT EXISTS `IsDeleted` tinyint(1) NOT NULL DEFAULT 0
    AFTER `TrangThai`;
