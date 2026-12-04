-- Existing rows receive APPROVED so existing seller accounts remain active.
ALTER TABLE `nguoidung`
    ADD COLUMN IF NOT EXISTS `TrangThaiDuyetSeller` varchar(20) NOT NULL DEFAULT 'APPROVED'
    AFTER `VaiTro`;
