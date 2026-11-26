package com.nongsan.controller.api;

import com.nongsan.dto.VoucherRequestDto;
import com.nongsan.dto.VoucherResponseDto;
import com.nongsan.service.VoucherService;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.http.ResponseEntity;
import org.springframework.web.bind.annotation.*;

import java.math.BigDecimal;

@RestController
public class VoucherApiController {

    @Autowired
    private VoucherService voucherService;

    @PostMapping(value = {"/api/voucher", "/api_voucher.php"}, consumes = {"application/json", "*/*"})
    public ResponseEntity<VoucherResponseDto> checkVoucherJson(@RequestBody(required = false) VoucherRequestDto request) {
        if (request == null) {
            return ResponseEntity.ok(new VoucherResponseDto(false, 0, "Dữ liệu yêu cầu không hợp lệ."));
        }
        VoucherResponseDto response = voucherService.applyVoucher(request.getCode(), request.getTong_tien());
        return ResponseEntity.ok(response);
    }

    @PostMapping(value = {"/api/voucher", "/api_voucher.php"}, consumes = "application/x-www-form-urlencoded")
    public ResponseEntity<VoucherResponseDto> checkVoucherForm(
            @RequestParam(value = "code", required = false) String code,
            @RequestParam(value = "tong_tien", required = false) Double tongTien,
            @RequestParam(value = "total", required = false) Double total
    ) {
        Double amount = (tongTien != null && tongTien > 0) ? tongTien : total;
        VoucherResponseDto response = voucherService.applyVoucher(code, amount);
        return ResponseEntity.ok(response);
    }
}
