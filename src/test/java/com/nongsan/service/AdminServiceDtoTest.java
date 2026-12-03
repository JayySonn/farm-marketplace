package com.nongsan.service;

import com.nongsan.dto.AdminProductDto;
import com.nongsan.dto.AdminUserListDto;
import com.nongsan.dto.AdminVoucherDto;
import com.nongsan.entity.Category;
import com.nongsan.entity.Voucher;
import com.nongsan.entity.AppUser;
import com.nongsan.entity.Product;
import com.nongsan.entity.SellerApprovalStatus;
import com.nongsan.repository.ProductRepository;
import com.nongsan.repository.VoucherRepository;
import com.nongsan.repository.AppUserRepository;
import org.junit.jupiter.api.Test;
import org.springframework.test.util.ReflectionTestUtils;

import java.util.List;

import static org.junit.jupiter.api.Assertions.assertEquals;
import static org.mockito.Mockito.mock;
import static org.mockito.Mockito.when;

class AdminServiceDtoTest {

    @Test
    void productListsFlattenSellerAndCategoryDetails() {
        ProductRepository products = mock(ProductRepository.class);
        Category category = new Category();
        category.setTenDM("Rau củ");
        AppUser seller = new AppUser();
        seller.setHoTen("Nguyen Van A");
        seller.setTenVuon("Vuon Xanh");
        Product product = new Product();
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
        AppUserRepository users = mock(AppUserRepository.class);
        AppUser user = new AppUser();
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
        VoucherRepository vouchers = mock(VoucherRepository.class);
        Voucher voucher = new Voucher();
        voucher.setMaCode("SAVE");
        voucher.setDonToiThieu(50000);
        when(vouchers.findAll()).thenReturn(List.of(voucher));

        AdminService service = new AdminService();
        ReflectionTestUtils.setField(service, "maGiamGiaRepository", vouchers);

        AdminVoucherDto result = service.getAllVouchers().get(0);

        assertEquals(50000, result.donToiThieu());
    }
}
