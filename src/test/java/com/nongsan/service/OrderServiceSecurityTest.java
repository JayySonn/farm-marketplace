package com.nongsan.service;

import com.nongsan.entity.ChiTietDonHang;
import com.nongsan.entity.ChiTietDonHangId;
import com.nongsan.entity.DanhMuc;
import com.nongsan.entity.DanhGia;
import com.nongsan.entity.DonHang;
import com.nongsan.entity.NguoiDung;
import com.nongsan.entity.NongSan;
import com.nongsan.repository.ChiTietDonHangRepository;
import com.nongsan.repository.DonHangRepository;
import com.nongsan.repository.NguoiDungRepository;
import jakarta.servlet.http.HttpSession;
import org.junit.jupiter.api.BeforeEach;
import org.junit.jupiter.api.Test;
import org.springframework.test.util.ReflectionTestUtils;

import java.math.BigDecimal;
import java.util.HashMap;
import java.util.List;
import java.util.Map;
import java.util.Optional;

import static org.junit.jupiter.api.Assertions.assertEquals;
import static org.junit.jupiter.api.Assertions.assertThrows;
import static org.mockito.Mockito.mock;
import static org.mockito.Mockito.verify;
import static org.mockito.Mockito.when;
import static org.mockito.ArgumentMatchers.same;

class OrderServiceSecurityTest {

    private OrderService orderService;

    @BeforeEach
    void setUp() {
        orderService = new OrderService();
    }

    @Test
    void rejectsNegativeQuantityInCartUpdate() {
        HttpSession session = mock(HttpSession.class);
        Map<Integer, Float> quantities = new HashMap<>();
        quantities.put(1, -1f);

        assertThrows(IllegalArgumentException.class,
                () -> orderService.updateCart(session, quantities));
    }

    @Test
    void rejectsInfiniteQuantityInCartUpdate() {
        HttpSession session = mock(HttpSession.class);
        Map<Integer, Float> quantities = new HashMap<>();
        quantities.put(1, Float.POSITIVE_INFINITY);

        assertThrows(IllegalArgumentException.class,
                () -> orderService.updateCart(session, quantities));
    }

    @Test
    void onlyConfirmsShippedOrdersAndCreditsSellerOnce() {
        DonHangRepository orders = mock(DonHangRepository.class);
        ChiTietDonHangRepository orderItems = mock(ChiTietDonHangRepository.class);
        NguoiDungRepository users = mock(NguoiDungRepository.class);
        ReflectionTestUtils.setField(orderService, "donHangRepository", orders);
        ReflectionTestUtils.setField(orderService, "chiTietDonHangRepository", orderItems);
        ReflectionTestUtils.setField(orderService, "nguoiDungRepository", users);

        DonHang order = new DonHang();
        order.setMaDH(20);
        order.setMaNguoiMua(8);
        order.setTrangThai(2);
        order.setPhuongThucThanhToan("COD");
        order.setTrangThaiThanhToan(0);
        when(orders.findById(20)).thenReturn(Optional.of(order));

        NguoiDung seller = new NguoiDung();
        seller.setSoDuVi(BigDecimal.ZERO);
        NongSan product = new NongSan();
        product.setNongDan(seller);
        DanhMuc category = new DanhMuc();
        category.setHoaHong(new BigDecimal("3.00"));
        product.setDanhMuc(category);
        ChiTietDonHang item = new ChiTietDonHang();
        item.setMaDH(20);
        item.setMaNS(30);
        item.setSoLuong(2f);
        item.setDonGia(new BigDecimal("1000.00"));
        item.setNongSan(product);
        when(orderItems.findByMaDHWithNongSanAndDanhMuc(20)).thenReturn(List.of(item));

        orderService.confirmReceived(8, 20);

        assertEquals(3, order.getTrangThai());
        assertEquals(1, order.getTrangThaiThanhToan());
        assertEquals(0, seller.getSoDuVi().compareTo(new BigDecimal("1940")));
        assertEquals(true, item.isWalletCredited());
        assertThrows(IllegalStateException.class, () -> orderService.confirmReceived(8, 20));
        assertEquals(0, seller.getSoDuVi().compareTo(new BigDecimal("1940")));
    }

