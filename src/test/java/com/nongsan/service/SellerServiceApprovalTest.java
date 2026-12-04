package com.nongsan.service;

import com.nongsan.entity.AppUser;
import com.nongsan.entity.Order_;
import com.nongsan.entity.OrderItem;
import com.nongsan.entity.Product;
import com.nongsan.entity.SellerApprovalStatus;
import com.nongsan.repository.OrderItemRepository;
import com.nongsan.repository.OrderRepository;
import com.nongsan.repository.AppUserRepository;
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
        AppUserRepository repository = mock(AppUserRepository.class);
        AppUser seller = new AppUser();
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
        AppUserRepository users = mock(AppUserRepository.class);
        OrderRepository orders = mock(OrderRepository.class);
        OrderItemRepository orderItems = mock(OrderItemRepository.class);
        AppUser seller = new AppUser();
        seller.setVaiTro(2);
        seller.setSellerApprovalStatus(SellerApprovalStatus.APPROVED);
        seller.setMaND(12);
        Order_ order = new Order_();
        order.setTrangThai(0);
        Product product = new Product();
        product.setNongDan(seller);
        OrderItem item = new OrderItem();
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
