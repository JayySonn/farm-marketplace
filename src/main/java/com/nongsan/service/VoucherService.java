package com.nongsan.service;

import com.nongsan.dto.VoucherResponseDto;
import com.nongsan.entity.MaGiamGia;
import com.nongsan.repository.MaGiamGiaRepository;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.stereotype.Service;

import java.text.NumberFormat;
import java.time.LocalDateTime;
import java.util.Locale;
import java.util.Optional;

@Service
public class VoucherService {

    @Autowired
    private MaGiamGiaRepository maGiamGiaRepository;

    private final Locale vnLocale = new Locale("vi", "VN");
    private final NumberFormat currencyFormat = NumberFormat.getNumberInstance(new Locale("vi", "VN"));

    public VoucherResponseDto applyVoucher(String code, Double tongTien) {
        if (code == null || code.trim().isEmpty() || tongTien == null || tongTien <= 0) {
            return new VoucherResponseDto(false, 0, "Mã không hợp lệ hoặc số tiền đơn hàng bằng 0.");
        }

        String maCode = code.trim().toUpperCase();
        Optional<MaGiamGia> voucherOpt = maGiamGiaRepository.findByMaCode(maCode);

        if (voucherOpt.isEmpty()) {
            return new VoucherResponseDto(false, 0, "Mã không hợp lệ, đã hết hạn hoặc hết lượt dùng.");
        }

        MaGiamGia v = voucherOpt.get();

        // Kiểm tra hiệu lực
        boolean isActive = v.getTrangThai() != null && v.getTrangThai() == 1;
        boolean hasStock = v.getSoLuong() != null && v.getSoLuong() > 0;
        boolean notExpired = v.getNgayHetHan() == null || v.getNgayHetHan().isAfter(LocalDateTime.now());

        if (!isActive || !hasStock || !notExpired) {
            return new VoucherResponseDto(false, 0, "Mã không hợp lệ, đã hết hạn hoặc hết lượt dùng.");
        }

        double donToiThieu = v.getDonToiThieu() != null ? v.getDonToiThieu().doubleValue() : 0.0;
        if (tongTien < donToiThieu) {
            return new VoucherResponseDto(false, 0, "Đơn hàng cần tối thiểu " + currencyFormat.format(donToiThieu) + "đ để dùng mã này.");
        }

        int giamGia = 0;
        String loaiGiam = "";

        if (v.getPhanTramGiam() != null && v.getPhanTramGiam() > 0) {
            giamGia = (int) Math.round(tongTien * (v.getPhanTramGiam() / 100.0));
            loaiGiam = "giảm " + v.getPhanTramGiam() + "%";
        } else if (v.getTienGiamTrucTiep() != null && v.getTienGiamTrucTiep() > 0) {
            giamGia = v.getTienGiamTrucTiep();
            loaiGiam = "giảm " + currencyFormat.format(giamGia) + "đ";
        }

        if (giamGia > tongTien) {
            giamGia = tongTien.intValue();
        }

        return new VoucherResponseDto(
                true,
                giamGia,
                "Áp dụng mã thành công! Trợ giá " + loaiGiam + " (Tiết kiệm " + currencyFormat.format(giamGia) + "đ)"
        );
    }
}
