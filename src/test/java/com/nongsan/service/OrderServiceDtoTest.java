package com.nongsan.service;

import com.nongsan.dto.CartItemDto;
import com.nongsan.dto.OrderSummaryDto;
import com.nongsan.dto.ProductSummaryDto;
import com.nongsan.entity.ChiTietDonHang;
import com.nongsan.entity.DonHang;
import com.nongsan.entity.NongSan;
import com.nongsan.repository.DonHangRepository;
import com.nongsan.repository.FlashSaleRepository;
import com.nongsan.repository.NongSanRepository;
import jakarta.servlet.http.HttpSession;
import org.junit.jupiter.api.BeforeEach;
import org.junit.jupiter.api.Test;
import org.springframework.test.util.ReflectionTestUtils;

import java.math.BigDecimal;
import java.time.LocalDateTime;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;
import java.util.Optional;

import static org.junit.jupiter.api.Assertions.assertEquals;
import static org.junit.jupiter.api.Assertions.assertInstanceOf;
import static org.mockito.ArgumentMatchers.any;
import static org.mockito.Mockito.mock;
import static org.mockito.Mockito.when;

class OrderServiceDtoTest {

    private OrderService orderService;
    private NongSanRepository products;

    @BeforeEach
    void setUp() {
        orderService = new OrderService();
        products = mock(NongSanRepository.class);
        ReflectionTestUtils.setField(orderService, "nongSanRepository", products);
    }

    @Test
    void cartItemsExposeProductSummaryDtos() {
        HttpSession session = mock(HttpSession.class);
        Map<Integer, Float> cart = new LinkedHashMap<>();
        cart.put(4, 2f);
        when(session.getAttribute("cart")).thenReturn(cart);
        FlashSaleRepository flashSales = mock(FlashSaleRepository.class);
        ReflectionTestUtils.setField(orderService, "flashSaleRepository", flashSales);
        when(flashSales.findActiveFlashSales(any(LocalDateTime.class))).thenReturn(List.of());

        NongSan product = product();
        when(products.findById(4)).thenReturn(Optional.of(product));

        CartItemDto item = orderService.getCartItems(session).get(0);

        ProductSummaryDto summary = assertInstanceOf(ProductSummaryDto.class, item.getNongSan());
        assertEquals(4, summary.getMaNS());
        assertEquals("Tomato", summary.getTenNS());
        assertEquals(new BigDecimal("25.00"), item.getGiaHienTai());
        assertEquals(0, item.getThanhTien().compareTo(new BigDecimal("50.00")));
    }

    @Test
    void orderHistoryMapsOrdersAndLinesToDtos() {
        DonHangRepository orders = mock(DonHangRepository.class);
        ReflectionTestUtils.setField(orderService, "donHangRepository", orders);
        NongSan product = product();
        ChiTietDonHang line = new ChiTietDonHang();
        line.setMaDH(9);
        line.setMaNS(4);
        line.setSoLuong(2f);
        line.setDonGia(new BigDecimal("25.00"));
        line.setNongSan(product);

        DonHang order = new DonHang();
        order.setMaDH(9);
        order.setMaNguoiMua(3);
        order.setNgayDat(LocalDateTime.of(2026, 1, 2, 3, 4));
        order.setTrangThai(3);
        order.setDiaChiGiaoHang("Farm Road");
        order.setPhuongThucThanhToan("COD");
        order.setTongTien(new BigDecimal("50.00"));
        order.setChiTietDonHangs(List.of(line));
        when(orders.findByMaNguoiMuaOrderByNgayDatDesc(3)).thenReturn(List.of(order));

        OrderSummaryDto summary = orderService.getCustomerOrders(3, "tat_ca").get(0);

        assertEquals(9, summary.getMaDH());
        assertEquals(1, summary.getDanhSachChiTiet().size());
        assertEquals(4, summary.getDanhSachChiTiet().get(0).getMaNS());
        assertEquals("Tomato", summary.getDanhSachChiTiet().get(0).getNongSan().getTenNS());
    }

    private NongSan product() {
        NongSan product = new NongSan();
        product.setMaNS(4);
        product.setTenNS("Tomato");
        product.setAnhTrangChu("tomato.jpg");
        product.setGiaBan(new BigDecimal("25.00"));
        product.setSoLuongTon(10f);
        product.setDonViTinh("kg");
        product.setTieuChuan("organic");
        return product;
    }
}
