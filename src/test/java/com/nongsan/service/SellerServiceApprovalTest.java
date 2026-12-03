package com.nongsan.service;

import com.nongsan.entity.NguoiDung;
import com.nongsan.entity.DonHang;
import com.nongsan.entity.ChiTietDonHang;
import com.nongsan.entity.NongSan;
import com.nongsan.entity.SellerApprovalStatus;
import com.nongsan.repository.ChiTietDonHangRepository;
import com.nongsan.repository.DonHangRepository;
import com.nongsan.repository.NguoiDungRepository;
import org.junit.jupiter.api.Test;
import org.springframework.test.util.ReflectionTestUtils;

import java.math.BigDecimal;
import java.util.Optional;

import static org.junit.jupiter.api.Assertions.assertEquals;
import static org.junit.jupiter.api.Assertions.assertThrows;
import static org.mockito.Mockito.mock;
import static org.mockito.Mockito.when;

class SellerServiceApprovalTest {

    @Test
    void pendingSellerCannotCreateProductsEvenWhenServiceIsCalledDirectly() {
        NguoiDungRepository repository = mock(NguoiDungRepository.class);
        NguoiDung seller = new NguoiDung();
        seller.setVaiTro(2);
        seller.setSellerApprovalStatus(SellerApprovalStatus.PENDING);
        when(repository.findById(12)).thenReturn(Optional.of(seller));

        SellerService sellerService = new SellerService();
        ReflectionTestUtils.setField(sellerService, "nguoiDungRepository", repository);

        IllegalStateException error = assertThrows(IllegalStateException.class,
                () -> sellerService.addProduct(12, "Táo", 1, BigDecimal.TEN,
                        "1 KG", 5f, "Sạch", "", null));

        assertEquals("Tài khoản đang chờ admin duyệt", error.getMessage());
    }

    @Test
    void sellerCannotMarkAnOrderCompletedBeforeCustomerConfirmation() {
        NguoiDungRepository users = mock(NguoiDungRepository.class);
        DonHangRepository orders = mock(DonHangRepository.class);
        ChiTietDonHangRepository orderItems = mock(ChiTietDonHangRepository.class);
        NguoiDung seller = new NguoiDung();
        seller.setVaiTro(2);
        seller.setSellerApprovalStatus(SellerApprovalStatus.APPROVED);
        seller.setMaND(12);
        DonHang order = new DonHang();
        order.setTrangThai(0);
        NongSan product = new NongSan();
        product.setNongDan(seller);
        ChiTietDonHang item = new ChiTietDonHang();
        item.setNongSan(product);
        when(users.findById(12)).thenReturn(Optional.of(seller));
        when(orders.findById(20)).thenReturn(Optional.of(order));
        when(orderItems.findByMaDH(20)).thenReturn(java.util.List.of(item));

        SellerService sellerService = new SellerService();
        ReflectionTestUtils.setField(sellerService, "nguoiDungRepository", users);
        ReflectionTestUtils.setField(sellerService, "donHangRepository", orders);
        ReflectionTestUtils.setField(sellerService, "chiTietDonHangRepository", orderItems);

        assertThrows(IllegalStateException.class, () -> sellerService.updateOrderStatus(20, 3, 12));
    }
}
