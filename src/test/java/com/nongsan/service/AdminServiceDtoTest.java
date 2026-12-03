package com.nongsan.service;

import com.nongsan.dto.AdminProductDto;
import com.nongsan.dto.AdminUserListDto;
import com.nongsan.dto.AdminVoucherDto;
import com.nongsan.entity.DanhMuc;
import com.nongsan.entity.MaGiamGia;
import com.nongsan.entity.NguoiDung;
import com.nongsan.entity.NongSan;
import com.nongsan.entity.SellerApprovalStatus;
import com.nongsan.repository.NongSanRepository;
import com.nongsan.repository.MaGiamGiaRepository;
import com.nongsan.repository.NguoiDungRepository;
import org.junit.jupiter.api.Test;
import org.springframework.test.util.ReflectionTestUtils;

import java.util.List;

import static org.junit.jupiter.api.Assertions.assertEquals;
import static org.mockito.Mockito.mock;
import static org.mockito.Mockito.when;

class AdminServiceDtoTest {

    @Test
    void productListsFlattenSellerAndCategoryDetails() {
        NongSanRepository products = mock(NongSanRepository.class);
        DanhMuc category = new DanhMuc();
        category.setTenDM("Rau củ");
        NguoiDung seller = new NguoiDung();
        seller.setHoTen("Nguyen Van A");
        seller.setTenVuon("Vuon Xanh");
        NongSan product = new NongSan();
        product.setMaNS(4);
        product.setTenNS("Cà chua");
        product.setDanhMuc(category);
        product.setNongDan(seller);
        when(products.findAllWithNongDanAndDanhMuc()).thenReturn(List.of(product));

        AdminService service = new AdminService();
        ReflectionTestUtils.setField(service, "nongSanRepository", products);

        AdminProductDto result = service.getAllProducts().get(0);

        assertEquals("Cà chua", result.tenNS());
        assertEquals("Rau củ", result.categoryName());
        assertEquals("Nguyen Van A", result.sellerName());
        assertEquals("Vuon Xanh", result.sellerGardenName());
    }

    @Test
    void userListsProjectOnlyAdministrativeListFields() {
        NguoiDungRepository users = mock(NguoiDungRepository.class);
        NguoiDung user = new NguoiDung();
        user.setMaND(8);
        user.setHoTen("Nguyen Van B");
        user.setVaiTro(2);
        user.setSellerApprovalStatus(SellerApprovalStatus.PENDING);
        when(users.findAll()).thenReturn(List.of(user));

        AdminService service = new AdminService();
        ReflectionTestUtils.setField(service, "nguoiDungRepository", users);

        AdminUserListDto result = service.getAllUsers().get(0);

        assertEquals("Nguyen Van B", result.hoTen());
        assertEquals(SellerApprovalStatus.PENDING, result.sellerApprovalStatus());
        assertEquals(2, result.vaiTro());
    }

    @Test
    void voucherProjectionIncludesMinimumOrderAmountShownInTheTemplate() {
        MaGiamGiaRepository vouchers = mock(MaGiamGiaRepository.class);
        MaGiamGia voucher = new MaGiamGia();
        voucher.setMaCode("SAVE");
        voucher.setDonToiThieu(50000);
        when(vouchers.findAll()).thenReturn(List.of(voucher));

        AdminService service = new AdminService();
        ReflectionTestUtils.setField(service, "maGiamGiaRepository", vouchers);

        AdminVoucherDto result = service.getAllVouchers().get(0);

        assertEquals(50000, result.donToiThieu());
    }
}