    @Test
    void cannotConfirmAnOrderThatHasNotBeenShipped() {
        DonHangRepository orders = mock(DonHangRepository.class);
        ReflectionTestUtils.setField(orderService, "donHangRepository", orders);
        DonHang order = new DonHang();
        order.setMaNguoiMua(8);
        order.setTrangThai(1);
        when(orders.findById(20)).thenReturn(Optional.of(order));

        assertThrows(IllegalStateException.class, () -> orderService.confirmReceived(8, 20));
    }

    @Test
    void reviewRequiresOwnedCompletedOrderAndPurchasedProduct() {
        DonHangRepository orders = mock(DonHangRepository.class);
        ChiTietDonHangRepository orderItems = mock(ChiTietDonHangRepository.class);
        com.nongsan.repository.DanhGiaRepository reviews =
                mock(com.nongsan.repository.DanhGiaRepository.class);
        ReflectionTestUtils.setField(orderService, "donHangRepository", orders);
        ReflectionTestUtils.setField(orderService, "chiTietDonHangRepository", orderItems);
        ReflectionTestUtils.setField(orderService, "danhGiaRepository", reviews);

        DonHang order = new DonHang();
        order.setMaNguoiMua(8);
        order.setTrangThai(3);
        when(orders.findById(20)).thenReturn(Optional.of(order));
        when(orderItems.existsById(new ChiTietDonHangId(20, 99))).thenReturn(false);

        assertThrows(IllegalArgumentException.class,
                () -> orderService.submitReview(8, 20, 99, 5, "Not purchased"));
        assertThrows(IllegalArgumentException.class,
                () -> orderService.submitReview(9, 20, 30, 5, "Not owned"));
    }

    @Test
    void savesReviewOnlyForPurchasedProductInCompletedOrder() {
        DonHangRepository orders = mock(DonHangRepository.class);
        ChiTietDonHangRepository orderItems = mock(ChiTietDonHangRepository.class);
        com.nongsan.repository.DanhGiaRepository reviews =
                mock(com.nongsan.repository.DanhGiaRepository.class);
        ReflectionTestUtils.setField(orderService, "donHangRepository", orders);
        ReflectionTestUtils.setField(orderService, "chiTietDonHangRepository", orderItems);
        ReflectionTestUtils.setField(orderService, "danhGiaRepository", reviews);

        DonHang order = new DonHang();
        order.setMaNguoiMua(8);
        order.setTrangThai(3);
        when(orders.findById(20)).thenReturn(Optional.of(order));
        when(orderItems.existsById(new ChiTietDonHangId(20, 30))).thenReturn(true);
        when(reviews.findFirstByMaNguoiMuaAndMaNSAndMaDHOrderByMaDGDesc(8, 30, 20))
                .thenReturn(Optional.empty());

        orderService.submitReview(8, 20, 30, 5, "Good");

        verify(reviews).save(org.mockito.ArgumentMatchers.any(DanhGia.class));
    }

    @Test
    void updatesExistingReviewForSameBuyerProductAndOrder() {
        DonHangRepository orders = mock(DonHangRepository.class);
        ChiTietDonHangRepository orderItems = mock(ChiTietDonHangRepository.class);
        com.nongsan.repository.DanhGiaRepository reviews =
                mock(com.nongsan.repository.DanhGiaRepository.class);
        ReflectionTestUtils.setField(orderService, "donHangRepository", orders);
        ReflectionTestUtils.setField(orderService, "chiTietDonHangRepository", orderItems);
        ReflectionTestUtils.setField(orderService, "danhGiaRepository", reviews);

        DonHang order = new DonHang();
        order.setMaNguoiMua(8);
        order.setTrangThai(3);
        when(orders.findById(20)).thenReturn(Optional.of(order));
        when(orderItems.existsById(new ChiTietDonHangId(20, 30))).thenReturn(true);

        DanhGia existing = new DanhGia();
        existing.setMaDG(42);
        existing.setMaDH(20);
        existing.setMaNS(30);
        existing.setMaNguoiMua(8);
        existing.setSoSao(2);
        existing.setNoiDung("Old review");
        when(reviews.findFirstByMaNguoiMuaAndMaNSAndMaDHOrderByMaDGDesc(8, 30, 20))
                .thenReturn(Optional.of(existing));

        orderService.submitReview(8, 20, 30, 5, " Updated review ");

        verify(reviews).save(same(existing));
        assertEquals(5, existing.getSoSao());
        assertEquals("Updated review", existing.getNoiDung());
    }
}
