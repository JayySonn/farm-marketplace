package com.nongsan.service;

import com.nongsan.entity.OrderItem;
import com.nongsan.entity.OrderItemId;
import com.nongsan.entity.Category;
import com.nongsan.entity.Review;
import com.nongsan.entity.Order_;
import com.nongsan.entity.AppUser;
import com.nongsan.entity.Product;
import com.nongsan.repository.OrderItemRepository;
import com.nongsan.repository.OrderRepository;
import com.nongsan.repository.AppUserRepository;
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
        OrderRepository orders = mock(OrderRepository.class);
        OrderItemRepository orderItems = mock(OrderItemRepository.class);
        AppUserRepository users = mock(AppUserRepository.class);
        ReflectionTestUtils.setField(orderService, "donHangRepository", orders);
        ReflectionTestUtils.setField(orderService, "chiTietDonHangRepository", orderItems);
        ReflectionTestUtils.setField(orderService, "nguoiDungRepository", users);

        Order_ order = new Order_();
        order.setMaDH(20);
        order.setMaNguoiMua(8);
        order.setTrangThai(2);
        order.setPhuongThucThanhToan("COD");
        order.setTrangThaiThanhToan(0);
        when(orders.findById(20)).thenReturn(Optional.of(order));

        AppUser seller = new AppUser();
        seller.setSoDuVi(BigDecimal.ZERO);
        Product product = new Product();
        product.setNongDan(seller);
        Category category = new Category();
        category.setHoaHong(new BigDecimal("3.00"));
        product.setDanhMuc(category);
        OrderItem item = new OrderItem();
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
        OrderRepository orders = mock(OrderRepository.class);
        ReflectionTestUtils.setField(orderService, "donHangRepository", orders);
        Order_ order = new Order_();
        order.setMaNguoiMua(8);
        order.setTrangThai(1);
        when(orders.findById(20)).thenReturn(Optional.of(order));

        assertThrows(IllegalStateException.class, () -> orderService.confirmReceived(8, 20));
    }

    @Test
    void reviewRequiresOwnedCompletedOrderAndPurchasedProduct() {
        OrderRepository orders = mock(OrderRepository.class);
        OrderItemRepository orderItems = mock(OrderItemRepository.class);
        com.nongsan.repository.ReviewRepository reviews =
                mock(com.nongsan.repository.ReviewRepository.class);
        ReflectionTestUtils.setField(orderService, "donHangRepository", orders);
        ReflectionTestUtils.setField(orderService, "chiTietDonHangRepository", orderItems);
        ReflectionTestUtils.setField(orderService, "danhGiaRepository", reviews);

        Order_ order = new Order_();
        order.setMaNguoiMua(8);
        order.setTrangThai(3);
        when(orders.findById(20)).thenReturn(Optional.of(order));
        when(orderItems.existsById(new OrderItemId(20, 99))).thenReturn(false);

        assertThrows(IllegalArgumentException.class,
                () -> orderService.submitReview(8, 20, 99, 5, "Not purchased"));
        assertThrows(IllegalArgumentException.class,
                () -> orderService.submitReview(9, 20, 30, 5, "Not owned"));
    }

    @Test
    void savesReviewOnlyForPurchasedProductInCompletedOrder() {
        OrderRepository orders = mock(OrderRepository.class);
        OrderItemRepository orderItems = mock(OrderItemRepository.class);
        com.nongsan.repository.ReviewRepository reviews =
                mock(com.nongsan.repository.ReviewRepository.class);
        ReflectionTestUtils.setField(orderService, "donHangRepository", orders);
        ReflectionTestUtils.setField(orderService, "chiTietDonHangRepository", orderItems);
        ReflectionTestUtils.setField(orderService, "danhGiaRepository", reviews);

        Order_ order = new Order_();
        order.setMaNguoiMua(8);
        order.setTrangThai(3);
        when(orders.findById(20)).thenReturn(Optional.of(order));
        when(orderItems.existsById(new OrderItemId(20, 30))).thenReturn(true);
        when(reviews.findFirstByMaNguoiMuaAndMaNSAndMaDHOrderByMaDGDesc(8, 30, 20))
                .thenReturn(Optional.empty());

        orderService.submitReview(8, 20, 30, 5, "Good");

        verify(reviews).save(org.mockito.ArgumentMatchers.any(Review.class));
    }

    @Test
    void updatesExistingReviewForSameBuyerProductAndOrder() {
        OrderRepository orders = mock(OrderRepository.class);
        OrderItemRepository orderItems = mock(OrderItemRepository.class);
        com.nongsan.repository.ReviewRepository reviews =
                mock(com.nongsan.repository.ReviewRepository.class);
        ReflectionTestUtils.setField(orderService, "donHangRepository", orders);
        ReflectionTestUtils.setField(orderService, "chiTietDonHangRepository", orderItems);
        ReflectionTestUtils.setField(orderService, "danhGiaRepository", reviews);

        Order_ order = new Order_();
        order.setMaNguoiMua(8);
        order.setTrangThai(3);
        when(orders.findById(20)).thenReturn(Optional.of(order));
        when(orderItems.existsById(new OrderItemId(20, 30))).thenReturn(true);

        Review existing = new Review();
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
