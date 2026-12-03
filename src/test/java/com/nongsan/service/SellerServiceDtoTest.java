package com.nongsan.service;

import com.nongsan.dto.SellerOrderDto;
import com.nongsan.dto.SellerProductDto;
import com.nongsan.dto.SellerProfileDto;
import com.nongsan.dto.WithdrawalRequestDto;
import com.nongsan.entity.OrderItem;
import com.nongsan.entity.Category;
import com.nongsan.entity.Order_;
import com.nongsan.entity.AppUser;
import com.nongsan.entity.Product;
import com.nongsan.entity.SellerApprovalStatus;
import com.nongsan.entity.WithdrawalRequest;
import com.nongsan.repository.OrderRepository;
import com.nongsan.repository.AppUserRepository;
import com.nongsan.repository.ProductRepository;
import com.nongsan.repository.WithdrawalRequestRepository;
import org.junit.jupiter.api.Test;
import org.springframework.test.util.ReflectionTestUtils;

import java.math.BigDecimal;
import java.util.List;
import java.util.Optional;

import static org.junit.jupiter.api.Assertions.assertEquals;
import static org.mockito.Mockito.mock;
import static org.mockito.Mockito.when;

class SellerServiceDtoTest {

    @Test
    void sellerViewQueriesReturnTheFieldsUsedByTheirPages() {
        AppUserRepository users = mock(AppUserRepository.class);
        ProductRepository products = mock(ProductRepository.class);
        OrderRepository orders = mock(OrderRepository.class);
        WithdrawalRequestRepository withdrawals = mock(WithdrawalRequestRepository.class);

        AppUser seller = new AppUser();
        seller.setMaND(12);
        seller.setVaiTro(2);
        seller.setSellerApprovalStatus(SellerApprovalStatus.APPROVED);
        seller.setHoTen("Nguyen Van A");
        seller.setSoDuVi(new BigDecimal("125000"));
        when(users.findById(12)).thenReturn(Optional.of(seller));

        Category category = new Category();
        category.setTenDM("Rau củ");
        Product product = new Product();
        product.setMaNS(3);
        product.setTenNS("Cà chua");
        product.setDanhMuc(category);
        product.setNongDan(seller);
        product.setSoLuongTon(9f);
        when(products.findByNongDanMaNDWithNongDanAndDanhMuc(12)).thenReturn(List.of(product));

        OrderItem line = new OrderItem();
        line.setMaNS(3);
        line.setSoLuong(2f);
        line.setDonGia(BigDecimal.valueOf(10000));
        line.setNongSan(product);
        Order_ order = new Order_();
        order.setMaDH(21);
        order.setChiTietDonHangs(List.of(line));
        when(orders.findSellerOrders(12, null)).thenReturn(List.of(order));

        WithdrawalRequest withdrawal = new WithdrawalRequest();
        withdrawal.setMaYC(5);
        withdrawal.setSoTien(50000);
        when(withdrawals.findByMaNDOrderByNgayYeuCauDesc(12)).thenReturn(List.of(withdrawal));

        SellerService service = new SellerService();
        ReflectionTestUtils.setField(service, "nguoiDungRepository", users);
        ReflectionTestUtils.setField(service, "nongSanRepository", products);
        ReflectionTestUtils.setField(service, "donHangRepository", orders);
        ReflectionTestUtils.setField(service, "yeuCauRutTienRepository", withdrawals);

        SellerProfileDto profile = service.getSellerProfile(12);
        SellerProductDto productDto = service.getSellerProducts(12).get(0);
        SellerOrderDto orderDto = service.getSellerOrders(12, null).get(0);
        WithdrawalRequestDto withdrawalDto = service.getWithdrawalRequests(12).get(0);

        assertEquals("Nguyen Van A", profile.hoTen());
        assertEquals(new BigDecimal("125000"), profile.soDuVi());
        assertEquals("Rau củ", productDto.categoryName());
        assertEquals(9f, productDto.soLuongTon());
        assertEquals("Cà chua", orderDto.danhSachChiTiet().get(0).productName());
        assertEquals(2f, orderDto.danhSachChiTiet().get(0).soLuong());
        assertEquals(50000, withdrawalDto.soTien());
    }
}
